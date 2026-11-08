@extends('layouts.app')

@section('title', 'Institutional Settings & Security Audit - Twin Campus')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Administration</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Institutional Configuration</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                System Settings & Immutable Audit Trail
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Configure university parameters, profile submission policies, face similarity thresholds, and inspect security audit events.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Settings Form (Left 2 Columns) -->
        <div class="lg:col-span-2 tc-card p-6">
            <h2 class="text-lg font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
                <i data-lucide="sliders" class="w-5 h-5 text-blue-500"></i>
                <span>Platform Policies & Operational Parameters</span>
            </h2>

            <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-6">
                @csrf
                @foreach($settings as $group => $items)
                    <div class="pb-4 border-b last:border-b-0" style="border-color: var(--border-color);">
                        <h3 class="text-xs font-bold uppercase tracking-wider mb-3 text-primary flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                            {{ ucfirst(str_replace('_', ' ', $group)) }} Parameters
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($items as $s)
                                <div>
                                    <label class="form-label text-xs font-semibold">
                                        {{ ucwords(str_replace('_', ' ', $s->key)) }}
                                    </label>
                                    @if(strlen($s->value) > 40)
                                        <textarea name="{{ $s->key }}" class="form-input text-xs" rows="2">{{ $s->value }}</textarea>
                                    @else
                                        <input type="text" name="{{ $s->key }}" value="{{ $s->value }}" class="form-input text-xs">
                                    @endif
                                    <span class="text-2xs text-muted mt-0.5 block">Group: {{ $s->group }} &bull; Key: <code>{{ $s->key }}</code></span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="pt-4 flex justify-end">
                    <button type="submit" class="btn btn-primary px-6 flex items-center gap-2 shadow-sm">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Save Institutional Configuration</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- System Status Summary (Right Column) -->
        <div class="space-y-6">
            <div class="tc-card p-6">
                <h3 class="text-base font-bold mb-3" style="color: var(--text-primary);">Environment Integrity</h3>
                <div class="space-y-3 text-xs">
                    <div class="flex justify-between py-1 border-b" style="border-color: var(--border-color);">
                        <span class="text-muted">Core Engine:</span>
                        <strong class="font-mono text-primary">Laravel 12 (Modular Monolith)</strong>
                    </div>
                    <div class="flex justify-between py-1 border-b" style="border-color: var(--border-color);">
                        <span class="text-muted">Primary Database:</span>
                        <strong class="font-mono text-primary">MySQL (InnoDB)</strong>
                    </div>
                    <div class="flex justify-between py-1 border-b" style="border-color: var(--border-color);">
                        <span class="text-muted">Biometric Vector Engine:</span>
                        <strong class="font-mono text-emerald-500">Encrypted Local Synthesis</strong>
                    </div>
                    <div class="flex justify-between py-1 border-b" style="border-color: var(--border-color);">
                        <span class="text-muted">One-Time Profile Policy:</span>
                        <strong class="font-mono text-emerald-500">Active (Locked Post-Approval)</strong>
                    </div>
                    <div class="flex justify-between py-1 border-b" style="border-color: var(--border-color);">
                        <span class="text-muted">Public Registration:</span>
                        <strong class="font-mono text-rose-500">Disabled (Admin Only)</strong>
                    </div>
                </div>
            </div>

            <div class="tc-card p-6">
                <h3 class="text-base font-bold mb-2" style="color: var(--text-primary);">Compliance Security Note</h3>
                <p class="text-xs text-muted leading-relaxed">
                    All administrative operations, grade tabulations, profile approvals, and biometric authentications are signed with institutional nonces and stored in the immutable activity ledger.
                </p>
            </div>
        </div>
    </div>

    <!-- Immutable Audit Log Table -->
    <div class="tc-card p-6">
        <h2 class="text-lg font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
            <i data-lucide="shield" class="w-5 h-5 text-emerald-500"></i>
            <span>System Activity & Immutable Audit Trail (Last 25 Events)</span>
        </h2>

        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Action / Event</th>
                        <th>User Identity</th>
                        <th>Entity</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activityLogs as $log)
                        <tr>
                            <td class="text-xs font-mono text-muted">
                                {{ $log->created_at->format('M d, Y H:i:s') }}
                            </td>
                            <td>
                                <span class="badge badge-info text-2xs uppercase">{{ $log->action }}</span>
                                <div class="text-xs mt-0.5 text-muted">{{ $log->description }}</div>
                            </td>
                            <td>
                                <div class="font-bold text-xs">{{ $log->user?->name ?? 'System Service' }}</div>
                                <div class="text-2xs text-muted">{{ $log->user?->email }}</div>
                            </td>
                            <td class="text-xs font-mono text-muted">
                                {{ $log->model_type ? class_basename($log->model_type) : 'Global' }} #{{ $log->model_id ?? '-' }}
                            </td>
                            <td class="text-xs font-mono">{{ $log->ip_address ?? '127.0.0.1' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-6 text-muted text-xs">
                                No activity audit logs recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

