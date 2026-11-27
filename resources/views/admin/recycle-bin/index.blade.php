@extends('layouts.app')

@section('title', 'Recycle Bin & Data Retention Center - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Institutional Governance</span>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">Recycle Bin</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; display: flex; align-items: center; gap: 0.6rem;">
                <i data-lucide="trash-2" style="width: 24px; height: 24px; color: var(--accent-danger);"></i>
                Centralized Recycle Bin & Data Retention
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Deleted accounts, courses, admissions, facilities, and records are quarantined here with operations halted until restored or permanently purged.
            </p>
        </div>

        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
            <form action="{{ route('admin.recycle-bin.purge-expired') }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm" title="Check and remove items past retention deadline">
                    <i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i> Clean Expired Items
                </button>
            </form>

            @if(auth()->user()->isSuperAdmin() && $counts['all'] > 0)
                <form action="{{ route('admin.recycle-bin.empty') }}" method="POST" style="display: inline;" onsubmit="return confirm('CRITICAL WARNING: Are you sure you want to PERMANENTLY DELETE ALL {{ $counts['all'] }} item(s) in the Recycle Bin? This action cannot be undone!');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="tc-btn tc-btn-danger tc-btn-sm">
                        <i data-lucide="flame" style="width: 14px; height: 14px;"></i> Empty Recycle Bin
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Super Admin Auto-Purge Retention Policy Bar -->
    <div class="tc-card" style="border-left: 4px solid var(--primary);">
        <div class="tc-card-body" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.25rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 44px; height: 44px; border-radius: 12px; background: var(--primary-soft); color: var(--primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i data-lucide="clock" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div style="font-weight: 800; font-size: 0.95rem; color: var(--text-main);">
                        Automatic Deletion Policy:
                        @if($retentionDays > 0)
                            <span style="color: var(--primary);">Auto-Delete After {{ $retentionDays }} Days</span>
                        @else
                            <span style="color: var(--accent-warning);">Manual Deletion Only (Never Auto-Purge)</span>
                        @endif
                    </div>
                    <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 2px;">
                        All items moved to the Recycle Bin have active operations, logins, and IDs disabled immediately.
                        @if($retentionDays > 0)
                            Items older than <strong>{{ $retentionDays }} days</strong> are permanently wiped automatically.
                        @endif
                    </div>
                </div>
            </div>

            @if(auth()->user()->isSuperAdmin())
                <form action="{{ route('admin.recycle-bin.retention') }}" method="POST" style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    @csrf
                    <label style="font-size: 0.78rem; font-weight: 700; color: var(--text-muted);">Auto-Delete After (Days):</label>
                    <input type="number" name="retention_days" value="{{ $retentionDays }}" min="0" max="3650" class="tc-input" style="width: 90px; height: 36px; font-weight: 700; text-align: center;" title="Enter 0 for manual deletion only, or number of days (e.g. 7, 15, 30, 60, 90)">
                    <button type="submit" class="tc-btn tc-btn-primary tc-btn-sm" style="height: 36px;">
                        <i data-lucide="save" style="width: 14px; height: 14px;"></i> Save Policy
                    </button>
                </form>
            @else
                <span class="tc-badge tc-badge-neutral">Configured by Super Admin</span>
            @endif
        </div>
    </div>

    <!-- Category Filters & Search -->
    <div class="tc-card" style="padding: 1.15rem;">
        <form method="GET" action="{{ route('admin.recycle-bin.index') }}" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                @php
                    $cats = [
                        'all' => 'All Deleted (' . $counts['all'] . ')',
                        'users' => 'User Accounts (' . $counts['users'] . ')',
                        'admissions' => 'Admissions (' . $counts['admissions'] . ')',
                        'academics' => 'Academics & Courses (' . $counts['academics'] . ')',
                        'facilities' => 'Facilities (' . $counts['facilities'] . ')',
                        'communication' => 'Notices (' . $counts['communication'] . ')',
                        'finance' => 'Finance (' . $counts['finance'] . ')',
                    ];
                    if ($counts['support'] > 0) {
                        $cats['support'] = 'Tickets (' . $counts['support'] . ')';
                    }
                @endphp
                @foreach($cats as $key => $label)
                    <a href="{{ route('admin.recycle-bin.index', ['category' => $key, 'search' => $search]) }}"
                       class="tc-btn {{ $category === $key ? 'tc-btn-primary' : 'tc-btn-outline' }} tc-btn-sm"
                       style="border-radius: 20px; font-size: 0.75rem; padding: 0.35rem 0.85rem;">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div style="display: flex; align-items: center; gap: 0.5rem; min-width: 240px;">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search trashed items..." class="tc-input" style="height: 36px; font-size: 0.825rem;">
                <input type="hidden" name="category" value="{{ $category }}">
                <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm" style="height: 36px; padding: 0 0.75rem;">
                    <i data-lucide="search" style="width: 15px; height: 15px;"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Binned Items Table -->
    <div class="tc-card">
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Deleted Item / Details</th>
                            <th>Module / Type</th>
                            <th>Deleted By</th>
                            <th>Deleted On</th>
                            <th>Auto-Purge Schedule</th>
                            <th style="text-align: right;">Recovery & Permanent Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($entries as $entry)
                            <tr>
                                <td>
                                    <div style="font-weight: 700; color: var(--text-main);">{{ $entry->item_title }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $entry->item_subtitle }}</div>
                                    @if($entry->reason)
                                        <div style="font-size: 0.72rem; color: var(--text-subtle); margin-top: 2px;">
                                            Note: {{ $entry->reason }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="tc-badge tc-badge-neutral" style="font-size: 0.7rem;">{{ $entry->item_type }}</span>
                                </td>
                                <td>
                                    <div style="font-weight: 600; font-size: 0.85rem;">{{ $entry->deleter?->name ?? 'System' }}</div>
                                </td>
                                <td style="font-size: 0.8rem; color: var(--text-muted);">
                                    {{ $entry->deleted_at->format('M d, Y g:i A') }}
                                </td>
                                <td>
                                    @if($entry->purge_after_at)
                                        @php $daysLeft = $entry->days_remaining; @endphp
                                        <span class="tc-badge {{ $daysLeft <= 3 ? 'tc-badge-danger' : 'tc-badge-warning' }}">
                                            <i data-lucide="clock" style="width: 12px; height: 12px;"></i>
                                            {{ $daysLeft > 0 ? "Deletes in {$daysLeft} day(s)" : 'Due for Purge' }}
                                        </span>
                                        <div style="font-size: 0.7rem; color: var(--text-subtle); margin-top: 2px;">
                                            {{ $entry->purge_after_at->format('M d, Y') }}
                                        </div>
                                    @else
                                        <span class="tc-badge tc-badge-neutral">Manual Retention</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 0.5rem; flex-wrap: wrap;">
                                        <!-- Restore Item -->
                                        <form action="{{ route('admin.recycle-bin.restore', $entry) }}" method="POST" style="display: inline;" onsubmit="return confirm('Restore {{ addslashes($entry->item_title) }} back into active service?');">
                                            @csrf
                                            <button type="submit" class="tc-btn tc-btn-success tc-btn-sm" style="gap: 0.3rem;">
                                                <i data-lucide="rotate-ccw" style="width: 13px; height: 13px;"></i> Restore
                                            </button>
                                        </form>

                                        <!-- Permanent Delete -->
                                        <form action="{{ route('admin.recycle-bin.destroy', $entry) }}" method="POST" style="display: inline;" onsubmit="return confirm('PERMANENTLY DELETE {{ addslashes($entry->item_title) }} from database? This CANNOT be undone!');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tc-btn tc-btn-danger tc-btn-sm" style="gap: 0.3rem;">
                                                <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i> Delete Forever
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 3rem 1.5rem; color: var(--text-muted);">
                                    <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--bg-card-hover); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.75rem;">
                                        <i data-lucide="check-circle" style="width: 24px; height: 24px; color: var(--accent-success);"></i>
                                    </div>
                                    <div style="font-weight: 700; color: var(--text-main); margin-bottom: 0.25rem;">Recycle Bin is Empty</div>
                                    <div style="font-size: 0.85rem;">No deleted accounts or records are currently stored under this filter.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($entries->hasPages())
                <div style="padding: 1rem 1.5rem; border-top: 1px solid var(--border-subtle);">
                    {{ $entries->appends(['category' => $category, 'search' => $search])->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

