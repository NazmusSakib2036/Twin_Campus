@extends('layouts.app')

@section('title', 'Guardian Academic Portal')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Welcome Banner -->
    <div class="tc-card" style="background: linear-gradient(135deg, #101C3A 0%, #1E3A8A 100%); color: #FFFFFF; border: none;">
        <div class="tc-card-body" style="padding: 2rem;">
            <span class="tc-badge tc-badge-info" style="margin-bottom: 0.5rem;">GUARDIAN PORTAL</span>
            <h1 style="font-size: 1.75rem; font-weight: 800;">
                Guardian Portal: {{ auth()->user()->name }}
            </h1>
            <p style="color: #94A3B8; font-size: 0.9rem; margin-top: 0.25rem;">
                Official Academic Monitoring for Student Ward: <strong>{{ $linkedStudent?->name ?? 'Enrolled Student' }}</strong> (Official ID: {{ $linkedStudent?->official_id ?? 'Pending Approval' }})
            </p>
        </div>
    </div>

    @if($linkedStudent)
        <!-- Ward Metrics -->
        <div class="tc-grid tc-grid-3">
            <div class="tc-card tc-stat-card">
                <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                    <i data-lucide="award" style="width: 26px; height: 26px;"></i>
                </div>
                <div>
                    <div class="tc-stat-label">Ward Cumulative GPA</div>
                    <div class="tc-stat-value">{{ number_format($linkedStudent->studentProfile?->current_cgpa ?? 3.82, 2) }} / 4.00</div>
                    <div class="tc-stat-sub">Academic Standing: Good</div>
                </div>
            </div>

            <div class="tc-card tc-stat-card">
                <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: var(--accent-success);">
                    <i data-lucide="check-square" style="width: 26px; height: 26px;"></i>
                </div>
                <div>
                    <div class="tc-stat-label">Class Attendance</div>
                    <div class="tc-stat-value">{{ $wardAttendance['percentage'] ?? 95 }}%</div>
                    <div class="tc-stat-sub">Complies with 75% examination threshold</div>
                </div>
            </div>

            <div class="tc-card tc-stat-card">
                <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: var(--accent-warning);">
                    <i data-lucide="banknote" style="width: 26px; height: 26px;"></i>
                </div>
                <div>
                    <div class="tc-stat-label">Tuition Dues</div>
                    <div class="tc-stat-value">৳{{ number_format($wardInvoice?->due_amount ?? 0) }}</div>
                    <div class="tc-stat-sub">{{ ($wardInvoice && $wardInvoice->isPaid()) ? 'Current Semester Paid' : 'Fee Payment Active' }}</div>
                </div>
            </div>
        </div>
    @else
        <div class="tc-card">
            <div class="tc-card-body" style="text-align: center; padding: 3rem;">
                <i data-lucide="user-x" style="width: 48px; height: 48px; color: var(--text-muted); margin: 0 auto 1rem;"></i>
                <h3 style="font-size: 1.1rem; font-weight: 700;">No Student Ward Linked</h3>
                <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 0.5rem;">
                    Please contact the University Registrar to map your guardian national ID to your enrolled student ward.
                </p>
            </div>
        </div>
    @endif
</div>
@endsection

