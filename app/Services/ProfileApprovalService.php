<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\OfficialIdentityRecord;
use App\Models\ProfileAuditLog;
use App\Models\ProfileCorrectionRequest;
use App\Models\ProfileDocument;
use App\Models\ProfileSubmission;
use App\Models\SystemSetting;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

class ProfileApprovalService
{
    protected OfficialIdentityService $identityService;

    public function __construct(OfficialIdentityService $identityService)
    {
        $this->identityService = $identityService;
    }

    /**
     * Submit profile for verification (Strict One-Time Policy)
     */
    public function submitProfile(User $user, array $profileData, array $documentFiles = []): ProfileSubmission
    {
        return DB::transaction(function () use ($user, $profileData, $documentFiles) {
            // Check if profile is already approved or locked
            if ($user->profile_completion_status === 'approved' || $user->profile_completion_status === 'locked') {
                throw new Exception('Profile is permanently locked and verified. Changes require administrative unlock.');
            }

            // Check if user already has an active pending submission
            $latestSubmission = $user->profileSubmissions()->first();
            if ($latestSubmission && in_array($latestSubmission->status, ['submitted', 'under_review'])) {
                throw new Exception('You already have a profile submission under review.');
            }

            // Check correction policy limit
            $maxCorrections = (int) SystemSetting::get('profile_correction_limit', 1);
            $currentCorrectionCount = $latestSubmission ? $latestSubmission->correction_count : 0;

            if ($latestSubmission && $latestSubmission->status === 'correction_required') {
                if ($currentCorrectionCount >= $maxCorrections) {
                    throw new Exception("Maximum permitted correction limit ({$maxCorrections}) reached. Contact university administration.");
                }
                $newCorrectionCount = $currentCorrectionCount + 1;
                $submissionNumber = $latestSubmission->submission_number + 1;
            } else {
                $newCorrectionCount = 0;
                $submissionNumber = 1;
            }

            // Update/Create underlying profile record
            $this->saveProfileModelData($user, $profileData);

            // Create submission record
            $submission = ProfileSubmission::create([
                'user_id' => $user->id,
                'profile_type' => $user->account_type,
                'submission_type' => 'initial',
                'submission_number' => $submissionNumber,
                'status' => 'submitted',
                'submitted_data' => $profileData,
                'correction_count' => $newCorrectionCount,
            ]);

            // Save documents
            foreach ($documentFiles as $doc) {
                ProfileDocument::create([
                    'user_id' => $user->id,
                    'profile_submission_id' => $submission->id,
                    'document_type' => $doc['type'] ?? 'document',
                    'document_name' => $doc['name'] ?? 'Uploaded Document',
                    'file_path' => $doc['path'],
                    'file_size' => $doc['size'] ?? 0,
                    'mime_type' => $doc['mime'] ?? 'application/pdf',
                    'verification_status' => 'pending',
                ]);
            }

            // Update user status
            $user->update([
                'profile_completion_status' => 'submitted',
                'verification_status' => 'pending',
            ]);

            // Immutable Audit Log
            ProfileAuditLog::create([
                'user_id' => $user->id,
                'changed_by' => $user->id,
                'event' => $submissionNumber === 1 ? 'submitted' : 'resubmitted',
                'new_values' => ['submission_number' => $submissionNumber, 'correction_count' => $newCorrectionCount],
                'reason' => 'Profile submitted by user for university verification',
                'ip_address' => request()->ip(),
            ]);

            // Notification
            Notification::create([
                'user_id' => $user->id,
                'title' => 'Profile Submitted for Verification',
                'message' => 'Your official university profile has been submitted and is currently queued for administrator review.',
                'link' => '/profile',
                'type' => 'info',
            ]);

            return $submission;
        });
    }

