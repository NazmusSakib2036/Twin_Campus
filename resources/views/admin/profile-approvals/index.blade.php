@extends('layouts.app')

@section('title', 'Institutional Profile Approvals Center')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;" x-data="{ unlockUser: null }">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Institutional Governance</span>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">Profile Approvals</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Profile Verification, Edit Permissions & Approval Center
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Review profile submissions, edit modification requests, and manage edit permissions across <strong>all university roles</strong> (Students, Faculty, Staff, Admin, Guardians, Alumni).
            </p>
        </div>
    </div>

    <!-- Role / Account Type Filter Strip -->
    <div class="tc-card" style="padding: 0.85rem 1.15rem;">
        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-right: 0.25rem;">Filter by Role:</span>
            @php
                $rolesList = [
                    'all' => 'All Roles',
                    'student' => 'Students',
                    'faculty' => 'Faculty / Teachers',
                    'staff' => 'Staff',
                    'admin' => 'Administrators & Officers',
                    'guardian' => 'Guardians',
                    'alumni' => 'Alumni',
                ];
            @endphp
            @foreach($rolesList as $rKey => $rLabel)
                <a href="{{ route('admin.profile-approvals.index', ['status' => $status, 'role' => $rKey]) }}"
                   class="tc-btn {{ $roleFilter === $rKey ? 'tc-btn-primary' : 'tc-btn-outline' }} tc-btn-sm"
                   style="border-radius: 20px; font-size: 0.75rem; padding: 0.3rem 0.8rem;">
                    {{ $rLabel }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Status Filter Tabs -->
    <div style="display: flex; gap: 0.5rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.65rem; flex-wrap: wrap;">
        <a href="{{ route('admin.profile-approvals.index', ['status' => 'pending', 'role' => $roleFilter]) }}" class="tc-btn {{ $status === 'pending' ? 'tc-btn-primary' : 'tc-btn-outline' }} tc-btn-sm">
            Pending Review ({{ $counts['pending'] }})
        </a>
        <a href="{{ route('admin.profile-approvals.index', ['status' => 'edit_requests', 'role' => $roleFilter]) }}" class="tc-btn {{ $status === 'edit_requests' ? 'tc-btn-warning' : 'tc-btn-outline' }} tc-btn-sm">
            Edit Requests ({{ $counts['edit_requests_total'] }})
        </a>
        <a href="{{ route('admin.profile-approvals.index', ['status' => 'correction_required', 'role' => $roleFilter]) }}" class="tc-btn {{ $status === 'correction_required' ? 'tc-btn-danger' : 'tc-btn-outline' }} tc-btn-sm">
            Correction Active ({{ $counts['correction_required'] }})
        </a>
        <a href="{{ route('admin.profile-approvals.index', ['status' => 'approved', 'role' => $roleFilter]) }}" class="tc-btn {{ $status === 'approved' ? 'tc-btn-success' : 'tc-btn-outline' }} tc-btn-sm">
            Approved & Verified ({{ $counts['approved'] }})
        </a>
        <a href="{{ route('admin.profile-approvals.index', ['status' => 'all', 'role' => $roleFilter]) }}" class="tc-btn {{ $status === 'all' ? 'tc-btn-secondary' : 'tc-btn-outline' }} tc-btn-sm">
            All Submissions ({{ $counts['all'] }})
        </a>
        <a href="{{ route('admin.profile-approvals.index', ['status' => 'accounts_overview', 'role' => $roleFilter]) }}" class="tc-btn {{ $status === 'accounts_overview' ? 'tc-btn-primary' : 'tc-btn-outline' }} tc-btn-sm" style="margin-left: auto;">
            <i data-lucide="shield" style="width: 14px; height: 14px;"></i> All Accounts & Edit Permissions ({{ $counts['accounts_total'] }})
        </a>
    </div>

    @if($status === 'accounts_overview')
        <!-- ALL ACCOUNTS & EDIT PERMISSIONS TABLE -->
        <div class="tc-card">
            <div class="tc-card-body" style="padding: 0;">
                <div class="tc-table-responsive">
                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Account & System UID</th>
                                <th>Role & Type</th>
                                <th>Official ID</th>
                                <th>Profile Lock Status</th>
                                <th>Edit Permission</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($accounts as $acc)
                                <tr>
                                    <td>
                                        <div style="font-weight: 700; color: var(--text-main);">{{ $acc->name }}</div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $acc->email }} &bull; <span style="font-family: monospace;">{{ $acc->system_id }}</span></div>
                                    </td>
                                    <td>
                                        <span class="tc-badge tc-badge-neutral" style="font-size: 0.68rem;">{{ ucfirst($acc->account_type) }}</span>
                                        <div style="font-size: 0.75rem; font-weight: 600; color: var(--primary); margin-top: 2px;">{{ $acc->role_name }}</div>
                                    </td>
                                    <td>
                                        @if($acc->official_id)
                                            <span style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $acc->official_id }}</span>
                                        @else
                                            <span style="font-size: 0.75rem; color: var(--text-subtle);">Unissued</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($acc->isProfileApproved())
                                            <span class="tc-badge tc-badge-success"><i data-lucide="lock" style="width: 12px; height: 12px;"></i> Verified & Locked</span>
                                        @elseif($acc->profile_completion_status === 'submitted')
                                            <span class="tc-badge tc-badge-info">Pending Approval</span>
                                        @elseif($acc->profile_completion_status === 'draft')
                                            <span class="tc-badge tc-badge-warning"><i data-lucide="unlock" style="width: 12px; height: 12px;"></i> Edit Unlocked</span>
                                        @else
                                            <span class="tc-badge tc-badge-neutral">{{ ucfirst(str_replace('_', ' ', $acc->profile_completion_status)) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($acc->isProfileApproved())
                                            <span style="font-size: 0.75rem; color: var(--text-muted);">Requires Edit Approval / Unlock</span>
                                        @else
                                            <span style="font-size: 0.75rem; color: var(--accent-success); font-weight: 600;">Direct Edit Open</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: flex; align-items: center; justify-content: flex-end; gap: 0.4rem; flex-wrap: wrap;">
                                            @if($acc->isProfileApproved())
                                                <button type="button"
                                                        @click="unlockUser = { id: {{ $acc->id }}, name: '{{ addslashes($acc->name) }}' }"
                                                        class="tc-btn tc-btn-outline tc-btn-sm" style="font-size: 0.72rem; gap: 0.3rem;">
                                                    <i data-lucide="unlock" style="width: 13px; height: 13px;"></i> Grant Edit Unlock
                                                </button>
                                            @endif
                                            @if($acc->latestProfileSubmission)
                                                <a href="{{ route('admin.profile-approvals.show', $acc->latestProfileSubmission) }}" class="tc-btn tc-btn-primary tc-btn-sm" style="font-size: 0.72rem;">
                                                    Inspect
                                                </a>
                                            @endif
                                            <a href="{{ route('admin.users.show', $acc) }}" class="tc-btn tc-btn-outline tc-btn-sm" style="font-size: 0.72rem;">
                                                360° View
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                        No user accounts found under this role filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($accounts instanceof \Illuminate\Pagination\LengthAwarePaginator && $accounts->hasPages())
                    <div style="padding: 1rem 1.5rem; border-top: 1px solid var(--border-subtle);">
                        {{ $accounts->appends(['status' => $status, 'role' => $roleFilter])->links() }}
                    </div>
                @endif
            </div>
        </div>
    @else
        <!-- SUBMISSIONS & EDIT REQUESTS TABLE CARD -->
        <div class="tc-card">
            <div class="tc-card-body" style="padding: 0;">
                <div class="tc-table-responsive">
                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Applicant</th>
                                <th>Role / Account Type</th>
                                <th>Request Type</th>
                                <th>Department</th>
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
                                        <div style="font-size: 0.72rem; color: var(--primary); font-weight: 600; margin-top: 2px;">
                                            {{ $sub->user->role_name }}
                                        </div>
                                    </td>
                                    <td>
                                        @if($sub->submission_type === 'edit_request')
                                            <span class="tc-badge tc-badge-warning" style="font-weight: 700;">
                                                <i data-lucide="edit-3" style="width: 12px; height: 12px;"></i> Edit Request
                                            </span>
                                        @elseif($sub->submission_type === 'admin_sync')
                                            <span class="tc-badge tc-badge-info">Admin Update</span>
                                        @else
                                            <span class="tc-badge tc-badge-neutral">Initial (Cycle {{ $sub->submission_number }})</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $sub->user->department?->code ?? 'General' }}
                                    </td>
                                    <td>
                                        @if($sub->status === 'submitted')
                                            <span class="tc-badge tc-badge-info">Pending Approval</span>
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

                @if($submissions instanceof \Illuminate\Pagination\LengthAwarePaginator && $submissions->hasPages())
                    <div style="padding: 1rem 1.5rem; border-top: 1px solid var(--border-subtle);">
                        {{ $submissions->appends(['status' => $status, 'role' => $roleFilter])->links() }}
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- Grant Edit Unlock Permission Modal -->
    <div x-show="unlockUser" class="tc-modal-backdrop" style="display: none;" x-cloak>
        <div class="tc-modal" @click.outside="unlockUser = null" style="max-width: 480px;">
            <div class="tc-modal-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-weight: 800; font-size: 1.05rem;">Grant Profile Edit Permission</h3>
                <button type="button" @click="unlockUser = null" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                    <i data-lucide="x" style="width: 18px; height: 18px;"></i>
                </button>
            </div>
            <form :action="'{{ url('/admin/users') }}/' + (unlockUser ? unlockUser.id : '') + '/unlock-profile'" method="POST">
                @csrf
                <div class="tc-modal-body" style="padding: 1.5rem;">
                    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">
                        You are temporarily unlocking the verified profile for <strong style="color: var(--text-main);" x-text="unlockUser ? unlockUser.name : ''"></strong> so they can edit and re-submit their details.
                    </p>
                    <div class="tc-form-group">
                        <label class="tc-label">Administrative Authorization Reason <span class="required">*</span></label>
                        <textarea name="reason" required minlength="5" class="tc-textarea" rows="2" placeholder="e.g. Approved user request to update NID / residential address..."></textarea>
                    </div>
                </div>
                <div class="tc-modal-footer">
                    <button type="button" @click="unlockUser = null" class="tc-btn tc-btn-outline">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-primary">Unlock for Editing</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
