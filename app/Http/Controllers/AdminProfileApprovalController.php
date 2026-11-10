<?php

namespace App\Http\Controllers;

use App\Models\ProfileSubmission;
use App\Models\User;
use App\Services\ProfileApprovalService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminProfileApprovalController extends Controller
{
    protected ProfileApprovalService $profileService;

    public function __construct(ProfileApprovalService $profileService)
    {
        $this->profileService = $profileService;
    }

    /**
     * List profile submissions and edit approval requests across ALL account types & roles
     */
    public function index(Request $request)
    {
        // Ensure all verified accounts across all roles have baseline submission entries
        $this->profileService->syncMissingSubmissionsForAllRoles();

        $status = $request->query('status', 'pending');
        $roleFilter = $request->query('role', 'all');

        $baseQuery = ProfileSubmission::with(['user.roles', 'user.department', 'reviewer'])
            ->whereHas('user');

        if ($roleFilter !== 'all') {
            $baseQuery->where('profile_type', $roleFilter);
        }

        $query = (clone $baseQuery)->latest();

        if ($status === 'pending') {
            $query->whereIn('status', ['submitted', 'under_review']);
        } elseif ($status === 'edit_requests') {
            $query->where('submission_type', 'edit_request');
        } elseif ($status !== 'all' && $status !== 'accounts_overview') {
            $query->where('status', $status);
        }

        $submissions = ($status !== 'accounts_overview') ? $query->paginate(15) : collect();

        // Full directory view for granting edit/approval permissions across ALL roles
        $accountsQuery = User::with(['roles', 'department', 'latestProfileSubmission'])->latest();
        if ($roleFilter !== 'all') {
            $accountsQuery->where('account_type', $roleFilter);
        }
        $accounts = ($status === 'accounts_overview') ? $accountsQuery->paginate(15) : collect();

        $countBase = ProfileSubmission::whereHas('user');
        if ($roleFilter !== 'all') {
            $countBase->where('profile_type', $roleFilter);
        }

        $counts = [
            'pending' => (clone $countBase)->whereIn('status', ['submitted', 'under_review'])->count(),
            'edit_requests' => (clone $countBase)->where('submission_type', 'edit_request')->whereIn('status', ['submitted', 'under_review'])->count(),
            'edit_requests_total' => (clone $countBase)->where('submission_type', 'edit_request')->count(),
            'correction_required' => (clone $countBase)->where('status', 'correction_required')->count(),
            'approved' => (clone $countBase)->where('status', 'approved')->count(),
            'all' => (clone $countBase)->count(),
            'accounts_total' => $roleFilter !== 'all' ? User::where('account_type', $roleFilter)->count() : User::count(),
        ];

        return view('admin.profile-approvals.index', compact(
            'submissions',
            'accounts',
            'status',
            'roleFilter',
            'counts'
        ));
    }

    /**
     * Inspect submitted profile details, edit diff & uploaded documents
     */
    public function show(ProfileSubmission $submission)
    {
        $submission->load([
            'user.roles',
            'user.department',
            'user.studentProfile.program',
            'user.facultyProfile.designation',
            'user.staffProfile',
            'user.guardianProfile',
            'user.alumniProfile',
            'documents',
            'correctionRequests.reviewer',
        ]);

        if ($submission->status === 'submitted') {
            $submission->update(['status' => 'under_review']);
        }

        return view('admin.profile-approvals.show', compact('submission'));
    }

    /**
     * Approve profile or edit request: locks profile, applies edit data & ensures official ID + card
     */
    public function approve(Request $request, ProfileSubmission $submission)
    {
        $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $record = $this->profileService->approveProfile($submission, Auth::user(), $request->input('notes'));
            $label = $submission->submission_type === 'edit_request' ? 'Profile Edit Request approved and applied!' : "Profile approved! Official ID: {$record->official_id}";
            return redirect()->route('admin.profile-approvals.index')
                ->with('success', $label);
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Request correction under the single-cycle policy
     */
    public function requestCorrection(Request $request, ProfileSubmission $submission)
    {
        $request->validate([
            'fields_to_correct' => ['required', 'array', 'min:1'],
            'instruction' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $this->profileService->requestCorrection(
                $submission,
                Auth::user(),
                $request->input('fields_to_correct'),
                $request->input('instruction')
            );

            return redirect()->route('admin.profile-approvals.index')
                ->with('warning', 'Correction request successfully sent to the applicant.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Reject profile or edit request
     */
    public function reject(Request $request, ProfileSubmission $submission)
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->profileService->rejectProfile($submission, Auth::user(), $request->input('reason'));
            return redirect()->route('admin.profile-approvals.index')
                ->with('info', 'Profile submission has been rejected.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Unlock verified profile / Grant Edit Permission (Administrator override with audit reason)
     */
    public function unlock(Request $request, User $user)
    {
        $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        try {
            $this->profileService->unlockProfile($user, Auth::user(), $request->input('reason'));
            return back()->with('success', "Profile edit permission granted! {$user->name}'s profile is now unlocked for updates.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
