@extends('layouts.app')

@section('title', 'Institutional Attendance Monitor - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div>
        <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
            <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
            <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
            <span>Academic Oversight</span>
            <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
            <span style="color: var(--primary); font-weight: 600;">Attendance Monitor</span>
        </div>
        <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
            Institution-Wide Attendance &amp; Session Oversight
        </h1>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
            Monitor live QR attendance sessions conducted by faculty and verify student 75% examination compliance across {{ $semester?->name ?? 'Spring 2027' }}.
        </p>
    </div>

    <!-- KPI Cards -->
    <div class="tc-grid tc-grid-4">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                <i data-lucide="radio" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Active QR Sessions Now</div>
                <div class="tc-stat-value">{{ $openSessionsCount }}</div>
                <div class="tc-stat-sub">Live classroom check-ins</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="check-square" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Total Conducted Sessions</div>
                <div class="tc-stat-value">{{ $totalSessionsCount }}</div>
                <div class="tc-stat-sub">Across {{ $sections->count() }} active sections</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(13, 148, 136, 0.12); color: #0D9488;">
                <i data-lucide="trending-up" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Campus Avg Attendance</div>
                <div class="tc-stat-value">{{ number_format($avgAttendance, 1) }}%</div>
                <div class="tc-stat-sub">Minimum 75% exam threshold</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: #F59E0B;">
                <i data-lucide="clock" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Correction Requests</div>
                <div class="tc-stat-value">{{ $pendingCorrections->count() }}</div>
                <div class="tc-stat-sub">Pending faculty review</div>
            </div>
        </div>
    </div>

    <!-- Course Sections & Conducted Sessions -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="layers" style="width: 18px; height: 18px; color: var(--primary);"></i>
                Course Sections &amp; Faculty Session Activity
            </h2>
        </div>
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Course &amp; Section</th>
                            <th>Department</th>
                            <th>Course Faculty</th>
                            <th>Room</th>
                            <th>Enrolled</th>
                            <th>Sessions Conducted</th>
                            <th>Last Session</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sections as $sec)
                            @php $lastSess = $sec->attendanceSessions->first(); @endphp
                            <tr>
                                <td>
                                    <div style="font-weight: 700; color: var(--primary);">{{ $sec->course?->code }} (Sec {{ $sec->name }})</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $sec->course?->title }}</div>
                                </td>
                                <td>{{ $sec->course?->department?->code ?? 'GEN' }}</td>
                                <td>
                                    @if($sec->faculty)
                                        <a href="{{ route('admin.users.show', $sec->faculty) }}" style="font-weight: 700; color: var(--text-main);">
                                            {{ $sec->faculty->name }}
                                        </a>
                                    @else
                                        TBA
                                    @endif
                                </td>
                                <td><span class="tc-badge tc-badge-neutral">{{ $sec->room?->room_number ?? 'TBA' }}</span></td>
                                <td style="font-weight: 700;">{{ $sec->enrolled_count }} / {{ $sec->capacity }}</td>
                                <td><span class="tc-badge tc-badge-info">{{ $sec->attendanceSessions->count() }} Sessions</span></td>
                                <td style="font-size: 0.78rem; color: var(--text-muted);">
                                    {{ $lastSess?->session_date ? $lastSess->session_date->format('M d, Y') : 'None recorded' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-muted);">No course sections allocated for the current semester.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Student Attendance Compliance Registry -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="user-check" style="width: 18px; height: 18px; color: var(--accent-success);"></i>
                Student Attendance Compliance &amp; Exam Eligibility
            </h2>
        </div>
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Student &amp; Official ID</th>
                            <th>Department</th>
                            <th>Present / Sessions</th>
                            <th>Attendance Rate</th>
                            <th>Exam Eligibility</th>
                            <th style="text-align: right;">Inspector</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $row)
                            <tr>
                                <td>
                                    <div style="font-weight: 700;">{{ $row->student->name }}</div>
                                    <div style="font-size: 0.72rem; font-family: monospace; color: var(--primary);">{{ $row->student->official_id ?? $row->student->system_id }}</div>
                                </td>
                                <td>{{ $row->student->department?->code ?? 'GEN' }}</td>
                                <td style="font-family: monospace;">{{ $row->present_count }} / {{ $row->total_sessions }}</td>
                                <td style="font-weight: 800; color: {{ $row->percentage >= 75 ? 'var(--accent-success)' : 'var(--accent-danger)' }};">
                                    {{ number_format($row->percentage, 1) }}%
                                </td>
                                <td>
                                    @if($row->percentage >= 75)
                                        <span class="tc-badge tc-badge-success">Cleared (&ge; 75%)</span>
                                    @else
                                        <span class="tc-badge tc-badge-danger">Below Threshold</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('admin.users.show', $row->student) }}" class="tc-btn tc-btn-outline tc-btn-sm">360° View</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">No active student accounts found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
