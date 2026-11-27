@extends('layouts.app')

@section('title', 'University Administration Command Center')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Welcome Banner -->
    <div class="tc-card" style="background: linear-gradient(135deg, var(--secondary) 0%, #1E2D4A 100%); color: #FFFFFF; border: none;">
        <div class="tc-card-body" style="padding: 2rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: gap;">
            <div>
                <span class="tc-badge tc-badge-info" style="margin-bottom: 0.6rem;">INSTITUTIONAL COMMAND CENTER</span>
                <h1 style="font-size: 1.75rem; font-weight: 800; letter-spacing: -0.5px;">
                    Welcome, {{ auth()->user()->name }}
                </h1>
                <p style="color: #94A3B8; font-size: 0.9rem; margin-top: 0.25rem;">
                    Institutional Overview & Digital Operations &bull; {{ \App\Models\SystemSetting::get('academic_semester', 'Spring 2027') }} &bull; Session {{ \App\Models\SystemSetting::get('academic_year', '2027') }}
                </p>
            </div>
            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <a href="{{ route('finance.index') }}" class="tc-btn tc-btn-primary">
                    <i data-lucide="banknote" style="width: 18px; height: 18px;"></i>
                    Treasury &amp; Daily Payments
                </a>
                <a href="{{ route('admin.users.index') }}" class="tc-btn tc-btn-outline" style="border-color: rgba(255,255,255,0.3); color: white;">
                    <i data-lucide="users" style="width: 18px; height: 18px;"></i>
                    All-Role Directory
                </a>
                <a href="{{ route('admin.profile-approvals.index') }}" class="tc-btn tc-btn-outline" style="border-color: rgba(255,255,255,0.3); color: white;">
                    <i data-lucide="shield-check" style="width: 18px; height: 18px;"></i>
                    Approvals ({{ $stats['pending_profile_approvals'] }})
                </a>
            </div>
        </div>
    </div>

    <!-- Stat Metrics Grid -->
    <div class="tc-grid tc-grid-4">
        <!-- Students -->
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="graduation-cap" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Total Students</div>
                <div class="tc-stat-value">{{ number_format($stats['total_students']) }}</div>
                <div class="tc-stat-sub">Active institutional enrollments</div>
            </div>
        </div>

        <!-- Faculty -->
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(13, 148, 136, 0.12); color: #0D9488;">
                <i data-lucide="users" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Faculty Members</div>
                <div class="tc-stat-value">{{ number_format($stats['total_faculty']) }}</div>
                <div class="tc-stat-sub">Across {{ $stats['total_departments'] }} Departments</div>
            </div>
        </div>

        <!-- Pending Profile Reviews -->
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: #F59E0B;">
                <i data-lucide="clock" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Pending Profiles</div>
                <div class="tc-stat-value" style="color: #F59E0B;">{{ number_format($stats['pending_profile_approvals']) }}</div>
                <div class="tc-stat-sub">Awaiting verification & ID issue</div>
            </div>
        </div>

        <!-- Total Revenue Collected & Today's Daily Payments -->
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                <i data-lucide="wallet" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Today's Payments / Total</div>
                <div class="tc-stat-value" style="color: var(--accent-success);">৳{{ number_format($stats['today_collected_fees'] ?? 0) }}</div>
                <div class="tc-stat-sub">{{ $stats['today_payments_count'] ?? 0 }} today &bull; Total: ৳{{ number_format($stats['total_collected_fees']) }}</div>
            </div>
        </div>
    </div>

    <!-- Role & Financial Oversight Quick Access Row -->
    <div class="tc-grid tc-grid-4">
        <a href="{{ route('admin.users.index', ['type' => 'student']) }}" class="tc-card" style="padding: 1.15rem; text-decoration: none; border-left: 4px solid var(--primary);">
            <div style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Students &amp; Records</div>
            <div style="font-size: 1.05rem; font-weight: 800; color: var(--text-main); margin-top: 2px;">{{ $stats['total_students'] }} Enrolled Students</div>
            <div style="font-size: 0.76rem; color: var(--primary); margin-top: 4px; font-weight: 600;">Inspect profiles, courses &amp; status &rarr;</div>
        </a>

        <a href="{{ route('examinations.index') }}" class="tc-card" style="padding: 1.15rem; text-decoration: none; border-left: 4px solid #7C3AED;">
            <div style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Results &amp; Transcripts</div>
            <div style="font-size: 1.05rem; font-weight: 800; color: var(--text-main); margin-top: 2px;">CGPA &amp; Grade Sheets</div>
            <div style="font-size: 0.76rem; color: #7C3AED; margin-top: 4px; font-weight: 600;">Inspect student results &amp; transcripts &rarr;</div>
        </a>

        <a href="{{ route('finance.index', ['tab' => 'dues', 'due_filter' => 'has_due']) }}" class="tc-card" style="padding: 1.15rem; text-decoration: none; border-left: 4px solid var(--accent-danger);">
            <div style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Student Due Receivables</div>
            <div style="font-size: 1.05rem; font-weight: 800; color: var(--accent-danger); margin-top: 2px;">৳{{ number_format($stats['total_due_fees']) }}</div>
            <div style="font-size: 0.76rem; color: var(--text-muted); margin-top: 4px; font-weight: 600;">{{ $stats['due_students_count'] ?? 0 }} student(s) owe fees &rarr;</div>
        </a>

        <a href="{{ route('admin.users.index', ['type' => 'faculty']) }}" class="tc-card" style="padding: 1.15rem; text-decoration: none; border-left: 4px solid #0D9488;">
            <div style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Faculty &amp; Staff Directory</div>
            <div style="font-size: 1.05rem; font-weight: 800; color: var(--text-main); margin-top: 2px;">{{ $stats['total_faculty'] }} Faculty &bull; {{ $stats['total_employees'] }} Admin/Staff</div>
            <div style="font-size: 0.76rem; color: #0D9488; margin-top: 4px; font-weight: 600;">View all roles &amp; sections &rarr;</div>
        </a>
    </div>

    <!-- Main Content Split (Pending Profiles & Financial Overview) -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;" @media(max-width:1024px){grid-template-columns:1fr;}>
        <!-- Pending Profile Approvals Queue -->
        <div class="tc-card">
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="shield-alert" style="width: 20px; height: 20px; color: var(--primary);"></i>
                    Verification Queue (One-Time Approval Policy)
                </h2>
                <a href="{{ route('admin.profile-approvals.index') }}" class="tc-btn tc-btn-outline tc-btn-sm">
                    View All ({{ $stats['pending_profile_approvals'] }})
                </a>
            </div>
            <div class="tc-card-body" style="padding: 0;">
                <div class="tc-table-responsive">
                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Applicant</th>
                                <th>Type</th>
                                <th>Department</th>
                                <th>Submission #</th>
                                <th>Status</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentSubmissions as $sub)
                                <tr>
                                    <td>
                                        <div style="font-weight: 700;">{{ $sub->user->name }}</div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $sub->user->email }}</div>
                                    </td>
                                    <td>
                                        <span class="tc-badge tc-badge-neutral">{{ ucfirst($sub->profile_type) }}</span>
                                    </td>
                                    <td>
                                        {{ $sub->user->department?->code ?? 'General' }}
                                    </td>
                                    <td>
                                        <span style="font-family: monospace; font-weight: 700;">Cycle {{ $sub->submission_number }}</span>
                                    </td>
                                    <td>
                                        @if($sub->status === 'submitted')
                                            <span class="tc-badge tc-badge-info">Submitted</span>
                                        @elseif($sub->status === 'under_review')
                                            <span class="tc-badge tc-badge-warning">In Review</span>
                                        @elseif($sub->status === 'correction_required')
                                            <span class="tc-badge tc-badge-danger">Correction Req</span>
                                        @else
                                            <span class="tc-badge tc-badge-success">Approved</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right;">
                                        <a href="{{ route('admin.profile-approvals.show', $sub) }}" class="tc-btn tc-btn-primary tc-btn-sm">
                                            Review & Issue ID
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                        No pending profiles in queue. All submissions verified.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Campus Infrastructure & Financial Overview -->
        <div class="tc-card">
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="building" style="width: 20px; height: 20px; color: var(--primary);"></i>
                    Campus Infrastructure
                </h2>
            </div>
            <div class="tc-card-body">
                <div style="margin-bottom: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 0.35rem;">
                        <span style="font-weight: 600;">Campus Buildings</span>
                        <span style="font-weight: 700;">{{ $stats['total_buildings'] }} Active</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 0.35rem;">
                        <span style="font-weight: 600;">Classrooms & Laboratories</span>
                        <span style="font-weight: 700;">{{ $stats['total_rooms'] }} Rooms</span>
                    </div>
                </div>

                <!-- Financial Status -->
                <div style="margin-top: 1.25rem; padding-top: 1.25rem; border-top: 1px solid var(--border-subtle);">
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.5rem;">
                        Financial Reconciliation
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.4rem; font-size: 0.85rem;">
                        <span>Collected:</span>
                        <strong style="color: var(--accent-success);">৳{{ number_format($stats['total_collected_fees']) }}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem;">
                        <span>Outstanding Dues:</span>
                        <strong style="color: var(--accent-danger);">৳{{ number_format($stats['total_due_fees']) }}</strong>
                    </div>
                    <a href="{{ route('finance.index') }}" class="tc-btn tc-btn-primary tc-btn-sm" style="width: 100%; justify-content: center; margin-top: 1rem;">
                        Open Treasury &amp; Daily Payments &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Treasury Split: Recent Daily Payments & Outstanding Student Dues -->
    <div class="tc-grid tc-grid-2">
        <!-- Recent Daily Payments -->
        <div class="tc-card">
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="receipt" style="width: 18px; height: 18px; color: var(--accent-success);"></i>
                    Recent Student Payments
                </h2>
                <a href="{{ route('finance.index', ['tab' => 'daily']) }}" class="tc-btn tc-btn-outline tc-btn-sm">Daily Ledger &rarr;</a>
            </div>
            <div class="tc-card-body" style="padding: 0;">
                <div class="tc-table-responsive">
                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Method</th>
                                <th>Date</th>
                                <th style="text-align: right;">Paid</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentPayments as $rp)
                                <tr>
                                    <td>
                                        <div style="font-weight: 700;">{{ $rp->student?->name ?? 'N/A' }}</div>
                                        <div style="font-size: 0.72rem; font-family: monospace; color: var(--text-muted);">{{ $rp->receipt_number }}</div>
                                    </td>
                                    <td><span class="tc-badge tc-badge-neutral" style="text-transform: uppercase;">{{ $rp->payment_method }}</span></td>
                                    <td style="font-size: 0.78rem; color: var(--text-muted);">{{ ($rp->payment_date ?? $rp->created_at)?->format('M d, h:i A') }}</td>
                                    <td style="text-align: right; font-family: monospace; font-weight: 800; color: var(--accent-success);">৳{{ number_format($rp->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">No payments recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Students with Outstanding Due -->
        <div class="tc-card">
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="alert-circle" style="width: 18px; height: 18px; color: var(--accent-danger);"></i>
                    Students With Outstanding Tuition Due
                </h2>
                <a href="{{ route('finance.index', ['tab' => 'dues', 'due_filter' => 'has_due']) }}" class="tc-btn tc-btn-outline tc-btn-sm">All Dues &rarr;</a>
            </div>
            <div class="tc-card-body" style="padding: 0;">
                <div class="tc-table-responsive">
                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Invoice</th>
                                <th>Due Amount</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dueInvoices ?? [] as $di)
                                <tr>
                                    <td>
                                        <div style="font-weight: 700;">{{ $di->student?->name ?? 'N/A' }}</div>
                                        <div style="font-size: 0.72rem; font-family: monospace; color: var(--text-muted);">{{ $di->student?->official_id ?? $di->student?->system_id }}</div>
                                    </td>
                                    <td style="font-family: monospace; font-size: 0.78rem;">{{ $di->invoice_number }}</td>
                                    <td style="font-family: monospace; font-weight: 800; color: var(--accent-danger);">৳{{ number_format($di->due_amount, 2) }}</td>
                                    <td style="text-align: right;">
                                        <a href="{{ route('finance.invoice', $di) }}" class="tc-btn tc-btn-outline tc-btn-sm">Collect</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" style="text-align: center; padding: 1.5rem; color: var(--accent-success); font-weight: 600;">All student invoices are currently paid &amp; cleared.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

