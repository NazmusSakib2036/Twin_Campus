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
     * List profile submissions for administrative verification
     */
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');

        $query = ProfileSubmission::with(['user', 'user.department', 'reviewer'])
            ->latest();

        if ($status === 'pending') {
            $query->whereIn('status', ['submitted', 'under_review']);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        $submissions = $query->paginate(15);

        $counts = [
            'pending' => ProfileSubmission::whereIn('status', ['submitted', 'under_review'])->count(),
            'correction_required' => ProfileSubmission::where('status', 'correction_required')->count(),
            'approved' => ProfileSubmission::where('status', 'approved')->count(),
            'all' => ProfileSubmission::count(),
        ];

        return view('admin.profile-approvals.index', compact('submissions', 'status', 'counts'));
    }

    /**
     * Inspect submitted profile details & uploaded documents
     */
    public function show(ProfileSubmission $submission)
    {
        $submission->load(['user', 'user.studentProfile', 'user.facultyProfile', 'user.staffProfile', 'documents', 'correctionRequests.reviewer']);

        if ($submission->status === 'submitted') {
            $submission->update(['status' => 'under_review']);
        }

        return view('admin.profile-approvals.show', compact('submission'));
    }

    /**
     * Approve profile: permanently locks profile & automatically generates official ID and digital card!
     */
    public function approve(Request $request, ProfileSubmission $submission)
    {
        $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $record = $this->profileService->approveProfile($submission, Auth::user(), $request->input('notes'));
            return redirect()->route('admin.profile-approvals.index')
                ->with('success', "Profile successfully approved! Generated Official ID: {$record->official_id} and activated Digital ID Card.");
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
     * Reject profile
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
     * Unlock verified profile (Administrator override with immutable audit reason)
     */
    public function unlock(Request $request, User $user)
    {
        $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        try {
            $this->profileService->unlockProfile($user, Auth::user(), $request->input('reason'));
            return back()->with('success', "User profile for {$user->name} unlocked for authorized modification.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

