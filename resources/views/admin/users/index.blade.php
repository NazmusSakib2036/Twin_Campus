@extends('layouts.app')

@section('title', 'Identity & Access Management - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;" x-data="{ 
    openCreateModal: false,
    activeUserAccess: null,
    newUserAccess: @json(session('new_user_access')),
    dobInput: '',
    passwordInput: '',
    onDobChange() {
        if (this.dobInput && /^\d{4}-\d{2}-\d{2}$/.test(this.dobInput)) {
            const parts = this.dobInput.split('-');
            this.passwordInput = parts[2] + parts[1] + parts[0];
        }
    },
    copied: false,
    copyLoginInfo(name, loginId, phone, password, role) {
        const passLine = password ? `\nInitial Password: ${password}` : '';
        const text = `Twin Campus University - Account Credentials\n---------------------------------------------\nName: ${name}\nRole: ${role}\nLogin ID: ${loginId}\nMobile Number: ${phone || 'N/A'}${passLine}\nPortal URL: {{ url('/login') }}\n\nSign in using your University Login ID and password.`;
        navigator.clipboard.writeText(text).then(() => {
            this.copied = true;
            setTimeout(() => this.copied = false, 2500);
        });
    }
}">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Institutional Administration</span>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">User Directory</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Identity & Access Management (IAM)
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Centralized account provisioning directory. <strong>No public registration permitted</strong> in Twin Campus.
            </p>
        </div>
        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
            <a href="{{ route('admin.recycle-bin.index', ['category' => 'users']) }}" class="tc-btn tc-btn-outline" style="display: flex; align-items: center; gap: 0.45rem;">
                <i data-lucide="trash-2" style="width: 16px; height: 16px; color: var(--accent-danger);"></i>
                <span>Recycle Bin</span>
                @if(isset($recycleCount) && $recycleCount > 0)
                    <span class="tc-badge tc-badge-danger">{{ $recycleCount }}</span>
                @endif
            </a>
            <button type="button" @click="openCreateModal = true" class="tc-btn tc-btn-primary" style="display: flex; align-items: center; gap: 0.5rem;">
                <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i>
                <span>Provision New Account</span>
            </button>
        </div>
    </div>

    <!-- Role Overview Summary Cards -->
    @if(isset($roleStats))
        <div class="tc-grid tc-grid-4">
            <a href="{{ route('admin.users.index', ['type' => 'student']) }}" class="tc-card tc-stat-card" style="text-decoration: none;">
                <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                    <i data-lucide="graduation-cap" style="width: 24px; height: 24px;"></i>
                </div>
                <div>
                    <div class="tc-stat-label">Students &amp; Fee Dues</div>
                    <div class="tc-stat-value">{{ $roleStats['students'] }}</div>
                    <div class="tc-stat-sub" style="color: {{ $roleStats['total_student_due'] > 0 ? 'var(--accent-danger)' : 'var(--accent-success)' }}; font-weight: 700;">
                        Due: ৳{{ number_format($roleStats['total_student_due'], 2) }}
                    </div>
                </div>
            </a>

            <a href="{{ route('admin.users.index', ['type' => 'faculty']) }}" class="tc-card tc-stat-card" style="text-decoration: none;">
                <div class="tc-stat-icon-wrapper" style="background: rgba(13, 148, 136, 0.12); color: #0D9488;">
                    <i data-lucide="book-open" style="width: 24px; height: 24px;"></i>
                </div>
                <div>
                    <div class="tc-stat-label">Faculty Scholars</div>
                    <div class="tc-stat-value">{{ $roleStats['faculty'] }}</div>
                    <div class="tc-stat-sub">Instructors &amp; Dept Heads</div>
                </div>
            </a>

            <a href="{{ route('admin.users.index', ['type' => 'admin']) }}" class="tc-card tc-stat-card" style="text-decoration: none;">
                <div class="tc-stat-icon-wrapper" style="background: rgba(124, 58, 237, 0.12); color: #7C3AED;">
                    <i data-lucide="shield" style="width: 24px; height: 24px;"></i>
                </div>
                <div>
                    <div class="tc-stat-label">Staff &amp; Administration</div>
                    <div class="tc-stat-value">{{ $roleStats['staff_admin'] }}</div>
                    <div class="tc-stat-sub">Governance &amp; Support Staff</div>
                </div>
            </a>

            <a href="{{ route('admin.users.index', ['type' => 'alumni']) }}" class="tc-card tc-stat-card" style="text-decoration: none;">
                <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: #F59E0B;">
                    <i data-lucide="award" style="width: 24px; height: 24px;"></i>
                </div>
                <div>
                    <div class="tc-stat-label">Alumni Network</div>
                    <div class="tc-stat-value">{{ $roleStats['alumni'] }}</div>
                    <div class="tc-stat-sub">Verified graduate directory</div>
                </div>
            </a>
        </div>
    @endif

    <!-- Filter Tabs & Search Bar -->
    <div class="tc-card" style="padding: 1.25rem;">
        <form method="GET" action="{{ route('admin.users.index') }}" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <!-- Category Pills -->
            <div style="display: flex; align-items: center; gap: 0.4rem; overflow-x: auto; max-width: 100%; padding-bottom: 2px;">
                @php
                    $types = [
                        'all' => 'All Accounts',
                        'student' => 'Students',
                        'faculty' => 'Faculty',
                        'staff' => 'Staff',
                        'admin' => 'Administrators',
                        'alumni' => 'Alumni'
                    ];
                @endphp
                @foreach($types as $key => $label)
                    <a href="{{ route('admin.users.index', ['type' => $key, 'status' => $statusFilter ?? 'all', 'role' => $roleSlug ?? 'all', 'search' => $search]) }}"
                       class="tc-btn {{ $accountType === $key ? 'tc-btn-primary' : 'tc-btn-outline' }} tc-btn-sm"
                       style="border-radius: 20px; font-size: 0.75rem; text-decoration: none; padding: 0.35rem 0.85rem;">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <!-- Role, Status & Search input -->
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <select name="role" class="tc-select" style="height: 36px; font-size: 0.8rem; width: auto;" onchange="this.form.submit()">
                    <option value="all">All Roles</option>
                    @foreach($roles as $r)
                        <option value="{{ $r->slug }}" {{ ($roleSlug ?? 'all') === $r->slug ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="tc-select" style="height: 36px; font-size: 0.8rem; width: auto;" onchange="this.form.submit()">
                    <option value="all">All Status</option>
                    <option value="active" {{ ($statusFilter ?? 'all') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="suspended" {{ ($statusFilter ?? 'all') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search name, email, or ID..." class="tc-input" style="height: 36px; font-size: 0.825rem; width: 210px;">
                <input type="hidden" name="type" value="{{ $accountType }}">
                <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm" style="height: 36px; padding: 0 0.75rem;">
                    <i data-lucide="search" style="width: 16px; height: 16px;"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Users Table Card -->
    <div class="tc-card">
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>System UID / Official ID</th>
                            <th>User Name & Contact</th>
                            <th>Account Type & Role</th>
                            <th>Department</th>
                            <th>Role Insights (Result / Due / Load)</th>
                            <th>Profile & Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td>
                                    <div style="font-family: monospace; font-size: 0.75rem; color: var(--text-muted); font-weight: 700;">
                                        {{ $user->system_id }}
                                    </div>
                                    @if($user->official_id)
                                        <div style="font-family: monospace; font-size: 0.8rem; font-weight: 800; color: var(--primary);">
                                            {{ $user->official_id }}
                                        </div>
                                    @else
                                        <span class="tc-badge tc-badge-warning" style="font-size: 0.65rem;">Unissued ID</span>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: var(--text-main);">{{ $user->name }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $user->email }}</div>
                                </td>
                                <td>
                                    <span class="tc-badge tc-badge-neutral" style="text-transform: uppercase; font-size: 0.65rem; margin-bottom: 2px;">
                                        {{ $user->account_type }}
                                    </span>
                                    <div>
                                        @foreach($user->roles as $role)
                                            <span style="font-size: 0.7rem; font-weight: 600; color: var(--primary);">{{ $role->name }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    <span style="font-size: 0.8rem; color: var(--text-main);">
                                        {{ $user->department?->name ?? 'University Wide' }}
                                    </span>
                                </td>
                                <td>
                                    @if($user->account_type === 'student')
                                        @php
                                            $stuDue = (float) $user->studentInvoices->sum('due_amount');
                                            $stuCgpa = $user->studentProfile?->current_cgpa;
                                        @endphp
                                        <div style="display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.75rem;">
                                            <span>
                                                CGPA: <strong style="font-family: monospace; color: var(--primary);">{{ $stuCgpa ? number_format($stuCgpa, 2) : 'N/A' }}</strong>
                                                &bull; {{ $user->studentProfile?->program?->code ?? 'Student' }}
                                            </span>
                                            @if($user->studentInvoices->isEmpty())
                                                <span class="tc-badge tc-badge-neutral" style="font-size: 0.66rem; width: fit-content;">No Invoice</span>
                                            @elseif($stuDue > 0.01)
                                                <span class="tc-badge tc-badge-danger" style="font-size: 0.66rem; font-family: monospace; width: fit-content;">Due: ৳{{ number_format($stuDue, 2) }}</span>
                                            @else
                                                <span class="tc-badge tc-badge-success" style="font-size: 0.66rem; width: fit-content;">Fees Cleared</span>
                                            @endif
                                        </div>
                                    @elseif($user->account_type === 'faculty')
                                        <div style="display: flex; flex-direction: column; gap: 0.2rem; font-size: 0.75rem;">
                                            <strong style="color: var(--text-main);">{{ $user->facultyProfile?->designation?->title ?? 'Faculty Member' }}</strong>
                                            <span style="color: var(--text-muted);">
                                                {{ $user->taughtSections->count() }} Active Section(s)
                                                @if($user->facultyProfile?->room_number) &bull; Room {{ $user->facultyProfile->room_number }} @endif
                                            </span>
                                        </div>
                                    @elseif($user->account_type === 'staff')
                                        <div style="font-size: 0.75rem;">
                                            <strong>{{ $user->staffProfile?->designation?->title ?? 'Operational Staff' }}</strong>
                                            <div style="color: var(--text-muted);">{{ $user->last_login_at ? 'Active ' . $user->last_login_at->diffForHumans() : 'No recent login' }}</div>
                                        </div>
                                    @else
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">
                                            {{ $user->last_login_at ? 'Last sign-in: ' . $user->last_login_at->diffForHumans() : 'Administrative Governance' }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $pStatus = $user->profile_completion_status;
                                        $badgeType = match($pStatus) {
                                            'approved' => 'success',
                                            'submitted' => 'info',
                                            'correction_required' => 'danger',
                                            'draft' => 'warning',
                                            default => 'neutral',
                                        };
                                    @endphp
                                    <div style="display: flex; flex-direction: column; gap: 0.25rem; align-items: flex-start;">
                                        <span class="tc-badge tc-badge-{{ $badgeType }}" style="text-transform: capitalize; font-size: 0.68rem;">
                                            {{ str_replace('_', ' ', $pStatus) }}
                                        </span>
                                        <span class="tc-badge tc-badge-{{ $user->status === 'active' ? 'success' : 'danger' }}" style="font-size: 0.68rem;">
                                            {{ ucfirst($user->status) }}
                                        </span>
                                    </div>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 0.4rem; flex-wrap: wrap;">
                                        <!-- Full 360 View Button -->
                                        <a href="{{ route('admin.users.show', $user) }}" class="tc-btn tc-btn-primary tc-btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.7rem; gap: 0.25rem;" title="Inspect Profile, Activity, Payments & Results">
                                            <i data-lucide="eye" style="width: 13px; height: 13px;"></i> 360° View
                                        </a>

                                        <!-- Issue ID Button (if approved but unissued) -->
                                        @if($user->isProfileApproved() && !$user->official_id)
                                            <form action="{{ route('admin.users.issue-id', $user) }}" method="POST" style="display: inline;">
                                                @csrf
                                                <button type="submit" class="tc-btn tc-btn-success tc-btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.7rem; gap: 0.25rem;" title="Issue Official ID & Mint Digital Card">
                                                    <i data-lucide="shield-check" style="width: 13px; height: 13px;"></i> Issue ID
                                                </button>
                                            </form>
                                        @endif

                                        <!-- Account Access / Password Management Modal Trigger -->
                                        <button type="button" 
                                                @click="activeUserAccess = {
                                                    id: {{ $user->id }},
                                                    name: '{{ addslashes($user->name) }}',
                                                    email: '{{ $user->email }}',
                                                    phone: '{{ addslashes($user->phone ?: 'Not provided') }}',
                                                    systemId: '{{ $user->system_id }}',
                                                    officialId: '{{ $user->official_id ?? '' }}',
                                                    loginId: '{{ $user->official_id ?? $user->system_id }}',
                                                    role: '{{ addslashes($user->role_name ?: ucfirst($user->account_type)) }}',
                                                    accountType: '{{ ucfirst($user->account_type) }}',
                                                    status: '{{ strtoupper($user->status) }}'
                                                }" 
                                                class="tc-btn tc-btn-outline tc-btn-sm" 
                                                style="padding: 0.25rem 0.55rem; font-size: 0.7rem; gap: 0.25rem;" 
                                                title="View or Reset Login Access Credentials">
                                            <i data-lucide="key" style="width: 13px; height: 13px;"></i> Access
                                        </button>

                                        <!-- Suspend / Activate & Soft Delete Buttons -->
                                        @if($user->id !== auth()->id())
                                            <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" style="display: inline;" onsubmit="return confirm('Toggle account status for {{ addslashes($user->name) }}?');">
                                                @csrf
                                                <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.7rem; {{ $user->status === 'active' ? 'color: var(--accent-warning); border-color: rgba(245, 158, 11, 0.4);' : 'color: var(--accent-success); border-color: rgba(16, 185, 129, 0.4);' }}">
                                                    {{ $user->status === 'active' ? 'Suspend' : 'Activate' }}
                                                </button>
                                            </form>

                                            <form action="{{ route('admin.users.destroy', $user) }}" method="POST" style="display: inline;" onsubmit="return confirm('Move account {{ addslashes($user->name) }} to Recycle Bin? All logins and ID access will stop immediately.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="tc-btn tc-btn-danger tc-btn-sm" style="padding: 0.25rem 0.5rem; font-size: 0.7rem;" title="Delete (Move to Recycle Bin)">
                                                    <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span style="font-size: 0.7rem; color: var(--text-subtle); font-style: italic;">Current Session</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                    No user accounts matching the specified filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                <div style="padding: 1rem; border-top: 1px solid var(--border-subtle);">
                    {{ $users->appends(['type' => $accountType, 'status' => $statusFilter ?? 'all', 'role' => $roleSlug ?? 'all', 'search' => $search])->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- User Account Access & Password Reset Modal -->
    <div x-show="activeUserAccess" class="tc-modal-backdrop" style="display: none;" x-cloak>
        <div class="tc-modal" @click.outside="activeUserAccess = null" style="max-width: 500px;">
            <div class="tc-modal-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem;">
                    <i data-lucide="shield-check" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    User Account Access & Security
                </h3>
                <button type="button" @click="activeUserAccess = null" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                    <i data-lucide="x" style="width: 18px; height: 18px;"></i>
                </button>
            </div>

            <div class="tc-modal-body" style="padding: 1.5rem;" x-show="activeUserAccess">
                <div style="background: var(--bg-card-hover); border: 1px solid var(--border-subtle); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem; font-size: 0.85rem; display: flex; flex-direction: column; gap: 0.55rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-muted);">Full Name:</span>
                        <strong style="color: var(--text-main);" x-text="activeUserAccess?.name"></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-muted);">Role / Category:</span>
                        <strong style="color: var(--text-main);" x-text="(activeUserAccess?.role || '') + ' (' + (activeUserAccess?.accountType || '') + ')'"></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-muted);">Login ID (No Hyphens):</span>
                        <strong style="font-family: monospace; color: var(--primary);" x-text="activeUserAccess?.loginId"></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-muted);">Mobile Number:</span>
                        <strong style="color: var(--text-main);" x-text="activeUserAccess?.phone"></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-muted);">Contact Email:</span>
                        <strong style="color: var(--text-main);" x-text="activeUserAccess?.email"></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-muted);">Account Status:</span>
                        <span class="tc-badge tc-badge-success" x-text="activeUserAccess?.status"></span>
                    </div>
                </div>

                <!-- 1-Click Copy Button -->
                <button type="button" @click="copyLoginInfo(activeUserAccess.name, activeUserAccess.loginId, activeUserAccess.phone, '', activeUserAccess.role)" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center; gap: 0.5rem; margin-bottom: 1.25rem;">
                    <i data-lucide="copy" style="width: 16px; height: 16px;"></i>
                    <span x-text="copied ? '✓ Credentials Copied!' : 'Copy Portal Login Details'"></span>
                </button>

                <!-- Set / Reset Password Form -->
                <div style="border-top: 1px solid var(--border-subtle); padding-top: 1.25rem;">
                    <h4 style="font-size: 0.85rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                        <i data-lucide="lock" style="width: 15px; height: 15px; color: var(--accent-warning);"></i>
                        Set / Reset User Password
                    </h4>

                    <form :action="'{{ url('admin/users') }}/' + (activeUserAccess?.id || 0) + '/reset-password'" method="POST">
                        @csrf
                        <div class="tc-form-group">
                            <label class="tc-label">New Password for User <span class="required">*</span></label>
                            <input type="text" name="password" required minlength="6" class="tc-input" placeholder="e.g. Pass@2027 or 02122005">
                        </div>
                        <button type="submit" class="tc-btn tc-btn-outline" style="width: 100%; justify-content: center;">
                            Update User Password
                        </button>
                    </form>
                </div>
            </div>

            <div class="tc-modal-footer" style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem;">
                <a :href="'{{ url('admin/users') }}/' + (activeUserAccess?.id || 0)" class="tc-btn tc-btn-outline tc-btn-sm">
                    Open Full Profile Inspector &rarr;
                </a>
                <button type="button" @click="activeUserAccess = null" class="tc-btn tc-btn-outline tc-btn-sm">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Newly Provisioned User Credentials Popup (Shown ONLY right after adding any role user) -->
    <div x-show="newUserAccess" class="tc-modal-backdrop" style="display: none;" x-cloak>
        <div class="tc-modal" @click.outside="newUserAccess = null" style="max-width: 520px;">
            <div class="tc-modal-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem;">
                    <i data-lucide="key" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    <span>Newly Provisioned User Credentials</span>
                </h3>
                <button type="button" @click="newUserAccess = null" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                    <i data-lucide="x" style="width: 18px; height: 18px;"></i>
                </button>
            </div>

            <div class="tc-modal-body" style="padding: 1.5rem;" x-show="newUserAccess">
                <div style="background: var(--bg-card-hover); border: 1px solid var(--border-subtle); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem;">
                    <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 800; text-transform: uppercase; margin-bottom: 0.65rem;">
                        Provisioned Account Initial Credentials
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.65rem; font-size: 0.875rem;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Full Name:</span>
                            <strong style="color: var(--text-main);" x-text="newUserAccess?.name"></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Role / Category:</span>
                            <strong style="color: var(--text-main);" x-text="(newUserAccess?.role || '') + ' (' + (newUserAccess?.account_type || '') + ')'"></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Login ID (No Hyphens):</span>
                            <strong style="font-family: monospace; color: var(--primary);" x-text="newUserAccess?.login_id"></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Mobile Number:</span>
                            <strong style="color: var(--text-main);" x-text="newUserAccess?.phone"></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Contact Email:</span>
                            <strong style="color: var(--text-main);" x-text="newUserAccess?.email"></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Initial Login Password:</span>
                            <code style="background: rgba(37,99,235,0.15); color: var(--primary); padding: 2px 8px; border-radius: 4px; font-weight: 800;" x-text="newUserAccess?.password"></code>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Account Status:</span>
                            <span class="tc-badge tc-badge-success" x-text="newUserAccess?.status"></span>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 1.25rem;">
                    <button type="button"
                            @click="copyLoginInfo(newUserAccess.name, newUserAccess.login_id, newUserAccess.phone, newUserAccess.password, newUserAccess.role)"
                            class="tc-btn tc-btn-primary"
                            style="width: 100%; justify-content: center; gap: 0.5rem; padding: 0.75rem;">
                        <i data-lucide="copy" style="width: 16px; height: 16px;"></i>
                        <span x-text="copied ? 'Credentials Copied!' : 'Copy Full Login Details'"></span>
                    </button>
                </div>

                <div style="border-top: 1px solid var(--border-subtle); padding-top: 1.15rem;">
                    <form :action="'{{ url('admin/users') }}/' + (newUserAccess?.id || 0) + '/reset-password'" method="POST">
                        @csrf
                        <div class="tc-form-group" style="margin-bottom: 0.75rem;">
                            <label class="tc-label">Set / Reset Password (Optional)</label>
                            <input type="text" name="password" required minlength="6" class="tc-input" placeholder="Enter new password if changing from DOB">
                        </div>
                        <button type="submit" class="tc-btn tc-btn-outline" style="width: 100%; justify-content: center;">Update Password</button>
                    </form>
                </div>
            </div>

            <div class="tc-modal-footer" style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem;">
                <a :href="'{{ url('admin/users') }}/' + (newUserAccess?.id || 0)" class="tc-btn tc-btn-outline tc-btn-sm">
                    Open Full Profile Inspector &rarr;
                </a>
                <button type="button" @click="newUserAccess = null" class="tc-btn tc-btn-outline tc-btn-sm">Close</button>
            </div>
        </div>
    </div>

    <!-- Provision Account Modal (Clean Custom CSS) -->
    <div x-show="openCreateModal" class="tc-modal-backdrop" style="display: none;" x-cloak>
        <div class="tc-modal" @click.outside="openCreateModal = false" style="max-width: 580px;">
            <div class="tc-modal-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem;">
                    <i data-lucide="user-plus" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    Provision University Account
                </h3>
                <button type="button" @click="openCreateModal = false" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                    <i data-lucide="x" style="width: 18px; height: 18px;"></i>
                </button>
            </div>

            <form action="{{ route('admin.users.store') }}" method="POST">
                @csrf
                <div class="tc-modal-body" style="padding: 1.5rem;">
                    <div class="tc-form-group">
                        <label class="tc-label">Full Legal Name <span class="required">*</span></label>
                        <input type="text" name="name" class="tc-input" placeholder="e.g. Dr. Ayesha Siddiqua" required>
                    </div>

                    <div class="tc-grid tc-grid-2">
                        <div class="tc-form-group">
                            <label class="tc-label">Institutional / Primary Email <span class="required">*</span></label>
                            <input type="email" name="email" class="tc-input" placeholder="user@twincampus.edu" required>
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Mobile Number <span class="required">*</span></label>
                            <input type="text" name="phone" class="tc-input" placeholder="+880 1700 000000" required>
                        </div>
                    </div>

                    <div class="tc-grid tc-grid-2">
                        <div class="tc-form-group">
                            <label class="tc-label">Date of Birth <span class="required">*</span></label>
                            <input type="date" name="date_of_birth" x-model="dobInput" @change="onDobChange()" @input="onDobChange()" class="tc-input" required>
                            <span class="tc-help-text">Auto-sets initial password (DDMMYYYY, e.g. 02122005).</span>
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Initial Login Password (DOB) <span class="required">*</span></label>
                            <input type="text" name="password" x-model="passwordInput" class="tc-input" required minlength="6" placeholder="DDMMYYYY (e.g. 02122005)" style="font-family: monospace; font-weight: 800; color: var(--primary);">
                        </div>
                    </div>

                    <div class="tc-grid tc-grid-2">
                        <div class="tc-form-group">
                            <label class="tc-label">Account Type <span class="required">*</span></label>
                            <select name="account_type" class="tc-select" required>
                                <option value="student">Student</option>
                                <option value="faculty">Faculty Member</option>
                                <option value="staff">Staff Personnel</option>
                                <option value="admin">Administrator</option>
                                <option value="alumni">Alumni</option>
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Primary RBAC Role <span class="required">*</span></label>
                            <select name="role_id" class="tc-select" required>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Department / Academic Unit</label>
                        <select name="department_id" class="tc-select">
                            <option value="">Central University / Institutional Wide</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }} ({{ $dept->code }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="tc-modal-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem;">
                    <button type="button" @click="openCreateModal = false" class="tc-btn tc-btn-outline">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-primary">Provision Account</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
