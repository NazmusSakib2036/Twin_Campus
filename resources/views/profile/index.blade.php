@extends('layouts.app')

@section('title', 'Institutional Identity & Profile')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Profile Status Header Card -->
    <div class="tc-card">
        <div class="tc-card-body" style="padding: 2rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.5rem;">
            <div style="display: flex; align-items: center; gap: 1.5rem;">
                <!-- Profile Avatar -->
                <div style="width: 80px; height: 80px; border-radius: 16px; background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); color: white; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 800; box-shadow: var(--shadow-md);">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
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

            <div style="display: flex; gap: 0.75rem;">
                @if(!$user->isProfileApproved() && $user->profile_completion_status !== 'submitted')
                    <a href="{{ route('profile.edit') }}" class="tc-btn tc-btn-primary">
                        <i data-lucide="edit-3" style="width: 16px; height: 16px;"></i> Edit / Complete Profile
                    </a>
                @elseif($user->profile_completion_status === 'correction_required')
                    <a href="{{ route('profile.correction') }}" class="tc-btn tc-btn-danger">
                        <i data-lucide="edit-3" style="width: 16px; height: 16px;"></i> Review Admin Correction Notes
                    </a>
                @else
                    <button class="tc-btn tc-btn-outline" disabled title="Profile is permanently locked after verification. Contact administrator for modification.">
                        <i data-lucide="lock" style="width: 16px; height: 16px;"></i> Profile Locked
                    </button>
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
                <div class="tc-card-header">
                    <h2 class="tc-card-title">
                        <i data-lucide="id-card" style="width: 20px; height: 20px; color: var(--primary);"></i>
                        Institutional Credentials & Information
                    </h2>
                </div>
                <div class="tc-card-body">
                    @php $profile = $user->active_profile; @endphp
                    <div class="tc-grid tc-grid-2" style="row-gap: 1.25rem;">
                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">FULL LEGAL NAME</div>
                            <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->full_legal_name ?? $user->name }}</div>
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
                            <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->blood_group ?? 'Not recorded' }}</div>
                        </div>
                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">DEPARTMENT</div>
                            <div style="font-weight: 700; font-size: 0.95rem;">{{ $user->department?->name ?? 'General Administration' }}</div>
                        </div>

                        @if($user->isStudent())
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">ACADEMIC PROGRAM</div>
                                <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->program->name ?? 'Computer Science & Engineering' }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">GUARDIAN CONTACT</div>
                                <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->guardian_name ?? 'N/A' }} ({{ $profile?->guardian_phone ?? 'N/A' }})</div>
                            </div>
                        @elseif($user->isFaculty())
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">DESIGNATION</div>
                                <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->designation->title ?? 'Faculty Member' }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">SPECIALIZATION</div>
                                <div style="font-weight: 700; font-size: 0.95rem;">{{ $profile?->specialization ?? 'Computer Science' }}</div>
                            </div>
                        @endif

                        <div style="grid-column: 1 / -1;">
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">PRESENT ADDRESS</div>
                            <div style="font-weight: 600; font-size: 0.9rem;">{{ $profile?->present_address ?? 'Not provided' }}</div>
                        </div>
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
                        Verified Documents
                    </h2>
                </div>
                <div class="tc-card-body">
                    @forelse($user->profileDocuments as $doc)
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.6rem 0; border-bottom: 1px solid var(--border-subtle);">
                            <div>
                                <div style="font-size: 0.85rem; font-weight: 600;">{{ $doc->document_name }}</div>
                                <div style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase;">{{ $doc->document_type }}</div>
                            </div>
                            <span class="tc-badge tc-badge-{{ $doc->verification_status === 'verified' ? 'success' : 'warning' }}">
                                {{ ucfirst($doc->verification_status) }}
                            </span>
                        </div>
                    @empty
                        <div style="text-align: center; color: var(--text-muted); font-size: 0.825rem; padding: 1rem 0;">
                            No verification documents uploaded.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

