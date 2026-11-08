@extends('layouts.app')

@section('title', 'Institutional Profile Approvals Center')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Profile Verification & Approval Center
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Official identity issuance and strict one-time approval policy management
            </p>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div style="display: flex; gap: 0.5rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.5rem;">
        <a href="{{ route('admin.profile-approvals.index', ['status' => 'pending']) }}" class="tc-btn {{ $status === 'pending' ? 'tc-btn-primary' : 'tc-btn-outline' }} tc-btn-sm">
            Pending Review ({{ $counts['pending'] }})
        </a>
        <a href="{{ route('admin.profile-approvals.index', ['status' => 'correction_required']) }}" class="tc-btn {{ $status === 'correction_required' ? 'tc-btn-danger' : 'tc-btn-outline' }} tc-btn-sm">
            Correction Active ({{ $counts['correction_required'] }})
        </a>
        <a href="{{ route('admin.profile-approvals.index', ['status' => 'approved']) }}" class="tc-btn {{ $status === 'approved' ? 'tc-btn-success' : 'tc-btn-outline' }} tc-btn-sm">
            Approved & Verified ({{ $counts['approved'] }})
        </a>
        <a href="{{ route('admin.profile-approvals.index', ['status' => 'all']) }}" class="tc-btn {{ $status === 'all' ? 'tc-btn-secondary' : 'tc-btn-outline' }} tc-btn-sm">
            All Records ({{ $counts['all'] }})
        </a>
    </div>

    <!-- Submissions Table Card -->
    <div class="tc-card">
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Applicant</th>
                            <th>Role / Type</th>
                            <th>Department</th>
                            <th>Submission Cycle</th>
                            <th>Status</th>
                            <th>Date Submitted</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($submissions as $sub)
                            <tr>
                                <td>
                                    <div style="font-weight: 700; color: var(--text-main);">{{ $sub->user->name }}</div>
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
                                        <span class="tc-badge tc-badge-danger">Correction Active</span>
                                    @elseif($sub->status === 'approved')
                                        <span class="tc-badge tc-badge-success">Approved & Locked</span>
                                    @else
                                        <span class="tc-badge tc-badge-neutral">{{ ucfirst($sub->status) }}</span>
                                    @endif
                                </td>
                                <td style="font-size: 0.8rem; color: var(--text-subtle);">
                                    {{ $sub->created_at->format('M d, Y g:i A') }}
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('admin.profile-approvals.show', $sub) }}" class="tc-btn tc-btn-primary tc-btn-sm">
                                        Inspect & Verify &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                    No profile submissions found under this filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="padding: 1rem 1.5rem; border-top: 1px solid var(--border-subtle);">
                {{ $submissions->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

