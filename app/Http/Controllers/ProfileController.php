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

        // Allow administrators to edit their profile anytime, or unverified/incomplete users
        if ($user->isProfileApproved() && !$user->isAdmin()) {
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

        if ($user->isProfileApproved() && !$user->isAdmin()) {
            return back()->with('error', 'Profile is locked and verified.');
        }

        $rules = [
            'full_legal_name' => ['required', 'string', 'max:150'],
            'date_of_birth' => ['required', 'date'],
            'gender' => ['required', 'string', 'in:male,female,other'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'national_id' => ['nullable', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:30'],
            'emergency_contact' => ['nullable', 'string', 'max:50'],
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
                'guardian_email' => ['nullable', 'email', 'max:100'],
                'student_category' => ['nullable', 'string', 'max:30'],
                'father_name' => ['nullable', 'string', 'max:100'],
                'mother_name' => ['nullable', 'string', 'max:100'],
            ]);
        } elseif ($user->account_type === 'faculty') {
            $rules = array_merge($rules, [
                'department_id' => ['nullable', 'exists:departments,id'],
                'academic_qualification' => ['nullable', 'string', 'max:255'],
                'specialization' => ['nullable', 'string', 'max:255'],
                'experience_years' => ['nullable', 'integer', 'min:0'],
                'room_number' => ['nullable', 'string', 'max:50'],
                'office_hours' => ['nullable', 'string', 'max:100'],
            ]);
        } elseif ($user->account_type === 'staff' || $user->account_type === 'admin') {
            $rules = array_merge($rules, [
                'department_id' => ['nullable', 'exists:departments,id'],
                'duties_description' => ['nullable', 'string'],
            ]);
        } elseif ($user->account_type === 'guardian') {
            $rules = array_merge($rules, [
                'occupation' => ['nullable', 'string', 'max:100'],
                'organization' => ['nullable', 'string', 'max:150'],
                'student_relationship' => ['nullable', 'string', 'max:30'],
            ]);
        } elseif ($user->account_type === 'alumni') {
            $rules = array_merge($rules, [
                'graduation_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
                'degree_obtained' => ['nullable', 'string', 'max:100'],
                'program_id' => ['nullable', 'exists:programs,id'],
                'current_organization' => ['nullable', 'string', 'max:150'],
                'current_designation' => ['nullable', 'string', 'max:100'],
            ]);
        }

        $data = $request->validate($rules);

        // Ensure uploads directory exists
        $uploadDir = public_path('uploads/profile_documents');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Handle document uploads
        $documentFiles = [];
        if ($request->hasFile('photo_document')) {
            $file = $request->file('photo_document');
            $filename = 'photo_' . $user->id . '_' . time() . '.' . ($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($uploadDir, $filename);
            $webPath = 'uploads/profile_documents/' . $filename;

            $data['avatar_url'] = $webPath;

            $documentFiles[] = [
                'type' => 'photo',
                'name' => 'Official Passport Photograph',
                'path' => $webPath,
                'size' => file_exists(public_path($webPath)) ? filesize(public_path($webPath)) : 0,
                'mime' => $file->getClientMimeType() ?: 'image/jpeg',
            ];
        }

        if ($request->hasFile('nid_document')) {
            $file = $request->file('nid_document');
            $filename = 'nid_' . $user->id . '_' . time() . '.' . ($file->getClientOriginalExtension() ?: 'pdf');
            $file->move($uploadDir, $filename);
            $webPath = 'uploads/profile_documents/' . $filename;

            $documentFiles[] = [
                'type' => 'nid_passport',
                'name' => 'National ID / Passport Verification',
                'path' => $webPath,
                'size' => file_exists(public_path($webPath)) ? filesize(public_path($webPath)) : 0,
                'mime' => $file->getClientMimeType() ?: 'application/pdf',
            ];
        }

        if ($request->hasFile('certificate_document')) {
            $file = $request->file('certificate_document');
            $filename = 'cert_' . $user->id . '_' . time() . '.' . ($file->getClientOriginalExtension() ?: 'pdf');
            $file->move($uploadDir, $filename);
            $webPath = 'uploads/profile_documents/' . $filename;

            $documentFiles[] = [
                'type' => 'certificate',
                'name' => 'Academic Certificate & Transcripts',
                'path' => $webPath,
                'size' => file_exists(public_path($webPath)) ? filesize(public_path($webPath)) : 0,
                'mime' => $file->getClientMimeType() ?: 'application/pdf',
            ];
        }

        try {
            if ($user->isAdmin()) {
                // Administrator updating own profile (direct save & ensure approved status)
                $this->profileService->saveProfileModelData($user, $data);

                if (!$user->isProfileApproved()) {
                    $user->update([
                        'profile_completion_status' => 'approved',
                        'verification_status' => 'verified',
                    ]);
                    app(\App\Services\OfficialIdentityService::class)->generateOfficialId($user);
                }

                // Save uploaded documents
                foreach ($documentFiles as $doc) {
                    \App\Models\ProfileDocument::create([
                        'user_id' => $user->id,
                        'profile_submission_id' => null,
                        'document_type' => $doc['type'] ?? 'document',
                        'document_name' => $doc['name'] ?? 'Uploaded Document',
                        'file_path' => $doc['path'],
                        'file_size' => $doc['size'] ?? 0,
                        'mime_type' => $doc['mime'] ?? 'application/pdf',
                        'verification_status' => 'verified',
                        'verified_at' => now(),
                        'verified_by' => $user->id,
                    ]);
                }

                \App\Models\ProfileAuditLog::create([
                    'user_id' => $user->id,
                    'changed_by' => $user->id,
                    'event' => 'updated',
                    'reason' => 'Administrative profile details updated by administrator',
                    'ip_address' => request()->ip(),
                ]);

                // Record admin update in ProfileSubmission history for auditability in Approval Center
                $nextNum = ((int) $user->profileSubmissions()->max('submission_number')) + 1;
                \App\Models\ProfileSubmission::create([
                    'user_id' => $user->id,
                    'profile_type' => $user->account_type,
                    'submission_type' => 'admin_sync',
                    'submission_number' => $nextNum,
                    'status' => 'approved',
                    'submitted_data' => $data,
                    'review_notes' => 'Updated directly with administrative privilege.',
                    'reviewer_id' => $user->id,
                    'reviewed_at' => now(),
                    'correction_count' => 0,
                ]);

                return redirect()->route('profile.index')->with('success', 'Your institutional profile details, NID, and documents have been successfully updated.');
            } else {
                $this->profileService->submitProfile($user, $data, $documentFiles);
                return redirect()->route('profile.index')->with('success', 'Your institutional profile has been successfully submitted for administrative verification.');
            }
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
     * Show profile edit/modification request form for already-approved/locked users (All Roles)
     */
    public function editRequest()
    {
        $user = Auth::user();

        if (!$user->isProfileApproved()) {
            return redirect()->route('profile.edit');
        }

        $faculties = Faculty::where('status', 'active')->get();
        $departments = Department::where('status', 'active')->get();
        $programs = Program::where('status', 'active')->get();
        $semesters = Semester::where('is_current', true)->get();
        $sessions = AcademicSession::where('status', 'active')->get();

        $pendingEdit = $user->profileSubmissions()
            ->where('submission_type', 'edit_request')
            ->whereIn('status', ['submitted', 'under_review'])
            ->first();

        return view('profile.edit-request', compact('user', 'faculties', 'departments', 'programs', 'semesters', 'sessions', 'pendingEdit'));
    }

    /**
     * Submit profile edit request for administrator approval (All Roles)
     */
    public function submitEditRequest(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'edit_reason' => ['required', 'string', 'min:5', 'max:500'],
            'full_legal_name' => ['required', 'string', 'max:150'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'in:male,female,other'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'national_id' => ['nullable', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:30'],
            'emergency_contact' => ['nullable', 'string', 'max:50'],
            'present_address' => ['required', 'string'],
            'permanent_address' => ['nullable', 'string'],
        ];

        if ($user->account_type === 'student') {
            $rules = array_merge($rules, [
                'guardian_name' => ['nullable', 'string', 'max:100'],
                'guardian_phone' => ['nullable', 'string', 'max:30'],
                'guardian_relationship' => ['nullable', 'string', 'max:30'],
                'guardian_email' => ['nullable', 'email', 'max:100'],
                'father_name' => ['nullable', 'string', 'max:100'],
                'mother_name' => ['nullable', 'string', 'max:100'],
            ]);
        } elseif ($user->account_type === 'faculty') {
            $rules = array_merge($rules, [
                'academic_qualification' => ['nullable', 'string', 'max:255'],
                'specialization' => ['nullable', 'string', 'max:255'],
                'room_number' => ['nullable', 'string', 'max:50'],
                'office_hours' => ['nullable', 'string', 'max:100'],
            ]);
        } elseif ($user->account_type === 'staff' || $user->account_type === 'admin') {
            $rules = array_merge($rules, [
                'duties_description' => ['nullable', 'string'],
            ]);
        } elseif ($user->account_type === 'guardian') {
            $rules = array_merge($rules, [
                'occupation' => ['nullable', 'string', 'max:100'],
                'organization' => ['nullable', 'string', 'max:150'],
                'student_relationship' => ['nullable', 'string', 'max:30'],
            ]);
        } elseif ($user->account_type === 'alumni') {
            $rules = array_merge($rules, [
                'graduation_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
                'degree_obtained' => ['nullable', 'string', 'max:100'],
                'current_organization' => ['nullable', 'string', 'max:150'],
                'current_designation' => ['nullable', 'string', 'max:100'],
            ]);
        }

        $validated = $request->validate($rules);
        $editReason = $validated['edit_reason'];
        unset($validated['edit_reason']);

        $uploadDir = public_path('uploads/profile_documents');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $documentFiles = [];
        if ($request->hasFile('photo_document')) {
            $file = $request->file('photo_document');
            $filename = 'photo_' . $user->id . '_' . time() . '.' . ($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($uploadDir, $filename);
            $webPath = 'uploads/profile_documents/' . $filename;
            $validated['avatar_url'] = $webPath;
            $documentFiles[] = [
                'type' => 'photo',
                'name' => 'Updated Official Photo',
                'path' => $webPath,
                'size' => file_exists(public_path($webPath)) ? filesize(public_path($webPath)) : 0,
                'mime' => $file->getClientMimeType() ?: 'image/jpeg',
            ];
        }

        if ($request->hasFile('supporting_document')) {
            $file = $request->file('supporting_document');
            $filename = 'editdoc_' . $user->id . '_' . time() . '.' . ($file->getClientOriginalExtension() ?: 'pdf');
            $file->move($uploadDir, $filename);
            $webPath = 'uploads/profile_documents/' . $filename;
            $documentFiles[] = [
                'type' => 'nid_passport',
                'name' => 'Modification Supporting Document',
                'path' => $webPath,
                'size' => file_exists(public_path($webPath)) ? filesize(public_path($webPath)) : 0,
                'mime' => $file->getClientMimeType() ?: 'application/pdf',
            ];
        }

        try {
            $this->profileService->submitEditRequest($user, $validated, $editReason, $documentFiles);
            return redirect()->route('profile.index')->with('success', 'Your profile modification request has been submitted for administrator approval.');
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

