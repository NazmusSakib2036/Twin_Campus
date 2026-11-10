@extends('layouts.app')

@section('title', 'Institutional Settings & Security Audit - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Administration</span>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">Institutional Configuration</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                System Settings & Immutable Audit Trail
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Configure university parameters, Recycle Bin retention days, profile submission policies, face similarity thresholds, and inspect security audit events.
            </p>
        </div>

        <a href="{{ route('admin.recycle-bin.index') }}" class="tc-btn tc-btn-outline tc-btn-sm">
            <i data-lucide="trash-2" style="width: 15px; height: 15px; color: var(--accent-danger);"></i> Open Recycle Bin
        </a>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;" @media(max-width:1024px){grid-template-columns:1fr;}>
        <!-- Settings Form -->
        <div class="tc-card">
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="sliders" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    Platform Policies & Operational Parameters
                </h2>
            </div>
            <div class="tc-card-body">
                <form action="{{ route('admin.settings.update') }}" method="POST" style="display: flex; flex-direction: column; gap: 1.5rem;">
                    @csrf
                    @foreach($settings as $group => $items)
                        <div style="padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                            <h3 style="font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: var(--primary); margin-bottom: 0.85rem;">
                                {{ ucfirst(str_replace('_', ' ', $group)) }} Parameters
                            </h3>
                            <div class="tc-grid tc-grid-2">
                                @foreach($items as $s)
                                    <div class="tc-form-group" style="margin-bottom: 0;">
                                        <label class="tc-label">{{ ucwords(str_replace('_', ' ', $s->key)) }}</label>
                                        @if(strlen($s->value) > 40)
                                            <textarea name="{{ $s->key }}" class="tc-textarea" rows="2">{{ $s->value }}</textarea>
                                        @else
                                            <input type="text" name="{{ $s->key }}" value="{{ $s->value }}" class="tc-input" {{ ($s->key === 'recycle_bin_retention_days' && !auth()->user()->isSuperAdmin()) ? 'readonly' : '' }}>
                                        @endif
                                        <span class="tc-help-text">Key: <code>{{ $s->key }}</code></span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="tc-btn tc-btn-primary">
                            <i data-lucide="save" style="width: 16px; height: 16px;"></i> Save Institutional Configuration
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- System Integrity Status Summary -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="tc-card">
                <div class="tc-card-header">
                    <h3 class="tc-card-title">Environment Integrity</h3>
                </div>
                <div class="tc-card-body" style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.82rem;">
                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                        <span style="color: var(--text-muted);">Core Engine:</span>
                        <strong style="font-family: monospace; color: var(--primary);">Laravel 12 (Modular)</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                        <span style="color: var(--text-muted);">Primary Database:</span>
                        <strong style="font-family: monospace; color: var(--primary);">MySQL (InnoDB)</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                        <span style="color: var(--text-muted);">Recycle Bin Policy:</span>
                        <strong style="color: var(--accent-success);">Soft Delete + Auto Purge</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                        <span style="color: var(--text-muted);">Profile Approval Policy:</span>
                        <strong style="color: var(--accent-success);">Strict All-Role Audit</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-muted);">Public Registration:</span>
                        <strong style="color: var(--accent-danger);">Disabled (Admin Only)</strong>
                    </div>
                </div>
            </div>

            <div class="tc-card">
                <div class="tc-card-header"><h3 class="tc-card-title">Compliance Security Note</h3></div>
                <div class="tc-card-body" style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.55;">
                    All administrative operations, Recycle Bin quarantines, grade tabulations, profile edit approvals, and biometric logins are signed and stored in the immutable activity ledger.
                </div>
            </div>
        </div>
    </div>

    <!-- Immutable Audit Log Table -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="shield" style="width: 18px; height: 18px; color: var(--accent-success);"></i>
                System Activity & Immutable Audit Trail (Last 25 Events)
            </h2>
        </div>

        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Action / Event</th>
                            <th>User Identity</th>
                            <th>Module</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($activityLogs as $log)
                            <tr>
                                <td style="font-size: 0.78rem; font-family: monospace; color: var(--text-muted);">
                                    {{ $log->created_at?->format('M d, Y H:i:s') }}
                                </td>
                                <td>
                                    <span class="tc-badge tc-badge-info" style="text-transform: uppercase;">{{ $log->action }}</span>
                                    <div style="font-size: 0.78rem; margin-top: 2px; color: var(--text-muted);">{{ $log->description }}</div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; font-size: 0.82rem;">{{ $log->user?->name ?? 'System Service' }}</div>
                                    <div style="font-size: 0.72rem; color: var(--text-muted);">{{ $log->user?->email }}</div>
                                </td>
                                <td style="font-size: 0.78rem; font-family: monospace; color: var(--text-muted);">
                                    {{ $log->module ?? 'Global' }}
                                </td>
                                <td style="font-size: 0.78rem; font-family: monospace;">{{ $log->ip_address ?? '127.0.0.1' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                    No activity audit logs recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
