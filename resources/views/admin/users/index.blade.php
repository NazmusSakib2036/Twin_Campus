@extends('layouts.app')

@section('title', 'User Accounts Administration - Twin Campus')

@section('content')
<div class="space-y-6" x-data="{ openCreateModal: false }">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Institutional Administration</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>User Directory</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Identity & Access Management
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Centralized account provisioning directory. <strong>No public registration permitted</strong> in Twin Campus.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <button @click="openCreateModal = true" class="btn btn-primary flex items-center gap-2 shadow-sm">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>Provision New Account</span>
            </button>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <div class="tc-card p-4">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2 overflow-x-auto w-full md:w-auto pb-2 md:pb-0">
                @php
                    $types = [
                        'all' => 'All Accounts',
                        'student' => 'Students',
                        'faculty' => 'Faculty',
                        'staff' => 'Staff',
                        'admin' => 'Administrators',
                        'guardian' => 'Guardians',
                        'alumni' => 'Alumni'
                    ];
                @endphp
                @foreach($types as $key => $label)
                    <a href="{{ route('admin.users.index', ['type' => $key, 'search' => $search]) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition {{ $accountType === $key ? 'bg-blue-600 text-white shadow-sm' : 'border hover:bg-hover text-secondary' }}"
                       style="{{ $accountType !== $key ? 'border-color: var(--border-color);' : '' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="flex items-center gap-2 w-full md:w-72">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search name, email, or ID..." class="form-input text-xs py-1.5 w-full">
                <input type="hidden" name="type" value="{{ $accountType }}">
                <button type="submit" class="btn btn-secondary text-xs py-1.5 px-3">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Users Table -->
    <div class="tc-card p-6">
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>System UID / Official ID</th>
                        <th>User Name & Contact</th>
                        <th>Account Type & Role</th>
                        <th>Department</th>
                        <th>Profile State</th>
                        <th>Account Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>
                                <div class="font-mono text-xs font-bold text-muted">{{ $user->system_id }}</div>
                                @if($user->official_id)
                                    <div class="font-mono text-xs font-bold" style="color: var(--brand-primary);">{{ $user->official_id }}</div>
                                @else
                                    <span class="text-2xs italic text-amber-500">Unapproved ID</span>
                                @endif
                            </td>
                            <td>
                                <div class="font-bold" style="color: var(--text-primary);">{{ $user->name }}</div>
                                <div class="text-xs text-muted">{{ $user->email }}</div>
                            </td>
                            <td>
                                <span class="badge badge-secondary uppercase tracking-wider font-semibold text-2xs mb-1 block w-fit">
                                    {{ $user->account_type }}
                                </span>
                                @foreach($user->roles as $role)
                                    <span class="badge badge-info text-2xs">{{ $role->name }}</span>
                                @endforeach
                            </td>
                            <td>{{ $user->department?->name ?? 'University Wide' }}</td>
                            <td>
                                @php
                                    $pStatus = $user->profile_completion_status;
                                    $badgeClass = match($pStatus) {
                                        'approved' => 'badge-success',
                                        'submitted' => 'badge-info',
                                        'correction_required' => 'badge-danger',
                                        'draft' => 'badge-warning',
                                        default => 'badge-secondary',
                                    };
                                @endphp
                                <span class="badge {{ $badgeClass }} text-2xs uppercase">
                                    {{ str_replace('_', ' ', $pStatus) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $user->status === 'active' ? 'badge-success' : 'badge-danger' }} text-2xs uppercase">
                                    {{ $user->status }}
                                </span>
                            </td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if($user->isProfileApproved() && !$user->official_id)
                                        <form action="{{ route('admin.users.issue-id', $user) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="btn btn-primary text-2xs py-1 px-2.5 flex items-center gap-1" title="Issue Official ID & Mint Digital Card">
                                                <i data-lucide="shield-check" class="w-3 h-3"></i> Issue ID
                                            </button>
                                        </form>
                                    @endif

                                    @if($user->id !== auth()->id())
                                        <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary text-2xs py-1 px-2.5">
                                                {{ $user->status === 'active' ? 'Suspend' : 'Activate' }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-2xs text-muted italic">Current Session</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-muted">
                                No user accounts matching the specified filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $users->appends(['type' => $accountType, 'search' => $search])->links() }}
        </div>
    </div>

    <!-- Provision Account Modal -->
    <div x-show="openCreateModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" x-cloak>
        <div @click.away="openCreateModal = false" class="tc-card p-6 max-w-lg w-full max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-4 border-b" style="border-color: var(--border-color);">
                <h3 class="text-lg font-bold" style="color: var(--text-primary);">Provision University Account</h3>
                <button @click="openCreateModal = false" class="text-muted hover:text-primary">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-4 mt-4">
                @csrf
                <div>
                    <label class="form-label">Full Legal Name</label>
                    <input type="text" name="name" class="form-input" placeholder="e.g. Dr. Ayesha Siddiqua" required>
                </div>
                <div>
                    <label class="form-label">Institutional / Primary Email</label>
                    <input type="email" name="email" class="form-input" placeholder="e.g. ayesha.s@twincampus.edu" required>
                </div>
                <div>
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-input" placeholder="+880 1700 000000">
                </div>
                <div>
                    <label class="form-label">Temporary Initial Password</label>
                    <input type="password" name="password" class="form-input" placeholder="Minimum 8 characters" required>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Account Type</label>
                        <select name="account_type" class="form-input" required>
                            <option value="student">Student</option>
                            <option value="faculty">Faculty</option>
                            <option value="staff">Staff</option>
                            <option value="admin">Administrator</option>
                            <option value="guardian">Guardian</option>
                            <option value="alumni">Alumni</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Institutional Role</label>
                        <select name="role_id" class="form-input" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="form-label">Department Assignment</label>
                    <select name="department_id" class="form-input">
                        <option value="">University Wide / Unassigned</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }} ({{ $dept->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="pt-4 border-t flex items-center justify-end gap-3" style="border-color: var(--border-color);">
                    <button type="button" @click="openCreateModal = false" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create & Provision Account</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
