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
            <div style="display: flex; gap: 0.75rem;">
                <a href="{{ route('admin.profile-approvals.index') }}" class="tc-btn tc-btn-primary">
                    <i data-lucide="shield-check" style="width: 18px; height: 18px;"></i>
                    Profile Approvals ({{ $stats['pending_profile_approvals'] }})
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

        <!-- Total Revenue Collected -->
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                <i data-lucide="wallet" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Fee Collections</div>
                <div class="tc-stat-value">৳{{ number_format($stats['total_collected_fees']) }}</div>
                <div class="tc-stat-sub">Current semester collections</div>
            </div>
        </div>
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
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

