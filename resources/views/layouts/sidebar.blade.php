<aside class="tc-sidebar">
    <!-- Brand Header -->
    <div class="tc-brand">
        <div class="tc-brand-logo">TC</div>
        <div class="tc-brand-title tc-sidebar-text">
            <span>TWIN CAMPUS</span>
            <span class="tc-brand-sub">University OS</span>
        </div>
        <button id="sidebar-toggle-btn" class="tc-btn tc-btn-outline tc-btn-sm" style="margin-left: auto; padding: 0.25rem; border: none; color: var(--text-muted);" title="Toggle Sidebar">
            <i data-lucide="panel-left-close" style="width: 18px; height: 18px;"></i>
        </button>
    </div>

    <!-- Navigation Menu -->
    <nav class="tc-nav-menu">
        <!-- Overview -->
        <div class="tc-nav-section-title">Core Operating Center</div>
        <a href="{{ route('dashboard') }}" class="tc-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i data-lucide="layout-dashboard" class="tc-nav-icon"></i>
            <span class="tc-sidebar-text">Dashboard</span>
        </a>

        <a href="{{ route('digital-twin.index') }}" class="tc-nav-link {{ request()->routeIs('digital-twin.*') ? 'active' : '' }}">
            <i data-lucide="map" class="tc-nav-icon"></i>
            <span class="tc-sidebar-text">Digital Twin Campus</span>
            <span class="tc-sidebar-badge tc-badge tc-badge-info">2D Live</span>
        </a>

        <!-- Identity & Profile -->
        <div class="tc-nav-section-title">Digital Identity</div>
        <a href="{{ route('profile.index') }}" class="tc-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
            <i data-lucide="user-check" class="tc-nav-icon"></i>
            <span class="tc-sidebar-text">Official Profile</span>
            @if(auth()->user()->isProfileApproved())
                <span class="tc-sidebar-badge tc-badge tc-badge-success">Verified</span>
            @elseif(auth()->user()->profile_completion_status === 'submitted')
                <span class="tc-sidebar-badge tc-badge tc-badge-info">Review</span>
            @elseif(auth()->user()->profile_completion_status === 'correction_required')
                <span class="tc-sidebar-badge tc-badge tc-badge-danger">Fix</span>
            @else
                <span class="tc-sidebar-badge tc-badge tc-badge-warning">Incomplete</span>
            @endif
        </a>

        <a href="{{ route('digital-id.index') }}" class="tc-nav-link {{ request()->routeIs('digital-id.*') ? 'active' : '' }}">
            <i data-lucide="credit-card" class="tc-nav-icon"></i>
            <span class="tc-sidebar-text">Digital ID Card</span>
        </a>

        <a href="{{ route('face-auth.index') }}" class="tc-nav-link {{ request()->routeIs('face-auth.*') ? 'active' : '' }}">
            <i data-lucide="scan-face" class="tc-nav-icon"></i>
            <span class="tc-sidebar-text">Face Verification</span>
            @if(auth()->user()->face_auth_enabled)
                <span class="tc-sidebar-badge tc-badge tc-badge-success">Active</span>
            @else
                <span class="tc-sidebar-badge tc-badge tc-badge-neutral">Optional</span>
            @endif
        </a>

        <!-- Academic Operations -->
        <div class="tc-nav-section-title">Academic Operations</div>
        <a href="{{ route('routine.index') }}" class="tc-nav-link {{ request()->routeIs('routine.*') ? 'active' : '' }}">
            <i data-lucide="calendar" class="tc-nav-icon"></i>
            <span class="tc-sidebar-text">Class Routine</span>
        </a>

        <a href="{{ route('attendance.index') }}" class="tc-nav-link {{ request()->routeIs('attendance.*') ? 'active' : '' }}">
            <i data-lucide="qr-code" class="tc-nav-icon"></i>
            <span class="tc-sidebar-text">Attendance Portal</span>
        </a>

        <a href="{{ route('courses.index') }}" class="tc-nav-link {{ request()->routeIs('courses.*') ? 'active' : '' }}">
            <i data-lucide="book-marked" class="tc-nav-icon"></i>
            <span class="tc-sidebar-text">Courses & Registration</span>
        </a>

        <a href="{{ route('examinations.index') }}" class="tc-nav-link {{ request()->routeIs('examinations.*') ? 'active' : '' }}">
            <i data-lucide="award" class="tc-nav-icon"></i>
            <span class="tc-sidebar-text">Exams & Transcripts</span>
        </a>

        <a href="{{ route('finance.index') }}" class="tc-nav-link {{ request()->routeIs('finance.*') ? 'active' : '' }}">
            <i data-lucide="banknote" class="tc-nav-icon"></i>
            <span class="tc-sidebar-text">Fees & Payments</span>
        </a>

        <!-- Administrative & Management Modules (Only for Authorized Personnel) -->
        @if(auth()->user()->isAdmin() || auth()->user()->hasRole(['department-head', 'dean', 'registrar', 'admission-officer', 'accounts-officer', 'hr-manager']))
            <div class="tc-nav-section-title">Institutional Governance</div>
            
            <a href="{{ route('admin.profile-approvals.index') }}" class="tc-nav-link {{ request()->routeIs('admin.profile-approvals.*') ? 'active' : '' }}">
                <i data-lucide="shield-check" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Profile Approvals</span>
                @php
                    $pendingCount = \App\Models\ProfileSubmission::whereIn('status', ['submitted', 'under_review'])->count();
                @endphp
                @if($pendingCount > 0)
                    <span class="tc-sidebar-badge tc-badge tc-badge-warning">{{ $pendingCount }}</span>
                @endif
            </a>

            <a href="{{ route('admin.users.index') }}" class="tc-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <i data-lucide="users" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">User Accounts</span>
            </a>

            <a href="{{ route('admin.admissions.index') }}" class="tc-nav-link {{ request()->routeIs('admin.admissions.*') ? 'active' : '' }}">
                <i data-lucide="user-plus" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Admissions</span>
            </a>

            <a href="{{ route('admin.academics.index') }}" class="tc-nav-link {{ request()->routeIs('admin.academics.*') ? 'active' : '' }}">
                <i data-lucide="graduation-cap" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Curricula & Depts</span>
            </a>

            <a href="{{ route('admin.facilities.index') }}" class="tc-nav-link {{ request()->routeIs('admin.facilities.*') ? 'active' : '' }}">
                <i data-lucide="building-2" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Campus Facilities</span>
            </a>

            <a href="{{ route('admin.intelligence.index') }}" class="tc-nav-link {{ request()->routeIs('admin.intelligence.*') ? 'active' : '' }}">
                <i data-lucide="trending-up" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Student Intelligence</span>
            </a>

            <a href="{{ route('admin.settings.index') }}" class="tc-nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                <i data-lucide="settings" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">System & Security</span>
            </a>

            <a href="{{ route('admin.recycle-bin.index') }}" class="tc-nav-link {{ request()->routeIs('admin.recycle-bin.*') ? 'active' : '' }}">
                <i data-lucide="trash-2" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Recycle Bin</span>
                @php
                    $binCount = \App\Models\RecycleBinEntry::count();
                @endphp
                @if($binCount > 0)
                    <span class="tc-sidebar-badge tc-badge tc-badge-danger">{{ $binCount }}</span>
                @endif
            </a>
        @endif

        <div class="tc-nav-section-title">Support & Services</div>
        <a href="{{ route('support.index') }}" class="tc-nav-link {{ request()->routeIs('support.*') ? 'active' : '' }}">
            <i data-lucide="life-buoy" class="tc-nav-icon"></i>
            <span class="tc-sidebar-text">Tickets & Grievances</span>
        </a>

        <a href="{{ route('notices.index') }}" class="tc-nav-link {{ request()->routeIs('notices.*') ? 'active' : '' }}">
            <i data-lucide="bell" class="tc-nav-icon"></i>
            <span class="tc-sidebar-text">University Notices</span>
        </a>
    </nav>

    <!-- User Profile Badge Footer -->
    <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; gap: 0.75rem;">
        @if(auth()->user()->avatar_url)
            <img src="{{ asset(auth()->user()->avatar_url) }}" alt="{{ auth()->user()->name }}" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover; flex-shrink: 0;">
        @else
            <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.85rem; flex-shrink: 0;">
                {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
            </div>
        @endif
        <div class="tc-sidebar-text" style="flex: 1; min-width: 0;">
            <div style="font-size: 0.85rem; font-weight: 700; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                {{ auth()->user()->name }}
            </div>
            <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 500;">
                {{ auth()->user()->role_name }}
            </div>
        </div>
    </div>
</aside>

