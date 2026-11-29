@extends('layouts.app')

@section('title', 'Admit Card & Exam Permission - Twin Campus')

@section('content')
@php
    $isEligible = $selectedSemester && $clearance
        ? ($examType === 'final' ? $clearance['final_cleared'] : $clearance['midterm_cleared'])
        : false;
    $requiredLabel = $examType === 'final' ? 'Final Exam (100% Clearance Required)' : 'Midterm Exam (40% + 30% = 70% Clearance Required)';
    $shortfallAmount = $clearance ? ($examType === 'final' ? $clearance['final_shortfall'] : $clearance['midterm_shortfall']) : 0.0;
    $targetAmount = $clearance ? ($examType === 'final' ? $clearance['final_target'] : $clearance['midterm_target']) : 0.0;
    $registeredCourses = $clearance['registered_courses'] ?? collect();
    $invoice = $clearance['invoice'] ?? null;
    $examTitleUpper = $examType === 'final' ? 'Final Examination' : 'Mid Term Examination';
    $activeModeTab = old('submission_mode_tab', 'online') === 'manual' ? 'manual' : 'online';
@endphp

<style>
@media print {
    .tc-sidebar, .tc-topbar, .tc-no-print, footer, .tc-breadcrumb-bar {
        display: none !important;
    }
    .tc-app-layout, .tc-main-wrapper, main {
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        display: block !important;
    }
    .tc-admit-print-wrap {
        box-shadow: none !important;
        border: none !important;
        margin: 0 auto !important;
        padding: 0 !important;
    }
}

/* Official Pure White Admit Card Paper Template (Always White on Screen & Print) */
.tc-white-admit-outer {
    background: #ffffff;
    color: #0f172a;
    border: 2px solid #0f172a;
    padding: 5px;
    max-width: 820px;
    margin: 0 auto;
    font-family: 'Inter', Arial, sans-serif;
    box-shadow: var(--shadow-lg);
}
.tc-white-admit-inner {
    border: 1px solid #334155;
    background: #ffffff;
    padding: 1.5rem 1.75rem 1.15rem;
}

