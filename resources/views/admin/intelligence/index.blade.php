@extends('layouts.app')

@section('title', 'Student Academic Intelligence & Early Warning - Twin Campus')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Administration</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Student Intelligence Engine</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Student Intelligence & Risk Matrix
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Early warning telemetry combining CGPA metrics, attendance deficits, and course retention trends.
            </p>
        </div>
    </div>

    <!-- Risk Level KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(239, 68, 68, 0.1); color: #EF4444;">
                <i data-lucide="alert-triangle" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="stat-label">Critical Academic Risk</p>
                <h3 class="stat-value font-mono text-rose-500">{{ $highRiskCount }}</h3>
                <span class="text-xs text-rose-500 font-semibold">Immediate counseling mandated</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(245, 158, 11, 0.1); color: #F59E0B;">
                <i data-lucide="alert-circle" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="stat-label">Moderate Risk Watchlist</p>
                <h3 class="stat-value font-mono text-amber-500">{{ $moderateRiskCount }}</h3>
                <span class="text-xs text-amber-500 font-semibold">Close advisory monitoring</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1); color: #10B981;">
                <i data-lucide="check-circle" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="stat-label">Good Academic Standing</p>
                <h3 class="stat-value font-mono text-emerald-500">{{ $goodStandingCount }}</h3>
                <span class="text-xs text-emerald-600 font-semibold">On track for graduation</span>
            </div>
        </div>
    </div>

    <!-- Student Intelligence Matrix Table -->
    <div class="tc-card p-6">
        <h2 class="text-lg font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
            <i data-lucide="activity" class="w-5 h-5 text-blue-500"></i>
            <span>Student Intelligence & Early Warning Cohort Matrix</span>
        </h2>

        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Official ID & Student</th>
                        <th>Program / Dept</th>
                        <th>CGPA</th>
                        <th>Attendance Rate</th>
                        <th>Risk Score</th>
                        <th>Risk Level</th>
                        <th>Advisory Recommendation</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($studentsWithMetrics as $item)
                        @php
                            $user = $item['user'];
                            $risk = $item['risk'];
                            $att = $item['attendance'];
                            $attPct = is_array($att) ? ($att['percentage'] ?? 100.0) : (float) $att;
                            $level = $risk['level'];
                            $riskBadge = match($level) {
                                'Critical Risk' => 'badge-danger',
                                'Moderate Risk' => 'badge-warning',
                                default => 'badge-success',
                            };
                        @endphp
                        <tr>
                            <td>
                                <div class="font-bold text-primary">{{ $user->name }}</div>
                                <div class="font-mono text-xs text-muted">{{ $user->official_id ?? $user->system_id }}</div>
                            </td>
                            <td>
                                <div class="text-xs font-medium">{{ $user->studentProfile?->program?->code ?? 'N/A' }}</div>
                                <div class="text-2xs text-muted">{{ $user->studentProfile?->department?->name ?? 'N/A' }}</div>
                            </td>
                            <td>
                                <span class="font-mono font-bold {{ $item['cgpa'] < 2.0 ? 'text-rose-500' : ($item['cgpa'] < 2.5 ? 'text-amber-500' : 'text-emerald-500') }}">
                                    {{ number_format($item['cgpa'], 2) }}
                                </span>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <div class="w-16 bg-gray-200 dark:bg-gray-700 h-2 rounded-full overflow-hidden">
                                        <div class="h-full {{ $attPct < 75 ? 'bg-rose-500' : 'bg-emerald-500' }}" style="width: {{ min(100, $attPct) }}%;"></div>
                                    </div>
                                    <span class="font-mono text-xs font-semibold {{ $attPct < 75 ? 'text-rose-500' : 'text-emerald-500' }}">
                                        {{ number_format($attPct, 1) }}%
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="font-mono font-bold text-xs">{{ $risk['score'] }} / 100</span>
                            </td>
                            <td>
                                <span class="badge {{ $riskBadge }} text-2xs uppercase">
                                    {{ $level }}
                                </span>
                            </td>
                            <td class="text-xs text-muted max-w-xs">
                                @if(!empty($risk['factors']))
                                    <span class="text-rose-500 font-semibold">{{ implode(', ', $risk['factors']) }}</span>
                                @else
                                    <span class="text-emerald-500 font-semibold">Normal progression</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-muted">
                                No verified student cohorts found for intelligence computation.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
