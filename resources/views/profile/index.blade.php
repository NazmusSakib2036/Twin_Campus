@extends('layouts.app')

@section('title', 'Institutional Identity & Profile')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Profile Status Header Card -->
    <div class="tc-card">
        <div class="tc-card-body" style="padding: 2rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.5rem;">
            <div style="display: flex; align-items: center; gap: 1.5rem;">
                <!-- Profile Avatar Photo -->
                @if($user->avatar_url)
                    <img src="{{ asset($user->avatar_url) }}" alt="{{ $user->name }}" style="width: 80px; height: 80px; border-radius: 16px; object-fit: cover; box-shadow: var(--shadow-md); border: 2px solid var(--border-subtle);">
                @else
                    <div style="width: 80px; height: 80px; border-radius: 16px; background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); color: white; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 800; box-shadow: var(--shadow-md);">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                @endif
                <div>
                    <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.25rem;">
                        <h1 style="font-size: 1.5rem; font-weight: 800; letter-spacing: -0.5px;">{{ $user->name }}</h1>
                        
                        <!-- Verification Badge -->
                        @if($user->isProfileApproved())
                            <span class="tc-badge tc-badge-success" title="Officially Verified by University Registrar">
                                <i data-lucide="check-check" style="width: 14px; height: 14px;"></i> Verified & Locked
                            </span>
                        @elseif($user->profile_completion_status === 'submitted')
                            <span class="tc-badge tc-badge-info">
                                <i data-lucide="clock" style="width: 14px; height: 14px;"></i> Under Review
                            </span>
                        @elseif($user->profile_completion_status === 'correction_required')
                            <span class="tc-badge tc-badge-danger">
                                <i data-lucide="alert-triangle" style="width: 14px; height: 14px;"></i> Correction Required
                            </span>
                        @else
                            <span class="tc-badge tc-badge-warning">
                                <i data-lucide="file-question" style="width: 14px; height: 14px;"></i> Incomplete Profile
                            </span>
                        @endif
                    </div>

                    <div style="font-size: 0.85rem; color: var(--text-muted); display: flex; gap: 1rem; flex-wrap: wrap;">
                        <span>System UID: <strong>{{ $user->system_id }}</strong></span>
                        @if($user->official_id)
                            <span style="color: var(--primary); font-family: monospace; font-weight: 700;">Official ID: {{ $user->official_id }}</span>
                        @else
                            <span style="color: var(--text-subtle);">Official ID: <em>Unissued (Pending Verification)</em></span>
                        @endif
                        <span>Role: <strong>{{ $user->role_name }}</strong></span>
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                @if($user->isAdmin())
                    <a href="{{ route('profile.edit') }}" class="tc-btn tc-btn-primary">
                        <i data-lucide="edit-3" style="width: 16px; height: 16px;"></i> Edit / Update Profile
                    </a>
                @elseif(!$user->isProfileApproved() && $user->profile_completion_status !== 'submitted')
                    <a href="{{ route('profile.edit') }}" class="tc-btn tc-btn-primary">
                        <i data-lucide="edit-3" style="width: 16px; height: 16px;"></i> Complete Profile
                    </a>
                @elseif($user->profile_completion_status === 'correction_required')
                    <a href="{{ route('profile.correction') }}" class="tc-btn tc-btn-danger">
                        <i data-lucide="edit-3" style="width: 16px; height: 16px;"></i> Review Admin Correction Notes
                    </a>
                @elseif($user->isProfileApproved())
                    @php
                        $pendingEditReq = $user->profileSubmissions->where('submission_type', 'edit_request')->whereIn('status', ['submitted', 'under_review'])->first();
                    @endphp
                    @if($pendingEditReq)
                        <span class="tc-badge tc-badge-info" style="padding: 0.55rem 0.9rem; font-size: 0.8rem;">
                            <i data-lucide="clock" style="width: 15px; height: 15px;"></i> Edit Request Pending Approval
                        </span>
                    @else
                        <a href="{{ route('profile.edit-request') }}" class="tc-btn tc-btn-primary" title="Submit profile changes for administrator approval">
                            <i data-lucide="edit-3" style="width: 16px; height: 16px;"></i> Request Profile Edit / Update
                        </a>
                    @endif
                @else
                    <span class="tc-badge tc-badge-info" style="padding: 0.55rem 0.9rem; font-size: 0.8rem;">
                        <i data-lucide="clock" style="width: 15px; height: 15px;"></i> Verification Under Review
                    </span>
                @endif
                <a href="{{ route('digital-id.index') }}" class="tc-btn tc-btn-outline">
                    <i data-lucide="credit-card" style="width: 16px; height: 16px;"></i> Digital ID Card
                </a>
            </div>
        </div>
    </div>

    <!-- Details Grid -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;" @media(max-width:1024px){grid-template-columns:1fr;}>
        <!-- Personal & Academic Details -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Profile Details Card -->
            <div class="tc-card">
                <div class="tc-card-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <h2 class="tc-card-title">
                        <i data-lucide="id-card" style="width: 20px; height: 20px; color: var(--primary);"></i>
                        Institutional Credentials & Personal Information
                    </h2>
                    @if($user->isAdmin())
                        <a href="{{ route('profile.edit') }}" class="tc-btn tc-btn-outline tc-btn-sm" style="font-size: 0.75rem;">
                            <i data-lucide="edit-2" style="width: 13px; height: 13px;"></i> Modify Details
                        </a>
                    @endif
                </div>
                <div class="tc-card-body">
                    @php $profile = $user->active_profile; @endphp
                    <div class="tc-grid tc-grid-2" style="row-gap: 1.25rem;">
                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">FULL LEGAL NAME</div>
                            <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->full_legal_name ?? $user->name }}</div>
                        </div>
                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">NATIONAL ID / PASSPORT</div>
                            <div style="font-weight: 700; font-size: 0.95rem; font-family: monospace; color: var(--primary);">
                                {{ $profile?->national_id ?? 'Not provided' }}
                            </div>
                        </div>
                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">INSTITUTIONAL EMAIL</div>
                            <div style="font-weight: 700; font-size: 0.95rem;">{{ $user->email }}</div>
                        </div>
                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">CONTACT PHONE</div>
                            <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->phone ?? $user->phone ?? 'Not provided' }}</div>
                        </div>
                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">DATE OF BIRTH</div>
                            <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->date_of_birth?->format('F d, Y') ?? 'Not provided' }}</div>
                        </div>
                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">BLOOD GROUP</div>
                            <div style="font-weight: 700; font-size: 0.95rem;">
                                @if($profile?->blood_group)
                                    <span class="tc-badge tc-badge-danger" style="font-weight: 800;">{{ $profile->blood_group }}</span>
                                @else
                                    <span style="color: var(--text-subtle);">Not recorded</span>
                                @endif
                            </div>
                        </div>
                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">EMERGENCY CONTACT</div>
                            <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->emergency_contact ?? 'Not provided' }}</div>
                        </div>
                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">DEPARTMENT / OFFICE</div>
                            <div style="font-weight: 700; font-size: 0.95rem;">
                                {{ $user->department?->name ?? ($user->isAdmin() ? 'Central University Administration HQ' : 'General Administration') }}
                            </div>
                        </div>

                        @if($user->isStudent())
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">ACADEMIC PROGRAM</div>
                                <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->program->name ?? 'Bachelor of Science in Computer Science & Engineering' }} ({{ $profile?->program->code ?? 'CSE' }})</div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">STUDENT CATEGORY & BATCH</div>
                                <div style="font-weight: 700; font-size: 0.95rem;">{{ ucfirst($profile?->student_category ?? 'regular') }} &bull; {{ $profile?->batch ?? 'Batch 58' }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">LEGAL GUARDIAN</div>
                                <div style="font-weight: 700; font-size: 0.95rem;">
                                    {{ $profile?->guardian_name ?? 'N/A' }} 
                                    @if($profile?->guardian_phone) ({{ $profile->guardian_phone }}) @endif
                                    @if($profile?->guardian_relationship) &bull; <small style="color: var(--text-muted);">{{ $profile->guardian_relationship }}</small> @endif
                                </div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">PARENTS</div>
                                <div style="font-weight: 700; font-size: 0.95rem;">
                                    Father: {{ $profile?->father_name ?? 'N/A' }} &bull; Mother: {{ $profile?->mother_name ?? 'N/A' }}
                                </div>
                            </div>
                        @elseif($user->isFaculty())
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">DESIGNATION</div>
                                <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->designation->title ?? 'Faculty Member' }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">ACADEMIC QUALIFICATION</div>
                                <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->academic_qualification ?? 'Ph.D.' }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">RESEARCH SPECIALIZATION</div>
                                <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->specialization ?? 'Computer Science' }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">OFFICE & CONSULTATION</div>
                                <div style="font-weight: 700; font-size: 0.95rem;">
                                    Room {{ $profile?->room_number ?? 'ENG-304' }} &bull; {{ $profile?->office_hours ?? 'On Appointment' }}
                                </div>
                            </div>
                        @elseif($user->isAdmin() || $user->isStaff())
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">INSTITUTIONAL ROLE</div>
                                <div style="font-weight: 700; font-size: 0.95rem; color: var(--primary);">{{ $user->role_name }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">ADMINISTRATIVE OFFICE</div>
                                <div style="font-weight: 700; font-size: 0.95rem;">Central University Administration HQ</div>
                            </div>
                            <div style="grid-column: 1 / -1;">
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">DUTIES & RESPONSIBILITIES</div>
                                <div style="font-weight: 500; font-size: 0.9rem; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $profile?->duties_description ?? 'Institutional management and operating governance.' }}
                                </div>
                            </div>
                        @endif

                        <div style="grid-column: 1 / -1; padding-top: 0.5rem; border-top: 1px dashed var(--border-subtle);">
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">PRESENT RESIDENTIAL ADDRESS</div>
                            <div style="font-weight: 600; font-size: 0.9rem; margin-top: 0.2rem;">{{ $profile?->present_address ?? 'Not provided' }}</div>
                        </div>

                        @if($profile?->permanent_address)
                            <div style="grid-column: 1 / -1;">
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">PERMANENT ADDRESS</div>
                                <div style="font-weight: 600; font-size: 0.9rem; margin-top: 0.2rem;">{{ $profile->permanent_address }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Immutable Profile Audit Trail -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title">
                        <i data-lucide="history" style="width: 20px; height: 20px; color: var(--primary);"></i>
                        Immutable Profile Audit History
                    </h2>
                </div>
                <div class="tc-card-body" style="padding: 0;">
                    <div class="tc-table-responsive">
                        <table class="tc-table">
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>Actor / Changed By</th>
                                    <th>Audit Reason / Description</th>
                                    <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($user->profileAuditLogs as $log)
                                    <tr>
                                        <td>
                                            <span class="tc-badge tc-badge-neutral" style="text-transform: capitalize;">
                                                {{ str_replace('_', ' ', $log->event) }}
                                            </span>
                                        </td>
                                        <td style="font-weight: 600;">
                                            {{ $log->actor?->name ?? 'System' }}
                                        </td>
                                        <td style="font-size: 0.825rem; color: var(--text-muted);">
                                            {{ $log->reason ?? 'Profile event recorded' }}
                                        </td>
                                        <td style="font-size: 0.75rem; color: var(--text-subtle); white-space: nowrap;">
                                            {{ $log->created_at->format('M d, Y g:i A') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">
                                            No audit entries recorded yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Info: Biometrics & Documents -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Face Biometric Authentication Status Card -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title">
                        <i data-lucide="scan-face" style="width: 20px; height: 20px; color: var(--primary);"></i>
                        Face Authentication
                    </h2>
                    @if($user->face_auth_enabled)
                        <span class="tc-badge tc-badge-success">Active</span>
                    @else
                        <span class="tc-badge tc-badge-neutral">Disabled</span>
                    @endif
                </div>
                <div class="tc-card-body">
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1rem;">
                        Consent-based facial biometric login allows secure instant authentication using standard device cameras.
                    </p>
                    <a href="{{ route('face-auth.index') }}" class="tc-btn tc-btn-outline" style="width: 100%; justify-content: center;">
                        <i data-lucide="settings" style="width: 16px; height: 16px;"></i> Configure Biometrics
                    </a>
                </div>
            </div>

            <!-- Uploaded Identity Documents -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title">
                        <i data-lucide="file-check" style="width: 20px; height: 20px; color: var(--primary);"></i>
                        Verified Documents & Identity Files
                    </h2>
                </div>
                <div class="tc-card-body">
                    @forelse($user->profileDocuments as $doc)
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--border-subtle); gap: 0.5rem;">
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-size: 0.85rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $doc->document_name }}</div>
                                <div style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase;">
                                    {{ $doc->document_type }} &bull; {{ round($doc->file_size / 1024, 1) }} KB
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.5rem; flex-shrink: 0;">
                                <span class="tc-badge tc-badge-{{ $doc->verification_status === 'verified' ? 'success' : 'warning' }}">
                                    {{ ucfirst($doc->verification_status) }}
                                </span>
                                @if($doc->file_path)
                                    <a href="{{ asset($doc->file_path) }}" target="_blank" class="tc-btn tc-btn-outline tc-btn-sm" style="padding: 0.2rem 0.5rem; font-size: 0.75rem;" title="View Document">
                                        <i data-lucide="external-link" style="width: 12px; height: 12px;"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div style="text-align: center; color: var(--text-muted); font-size: 0.825rem; padding: 1.5rem 0;">
                            No verification documents uploaded.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
