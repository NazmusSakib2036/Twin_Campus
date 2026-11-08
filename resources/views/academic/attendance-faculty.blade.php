@extends('layouts.app')

@section('title', 'Faculty Attendance Manager')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Faculty Attendance Management Portal
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Launch real-time dynamic QR attendance sessions & resolve student absence disputes
            </p>
        </div>
    </div>

    <!-- Active Teaching Sections & QR Launchers -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="qr-code" style="width: 20px; height: 20px; color: var(--primary);"></i>
                Allocated Course Sections - Launch Live QR Check-in
            </h2>
        </div>
        <div class="tc-card-body">
            <div class="tc-grid tc-grid-3">
                @forelse($sections as $sec)
                    <div class="tc-card" style="border: 1px solid var(--border-subtle); background: var(--bg-card-hover);">
                        <div class="tc-card-body">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.6rem;">
                                <span class="tc-badge tc-badge-primary" style="font-weight: 700;">{{ $sec->course->code }}</span>
                                <span class="tc-badge tc-badge-neutral">Sec {{ $sec->name }}</span>
                            </div>
                            <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: 0.5rem;">{{ $sec->course->title }}</h3>
                            <div style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                                <div>Enrolled Students: <strong>{{ $sec->enrolled_count }}</strong></div>
                                <div>Room: <strong>{{ $sec->room->name ?? 'Room ' . $sec->room->room_number }}</strong></div>
                            </div>
                            <a href="{{ route('attendance.launch-qr', $sec) }}" target="_blank" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center;">
                                <i data-lucide="projector" style="width: 16px; height: 16px;"></i> Launch Projector QR &rarr;
                            </a>
                        </div>
                    </div>
                @empty
                    <div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: var(--text-muted);">
                        No teaching sections allocated for current semester.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Pending Attendance Correction Requests -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="alert-circle" style="width: 20px; height: 20px; color: var(--accent-warning);"></i>
                Student Attendance Correction Requests
            </h2>
            <span class="tc-badge tc-badge-warning">{{ $correctionRequests->count() }} Pending</span>
        </div>
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Session Date</th>
                            <th>Requested Status</th>
                            <th>Reason Stated</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($correctionRequests as $req)
                            <tr>
                                <td>
                                    <div style="font-weight: 700;">{{ $req->student->name }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $req->student->official_id ?? $req->student->email }}</div>
                                </td>
                                <td>{{ $req->record->session->section->course->code }}</td>
                                <td>{{ $req->record->session->session_date->format('M d, Y') }}</td>
                                <td>
                                    <span class="tc-badge tc-badge-success">{{ ucfirst($req->requested_status) }}</span>
                                </td>
                                <td style="font-size: 0.85rem; color: var(--text-muted);">
                                    "{{ $req->reason }}"
                                </td>
                                <td style="text-align: right;">
                                    <button class="tc-btn tc-btn-success tc-btn-sm">Approve</button>
                                    <button class="tc-btn tc-btn-outline tc-btn-sm">Decline</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                    No pending attendance correction requests.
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

