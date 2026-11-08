@extends('layouts.app')

@section('title', 'Student Attendance Portal')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;" x-data="{ scanModal: false }">
    <!-- Header with Quick Scan Button -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Class Attendance Portal
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Official attendance tracking & dynamic class QR check-in
            </p>
        </div>

        <button type="button" @click="scanModal = true" class="tc-btn tc-btn-primary">
            <i data-lucide="qr-code" style="width: 18px; height: 18px;"></i>
            Scan / Enter Class QR Code
        </button>
    </div>

    <!-- Attendance Stats Grid -->
    <div class="tc-grid tc-grid-4">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: var(--accent-success);">
                <i data-lucide="check-circle" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Overall Percentage</div>
                <div class="tc-stat-value" style="color: var(--accent-success);">{{ $attendanceSummary['percentage'] }}%</div>
                <div class="tc-stat-sub">Minimum 75% required for exams</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="calendar" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Total Conducted</div>
                <div class="tc-stat-value">{{ $attendanceSummary['total_sessions'] }}</div>
                <div class="tc-stat-sub">Registered semester lectures</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: var(--accent-warning);">
                <i data-lucide="clock" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Late Check-ins</div>
                <div class="tc-stat-value">{{ $attendanceSummary['late_count'] }}</div>
                <div class="tc-stat-sub">Recorded after 10 mins</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(239, 68, 68, 0.12); color: var(--accent-danger);">
                <i data-lucide="x-circle" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Total Absences</div>
                <div class="tc-stat-value" style="color: var(--accent-danger);">{{ $attendanceSummary['absent_count'] }}</div>
                <div class="tc-stat-sub">Unexcused missed sessions</div>
            </div>
        </div>
    </div>

    <!-- Attendance History Table Card -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="history" style="width: 20px; height: 20px; color: var(--primary);"></i>
                Verified Attendance History
            </h2>
        </div>
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Course</th>
                            <th>Section</th>
                            <th>Faculty Member</th>
                            <th>Verification Method</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentRecords as $rec)
                            <tr>
                                <td style="font-weight: 700;">
                                    {{ $rec->session->session_date->format('M d, Y') }}
                                    <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: normal;">{{ $rec->check_in_time?->format('g:i A') ?? 'N/A' }}</div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: var(--primary);">{{ $rec->session->section->course->code }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $rec->session->section->course->title }}</div>
                                </td>
                                <td>Section {{ $rec->session->section->name }}</td>
                                <td>{{ $rec->session->faculty->name }}</td>
                                <td>
                                    <span class="tc-badge tc-badge-neutral" style="text-transform: uppercase; font-size: 0.7rem;">
                                        {{ str_replace('_', ' ', $rec->verification_method) }}
                                    </span>
                                </td>
                                <td>
                                    @if($rec->status === 'present')
                                        <span class="tc-badge tc-badge-success">Present</span>
                                    @elseif($rec->status === 'late')
                                        <span class="tc-badge tc-badge-warning">Late</span>
                                    @elseif($rec->status === 'excused')
                                        <span class="tc-badge tc-badge-info">Excused</span>
                                    @else
                                        <span class="tc-badge tc-badge-danger">Absent</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                    No attendance records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="padding: 1rem 1.5rem; border-top: 1px solid var(--border-subtle);">
                {{ $recentRecords->links() }}
            </div>
        </div>
    </div>

    <!-- QR Scan / Token Entry Modal -->
    <div x-show="scanModal" class="tc-modal-backdrop" style="display: none;">
        <div class="tc-modal" style="max-width: 480px;" @click.outside="scanModal = false">
            <div class="tc-modal-header">
                <h3 style="font-weight: 700; font-size: 1.1rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i data-lucide="qr-code" style="width: 20px; height: 20px; color: var(--primary);"></i>
                    Check-in with Class QR Code
                </h3>
                <button type="button" @click="scanModal = false" style="background: none; border: none; cursor: pointer;">
                    <i data-lucide="x" style="width: 20px; height: 20px;"></i>
                </button>
            </div>
            <div class="tc-modal-body">
                <div id="scan-alert" class="tc-alert tc-alert-info" style="display: none;">
                    <i data-lucide="info" style="width: 16px; height: 16px; flex-shrink: 0;"></i>
                    <div id="scan-alert-text" style="font-size: 0.8rem;"></div>
                </div>

                <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                    Point your camera at the live attendance QR displayed on the classroom screen, or enter the dynamic class token:
                </p>

                <div class="tc-form-group">
                    <label class="tc-label">Dynamic QR Session Token <span class="required">*</span></label>
                    <input type="text" id="manual-qr-token" class="tc-input" placeholder="Paste or scan QR token..." style="font-family: monospace;">
                </div>

                <button type="button" id="btn-submit-scan" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center; padding: 0.75rem;">
                    <i data-lucide="check-circle" style="width: 18px; height: 18px;"></i>
                    Confirm Attendance Check-in
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const submitScanBtn = document.getElementById('btn-submit-scan');
        const tokenInput = document.getElementById('manual-qr-token');
        const alertBox = document.getElementById('scan-alert');
        const alertText = document.getElementById('scan-alert-text');

        if (submitScanBtn) {
            submitScanBtn.addEventListener('click', async () => {
                const token = tokenInput.value.trim();
                if (!token) {
                    alertBox.className = 'tc-alert tc-alert-danger';
                    alertText.innerText = 'Please provide a valid session QR token.';
                    alertBox.style.display = 'flex';
                    return;
                }

                submitScanBtn.disabled = true;
                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                try {
                    const res = await fetch('{{ route("attendance.scan") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ qr_token: token })
                    });
                    const data = await res.json();

                    if (data.success) {
                        alertBox.className = 'tc-alert tc-alert-success';
                        alertText.innerText = data.message;
                        alertBox.style.display = 'flex';
                        setTimeout(() => window.location.reload(), 1200);
                    } else {
                        alertBox.className = 'tc-alert tc-alert-danger';
                        alertText.innerText = data.message || 'Verification failed.';
                        alertBox.style.display = 'flex';
                        submitScanBtn.disabled = false;
                    }
                } catch (e) {
                    alertBox.className = 'tc-alert tc-alert-danger';
                    alertText.innerText = 'Network error recording attendance.';
                    alertBox.style.display = 'flex';
                    submitScanBtn.disabled = false;
                }
            });
        }
    });
</script>
@endpush
@endsection

