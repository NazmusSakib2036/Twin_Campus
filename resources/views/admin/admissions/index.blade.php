@extends('layouts.app')

@section('title', 'Admissions Directorate - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;" x-data="{ 
    openCandidateModal: false,
    activeAccessModal: null,
    copyStatus: false,
    copyCredentials(email, password, sysId, name) {
        const text = `Twin Campus University - Student Account Access\n--------------------------------------------\nStudent Name: ${name}\nSystem ID: ${sysId}\nLogin Email: ${email}\nPassword: ${password}\nPortal URL: {{ url('/login') }}\n\nPlease log in to access your digital campus portal and complete your official institutional profile.`;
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
                <span style="color: var(--primary); font-weight: 600;">Admissions & Intake</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Student Admission & Intake Pipeline
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Process prospective candidates, evaluate secondary merit scores, and approve admission to automatically generate student user accounts and access credentials.
            </p>
        </div>
        <div style="display: flex; gap: 0.75rem;">
            <button type="button" @click="openCandidateModal = true" class="tc-btn tc-btn-primary" style="display: flex; align-items: center; gap: 0.5rem;">
                <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i>
                <span>Register Admission Candidate</span>
            </button>
        </div>
    </div>

    <!-- Immediate Flash Banner for Newly Approved Student -->
    @if(session('new_student_access'))
        @php $ns = session('new_student_access'); @endphp
        <div style="background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.4); border-radius: 14px; padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 44px; height: 44px; border-radius: 50%; background: #10B981; color: white; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i data-lucide="key" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div style="font-weight: 800; color: #FFFFFF; font-size: 1rem;">
                        Student Account Provisioned: {{ $ns['name'] }}
                    </div>
                    <div style="font-size: 0.825rem; color: #CBD5E1; margin-top: 2px;">
                        System ID: <strong>{{ $ns['system_id'] }}</strong> &bull; Login Email: <strong>{{ $ns['email'] }}</strong> &bull; Initial Password: <code style="background: rgba(0,0,0,0.3); padding: 2px 6px; border-radius: 4px; color: #34D399; font-weight: 700;">{{ $ns['password'] }}</code>
                    </div>
                </div>
            </div>
            <button type="button" @click="copyCredentials('{{ $ns['email'] }}', '{{ $ns['password'] }}', '{{ $ns['system_id'] }}', '{{ $ns['name'] }}')" class="tc-btn tc-btn-success" style="gap: 0.4rem;">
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
                Intake Applications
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
                            <th>Program & Term</th>
                            <th>Merit Profile</th>
                            <th>Admission Status</th>
                            <th style="text-align: right;">Action & Account Access</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admissions as $adm)
                            <tr>
                                <td>
                                    <div style="font-family: monospace; font-weight: 800; color: var(--primary);">
                                        {{ $adm->application_number }}
                                    </div>
                                    <div style="font-size: 0.7rem; color: var(--text-subtle);">
                                        {{ $adm->created_at->format('M d, Y') }}
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: var(--text-main);">{{ $adm->applicant_name }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        {{ $adm->email }} &bull; {{ $adm->phone }}
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 600;">{{ $adm->program?->name }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        <span class="tc-badge tc-badge-neutral">{{ $adm->program?->code }}</span>
                                        {{ $adm->semester?->name }}
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 0.8rem;">
                                        <span>SSC: <strong>{{ number_format($adm->ssc_gpa, 2) }}</strong></span> &bull;
                                        <span>HSC: <strong>{{ number_format($adm->hsc_gpa, 2) }}</strong></span>
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 1px;">
                                        Test Score: <strong>{{ $adm->test_score ? number_format($adm->test_score, 1) : 'Waived' }}</strong>
                                    </div>
                                </td>
                                <td>
                                    @if($adm->status === 'approved')
                                        <span class="tc-badge tc-badge-success">Approved</span>
                                    @else
                                        <span class="tc-badge tc-badge-warning">Applied</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 0.5rem; flex-wrap: wrap;">
                                        @if($adm->status === 'applied')
                                            <form action="{{ route('admin.admissions.approve', $adm) }}" method="POST" onsubmit="return confirm('Approve admission for {{ $adm->applicant_name }}? This will automatically create their Student user account.');">
                                                @csrf
                                                <button type="submit" class="tc-btn tc-btn-primary tc-btn-sm" style="gap: 0.35rem;">
                                                    <i data-lucide="check" style="width: 14px; height: 14px;"></i>
                                                    Approve & Create Account
                                                </button>
                                            </form>
                                        @else
                                            <!-- Approved: Enrolled Badge & View Access Button -->
                                            <button type="button" 
                                                    @click="activeAccessModal = {
                                                        id: {{ $adm->id }},
                                                        name: '{{ addslashes($adm->applicant_name) }}',
                                                        email: '{{ $adm->enrolledUser?->email ?? $adm->email }}',
                                                        phone: '{{ $adm->enrolledUser?->phone ?? $adm->phone }}',
                                                        systemId: '{{ $adm->enrolledUser?->system_id ?? 'USR-2027-0011' }}',
                                                        userId: {{ $adm->enrolled_user_id ?? 0 }},
                                                        status: '{{ $adm->enrolledUser?->status ?? 'active' }}',
                                                        defaultPassword: 'Student@2027'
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
                                    No admission applications currently in the queue.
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
                    Student Account Access & Credentials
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
                            <span style="color: var(--text-muted);">System ID:</span>
                            <strong style="font-family: monospace; color: var(--primary);" x-text="activeAccessModal.systemId"></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Login Email:</span>
                            <strong style="color: var(--text-main);" x-text="activeAccessModal.email"></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Initial Default Password:</span>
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
                    <button type="button" @click="copyCredentials(activeAccessModal.email, activeAccessModal.defaultPassword, activeAccessModal.systemId, activeAccessModal.name)" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center; gap: 0.5rem; padding: 0.75rem;">
                        <i data-lucide="copy" style="width: 16px; height: 16px;"></i>
                        <span x-text="copyStatus ? '✓ Copied to Clipboard!' : 'Copy Full Login Details for Student'"></span>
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

    <!-- Candidate Registration Modal (Clean Custom CSS) -->
    <div x-show="openCandidateModal" class="tc-modal-backdrop" style="display: none;" x-cloak>
        <div class="tc-modal" @click.outside="openCandidateModal = false" style="max-width: 600px;">
            <div class="tc-modal-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem;">
                    <i data-lucide="user-plus" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    Register Admission Candidate
                </h3>
                <button type="button" @click="openCandidateModal = false" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                    <i data-lucide="x" style="width: 18px; height: 18px;"></i>
                </button>
            </div>

            <form action="{{ route('admin.admissions.store') }}" method="POST">
                @csrf
                <div class="tc-modal-body" style="padding: 1.5rem;">
                    <div class="tc-form-group">
                        <label class="tc-label">Applicant Full Legal Name <span class="required">*</span></label>
                        <input type="text" name="applicant_name" class="tc-input" placeholder="e.g. Farhan Ahmed" required>
                    </div>

                    <div class="tc-grid tc-grid-2">
                        <div class="tc-form-group">
                            <label class="tc-label">Email Address <span class="required">*</span></label>
                            <input type="email" name="email" class="tc-input" placeholder="candidate@example.com" required>
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Phone Number <span class="required">*</span></label>
                            <input type="text" name="phone" class="tc-input" placeholder="+880 1800 000000" required>
                        </div>
                    </div>

                    <div class="tc-grid tc-grid-2">
                        <div class="tc-form-group">
                            <label class="tc-label">Degree Program <span class="required">*</span></label>
                            <select name="program_id" class="tc-select" required>
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->id }}">{{ $prog->code }} - {{ $prog->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Intake Term <span class="required">*</span></label>
                            <select name="semester_id" class="tc-select" required>
                                @foreach($semesters as $sem)
                                    <option value="{{ $sem->id }}">{{ $sem->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="tc-grid tc-grid-3">
                        <div class="tc-form-group">
                            <label class="tc-label">SSC GPA <span class="required">*</span></label>
                            <input type="number" step="0.01" min="0" max="5.00" name="ssc_gpa" class="tc-input" placeholder="5.00" required>
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">HSC GPA <span class="required">*</span></label>
                            <input type="number" step="0.01" min="0" max="5.00" name="hsc_gpa" class="tc-input" placeholder="5.00" required>
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Admission Score</label>
                            <input type="number" step="0.5" min="0" max="100" name="test_score" class="tc-input" placeholder="85.5">
                        </div>
                    </div>
                </div>

                <div class="tc-modal-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem;">
                    <button type="button" @click="openCandidateModal = false" class="tc-btn tc-btn-outline">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-primary">Register Candidate</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