    /**
     * Request a correction from the user (enforces maximum correction cycle)
     */
    public function requestCorrection(ProfileSubmission $submission, User $reviewer, array $fieldsToCorrect, string $instructions): ProfileCorrectionRequest
    {
        return DB::transaction(function () use ($submission, $reviewer, $fieldsToCorrect, $instructions) {
            $user = $submission->user;

            $maxCorrections = (int) SystemSetting::get('profile_correction_limit', 1);
            if ($submission->correction_count >= $maxCorrections) {
                throw new Exception("User has already utilized all ({$maxCorrections}) permitted correction cycles.");
            }

            $submission->update([
                'status' => 'correction_required',
                'review_notes' => $instructions,
                'reviewer_id' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            $user->update([
                'profile_completion_status' => 'correction_required',
            ]);

            $correctionRequest = ProfileCorrectionRequest::create([
                'profile_submission_id' => $submission->id,
                'user_id' => $user->id,
                'reviewer_id' => $reviewer->id,
                'fields_to_correct' => $fieldsToCorrect,
                'correction_instruction' => $instructions,
            ]);

            // Audit Log
            ProfileAuditLog::create([
                'user_id' => $user->id,
                'changed_by' => $reviewer->id,
                'event' => 'correction_requested',
                'old_values' => ['status' => 'under_review'],
                'new_values' => ['status' => 'correction_required', 'flagged_fields' => $fieldsToCorrect],
                'reason' => $instructions,
                'ip_address' => request()->ip(),
            ]);

            Notification::create([
                'user_id' => $user->id,
                'title' => 'Profile Correction Required',
                'message' => "The administrator has requested corrections on your profile submission: {$instructions}",
                'link' => '/profile/correction',
                'type' => 'warning',
            ]);

            return $correctionRequest;
        });
    }

    /**
     * Submit an Edit / Modification Request for an already-approved & locked profile (All Roles).
     * Live verified profile remains untouched until Administrator approves the change!
     */
    public function submitEditRequest(User $user, array $proposedData, string $editReason, array $documentFiles = []): ProfileSubmission
    {
        return DB::transaction(function () use ($user, $proposedData, $editReason, $documentFiles) {
            // Ensure no active pending edit submission already exists
            $pending = $user->profileSubmissions()
                ->whereIn('status', ['submitted', 'under_review'])
                ->first();

            if ($pending) {
                throw new Exception('You already have a pending profile review or edit request awaiting administrator action.');
            }

            $activeProfile = $user->active_profile;
            $changedFields = [];
            foreach ($proposedData as $key => $newVal) {
                $oldVal = $activeProfile ? ($activeProfile->{$key} ?? null) : null;
                if ($oldVal instanceof \Carbon\CarbonInterface) {
                    $oldVal = $oldVal->format('Y-m-d');
                }
                if ((string) $oldVal !== (string) $newVal && $newVal !== null) {
                    $changedFields[$key] = [
                        'old' => $oldVal ?? 'Not set',
                        'new' => $newVal,
                    ];
                }
            }

            $nextNumber = ((int) $user->profileSubmissions()->max('submission_number')) + 1;

            $submission = ProfileSubmission::create([
                'user_id' => $user->id,
                'profile_type' => $user->account_type,
                'submission_type' => 'edit_request',
                'submission_number' => $nextNumber,
                'status' => 'submitted',
                'submitted_data' => $proposedData,
                'edit_reason' => $editReason,
                'changed_fields' => $changedFields,
                'correction_count' => 0,
            ]);

            foreach ($documentFiles as $doc) {
                ProfileDocument::create([
                    'user_id' => $user->id,
                    'profile_submission_id' => $submission->id,
                    'document_type' => $doc['type'] ?? 'document',
                    'document_name' => $doc['name'] ?? 'Supporting Document',
                    'file_path' => $doc['path'],
                    'file_size' => $doc['size'] ?? 0,
                    'mime_type' => $doc['mime'] ?? 'application/pdf',
                    'verification_status' => 'pending',
                ]);
            }

            ProfileAuditLog::create([
                'user_id' => $user->id,
                'changed_by' => $user->id,
                'event' => 'edit_requested',
                'old_values' => array_map(fn ($c) => $c['old'], $changedFields),
                'new_values' => array_map(fn ($c) => $c['new'], $changedFields),
                'reason' => $editReason,
                'ip_address' => request()->ip(),
            ]);

            Notification::create([
                'user_id' => $user->id,
                'title' => 'Profile Edit Request Submitted',
                'message' => 'Your profile update request has been queued for administrator approval.',
                'link' => '/profile',
                'type' => 'info',
            ]);

            return $submission;
        });
    }

    /**
     * Approve a profile (or profile edit request): applies proposed data if edit request,
     * locks profile, updates status to approved, and ensures official identity & digital card exist.
     */
    public function approveProfile(ProfileSubmission $submission, User $reviewer, ?string $notes = null): OfficialIdentityRecord
    {
        return DB::transaction(function () use ($submission, $reviewer, $notes) {
            $user = $submission->user;
            $isEditRequest = $submission->submission_type === 'edit_request';

            if ($isEditRequest && is_array($submission->submitted_data)) {
                $this->saveProfileModelData($user, $submission->submitted_data);
                $user->refresh();
            }

            $submission->update([
                'status' => 'approved',
                'review_notes' => $notes ?? ($isEditRequest ? 'Profile edit request approved by university administration.' : 'Profile approved by university administration.'),
                'reviewer_id' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            // Permanently lock active profile
            $activeProfile = $user->active_profile;
            if ($activeProfile && in_array('is_locked', $activeProfile->getFillable())) {
                $activeProfile->update(['is_locked' => true]);
            }

            // Update user status
            $user->update([
                'profile_completion_status' => 'approved',
                'verification_status' => 'verified',
            ]);

            // Approve documents
            $submission->documents()->update([
                'verification_status' => 'verified',
                'verified_by' => $reviewer->id,
                'verified_at' => now(),
            ]);

            // Generate Official Identity & Digital Card if missing (or return existing)
            $identityRecord = $user->officialIdentityRecord;
            if (!$identityRecord || !$user->digitalIdCard()->exists()) {
                $identityRecord = $this->identityService->generateOfficialId($user, $reviewer);
            }

            // Audit Log
            ProfileAuditLog::create([
                'user_id' => $user->id,
                'changed_by' => $reviewer->id,
                'event' => $isEditRequest ? 'edit_approved' : 'approved',
                'old_values' => ['status' => 'submitted'],
                'new_values' => ['status' => 'approved', 'official_id' => $identityRecord->official_id],
                'reason' => $notes ?? ($isEditRequest ? 'Profile edit approved & synced' : 'Official verification and identity issuance completed'),
                'ip_address' => request()->ip(),
            ]);

            Notification::create([
                'user_id' => $user->id,
                'title' => $isEditRequest ? 'Profile Update Approved!' : 'Profile Approved & Official ID Issued!',
                'message' => $isEditRequest
                    ? 'Your requested profile changes have been reviewed, approved, and applied to your official university record.'
                    : "Congratulations! Your profile has been officially approved. Your Official ID is {$identityRecord->official_id}. Your Digital ID Card is now active.",
                'link' => '/digital-id',
                'type' => 'success',
            ]);

            return $identityRecord;
        });
    }

    /**
     * Reject a profile submission
     */
    public function rejectProfile(ProfileSubmission $submission, User $reviewer, string $reason): void
    {
        DB::transaction(function () use ($submission, $reviewer, $reason) {
            $user = $submission->user;

            $submission->update([
                'status' => 'rejected',
                'review_notes' => $reason,
                'reviewer_id' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            $user->update([
                'profile_completion_status' => 'uninitiated',
                'verification_status' => 'rejected',
            ]);

            ProfileAuditLog::create([
                'user_id' => $user->id,
                'changed_by' => $reviewer->id,
                'event' => 'rejected',
                'old_values' => ['status' => 'submitted'],
                'new_values' => ['status' => 'rejected'],
                'reason' => $reason,
                'ip_address' => request()->ip(),
            ]);

            Notification::create([
                'user_id' => $user->id,
                'title' => 'Profile Verification Rejected',
                'message' => "Your profile verification was rejected: {$reason}. Please contact university administration.",
                'link' => '/profile',
                'type' => 'danger',
            ]);
        });
    }

    /**
     * Unlock profile by authorized administrator
     */
    public function unlockProfile(User $user, User $admin, string $reason): void
    {
        DB::transaction(function () use ($user, $admin, $reason) {
            $activeProfile = $user->active_profile;
            if ($activeProfile) {
                $activeProfile->update(['is_locked' => false]);
            }

            $user->update([
                'profile_completion_status' => 'draft',
            ]);

            ProfileAuditLog::create([
                'user_id' => $user->id,
                'changed_by' => $admin->id,
                'event' => 'unlocked',
                'reason' => $reason,
                'ip_address' => request()->ip(),
            ]);

            Notification::create([
                'user_id' => $user->id,
                'title' => 'Profile Unlocked for Modification',
                'message' => "An administrator has granted permission to modify your profile. Reason: {$reason}",
                'link' => '/profile',
                'type' => 'warning',
            ]);
        });
    }

    public function saveProfileModelData(User $user, array $data): void
    {
        // Keep user name and phone synchronized with official legal name
        if (!empty($data['full_legal_name'])) {
            $user->name = $data['full_legal_name'];
        }
        if (!empty($data['phone'])) {
            $user->phone = $data['phone'];
        }
        $user->save();

        match ($user->account_type) {
            'student' => $user->studentProfile()->updateOrCreate(
                ['user_id' => $user->id],
                array_merge($data, ['full_legal_name' => $data['full_legal_name'] ?? $user->name])
            ),
            'faculty' => $user->facultyProfile()->updateOrCreate(
                ['user_id' => $user->id],
                array_merge($data, ['full_legal_name' => $data['full_legal_name'] ?? $user->name])
            ),
            'staff', 'admin' => $user->staffProfile()->updateOrCreate(
                ['user_id' => $user->id],
                array_merge($data, [
                    'full_legal_name' => $data['full_legal_name'] ?? $user->name,
                    'department_id' => $data['department_id'] ?? $user->department_id,
                ])
            ),
            'guardian' => $user->guardianProfile()->updateOrCreate(
                ['user_id' => $user->id],
                array_merge($data, [
                    'full_legal_name' => $data['full_legal_name'] ?? $user->name,
                    'address' => $data['present_address'] ?? ($data['address'] ?? null),
                ])
            ),
            'alumni' => $user->alumniProfile()->updateOrCreate(
                ['user_id' => $user->id],
                array_merge($data, [
                    'contact_email' => $data['contact_email'] ?? $user->email,
                ])
            ),
            default => $user->staffProfile()->updateOrCreate(
                ['user_id' => $user->id],
                array_merge($data, ['full_legal_name' => $data['full_legal_name'] ?? $user->name])
            ),
        };
    }

    /**
     * Backfill missing submission records for verified accounts across all roles
     * so all accounts (Admin, Faculty, Staff, Student, Guardian, Alumni) appear in Approval Center.
     */
    public function syncMissingSubmissionsForAllRoles(): void
    {
        $approvedUsersWithoutSubs = User::whereIn('profile_completion_status', ['approved', 'locked'])
            ->whereDoesntHave('profileSubmissions')
            ->get();

        foreach ($approvedUsersWithoutSubs as $user) {
            $profile = $user->active_profile;
            ProfileSubmission::create([
                'user_id' => $user->id,
                'profile_type' => $user->account_type,
                'submission_type' => 'initial',
                'submission_number' => 1,
                'status' => 'approved',
                'submitted_data' => $profile ? $profile->toArray() : ['full_legal_name' => $user->name],
                'review_notes' => 'Institutional profile verified on onboarding.',
                'reviewed_at' => $user->updated_at ?? now(),
                'correction_count' => 0,
            ]);
        }
    }
}