/* Theme-Aware Exam Permission & Portal Layout Styles */
.tc-ep-page {
    display: flex;
    flex-direction: column;
    gap: 1.35rem;
}
.tc-ep-header-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    padding: 1.15rem 1.4rem;
}
.tc-ep-active-sem-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.5rem 0.95rem;
    border-radius: 10px;
    background: var(--primary-light);
    border: 1px solid var(--primary);
    color: var(--primary);
    font-weight: 700;
    font-size: 0.88rem;
}
.tc-ep-sem-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--accent-success);
    display: inline-block;
    box-shadow: 0 0 0 3px var(--accent-success-bg);
}
.tc-ep-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
    gap: 1rem;
    margin-bottom: 1.1rem;
}
.tc-ep-kpi-tile {
    background: var(--bg-card-hover);
    border: 1px solid var(--border-subtle);
    border-radius: 10px;
    padding: 0.9rem 1.05rem;
    transition: background-color 0.2s ease, border-color 0.2s ease;
}
.tc-ep-kpi-tile.is-success {
    background: var(--accent-success-bg);
    border-color: var(--accent-success);
}
.tc-ep-kpi-tile.is-primary {
    background: var(--primary-light);
    border-color: var(--primary);
}
.tc-ep-kpi-tile.is-warning {
    background: var(--accent-warning-bg);
    border-color: var(--accent-warning);
}
.tc-ep-kpi-lbl {
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    font-weight: 700;
    color: var(--text-muted);
    margin-bottom: 0.25rem;
}
.tc-ep-kpi-val {
    font-size: 1.12rem;
    font-weight: 800;
    color: var(--text-main);
}
.tc-ep-progress-track {
    position: relative;
    height: 11px;
    background: var(--border-subtle);
    border-radius: 999px;
    overflow: hidden;
}
.tc-ep-progress-fill {
    height: 100%;
    border-radius: 999px;
    transition: width 0.35s ease;
}
.tc-ep-locked-card {
    padding: 1.5rem;
    border: 1.5px solid var(--accent-warning);
    background: var(--accent-warning-bg);
}
.tc-ep-unlocked-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
    background: var(--accent-success-bg);
    border: 1px solid var(--accent-success);
    padding: 0.9rem 1.25rem;
    border-radius: 10px;
    color: var(--text-main);
}
.tc-ep-tabs {
    display: flex;
    gap: 0.55rem;
    flex-wrap: wrap;
}
.tc-ep-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.6rem 1.1rem;
    border-radius: 8px;
    border: 1px solid var(--border-strong);
    background: var(--bg-card-hover);
    color: var(--text-main);
    font-size: 0.84rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.15s ease;
}
.tc-ep-tab-btn:hover {
    border-color: var(--primary);
    color: var(--primary);
}
.tc-ep-tab-btn.is-active {
    background: var(--primary);
    border-color: var(--primary);
    color: #ffffff;
    box-shadow: 0 4px 10px var(--primary-focus);
}
.tc-ep-panel {
    display: none;
}
.tc-ep-panel.is-visible {
    display: block;
}
.tc-ep-form-box {
    background: var(--bg-card-hover);
    border: 1px solid var(--border-subtle);
    border-radius: 12px;
    padding: 1.35rem;
}
.tc-ep-form-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1rem 1.15rem;
}
@media (max-width: 1024px) {
    .tc-ep-form-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 640px) {
    .tc-ep-form-grid {
        grid-template-columns: 1fr;
    }
}
.tc-ep-form-actions {
    grid-column: 1 / -1;
    display: flex;
    justify-content: flex-end;
    padding-top: 0.35rem;
    border-top: 1px solid var(--border-subtle);
}
.tc-ep-pass-item {
    border: 1px solid var(--border-subtle);
    border-radius: 12px;
    padding: 1.15rem 1.25rem;
    margin-bottom: 0.9rem;
    background: var(--bg-card-hover);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1.25rem;
}
.tc-ep-pass-item.is-approved {
    border-left: 4px solid var(--accent-success);
}
.tc-ep-pass-item.is-rejected {
    border-left: 4px solid var(--accent-danger);
}
.tc-ep-pass-item.is-pending {
    border-left: 4px solid var(--accent-warning);
}
.tc-ep-qr-frame {
    background: #ffffff;
    color: #0f172a;
    border: 1.5px solid var(--border-strong);
    border-radius: 10px;
    padding: 0.75rem 1rem;
    display: inline-flex;
    flex-direction: column;
    align-items: center;
    gap: 0.45rem;
}
.tc-ep-status-box {
    padding: 0.75rem 1rem;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 700;
}
.tc-ep-status-box.is-danger {
    background: var(--accent-danger-bg);
    border: 1px solid var(--accent-danger);
    color: var(--accent-danger);
}
.tc-ep-status-box.is-warning {
    background: var(--accent-warning-bg);
    border: 1px solid var(--accent-warning);
    color: var(--accent-warning);
}
[data-theme="dark"] input[type="date"].tc-input {
    color-scheme: dark;
}
</style>

