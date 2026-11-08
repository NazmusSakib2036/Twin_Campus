<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Semester;
use App\Models\User;
use App\Services\ProfileApprovalService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    protected ProfileApprovalService $profileService;

    public function __construct(ProfileApprovalService $profileService)
    {
        $this->profileService = $profileService;
    }

    /**
     * Display personal official profile overview
     */
    public function index()
    {
        $user = Auth::user();

        // Automatically issue Official ID and Digital ID Card if profile is already approved
        if ($user->isProfileApproved() && (!$user->official_id || !$user->digitalIdCard()->exists())) {
            app(\App\Services\OfficialIdentityService::class)->generateOfficialId($user);
            $user->refresh();
        }

        $user->load([
            'studentProfile',
            'facultyProfile',
            'staffProfile',
            'guardianProfile',
            'officialIdentityRecord',
            'digitalIdCard',
            'faceAuthConsent',
            'faceTemplate',
            'profileSubmissions.correctionRequests',
            'profileDocuments',
            'profileAuditLogs.actor',
        ]);

        $latestSubmission = $user->profileSubmissions->first();

        return view('profile.index', compact('user', 'latestSubmission'));
    }

    /**
     * Edit/Complete profile form (only if not approved or locked)
     */
    public function edit()
    {
        $user = Auth::user();

        if ($user->isProfileApproved()) {
            return redirect()->route('profile.index')->with('warning', 'Your profile is officially verified and locked. To request updates, contact University Administration.');
        }

        $faculties = Faculty::where('status', 'active')->get();
        $departments = Department::where('status', 'active')->get();
        $programs = Program::where('status', 'active')->get();
        $semesters = Semester::where('is_current', true)->get();
        $sessions = AcademicSession::where('status', 'active')->get();

        return view('profile.edit', compact('user', 'faculties', 'departments', 'programs', 'semesters', 'sessions'));
    }

    /**
     * Submit profile for verification (One-Time Strict Policy)
     */
    public function submit(Request $request)
    {
        $user = Auth::user();

        if ($user->isProfileApproved()) {
            return back()->with('error', 'Profile is locked and verified.');
        }

        $rules = [
            'full_legal_name' => ['required', 'string', 'max:150'],
            'date_of_birth' => ['required', 'date'],
            'gender' => ['required', 'string', 'in:male,female,other'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'phone' => ['required', 'string', 'max:30'],
            'present_address' => ['required', 'string'],
            'permanent_address' => ['nullable', 'string'],
        ];

        if ($user->account_type === 'student') {
            $rules = array_merge($rules, [
                'department_id' => ['required', 'exists:departments,id'],
                'program_id' => ['required', 'exists:programs,id'],
                'guardian_name' => ['required', 'string', 'max:100'],
                'guardian_phone' => ['required', 'string', 'max:30'],
                'guardian_relationship' => ['required', 'string', 'max:30'],
            ]);
        }

        $data = $request->validate($rules);

        // Handle document uploads
        $documentFiles = [];
        if ($request->hasFile('photo_document')) {
            $file = $request->file('photo_document');
            $path = $file->store('profile_documents', 'public');
            $documentFiles[] = [
                'type' => 'photo',
                'name' => 'Official Passport Photograph',
                'path' => $path,
                'size' => $file->getSize(),
                'mime' => $file->getMimeType(),
            ];
        }

        if ($request->hasFile('nid_document')) {
            $file = $request->file('nid_document');
            $path = $file->store('profile_documents', 'public');
            $documentFiles[] = [
                'type' => 'nid_passport',
                'name' => 'National ID / Passport Verification',
                'path' => $path,
                'size' => $file->getSize(),
                'mime' => $file->getMimeType(),
            ];
        }

        if ($request->hasFile('certificate_document')) {
            $file = $request->file('certificate_document');
            $path = $file->store('profile_documents', 'public');
            $documentFiles[] = [
                'type' => 'certificate',
                'name' => 'Academic Certificate & Transcripts',
                'path' => $path,
                'size' => $file->getSize(),
                'mime' => $file->getMimeType(),
            ];
        }

        try {
            $this->profileService->submitProfile($user, $data, $documentFiles);
            return redirect()->route('profile.index')->with('success', 'Your institutional profile has been successfully submitted for administrative verification.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Show correction form if correction was requested by administrator
     */
    public function correctionForm()
    {
        $user = Auth::user();
        $latestSubmission = $user->profileSubmissions()->first();

        if (!$latestSubmission || $latestSubmission->status !== 'correction_required') {
            return redirect()->route('profile.index');
        }

        $latestCorrection = $latestSubmission->correctionRequests()->latest()->first();

        return view('profile.correction', compact('user', 'latestSubmission', 'latestCorrection'));
    }

    /**
     * Submit corrections under the single permitted correction cycle policy
     */
    public function resubmitCorrection(Request $request)
    {
        $user = Auth::user();
        $latestSubmission = $user->profileSubmissions()->first();

        if (!$latestSubmission || $latestSubmission->status !== 'correction_required') {
            return redirect()->route('profile.index')->with('error', 'No active correction request found.');
        }

        $data = $request->except(['_token', 'photo_document', 'nid_document']);

        try {
            $this->profileService->submitProfile($user, $data);
            return redirect()->route('profile.index')->with('success', 'Corrected profile data resubmitted for secondary review.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Update user theme preference in DB via AJAX or form
     */
    public function updateTheme(Request $request)
    {
        $request->validate([
            'theme_preference' => ['required', 'string', 'in:system,light,dark'],
        ]);

        Auth::user()->update([
            'theme_preference' => $request->input('theme_preference'),
        ]);

        return response()->json(['success' => true]);
    }
}

