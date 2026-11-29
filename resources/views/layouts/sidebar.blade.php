<aside class="tc-sidebar">
    <!-- Brand Header -->
    <div class="tc-brand">
        <div class="tc-brand-logo">
            <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus Logo" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;">
        </div>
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

        @php
            $navUser = auth()->user();
            $isAdminNav = !$navUser->isStudent() && ($navUser->isAdmin() || $navUser->hasRole(['academic-officer', 'examination-controller', 'accounts-officer']));
        @endphp

        @if($isAdminNav)
            <!-- Institutional Academic & Treasury Oversight (For Super Admin & Officers) -->
            <div class="tc-nav-section-title">Academic Oversight</div>
            <a href="{{ route('routine.index') }}" class="tc-nav-link {{ request()->routeIs('routine.*') ? 'active' : '' }}">
                <i data-lucide="calendar" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Master Class Routine</span>
            </a>

            <a href="{{ route('courses.index') }}" class="tc-nav-link {{ request()->routeIs('courses.*') ? 'active' : '' }}">
                <i data-lucide="book-marked" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Courses &amp; Enrollments</span>
            </a>

            <a href="{{ route('examinations.index') }}" class="tc-nav-link {{ request()->routeIs('examinations.*') || request()->routeIs('academic.transcript') ? 'active' : '' }}">
                <i data-lucide="award" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Exams &amp; Results Ledger</span>
            </a>

            <a href="{{ route('student-info.index') }}" class="tc-nav-link {{ request()->routeIs('student-info.*') ? 'active' : '' }}">
                <i data-lucide="user-search" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Student Info</span>
            </a>

            @if($navUser->hasRole('examination-controller') && !($navUser->isAdmin() || $navUser->hasRole(['department-head', 'dean', 'registrar', 'admission-officer', 'accounts-officer'])))
                <a href="{{ route('admin.exam-permissions.index') }}" class="tc-nav-link {{ request()->routeIs('admin.exam-permissions.*') ? 'active' : '' }}">
                    <i data-lucide="qr-code" class="tc-nav-icon"></i>
                    <span class="tc-sidebar-text">Exam Permissions</span>
                </a>
            @endif

            <div class="tc-nav-section-title">Treasury &amp; Accounts</div>
            <a href="{{ route('finance.index') }}" class="tc-nav-link {{ request()->routeIs('finance.*') ? 'active' : '' }}">
                <i data-lucide="banknote" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Daily Payments &amp; Dues</span>
                @php
                    $dueCountNav = \App\Models\StudentInvoice::where('due_amount', '>', 0)->count();
                @endphp
                @if($dueCountNav > 0)
                    <span class="tc-sidebar-badge tc-badge tc-badge-warning">{{ $dueCountNav }}</span>
                @endif
            </a>
        @elseif($navUser->isFaculty())
            <!-- Faculty Academic Operations -->
            <div class="tc-nav-section-title">Faculty Operations</div>
            <a href="{{ route('routine.index') }}" class="tc-nav-link {{ request()->routeIs('routine.*') ? 'active' : '' }}">
                <i data-lucide="calendar" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Teaching Routine &amp; Rooms</span>
            </a>

            <a href="{{ route('courses.index') }}" class="tc-nav-link {{ request()->routeIs('courses.*') ? 'active' : '' }}">
                <i data-lucide="book-marked" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Assigned Courses</span>
            </a>

            <a href="{{ route('faculty.results.index') }}" class="tc-nav-link {{ request()->routeIs('faculty.results.*') ? 'active' : '' }}">
                <i data-lucide="file-spreadsheet" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Result Publishing (100M)</span>
            </a>

            <a href="{{ route('student-info.index') }}" class="tc-nav-link {{ request()->routeIs('student-info.*') ? 'active' : '' }}">
                <i data-lucide="user-search" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Student Info</span>
            </a>
        @elseif($navUser->isStudent())
            <!-- Student Academic & ERP Modules -->
            <div class="tc-nav-section-title">Student Portal</div>
            <a href="{{ route('student.waiver-info') }}" class="tc-nav-link {{ request()->routeIs('student.waiver-info') ? 'active' : '' }}">
                <i data-lucide="percent" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Waiver Info</span>
            </a>

            <a href="{{ route('student.cost-package') }}" class="tc-nav-link {{ request()->routeIs('student.cost-package') ? 'active' : '' }}">
                <i data-lucide="package" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Cost Package</span>
            </a>

            <a href="{{ route('student.semester-schedule') }}" class="tc-nav-link {{ request()->routeIs('student.semester-schedule') ? 'active' : '' }}">
                <i data-lucide="calendar-days" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Semester Schedule</span>
            </a>

            <a href="{{ route('student.semester-registration') }}" class="tc-nav-link {{ request()->routeIs('student.semester-registration*') ? 'active' : '' }}">
                <i data-lucide="clipboard-check" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Semester Registration</span>
            </a>

            <a href="{{ route('student.result') }}" class="tc-nav-link {{ request()->routeIs('student.result') ? 'active' : '' }}">
                <i data-lucide="award" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Result</span>
            </a>

            <a href="{{ route('student.course-plan') }}" class="tc-nav-link {{ request()->routeIs('student.course-plan') ? 'active' : '' }}">
                <i data-lucide="book-open-check" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Course Plan / Syllabus</span>
            </a>

            <a href="{{ route('student.admit-card') }}" class="tc-nav-link {{ request()->routeIs('student.admit-card*') ? 'active' : '' }}">
                <i data-lucide="qr-code" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Admit Card / Permission</span>
            </a>

            <div class="tc-nav-section-title">Student Accounts</div>
            <a href="{{ route('student.payable-list') }}" class="tc-nav-link {{ request()->routeIs('student.payable-list') ? 'active' : '' }}">
                <i data-lucide="receipt" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Payable List</span>
            </a>

            <a href="{{ route('student.payment-information') }}" class="tc-nav-link {{ request()->routeIs('student.payment-information') ? 'active' : '' }}">
                <i data-lucide="credit-card" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Payment Information</span>
            </a>

            <a href="{{ route('student.financial-summary') }}" class="tc-nav-link {{ request()->routeIs('student.financial-summary') ? 'active' : '' }}">
                <i data-lucide="bar-chart-3" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Financial Summary</span>
            </a>

            <a href="{{ route('student.financial-details') }}" class="tc-nav-link {{ request()->routeIs('student.financial-details') ? 'active' : '' }}">
                <i data-lucide="file-text" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Financial Details</span>
            </a>

            <div class="tc-nav-section-title">Campus Operations</div>
            <a href="{{ route('routine.index') }}" class="tc-nav-link {{ request()->routeIs('routine.*') ? 'active' : '' }}">
                <i data-lucide="calendar" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Class Routine</span>
            </a>

            <a href="{{ route('examinations.index') }}" class="tc-nav-link {{ request()->routeIs('examinations.*') || request()->routeIs('academic.transcript') ? 'active' : '' }}">
                <i data-lucide="scroll-text" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Exams &amp; Transcripts</span>
            </a>

            <a href="{{ route('finance.index') }}" class="tc-nav-link {{ request()->routeIs('finance.*') ? 'active' : '' }}">
                <i data-lucide="banknote" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Fee Invoices</span>
            </a>
        @endif

        <!-- Administrative & Management Modules (Only for Authorized Personnel) -->
        @if(auth()->user()->isAdmin() || auth()->user()->hasRole(['department-head', 'dean', 'registrar', 'admission-officer', 'accounts-officer']))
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

            @if(!$isAdminNav && !$navUser->isFaculty())
                <a href="{{ route('student-info.index') }}" class="tc-nav-link {{ request()->routeIs('student-info.*') ? 'active' : '' }}">
                    <i data-lucide="user-search" class="tc-nav-icon"></i>
                    <span class="tc-sidebar-text">Student Info</span>
                </a>
            @endif

            <a href="{{ route('admin.admissions.index') }}" class="tc-nav-link {{ request()->routeIs('admin.admissions.*') ? 'active' : '' }}">
                <i data-lucide="user-plus" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Admissions</span>
            </a>

            <a href="{{ route('admin.academics.index') }}" class="tc-nav-link {{ request()->routeIs('admin.academics.*') ? 'active' : '' }}">
                <i data-lucide="graduation-cap" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Curricula & Depts</span>
            </a>

            <a href="{{ route('admin.erp-controls.index') }}" class="tc-nav-link {{ request()->routeIs('admin.erp-controls.*') ? 'active' : '' }}">
                <i data-lucide="sliders-horizontal" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">ERP &amp; Reg. Controls</span>
            </a>

            @if(auth()->user()->hasAnyRole(['super-admin', 'department-head']))
                <a href="{{ route('admin.faculty-courses.index') }}" class="tc-nav-link {{ request()->routeIs('admin.faculty-courses.*') ? 'active' : '' }}">
                    <i data-lucide="book-plus" class="tc-nav-icon"></i>
                    <span class="tc-sidebar-text">Faculty Course Allocation</span>
                </a>

                <a href="{{ route('student.semester-registration') }}" class="tc-nav-link {{ request()->routeIs('student.semester-registration*') ? 'active' : '' }}">
                    <i data-lucide="clipboard-check" class="tc-nav-icon"></i>
                    <span class="tc-sidebar-text">Semester Registration</span>
                </a>
            @endif

            <a href="{{ route('admin.exam-permissions.index') }}" class="tc-nav-link {{ request()->routeIs('admin.exam-permissions.*') ? 'active' : '' }}">
                <i data-lucide="qr-code" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Exam Permissions</span>
                @php
                    $pendingPermCount = \App\Models\ExamPermission::where('status', 'pending')->count();
                @endphp
                @if($pendingPermCount > 0)
                    <span class="tc-sidebar-badge tc-badge tc-badge-warning">{{ $pendingPermCount }}</span>
                @endif
            </a>

            <a href="{{ route('faculty.results.index') }}" class="tc-nav-link {{ request()->routeIs('faculty.results.*') ? 'active' : '' }}">
                <i data-lucide="file-spreadsheet" class="tc-nav-icon"></i>
                <span class="tc-sidebar-text">Result Publishing (100M)</span>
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
        <a href="{{ route('notices.index') }}" class="tc-nav-link {{ request()->routeIs('notices.*') ? 'active' : '' }}">
            <i data-lucide="bell" class="tc-nav-icon"></i>
            <span class="tc-sidebar-text">University Notices</span>
        </a>
    </nav>
</aside>