<div class="tc-ep-page">
    <!-- Page Header -->
    <div class="tc-no-print" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main);">
                Exam Admit Card &amp; Permission Portal
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Download your official white Admit Card once installment clearance is met, or request a One-Day Course Exam Permission QR.
            </p>
        </div>
        <div class="tc-breadcrumb-bar" style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem; color: var(--text-muted);">
            <a href="{{ route('dashboard') }}" style="color: var(--primary); text-decoration: none;"><i data-lucide="home" style="width: 14px; height: 14px;"></i></a>
            <span>/</span>
            <span style="color: var(--primary); font-weight: 600;">ADMIT CARD</span>
            <span>/</span>
            <span>{{ strtoupper($examType) }}</span>
        </div>
    </div>

    <div class="tc-no-print">
        @include('student._student_selector')

        @if($errors->any())
            <div class="tc-alert tc-alert-danger" style="margin-bottom: 1rem;">
                <div>
                    <strong>Please correct the following:</strong>
                    <ul style="margin: 0.35rem 0 0 1.2rem;">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>

    <!-- Fixed Running Semester Pill & Exam Type Switcher -->
    <div class="tc-card tc-ep-header-bar tc-no-print">
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <span style="font-size: 0.84rem; font-weight: 700; color: var(--text-muted);">Running Semester:</span>
            <div class="tc-ep-active-sem-pill">
                <span class="tc-ep-sem-dot"></span>
                <span>{{ $selectedSemester?->name ?? 'No Active Semester' }}</span>
                <span class="tc-badge tc-badge-success" style="font-size: 0.68rem;">ACTIVE</span>
            </div>
        </div>

        <div class="tc-ep-tabs">
            <a href="{{ route('student.admit-card', array_filter(['exam_type' => 'midterm', 'student_id' => request('student_id')])) }}"
               class="tc-btn {{ $examType === 'midterm' ? 'tc-btn-primary' : 'tc-btn-outline' }}"
               style="text-decoration: none;">
                Mid Term Admit Card (70%)
            </a>
            <a href="{{ route('student.admit-card', array_filter(['exam_type' => 'final', 'student_id' => request('student_id')])) }}"
               class="tc-btn {{ $examType === 'final' ? 'tc-btn-primary' : 'tc-btn-outline' }}"
               style="text-decoration: none;">
                Final Admit Card (100%)
            </a>
        </div>
    </div>

    @if($student && $selectedSemester && $clearance)
    <!-- Financial Clearance Summary Gauge -->
    <div class="tc-card tc-no-print" style="padding: 1.25rem 1.5rem;">
        <div class="tc-ep-kpi-grid">
            <div class="tc-ep-kpi-tile">
                <div class="tc-ep-kpi-lbl">Total Payable (+Prev Due)</div>
                <div class="tc-ep-kpi-val">BDT {{ number_format($clearance['final_target'], 2) }}</div>
            </div>
            <div class="tc-ep-kpi-tile is-success">
                <div class="tc-ep-kpi-lbl">Total Paid Amount</div>
                <div class="tc-ep-kpi-val" style="color: var(--accent-success);">
                    BDT {{ number_format($clearance['received'], 2) }} ({{ number_format($clearance['paid_percentage'], 1) }}%)
                </div>
            </div>
            <div class="tc-ep-kpi-tile is-primary">
                <div class="tc-ep-kpi-lbl">Midterm Target (40% + 30%)</div>
                <div class="tc-ep-kpi-val" style="color: {{ $clearance['midterm_cleared'] ? 'var(--accent-success)' : 'var(--accent-warning)' }};">
                    BDT {{ number_format($clearance['midterm_target'], 2) }}
                    <div style="font-size: 0.74rem; font-weight: 700; margin-top: 0.15rem;">
                        {{ $clearance['midterm_cleared'] ? 'CLEARED (70%+)' : 'Due: BDT ' . number_format($clearance['midterm_shortfall'], 2) }}
                    </div>
                </div>
            </div>
            <div class="tc-ep-kpi-tile is-warning">
                <div class="tc-ep-kpi-lbl">Final Target (100% Clear)</div>
                <div class="tc-ep-kpi-val" style="color: {{ $clearance['final_cleared'] ? 'var(--accent-success)' : 'var(--accent-danger)' }};">
                    BDT {{ number_format($clearance['final_target'], 2) }}
                    <div style="font-size: 0.74rem; font-weight: 700; margin-top: 0.15rem;">
                        {{ $clearance['final_cleared'] ? 'CLEARED (100%)' : 'Due: BDT ' . number_format($clearance['final_shortfall'], 2) }}
                    </div>
                </div>
            </div>
        </div>

        <div class="tc-ep-progress-track">
            <div class="tc-ep-progress-fill" style="width: {{ min(100, $clearance['paid_percentage']) }}%; background: {{ $clearance['final_cleared'] ? 'var(--accent-success)' : ($clearance['midterm_cleared'] ? 'var(--primary)' : 'var(--accent-warning)') }};"></div>
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 0.74rem; color: var(--text-muted); margin-top: 0.4rem; font-weight: 600;">
            <span>0%</span>
            <span>40% Registration</span>
            <span style="color: var(--primary);">70% Midterm Threshold</span>
            <span style="color: var(--accent-success);">100% Final Threshold</span>
        </div>
    </div>

    <!-- ADMIT CARD DISPLAY OR LOCK NOTICE -->
    @if($registeredCourses->isEmpty())
        <div class="tc-card tc-no-print" style="padding: 2rem; text-align: center; color: var(--text-muted);">
            <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main);">No Registered Courses in {{ $selectedSemester->name }}</h3>
            <p style="font-size: 0.88rem; margin-top: 0.35rem;">Please complete Semester Registration before generating an Admit Card or Exam Permission.</p>
            <a href="{{ route('student.semester-registration', array_filter(['student_id' => request('student_id')])) }}" class="tc-btn tc-btn-primary" style="margin-top: 0.85rem; text-decoration: none;">
                Go to Semester Registration
            </a>
        </div>
    @elseif($isEligible)
        <!-- Action Toolbar -->
        <div class="tc-ep-unlocked-bar tc-no-print">
            <div style="color: var(--accent-success); font-weight: 700; font-size: 0.92rem;">
                &#10003; {{ $requiredLabel }} satisfied for {{ $selectedSemester->name }}. Official White Admit Card unlocked.
            </div>
            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                <button type="button" onclick="window.print()" class="tc-btn tc-btn-secondary">
                    <i data-lucide="printer" style="width: 16px; height: 16px;"></i>
                    Print White Admit Card
                </button>
                <a href="{{ route('student.admit-card.pdf', array_filter(['exam_type' => $examType, 'student_id' => request('student_id')])) }}"
                   class="tc-btn tc-btn-primary" style="text-decoration: none;">
                    <i data-lucide="download" style="width: 16px; height: 16px;"></i>
                    Download PDF
                </a>
            </div>
        </div>

        <!-- OFFICIAL PURE WHITE ADMIT CARD TEMPLATE -->
        <div class="tc-admit-print-wrap" style="padding: 0.35rem 0;">
            <div class="tc-white-admit-outer">
                <div class="tc-white-admit-inner">
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 1rem;">
                        <tr>
                            <td style="width: 78px; vertical-align: middle; text-align: left;">
                                <svg viewBox="0 0 64 64" width="60" height="60" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="32" cy="32" r="29" fill="#ffffff" stroke="#0f172a" stroke-width="2.2"/>
                                    <circle cx="32" cy="32" r="24" fill="none" stroke="#334155" stroke-width="1"/>
                                    <path d="M32 14L14 23L32 32L50 23L32 14Z" fill="#0f172a"/>
                                    <path d="M19 29V41C19 46.5 24.8 50.5 32 52C39.2 50.5 45 46.5 45 41V29L32 35.5L19 29Z" fill="none" stroke="#0f172a" stroke-width="2"/>
                                    <circle cx="32" cy="40" r="3" fill="#0f172a"/>
                                </svg>
                            </td>
                            <td style="vertical-align: middle; text-align: center; padding: 0 0.75rem;">
                                <div style="font-size: 1.45rem; font-weight: 800; color: #0f172a; letter-spacing: 0.01em;">
                                    {{ $institutionName }}
                                </div>
                                <div style="display: inline-block; margin-top: 0.45rem; padding: 0.25rem 1.35rem; border: 1.5px solid #0f172a; font-size: 1.05rem; font-weight: 800; letter-spacing: 0.08em; color: #0f172a; background: #ffffff;">
                                    ADMIT CARD
                                </div>
                            </td>
                            <td style="width: 88px; vertical-align: top; text-align: right;">
                                <div style="width: 82px; height: 96px; border: 1px solid #334155; background: #ffffff; display: inline-flex; align-items: center; justify-content: center; overflow: hidden;">
                                    @if($studentPhotoUri)
                                        <img src="{{ $studentPhotoUri }}" alt="{{ $student->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                                    @else
                                        <div style="font-size: 1.15rem; font-weight: 800; color: #475569;">
                                            {{ strtoupper(substr($student->name, 0, 2)) }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </table>

                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 1rem; font-size: 0.88rem; color: #0f172a;">
                        <tr>
                            <td style="width: 120px; padding: 0.22rem 0.25rem; font-weight: 600;">ID No.:</td>
                            <td style="padding: 0.22rem 0.5rem; font-weight: 800; font-family: 'JetBrains Mono', monospace;">{{ $student->official_id ?? $student->system_id }}</td>
                            <td style="width: 145px; padding: 0.22rem 0.25rem; font-weight: 600;">Semester:</td>
                            <td style="padding: 0.22rem 0.25rem; font-weight: 700;">{{ $selectedSemester->name }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 0.22rem 0.25rem; font-weight: 600;">Student Name:</td>
                            <td style="padding: 0.22rem 0.5rem; font-weight: 700;">{{ $student->studentProfile?->full_legal_name ?? $student->name }}</td>
                            <td style="padding: 0.22rem 0.25rem; font-weight: 600;">Enrolled Semester:</td>
                            <td style="padding: 0.22rem 0.25rem; font-weight: 700;">{{ $clearance['enrolled_semester_no'] }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 0.22rem 0.25rem; font-weight: 600;">Program Name:</td>
                            <td colspan="3" style="padding: 0.22rem 0.5rem; font-weight: 700;">
                                {{ $student->studentProfile?->program?->name ?? 'Undergraduate / Graduate Degree Program' }}
                                @if($student->studentProfile?->program?->code)
                                    ({{ $student->studentProfile->program->code }})
                                @endif
                            </td>
                        </tr>
                    </table>

                    <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem; color: #0f172a; border: 1px solid #334155;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid #334155;">
                                <th style="padding: 0.45rem 0.6rem; text-align: left; border-right: 1px solid #cbd5e1; width: 120px;">Course code</th>
                                <th style="padding: 0.45rem 0.6rem; text-align: left; border-right: 1px solid #cbd5e1;">Course Title</th>
                                <th style="padding: 0.45rem 0.6rem; text-align: center; border-right: 1px solid #cbd5e1; width: 90px;">Section</th>
                                <th style="padding: 0.45rem 0.6rem; text-align: left; width: 140px;">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($registeredCourses as $cr)
                                <tr style="border-bottom: 1px solid #e2e8f0;">
                                    <td style="padding: 0.42rem 0.6rem; font-weight: 700; border-right: 1px solid #e2e8f0;">{{ $cr->course?->code }}</td>
                                    <td style="padding: 0.42rem 0.6rem; border-right: 1px solid #e2e8f0;">{{ $cr->course?->title }}</td>
                                    <td style="padding: 0.42rem 0.6rem; text-align: center; border-right: 1px solid #e2e8f0; font-weight: 600;">{{ $cr->section?->name ?? 'A' }}</td>
                                    <td style="padding: 0.42rem 0.6rem; color: #334155;">Allowed</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div style="margin-top: 0.75rem; font-size: 0.86rem; font-weight: 700; color: #0f172a;">
                        Valid for {{ $examTitleUpper }}, {{ $selectedSemester->name }}
                    </div>

                    <table style="width: 100%; border-collapse: collapse; margin-top: 1.5rem;">
                        <tr>
                            <td style="width: 55%; vertical-align: bottom; text-align: left;">
                                @if($sigDataUri)
                                    <img src="{{ $sigDataUri }}" alt="Controller Signature" style="height: 36px; width: auto; display: block; margin-bottom: 2px;">
                                @endif
                                <div style="width: 210px; border-top: 1px solid #0f172a; padding-top: 4px; font-size: 0.82rem; font-weight: 700; color: #0f172a;">
                                    Controller of Examinations
                                </div>
                            </td>
                            <td style="width: 45%; vertical-align: bottom; text-align: right; font-size: 0.74rem; color: #475569;">
                                <div style="display: inline-block; border: 1px solid #0f172a; padding: 0.25rem 0.6rem; font-weight: 700; color: #0f172a;">
                                    ACCOUNTS CLEARED ({{ $examType === 'final' ? '100%' : '70%+' }})
                                </div>
                                <div style="margin-top: 0.25rem;">Generated: {{ now()->format('d M Y, h:i A') }}</div>
                            </td>
                        </tr>
                    </table>

                    <div style="margin-top: 1rem; padding-top: 0.5rem; border-top: 1px solid #0f172a; text-align: center; font-size: 0.74rem; color: #334155; font-weight: 500;">
                        {{ $campusAddress }}
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- LOCKED ADMIT CARD BANNER + "Take an Exam Permission" CTA -->
        <div class="tc-card tc-ep-locked-card tc-no-print">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div style="max-width: 720px;">
                    <span class="tc-badge tc-badge-warning" style="font-size: 0.74rem; text-transform: uppercase;">
                        {{ $examTitleUpper }} Admit Card Locked
                    </span>
                    <h2 style="font-size: 1.12rem; font-weight: 800; color: var(--text-main); margin: 0.6rem 0 0.35rem;">
                        @if($examType === 'final')
                            Please pay BDT {{ number_format($shortfallAmount, 2) }} (100% remaining payment) and get Admit Card to attend {{ $selectedSemester->name }} Final Exam.
                        @else
                            Please pay BDT {{ number_format($shortfallAmount, 2) }} (70% threshold from current due of BDT {{ number_format($clearance['current_due'], 2) }}) and get Admit Card to attend {{ $selectedSemester->name }} the Midterm Exam.
                        @endif
                    </h2>
                    <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0;">
                        @if($examType === 'final')
                            Final Examinations require 100% clearance (BDT {{ number_format($targetAmount, 2) }} total; paid so far: BDT {{ number_format($clearance['received'], 2) }}).
                        @else
                            Midterm Examinations require 40% + 30% (70% total = BDT {{ number_format($targetAmount, 2) }}; paid so far: BDT {{ number_format($clearance['received'], 2) }}).
                        @endif
                    </p>
                </div>

                <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                    <a href="#examPermissionPanel"
                       onclick="document.getElementById('examPermissionPanel').scrollIntoView({ behavior: 'smooth' });"
                       class="tc-btn tc-btn-primary" style="text-decoration: none;">
                        Take an Exam Permission
                    </a>
                    <a href="{{ route('student.payment-information', array_filter(['student_id' => request('student_id')])) }}"
                       class="tc-btn tc-btn-outline" style="text-decoration: none;">
                        Pay via Fee Invoices
                    </a>
                </div>
            </div>
        </div>
    @endif

    @if($registeredCourses->isNotEmpty())
    <!-- TAKE AN EXAM PERMISSION PANEL -->
    <div id="examPermissionPanel" class="tc-card tc-no-print" style="padding: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
            <div style="max-width: 680px;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--text-main); margin: 0;">
                    Take an Exam Permission (One-Day Course QR Pass)
                </h2>
                <p style="font-size: 0.83rem; color: var(--text-muted); margin-top: 0.25rem;">
                    Need exam hall permission for a specific course while clearing partial dues? Choose Instant Demo Online Partial Payment for immediate 1-day QR, or submit already-paid mobile banking details for Admin review.
                </p>
            </div>

            <div class="tc-ep-tabs">
                <button type="button" id="epTabBtnOnline"
                        onclick="switchPermissionMode('online')"
                        class="tc-ep-tab-btn {{ $activeModeTab === 'online' ? 'is-active' : '' }}">
                    <i data-lucide="zap" style="width: 15px; height: 15px;"></i>
                    <span>1. Online Partial Payment (Instant QR)</span>
                </button>
                <button type="button" id="epTabBtnManual"
                        onclick="switchPermissionMode('manual')"
                        class="tc-ep-tab-btn {{ $activeModeTab === 'manual' ? 'is-active' : '' }}">
                    <i data-lucide="smartphone" style="width: 15px; height: 15px;"></i>
                    <span>2. Already Paid via Phone / Trx ID (Admin Review)</span>
                </button>
            </div>
        </div>

        <!-- Option A: Demo Online Partial Payment Form -->
        <div id="epPanelOnline" class="tc-ep-panel {{ $activeModeTab === 'online' ? 'is-visible' : '' }}">
            <form method="POST" action="{{ route('student.admit-card.permission.online') }}" class="tc-ep-form-box">
                @csrf
                <input type="hidden" name="submission_mode_tab" value="online">
                @if(request('student_id'))
                    <input type="hidden" name="student_id" value="{{ request('student_id') }}">
                @endif

                <div class="tc-ep-form-grid">
                    <div>
                        <label class="tc-label">Exam Type <span class="required">*</span></label>
                        <select name="exam_type" class="tc-select" required>
                            <option value="midterm" {{ $examType === 'midterm' ? 'selected' : '' }}>Mid Term Examination</option>
                            <option value="final" {{ $examType === 'final' ? 'selected' : '' }}>Final Examination</option>
                        </select>
                    </div>

                    <div>
                        <label class="tc-label">Course For Exam Permission <span class="required">*</span></label>
                        <select name="course_id" class="tc-select" required>
                            <option value="">-- Select Registered Course --</option>
                            @foreach($registeredCourses as $cr)
                                <option value="{{ $cr->course_id }}" {{ old('course_id') == $cr->course_id ? 'selected' : '' }}>
                                    {{ $cr->course?->code }} &mdash; {{ $cr->course?->title }} (Sec {{ $cr->section?->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="tc-label">Valid Exam Date (One-Day Only) <span class="required">*</span></label>
                        <input type="date" name="exam_date" min="{{ now()->toDateString() }}" value="{{ old('exam_date', now()->toDateString()) }}" class="tc-input" required>
                        <div class="tc-help-text" style="color: var(--accent-warning);">QR expires automatically after this date.</div>
                    </div>

                    <div>
                        <label class="tc-label">Demo Payment Gateway <span class="required">*</span></label>
                        <select name="payment_channel" class="tc-select" required>
                            <option value="demo_sslcommerz">Demo SSLCommerz (Visa / MasterCard)</option>
                            <option value="demo_bkash">Demo bKash Checkout</option>
                            <option value="demo_nagad">Demo Nagad Checkout</option>
                            <option value="demo_card">Demo Debit / NexusPay</option>
                        </select>
                    </div>

                    <div>
                        <label class="tc-label">Partial Payment Amount (BDT) <span class="required">*</span></label>
                        <input type="number" step="0.01" min="1" max="{{ max(1, (float) ($invoice?->due_amount ?? 0)) }}"
                               name="paid_amount"
                               value="{{ old('paid_amount', min(2000, max(1, (float) ($invoice?->due_amount ?? 2000)))) }}"
                               class="tc-input" required>
                        <div class="tc-help-text">
                            Max allowed: BDT {{ number_format((float) ($invoice?->due_amount ?? 0), 2) }}
                        </div>
                    </div>

                    <div>
                        <label class="tc-label">Note (Optional)</label>
                        <input type="text" name="student_note" value="{{ old('student_note') }}" placeholder="e.g. Partial payment for midterm room pass" class="tc-input">
                    </div>

                    <div class="tc-ep-form-actions">
                        <button type="submit" class="tc-btn tc-btn-primary">
                            <i data-lucide="qr-code" style="width: 16px; height: 16px;"></i>
                            Pay Partial Online &amp; Generate 1-Day QR Pass
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Option B: Pre-Paid Phone/Mobile Banking Submission -->
        <div id="epPanelManual" class="tc-ep-panel {{ $activeModeTab === 'manual' ? 'is-visible' : '' }}">
            <form method="POST" action="{{ route('student.admit-card.permission.manual') }}" class="tc-ep-form-box">
                @csrf
                <input type="hidden" name="submission_mode_tab" value="manual">
                @if(request('student_id'))
                    <input type="hidden" name="student_id" value="{{ request('student_id') }}">
                @endif

                <div class="tc-ep-form-grid">
                    <div>
                        <label class="tc-label">Exam Type <span class="required">*</span></label>
                        <select name="exam_type" class="tc-select" required>
                            <option value="midterm" {{ $examType === 'midterm' ? 'selected' : '' }}>Mid Term Examination</option>
                            <option value="final" {{ $examType === 'final' ? 'selected' : '' }}>Final Examination</option>
                        </select>
                    </div>

                    <div>
                        <label class="tc-label">Course Name &amp; Code <span class="required">*</span></label>
                        <select name="course_id" class="tc-select" required>
                            <option value="">-- Select Registered Course --</option>
                            @foreach($registeredCourses as $cr)
                                <option value="{{ $cr->course_id }}" {{ old('course_id') == $cr->course_id ? 'selected' : '' }}>
                                    {{ $cr->course?->code }} &mdash; {{ $cr->course?->title }} (Sec {{ $cr->section?->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="tc-label">Exam Date <span class="required">*</span></label>
                        <input type="date" name="exam_date" min="{{ now()->toDateString() }}" value="{{ old('exam_date', now()->toDateString()) }}" class="tc-input" required>
                    </div>

                    <div>
                        <label class="tc-label">Payment Channel <span class="required">*</span></label>
                        <select name="payment_channel" class="tc-select" required>
                            <option value="bkash">bKash</option>
                            <option value="nagad">Nagad</option>
                            <option value="rocket">Rocket</option>
                            <option value="upay">Upay</option>
                            <option value="bank">Online Bank Transfer</option>
                        </select>
                    </div>

                    <div>
                        <label class="tc-label">Sender Mobile Number <span class="required">*</span></label>
                        <input type="text" name="sender_phone" value="{{ old('sender_phone') }}" placeholder="017XXXXXXXX" class="tc-input" required>
                    </div>

                    <div>
                        <label class="tc-label">Transaction ID <span class="required">*</span></label>
                        <input type="text" name="transaction_id" value="{{ old('transaction_id') }}" placeholder="e.g. BKS94X8L20" class="tc-input" required>
                    </div>

                    <div>
                        <label class="tc-label">Paid Amount (BDT) <span class="required">*</span></label>
                        <input type="number" step="0.01" min="1" name="paid_amount" value="{{ old('paid_amount') }}" placeholder="e.g. 3000" class="tc-input" required>
                    </div>

                    <div style="grid-column: span 2;">
                        <label class="tc-label">Additional Payment Info</label>
                        <input type="text" name="student_note" value="{{ old('student_note') }}" placeholder="Reference / payment time / account holder note" class="tc-input">
                    </div>

                    <div class="tc-ep-form-actions">
                        <button type="submit" class="tc-btn tc-btn-primary">
                            <i data-lucide="send" style="width: 16px; height: 16px;"></i>
                            Submit Payment Info for Admin Approval
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- STUDENT PERMISSION PASSES & QR LIST -->
    <div class="tc-card tc-no-print" style="padding: 1.5rem;">
        <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--text-main); margin: 0 0 1rem;">
            My Exam Permission Requests &amp; One-Day QR Passes ({{ $selectedSemester->name }})
        </h3>

        @forelse($permissions as $perm)
            @php
                $isApproved = $perm->status === 'approved';
                $isRejected = $perm->status === 'rejected';
                $isExpired = $perm->isExpired();
                $canShowQr = $perm->canShowActiveQr();
                $stateCls = $isRejected ? 'is-rejected' : ($canShowQr ? 'is-approved' : ($isApproved ? 'is-rejected' : 'is-pending'));
            @endphp
            <div class="tc-ep-pass-item {{ $stateCls }}">
                <div style="flex: 1; min-width: 260px;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.45rem;">
                        <span style="font-weight: 800; font-size: 0.96rem; color: var(--text-main);">
                            {{ $perm->course?->code }} &mdash; {{ $perm->course?->title }}
                        </span>
                        <span class="tc-badge tc-badge-info">
                            {{ $perm->exam_type === 'final' ? 'Final Exam' : 'Midterm Exam' }}
                        </span>

                        @if($canShowQr && $perm->isValidToday())
                            <span class="tc-badge tc-badge-success">
                                APPROVED &bull; VALID TODAY ({{ $perm->exam_date->format('d M Y') }})
                            </span>
                        @elseif($canShowQr)
                            <span class="tc-badge tc-badge-info">
                                APPROVED &bull; VALID ON {{ $perm->exam_date->format('d M Y') }}
                            </span>
                        @elseif($isApproved && $isExpired)
                            <span class="tc-badge tc-badge-danger">
                                EXPIRED (Date Over: {{ $perm->exam_date->format('d M Y') }})
                            </span>
                        @elseif($isRejected)
                            <span class="tc-badge tc-badge-danger">
                                REJECTED
                            </span>
                        @else
                            <span class="tc-badge tc-badge-warning">
                                PENDING ADMIN REVIEW
                            </span>
                        @endif
                    </div>

                    <div style="font-size: 0.82rem; color: var(--text-muted); display: flex; flex-wrap: wrap; gap: 0.9rem;">
                        <span><strong>Exam Date:</strong> {{ $perm->exam_date?->format('d M Y') }}</span>
                        <span><strong>Paid Amount:</strong> BDT {{ number_format((float) $perm->paid_amount, 2) }}</span>
                        <span><strong>Method:</strong> {{ strtoupper(str_replace('_', ' ', $perm->payment_channel)) }}</span>
                        @if($perm->sender_phone)
                            <span><strong>Sender Phone:</strong> {{ $perm->sender_phone }}</span>
                        @endif
                        @if($perm->transaction_id)
                            <span><strong>Trx ID:</strong> <code>{{ $perm->transaction_id }}</code></span>
                        @endif
                    </div>

                    @if($isRejected && $perm->rejection_reason)
                        <div class="tc-ep-status-box is-danger" style="margin-top: 0.65rem;">
                            <strong>Rejection Reason:</strong> {{ $perm->rejection_reason }}
                        </div>
                    @endif
                </div>

                <!-- Right Side: Active QR Box OR Expired/Status Notice -->
                <div style="min-width: 215px; text-align: center;">
                    @if($canShowQr)
                        <div class="tc-ep-qr-frame">
                            <div>{!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(110)->margin(1)->generate($perm->public_verify_url) !!}</div>
                            <div style="font-family: 'JetBrains Mono', monospace; font-size: 0.92rem; font-weight: 800; color: #0f172a;">
                                CODE: #{{ $perm->short_code }}
                            </div>
                            <a href="{{ $perm->short_verify_url }}" target="_blank" style="font-size: 0.75rem; font-weight: 700; color: #2563eb; text-decoration: none;">
                                Open Public Verification &rarr;
                            </a>
                        </div>
                    @elseif($isApproved && $isExpired)
                        <div class="tc-ep-status-box is-danger">
                            QR Code Removed (Exam Date Passed)
                        </div>
                    @elseif($isRejected)
                        <div class="tc-ep-status-box is-danger">
                            No QR Issued (Rejected)
                        </div>
                    @else
                        <div class="tc-ep-status-box is-warning">
                            QR Code unlocks after Admin approves payment
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div style="text-align: center; padding: 1.5rem; color: var(--text-muted); font-size: 0.88rem;">
                No exam permission requests submitted yet for {{ $selectedSemester->name }}.
            </div>
        @endforelse
    </div>
    @endif
    @endif
</div>

<script>
function switchPermissionMode(mode) {
    const onlineBtn = document.getElementById('epTabBtnOnline');
    const manualBtn = document.getElementById('epTabBtnManual');
    const onlinePanel = document.getElementById('epPanelOnline');
    const manualPanel = document.getElementById('epPanelManual');
    if (!onlineBtn || !manualBtn || !onlinePanel || !manualPanel) return;

    if (mode === 'manual') {
        onlineBtn.classList.remove('is-active');
        manualBtn.classList.add('is-active');
        onlinePanel.classList.remove('is-visible');
        manualPanel.classList.add('is-visible');
    } else {
        manualBtn.classList.remove('is-active');
        onlineBtn.classList.add('is-active');
        manualPanel.classList.remove('is-visible');
        onlinePanel.classList.add('is-visible');
    }
}
</script>
@endsection
