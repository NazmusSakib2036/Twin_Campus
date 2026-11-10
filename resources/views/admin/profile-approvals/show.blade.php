@extends('layouts.app')

@section('title', 'Review Profile Submission - ' . $submission->user->name)

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;" x-data="{ correctionModal: false, rejectModal: false, unlockModal: false }">
    <!-- Header with Back Button and Status -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <a href="{{ route('admin.profile-approvals.index') }}" class="tc-btn tc-btn-outline tc-btn-sm">
                <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Queue
            </a>
            <h1 style="font-size: 1.35rem; font-weight: 800; color: var(--text-main);">
                Reviewing {{ $submission->submission_type === 'edit_request' ? 'Edit Request' : 'Submission' }} #{{ $submission->submission_number }}: {{ $submission->user->name }}
            </h1>
            <span class="tc-badge tc-badge-neutral">{{ $submission->user->role_name }}</span>
            <a href="{{ route('admin.users.show', $submission->user) }}" class="tc-btn tc-btn-outline tc-btn-sm" style="font-size: 0.72rem;">
                <i data-lucide="user" style="width: 13px; height: 13px;"></i> 360° Account View
            </a>
        </div>

        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            @if($submission->status !== 'approved')
                <!-- Approve Button -->
                <form action="{{ route('admin.profile-approvals.approve', $submission) }}" method="POST" onsubmit="return confirm('Approve this {{ $submission->submission_type === 'edit_request' ? 'profile modification request' : 'profile submission and issue Official ID' }}?');">
                    @csrf
                    <button type="submit" class="tc-btn tc-btn-success">
                        <i data-lucide="check-circle-2" style="width: 16px; height: 16px;"></i>
                        {{ $submission->submission_type === 'edit_request' ? 'Approve Edit & Apply Changes' : 'Approve & Issue Official ID' }}
                    </button>
                </form>

                <!-- Request Correction Button -->
                <button type="button" @click="correctionModal = true" class="tc-btn tc-btn-danger">
                    <i data-lucide="alert-triangle" style="width: 16px; height: 16px;"></i> Request Correction
                </button>

                <!-- Reject Button -->
                <button type="button" @click="rejectModal = true" class="tc-btn tc-btn-outline">
                    <i data-lucide="x" style="width: 16px; height: 16px;"></i> Reject
                </button>
            @else
                <span class="tc-badge tc-badge-success" style="padding: 0.5rem 1rem; font-size: 0.85rem;">
                    <i data-lucide="lock" style="width: 16px; height: 16px;"></i> Officially Approved & Locked
                </span>
                <button type="button" @click="unlockModal = true" class="tc-btn tc-btn-outline tc-btn-sm">
                    <i data-lucide="unlock" style="width: 16px; height: 16px;"></i> Grant Edit Unlock
                </button>
            @endif
        </div>
    </div>

    @if($submission->submission_type === 'edit_request')
        <div class="tc-card" style="border-left: 4px solid var(--accent-warning);">
            <div class="tc-card-header">
                <h2 class="tc-card-title" style="color: var(--accent-warning);">
                    <i data-lucide="edit-3" style="width: 18px; height: 18px;"></i>
                    Profile Modification Approval Request (Before vs Proposed Changes)
                </h2>
                <span class="tc-badge tc-badge-warning">Edit Request</span>
            </div>
            <div class="tc-card-body">
                @if($submission->edit_reason)
                    <div style="background: var(--bg-card-hover); padding: 0.85rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.85rem;">
                        <strong>User Stated Reason:</strong> {{ $submission->edit_reason }}
                    </div>
                @endif

                @if(!empty($submission->changed_fields))
                    <div class="tc-table-responsive">
                        <table class="tc-table">
                            <thead>
                                <tr>
                                    <th>Field</th>
                                    <th>Current Verified Value</th>
                                    <th>Proposed New Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($submission->changed_fields as $field => $diff)
                                    <tr>
                                        <td style="font-weight: 700;">{{ ucwords(str_replace('_', ' ', $field)) }}</td>
                                        <td style="color: var(--text-muted);">{{ is_array($diff['old'] ?? '') ? json_encode($diff['old']) : ($diff['old'] ?? 'N/A') }}</td>
                                        <td style="font-weight: 700; color: var(--primary);">{{ is_array($diff['new'] ?? '') ? json_encode($diff['new']) : ($diff['new'] ?? 'N/A') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p style="font-size: 0.85rem; color: var(--text-muted);">Document update or supporting identity attachment submitted.</p>
                @endif
            </div>
        </div>
    @endif

    <!-- Reviewer Grid (Submitted Information & Uploaded Documents) -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;" @media(max-width:1024px){grid-template-columns:1fr;}>
        <!-- Left: Submitted Information -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title">
                        <i data-lucide="user-check" style="width: 20px; height: 20px; color: var(--primary);"></i>
                        Submitted Applicant Information
                    </h2>
                    <span class="tc-badge tc-badge-neutral">Type: {{ ucfirst($submission->profile_type) }}</span>
                </div>
                <div class="tc-card-body">
                    @php $profile = $submission->user->active_profile; @endphp
                    <div class="tc-grid tc-grid-2" style="row-gap: 1.25rem;">
                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">LEGAL FULL NAME</div>
                            <div style="font-weight: 700; font-size: 1rem;">{{ $profile?->full_legal_name ?? $submission->user->name }}</div>
                        </div>

                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">EMAIL ADDRESS</div>
                            <div style="font-weight: 700; font-size: 1rem;">{{ $submission->user->email }}</div>
                        </div>

                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">DATE OF BIRTH</div>
                            <div style="font-weight: 700;">{{ $profile?->date_of_birth?->format('F d, Y') ?? 'N/A' }}</div>
                        </div>

                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">NATIONAL ID / PASSPORT</div>
                            <div style="font-weight: 700; font-family: monospace; color: var(--primary);">{{ $profile?->national_id ?? 'N/A' }}</div>
                        </div>

                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">GENDER & BLOOD GROUP</div>
                            <div style="font-weight: 700;">{{ ucfirst($profile?->gender ?? 'N/A') }} ({{ $profile?->blood_group ?? 'N/A' }})</div>
                        </div>

                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">EMERGENCY CONTACT</div>
                            <div style="font-weight: 700;">{{ $profile?->emergency_contact ?? 'N/A' }}</div>
                        </div>

                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">CONTACT PHONE</div>
                            <div style="font-weight: 700;">{{ $profile?->phone ?? $submission->user->phone ?? 'N/A' }}</div>
                        </div>

                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">DEPARTMENT</div>
                            <div style="font-weight: 700;">{{ $submission->user->department?->name ?? 'General' }}</div>
                        </div>

                        @if($submission->profile_type === 'student')
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">PROGRAM ENROLLED</div>
                                <div style="font-weight: 700;">{{ $profile?->program->name ?? 'Undergraduate Degree' }}</div>
                            </div>

                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">LEGAL GUARDIAN</div>
                                <div style="font-weight: 700;">{{ $profile?->guardian_name ?? 'N/A' }} ({{ $profile?->guardian_phone ?? 'N/A' }}) - {{ $profile?->guardian_relationship ?? 'Guardian' }}</div>
                            </div>

                            @if($profile?->father_name || $profile?->mother_name)
                                <div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">PARENTS</div>
                                    <div style="font-weight: 700;">Father: {{ $profile?->father_name ?? 'N/A' }} &bull; Mother: {{ $profile?->mother_name ?? 'N/A' }}</div>
                                </div>
                            @endif
                        @endif

                        <div style="grid-column: 1 / -1;">
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">PRESENT RESIDENTIAL ADDRESS</div>
                            <div style="font-weight: 600;">{{ $profile?->present_address ?? 'N/A' }}</div>
                        </div>

                        @if($profile?->permanent_address)
                            <div style="grid-column: 1 / -1;">
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">PERMANENT ADDRESS</div>
                                <div style="font-weight: 600;">{{ $profile->permanent_address }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Correction & Review Notes History -->
            @if($submission->correctionRequests->isNotEmpty())
                <div class="tc-card">
                    <div class="tc-card-header">
                        <h2 class="tc-card-title">
                            <i data-lucide="history" style="width: 20px; height: 20px; color: var(--accent-danger);"></i>
                            Prior Correction Cycles on this Profile
                        </h2>
                    </div>
                    <div class="tc-card-body">
                        @foreach($submission->correctionRequests as $cr)
                            <div style="background: var(--bg-card-hover); padding: 1rem; border-radius: 8px; margin-bottom: 0.75rem;">
                                <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 0.4rem;">
                                    <span style="font-weight: 700;">Requested by {{ $cr->reviewer->name }}</span>
                                    <span style="color: var(--text-subtle);">{{ $cr->created_at->format('M d, Y g:i A') }}</span>
                                </div>
                                <div style="font-size: 0.85rem; color: var(--text-main);">
                                    "{{ $cr->correction_instruction }}"
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Right: Uploaded Verification Documents -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title">
                        <i data-lucide="paperclip" style="width: 20px; height: 20px; color: var(--primary);"></i>
                        Verification Documents ({{ $submission->documents->count() }})
                    </h2>
                </div>
                <div class="tc-card-body">
                    @forelse($submission->documents as $doc)
                        <div style="border: 1px solid var(--border-subtle); border-radius: 10px; padding: 1rem; margin-bottom: 1rem;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                                <div>
                                    <div style="font-weight: 700; font-size: 0.9rem;">{{ $doc->document_name }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;">{{ $doc->document_type }}</div>
                                </div>
                                <span class="tc-badge tc-badge-{{ $doc->verification_status === 'verified' ? 'success' : 'warning' }}">
                                    {{ ucfirst($doc->verification_status) }}
                                </span>
                            </div>
                            <div style="margin-top: 0.75rem;">
                                <a href="{{ asset($doc->file_path) }}" target="_blank" class="tc-btn tc-btn-outline tc-btn-sm" style="width: 100%; justify-content: center;">
                                    <i data-lucide="external-link" style="width: 14px; height: 14px;"></i> Inspect Uploaded Document
                                </a>
                            </div>
                        </div>
                    @empty
                        <div style="text-align: center; color: var(--text-muted); padding: 1.5rem 0; font-size: 0.85rem;">
                            No document uploads attached to this submission.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Request Correction Modal (Under Single-Cycle Policy) -->
    <div x-show="correctionModal" class="tc-modal-backdrop" style="display: none;">
        <div class="tc-modal" @click.outside="correctionModal = false">
            <div class="tc-modal-header">
                <h3 style="font-weight: 700; font-size: 1.1rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i data-lucide="alert-triangle" style="width: 20px; height: 20px; color: var(--accent-danger);"></i>
                    Request Profile Correction (Single-Cycle Policy)
                </h3>
                <button type="button" @click="correctionModal = false" style="background: none; border: none; cursor: pointer; color: var(--text-muted);">
                    <i data-lucide="x" style="width: 20px; height: 20px;"></i>
                </button>
            </div>
            <form action="{{ route('admin.profile-approvals.correction', $submission) }}" method="POST">
                @csrf
                <div class="tc-modal-body">
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                        Under the institutional policy, the applicant is granted one correction cycle to update their records. Select the specific fields requiring remedy:
                    </p>

                    <div class="tc-form-group">
                        <label class="tc-label">Select Fields Requiring Correction <span class="required">*</span></label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; font-size: 0.85rem;">
                            <label style="display: flex; align-items: center; gap: 0.5rem;">
                                <input type="checkbox" name="fields_to_correct[]" value="full_legal_name"> Full Legal Name
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.5rem;">
                                <input type="checkbox" name="fields_to_correct[]" value="date_of_birth"> Date of Birth
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.5rem;">
                                <input type="checkbox" name="fields_to_correct[]" value="guardian_name"> Guardian Name
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.5rem;">
                                <input type="checkbox" name="fields_to_correct[]" value="guardian_phone"> Guardian Phone
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.5rem;">
                                <input type="checkbox" name="fields_to_correct[]" value="present_address"> Present Address
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.5rem;">
                                <input type="checkbox" name="fields_to_correct[]" value="nid_passport_document"> NID / Document Scan
                            </label>
                        </div>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Specific Instructions for the Applicant <span class="required">*</span></label>
                        <textarea name="instruction" required class="tc-textarea" placeholder="Explain clearly what document or information needs to be corrected..."></textarea>
                    </div>
                </div>
                <div class="tc-modal-footer">
                    <button type="button" @click="correctionModal = false" class="tc-btn tc-btn-outline">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-danger">Dispatch Correction Notice</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject Modal -->
    <div x-show="rejectModal" class="tc-modal-backdrop" style="display: none;">
        <div class="tc-modal" @click.outside="rejectModal = false">
            <div class="tc-modal-header">
                <h3 style="font-weight: 700; font-size: 1.1rem;">Reject Profile Submission</h3>
                <button type="button" @click="rejectModal = false" style="background: none; border: none; cursor: pointer;">
                    <i data-lucide="x" style="width: 20px; height: 20px;"></i>
                </button>
            </div>
            <form action="{{ route('admin.profile-approvals.reject', $submission) }}" method="POST">
                @csrf
                <div class="tc-modal-body">
                    <div class="tc-form-group">
                        <label class="tc-label">Official Rejection Reason <span class="required">*</span></label>
                        <textarea name="reason" required class="tc-textarea" placeholder="Explain the institutional reason for rejection..."></textarea>
                    </div>
                </div>
                <div class="tc-modal-footer">
                    <button type="button" @click="rejectModal = false" class="tc-btn tc-btn-outline">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-danger">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Administrative Unlock Modal -->
    <div x-show="unlockModal" class="tc-modal-backdrop" style="display: none;">
        <div class="tc-modal" @click.outside="unlockModal = false">
            <div class="tc-modal-header">
                <h3 style="font-weight: 700; font-size: 1.1rem;">Administrative Profile Unlock</h3>
                <button type="button" @click="unlockModal = false" style="background: none; border: none; cursor: pointer;">
                    <i data-lucide="x" style="width: 20px; height: 20px;"></i>
                </button>
            </div>
            <form action="{{ route('admin.users.unlock-profile', $submission->user) }}" method="POST">
                @csrf
                <div class="tc-modal-body">
                    <div class="tc-alert tc-alert-warning">
                        Unlocking a verified profile will permit the user to modify locked identity attributes. This action is permanently audited.
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Formal Administrative Reason for Unlock <span class="required">*</span></label>
                        <textarea name="reason" required class="tc-textarea" placeholder="e.g. Approved court name affidavit, department transfer, registrar order..."></textarea>
                    </div>
                </div>
                <div class="tc-modal-footer">
                    <button type="button" @click="unlockModal = false" class="tc-btn tc-btn-outline">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-primary">Unlock Profile</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

