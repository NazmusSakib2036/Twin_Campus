@extends('layouts.app')

@section('title', 'Admissions Directorate - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;" x-data="{ 
    activeAccessModal: null,
    openEditEmailModal: false,
    editEmailData: { id: 0, appNo: '', name: '', email: '' },
    openEmailEditor(id, appNo, name, email) {
        this.editEmailData = { id, appNo, name, email };
        this.openEditEmailModal = true;
    },
    copyStatus: false,
    copyCredentials(email, password, sysId, name, phone = '') {
        const text = `Twin Campus University - Student Account Access\n--------------------------------------------\nStudent Name: ${name}\nLogin ID (Official ID): ${sysId}\nMobile Number: ${phone || 'N/A'}\nInitial Password: ${password}\nPortal URL: {{ url('/login') }}\n\nSign in with your University ID (not email) and initial password to access your student portal.`;
        navigator.clipboard.writeText(text).then(() => {
            this.copyStatus = true;
            setTimeout(() => this.copyStatus = false, 2500);
        });
    }
}">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Administration</span>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">Admissions &amp; Intake</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Student Admission &amp; Intake Pipeline
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Evaluate prospective students across all academic programs, manage SSC/HSC merit tuition waivers, and provision student accounts on approval.
            </p>
        </div>
        <div style="display: flex; gap: 0.75rem;">
            <a href="{{ route('admin.admissions.create') }}" class="tc-btn tc-btn-primary" style="display: inline-flex; align-items: center; gap: 0.5rem; text-decoration: none;">
                <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i>
                <span>New Admission Registration</span>
            </a>
        </div>
    </div>

    <!-- Admission Pipeline KPIs -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem;">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: #3B82F6;">
                <i data-lucide="file-text" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Total Applications</div>
                <div class="tc-stat-value">{{ $stats['total'] }}</div>
                <div class="tc-stat-sub">All active intake forms</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: #F59E0B;">
                <i data-lucide="clock" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Awaiting Approval</div>
                <div class="tc-stat-value">{{ $stats['applied'] }}</div>
                <div class="tc-stat-sub">Ready for account provisioning</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                <i data-lucide="check-circle-2" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Approved &amp; Enrolled</div>
                <div class="tc-stat-value">{{ $stats['approved'] }}</div>
                <div class="tc-stat-sub">Active student accounts issued</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(139, 92, 246, 0.12); color: #8B5CF6;">
                <i data-lucide="award" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Merit Waiver Recipients</div>
                <div class="tc-stat-value">{{ $stats['with_waiver'] }}</div>
                <div class="tc-stat-sub">Tuition scholarship granted</div>
            </div>
        </div>
    </div>

    <!-- Account Conflict Helper Banner (Shows exact active user or Recycle Bin state + 1-click actions) -->
    @if(session('admission_conflict'))
        @php $cf = session('admission_conflict'); @endphp
        <div style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.4); border-radius: 12px; padding: 1rem 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.85rem;">
            <div style="font-size: 0.825rem; color: var(--text-main);">
                <strong>Existing Account Found:</strong>
                {{ $cf['user_name'] }} (<code>{{ $cf['system_id'] }}</code> &bull; {{ ucfirst($cf['account_type']) }})
                uses <strong>{{ $cf['email'] }}</strong>
                &mdash; Status: <span class="tc-badge {{ $cf['is_trashed'] ? 'tc-badge-danger' : 'tc-badge-success' }}">{{ $cf['is_trashed'] ? 'In Recycle Bin' : 'Active in User Accounts' }}</span>
            </div>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <button type="button"
                        @click="openEmailEditor({{ $cf['admission_id'] }}, '{{ $cf['application_number'] }}', '{{ addslashes($cf['applicant_name']) }}', '{{ $cf['email'] }}')"
                        class="tc-btn tc-btn-primary tc-btn-sm">
                    Change Email for {{ $cf['application_number'] }}
                </button>
                @if($cf['is_trashed'])
                    <a href="{{ route('admin.recycle-bin.index', ['category' => 'users']) }}" class="tc-btn tc-btn-outline tc-btn-sm" style="text-decoration: none;">
                        Open Recycle Bin
                    </a>
                @else
                    <a href="{{ route('admin.users.show', $cf['user_id']) }}" class="tc-btn tc-btn-outline tc-btn-sm" style="text-decoration: none;">
                        View Existing User Account
                    </a>
                @endif
            </div>
        </div>
    @endif

    <!-- Immediate Flash Banner for Newly Approved Student -->
    @if(session('new_student_access'))
        @php $ns = session('new_student_access'); @endphp
        <div style="background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.4); border-radius: 14px; padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 44px; height: 44px; border-radius: 50%; background: #10B981; color: white; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i data-lucide="key" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div style="font-weight: 800; color: var(--text-main); font-size: 1rem;">
                        Student Account Provisioned: {{ $ns['name'] }}
                    </div>
                    <div style="font-size: 0.825rem; color: var(--text-muted); margin-top: 2px;">
                        Login ID: <strong style="font-family: monospace; color: var(--primary);">{{ $ns['official_id'] ?? $ns['system_id'] }}</strong> &bull; Mobile: <strong>{{ $ns['phone'] ?? 'N/A' }}</strong> &bull; Initial Password: <code style="background: rgba(16, 185, 129, 0.2); padding: 2px 6px; border-radius: 4px; color: #059669; font-weight: 700;">{{ $ns['password'] }}</code>
                    </div>
                </div>
            </div>
            <button type="button" @click="copyCredentials('{{ $ns['email'] }}', '{{ $ns['password'] }}', '{{ $ns['official_id'] ?? $ns['system_id'] }}', '{{ addslashes($ns['name']) }}', '{{ addslashes($ns['phone'] ?? '') }}')" class="tc-btn tc-btn-success" style="gap: 0.4rem;">
                <i data-lucide="copy" style="width: 15px; height: 15px;"></i>
                <span x-text="copyStatus ? 'Credentials Copied!' : 'Copy Login Info for Student'"></span>
            </button>
        </div>
    @endif

    <!-- Applications Table Card -->
    <div class="tc-card">
        <div class="tc-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h2 class="tc-card-title">
                <i data-lucide="graduation-cap" style="width: 20px; height: 20px; color: var(--primary);"></i>
                Intake Applications Registry
            </h2>
            <span class="tc-badge tc-badge-neutral">{{ $admissions->total() }} Candidates</span>
        </div>

        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Application #</th>
                            <th>Applicant Details</th>
                            <th>Program, Batch &amp; Session</th>
                            <th>SSC / HSC &amp; Waiver</th>
                            <th>Admission Status</th>
                            <th style="text-align: right;">Action &amp; Account Access</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admissions as $adm)
                            <tr>
                                <td>
                                    <div style="font-family: monospace; font-weight: 800; color: var(--primary);">
                                        {{ $adm->application_number }}
                                    </div>
                                    <div style="font-size: 0.72rem; color: var(--text-subtle); margin-top: 2px;">
                                        {{ $adm->created_at->format('M d, Y') }}
                                        @if($adm->shift)
                                            &bull; {{ ucfirst($adm->shift) }} Shift
                                        @endif
                                    </div>
                                    @if($adm->submission_source === 'online')
                                        <span class="tc-badge tc-badge-info" style="font-size: 0.65rem; margin-top: 3px;">Online Self-Reg</span>
                                    @endif
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                                        <div style="width: 38px; height: 38px; border-radius: 9px; overflow: hidden; background: var(--bg-card-hover); border: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                            @if($adm->photo_url)
                                                <img src="{{ $adm->photo_url }}" alt="{{ $adm->applicant_name }}" style="width: 100%; height: 100%; object-fit: cover;">
                                            @else
                                                <span style="font-size: 0.72rem; font-weight: 800; color: var(--text-muted);">{{ strtoupper(substr($adm->applicant_name, 0, 2)) }}</span>
                                            @endif
                                        </div>
                                        <div>
                                            <div style="font-weight: 700; color: var(--text-main);">{{ $adm->applicant_name }}</div>
                                            <div style="font-size: 0.75rem; color: var(--text-muted);">
                                                {{ $adm->email }} &bull; {{ $adm->phone }}
                                            </div>
                                            @if($adm->father_name)
                                                <div style="font-size: 0.7rem; color: var(--text-subtle);">
                                                    S/D/o: {{ $adm->father_name }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $shortProg = $adm->program?->code === 'BSCSE' ? 'CSE' : ($adm->program?->code ?? 'N/A');
                                    @endphp
                                    <div style="font-weight: 600; color: var(--text-main);">
                                        <span class="tc-badge tc-badge-info" style="font-weight: 800;">{{ $shortProg }}</span>
                                        {{ $adm->program?->name }}
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 4px; display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                        @if($adm->batch)
                                            <span class="tc-badge tc-badge-neutral" style="font-weight: 700;">{{ $adm->batch }}</span>
                                        @endif
                                        <span>{{ ucfirst($adm->admission_session ?? $adm->semester?->term ?? 'Spring') }} &bull; {{ $adm->semester?->name }}</span>
                                        @if($adm->student_category && $adm->student_category !== 'regular')
                                            <span class="tc-badge tc-badge-warning">{{ ucwords(str_replace('_', ' ', $adm->student_category)) }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 0.8rem;">
                                        <span>SSC: <strong>{{ number_format((float) $adm->ssc_gpa, 2) }}</strong></span> &bull;
                                        <span>HSC: <strong>{{ number_format((float) $adm->hsc_gpa, 2) }}</strong></span>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.4rem; margin-top: 3px; flex-wrap: wrap;">
                                        @php $waiver = (float) ($adm->waiver_percentage ?? 0); @endphp
                                        <span class="tc-badge {{ $waiver > 0 ? 'tc-badge-success' : 'tc-badge-neutral' }}" style="font-weight: 800; font-size: 0.72rem;">
                                            {{ rtrim(rtrim(number_format($waiver, 2), '0'), '.') }}% Waiver
                                            @if($adm->is_waiver_manual) (Edited) @endif
                                        </span>
                                        <span style="font-size: 0.72rem; color: var(--text-muted);">
                                            Test: <strong>{{ $adm->test_score ? number_format((float) $adm->test_score, 1) : 'N/A' }}</strong>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    @if($adm->status === 'approved')
                                        <span class="tc-badge tc-badge-success">Approved</span>
                                    @elseif($adm->status === 'modification_required')
                                        <span class="tc-badge tc-badge-warning">Modify Requested</span>
                                    @elseif($adm->status === 'rejected')
                                        <span class="tc-badge tc-badge-danger">Rejected</span>
                                    @else
                                        <span class="tc-badge tc-badge-warning">Applied</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 0.45rem; flex-wrap: wrap;">
                                        <a href="{{ route('admin.admissions.show', $adm) }}" class="tc-btn tc-btn-outline tc-btn-sm" style="padding: 0.35rem 0.65rem; gap: 0.3rem; text-decoration: none;">
                                            <i data-lucide="eye" style="width: 13px; height: 13px;"></i>
                                            <span>See Details</span>
                                        </a>

                                        @if(in_array($adm->status, ['applied', 'modification_required']))
                                            <button type="button"
                                                    @click="openEmailEditor({{ $adm->id }}, '{{ $adm->application_number }}', '{{ addslashes($adm->applicant_name) }}', '{{ $adm->email }}')"
                                                    class="tc-btn tc-btn-outline tc-btn-sm"
                                                    style="padding: 0.35rem 0.6rem; gap: 0.3rem;"
                                                    title="Edit Applicant Email">
                                                <i data-lucide="mail" style="width: 13px; height: 13px;"></i>
                                                <span>Edit Email</span>
                                            </button>
                                            <form action="{{ route('admin.admissions.approve', $adm) }}" method="POST" onsubmit="return confirm('Approve admission for {{ addslashes($adm->applicant_name) }}? This will automatically create their Student user account, Student Profile, and Tuition Waiver.');">
                                                @csrf
                                                <button type="submit" class="tc-btn tc-btn-primary tc-btn-sm" style="gap: 0.35rem;">
                                                    <i data-lucide="check" style="width: 14px; height: 14px;"></i>
                                                    Approve &amp; Enroll
                                                </button>
                                            </form>
                                        @elseif($adm->status === 'approved')
                                            @php
                                                $admDefaultPass = $adm->date_of_birth ? $adm->date_of_birth->format('dmY') : 'Student@2027';
                                            @endphp
                                            <button type="button" 
                                                    @click="activeAccessModal = {
                                                        id: {{ $adm->id }},
                                                        name: '{{ addslashes($adm->applicant_name) }}',
                                                        email: '{{ $adm->enrolledUser?->email ?? $adm->email }}',
                                                        phone: '{{ $adm->enrolledUser?->phone ?? $adm->phone }}',
                                                        systemId: '{{ $adm->enrolledUser?->official_id ?? $adm->enrolledUser?->system_id ?? '412601600001' }}',
                                                        userId: {{ $adm->enrolled_user_id ?? 0 }},
                                                        status: '{{ $adm->enrolledUser?->status ?? 'active' }}',
                                                        defaultPassword: '{{ $admDefaultPass }}'
                                                    }" 
                                                    class="tc-btn tc-btn-primary tc-btn-sm" 
                                                    style="gap: 0.4rem; padding: 0.35rem 0.75rem;">
                                                <i data-lucide="key" style="width: 13px; height: 13px;"></i>
                                                <span>Account Access</span>
                                            </button>
                                        @endif

                                        <form action="{{ route('admin.admissions.destroy', $adm) }}" method="POST" style="display: inline;" onsubmit="return confirm('Move admission application for {{ addslashes($adm->applicant_name) }} to Recycle Bin?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm" style="color: var(--accent-danger); padding: 0.35rem 0.55rem;" title="Move to Recycle Bin">
                                                <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                    No admission applications currently in the queue. Click <strong>New Admission Registration</strong> to enroll a candidate.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($admissions->hasPages())
                <div style="padding: 1rem; border-top: 1px solid var(--border-subtle);">
                    {{ $admissions->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Student Account Access & Credentials Modal -->
    <div x-show="activeAccessModal" class="tc-modal-backdrop" style="display: none;" x-cloak>
        <div class="tc-modal" @click.outside="activeAccessModal = null" style="max-width: 520px;">
            <div class="tc-modal-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem;">
                    <i data-lucide="key" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    Student Account Access &amp; Credentials
                </h3>
                <button type="button" @click="activeAccessModal = null" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                    <i data-lucide="x" style="width: 18px; height: 18px;"></i>
                </button>
            </div>

            <div class="tc-modal-body" style="padding: 1.5rem;" x-show="activeAccessModal">
                <div style="background: var(--bg-card-hover); border: 1px solid var(--border-subtle); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem;">
                    <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; margin-bottom: 0.5rem;">
                        Provisioned Student Credentials
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.875rem;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Student Name:</span>
                            <strong style="color: var(--text-main);" x-text="activeAccessModal.name"></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Login ID (Immutable):</span>
                            <strong style="font-family: monospace; color: var(--primary);" x-text="activeAccessModal.systemId"></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Mobile Number:</span>
                            <strong style="color: var(--text-main);" x-text="activeAccessModal.phone || 'Not provided'"></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Contact Email:</span>
                            <strong style="color: var(--text-main);" x-text="activeAccessModal.email"></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Initial Default Password (DOB):</span>
                            <code style="background: rgba(37,99,235,0.15); color: var(--primary); padding: 2px 8px; border-radius: 4px; font-weight: 800;" x-text="activeAccessModal.defaultPassword"></code>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Account Status:</span>
                            <span class="tc-badge tc-badge-success" x-text="activeAccessModal.status.toUpperCase()"></span>
                        </div>
                    </div>
                </div>

                <!-- 1-Click Copy Button -->
                <div style="margin-bottom: 1.5rem;">
                    <button type="button" @click="copyCredentials(activeAccessModal.email, activeAccessModal.defaultPassword, activeAccessModal.systemId, activeAccessModal.name, activeAccessModal.phone)" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center; gap: 0.5rem; padding: 0.75rem;">
                        <i data-lucide="copy" style="width: 16px; height: 16px;"></i>
                        <span x-text="copyStatus ? 'Copied to Clipboard!' : 'Copy Full Login Details for Student'"></span>
                    </button>
                    <span class="tc-help-text" style="text-align: center; display: block; margin-top: 0.4rem;">
                        Copies complete login message with portal URL, email, and password to share via SMS or Email.
                    </span>
                </div>

                <!-- Reset / Set Custom Password Form -->
                <div style="border-top: 1px solid var(--border-subtle); padding-top: 1.25rem;">
                    <h4 style="font-size: 0.85rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                        <i data-lucide="lock" style="width: 15px; height: 15px; color: var(--accent-warning);"></i>
                        Set / Reset Student Password
                    </h4>

                    <form :action="'{{ url('admin/users') }}/' + activeAccessModal.userId + '/reset-password'" method="POST">
                        @csrf
                        <div class="tc-form-group">
                            <label class="tc-label">New Password for Student</label>
                            <input type="text" name="password" required minlength="6" class="tc-input" placeholder="e.g. Student@2027 or Sakib@123">
                        </div>
                        <button type="submit" class="tc-btn tc-btn-outline" style="width: 100%; justify-content: center;">
                            Update Password
                        </button>
                    </form>
                </div>
            </div>

            <div class="tc-modal-footer" style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem;">
                <a :href="'{{ route('admin.users.index') }}?search=' + activeAccessModal?.email" class="tc-btn tc-btn-outline tc-btn-sm">
                    Open in IAM User Directory &rarr;
                </a>
                <button type="button" @click="activeAccessModal = null" class="tc-btn tc-btn-outline tc-btn-sm">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Edit Applicant Email Modal (Resolve Duplicate Email Conflicts) -->
    <div x-show="openEditEmailModal" class="tc-modal-backdrop" style="display: none;" x-cloak>
        <div class="tc-modal" @click.outside="openEditEmailModal = false" style="max-width: 460px;">
            <div class="tc-modal-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem;">
                    <i data-lucide="mail" style="width: 17px; height: 17px; color: var(--primary);"></i>
                    Update Applicant Email
                </h3>
                <button type="button" @click="openEditEmailModal = false" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                    <i data-lucide="x" style="width: 18px; height: 18px;"></i>
                </button>
            </div>
            <form :action="'{{ url('admin/admissions') }}/' + editEmailData.id + '/email'" method="POST">
                @csrf
                @method('PATCH')
                <div class="tc-modal-body" style="padding: 1.35rem;">
                    <p style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 1rem;">
                        Updating email for <strong x-text="editEmailData.name"></strong> (<code x-text="editEmailData.appNo"></code>). Use an email address not already linked to another user account.
                    </p>
                    <div class="tc-form-group" style="margin-bottom: 0;">
                        <label class="tc-label">New Student Login Email <span class="required">*</span></label>
                        <input type="email" name="email" x-model="editEmailData.email" class="tc-input" required placeholder="student.unique@example.com">
                    </div>
                </div>
                <div class="tc-modal-footer" style="display: flex; justify-content: flex-end; gap: 0.65rem; padding: 1rem 1.35rem;">
                    <button type="button" @click="openEditEmailModal = false" class="tc-btn tc-btn-outline tc-btn-sm">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-primary tc-btn-sm">Save Email</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
