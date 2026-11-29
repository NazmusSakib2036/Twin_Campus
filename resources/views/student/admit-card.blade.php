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
.tc-white-admit-outer {
    background: #ffffff;
    color: #0f172a;
    border: 2px solid #0f172a;
    padding: 5px;
    max-width: 820px;
    margin: 0 auto;
    font-family: 'Inter', Arial, sans-serif;
}
.tc-white-admit-inner {
    border: 1px solid #334155;
    background: #ffffff;
    padding: 1.5rem 1.75rem 1.15rem;
}
</style>

<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Page Header -->
    <div class="tc-no-print" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--text-main);">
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

        @if(session('success'))
            <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 0.9rem 1.1rem; border-radius: 8px; font-weight: 600; font-size: 0.9rem;">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 0.9rem 1.1rem; border-radius: 8px; font-weight: 600; font-size: 0.9rem;">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 0.9rem 1.1rem; border-radius: 8px; font-size: 0.86rem;">
                <strong>Please correct the following:</strong>
                <ul style="margin: 0.35rem 0 0 1.2rem;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <!-- Semester Filter & Exam Type Switcher -->
    <div class="tc-card tc-no-print" style="padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <form method="GET" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            @if(request('student_id'))
                <input type="hidden" name="student_id" value="{{ request('student_id') }}">
            @endif
            <input type="hidden" name="exam_type" value="{{ $examType }}">
            <label style="font-size: 0.84rem; font-weight: 700; color: var(--text-muted);">Semester:</label>
            <select name="semester_id" onchange="this.form.submit()" class="tc-input" style="min-width: 220px; font-weight: 600;">
                @foreach($semesters as $sem)
                    <option value="{{ $sem->id }}" {{ $selectedSemester?->id === $sem->id ? 'selected' : '' }}>
                        {{ $sem->name }} {{ $sem->is_current ? '(Active)' : '' }}
                    </option>
                @endforeach
            </select>
        </form>

        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <a href="{{ route('student.admit-card', array_filter(['semester_id' => $selectedSemester?->id, 'exam_type' => 'midterm', 'student_id' => request('student_id')])) }}"
               class="tc-btn"
               style="padding: 0.55rem 1.1rem; font-weight: 700; border-radius: 8px; text-decoration: none; {{ $examType === 'midterm' ? 'background: #2563eb; color: #fff;' : 'background: #f1f5f9; color: #334155;' }}">
                Mid Term Admit Card (70%)
            </a>
            <a href="{{ route('student.admit-card', array_filter(['semester_id' => $selectedSemester?->id, 'exam_type' => 'final', 'student_id' => request('student_id')])) }}"
               class="tc-btn"
               style="padding: 0.55rem 1.1rem; font-weight: 700; border-radius: 8px; text-decoration: none; {{ $examType === 'final' ? 'background: #2563eb; color: #fff;' : 'background: #f1f5f9; color: #334155;' }}">
                Final Admit Card (100%)
            </a>
        </div>
    </div>

    @if($student && $selectedSemester && $clearance)
    <!-- Financial Clearance Summary Gauge -->
    <div class="tc-card tc-no-print" style="padding: 1.25rem 1.5rem;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
            <div style="background: #f8fafc; padding: 0.85rem 1rem; border-radius: 8px; border: 1px solid var(--border-color);">
                <div style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: var(--text-muted);">Total Payable (+Prev Due)</div>
                <div style="font-size: 1.2rem; font-weight: 800; color: var(--text-main);">BDT {{ number_format($clearance['final_target'], 2) }}</div>
            </div>
            <div style="background: #ecfdf5; padding: 0.85rem 1rem; border-radius: 8px; border: 1px solid #a7f3d0;">
                <div style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: #065f46;">Total Paid Amount</div>
                <div style="font-size: 1.2rem; font-weight: 800; color: #059669;">BDT {{ number_format($clearance['received'], 2) }} ({{ number_format($clearance['paid_percentage'], 1) }}%)</div>
            </div>
            <div style="background: #eff6ff; padding: 0.85rem 1rem; border-radius: 8px; border: 1px solid #bfdbfe;">
                <div style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: #1e40af;">Midterm Target (40% + 30%)</div>
                <div style="font-size: 1.05rem; font-weight: 800; color: {{ $clearance['midterm_cleared'] ? '#059669' : '#b45309' }};">
                    BDT {{ number_format($clearance['midterm_target'], 2) }}
                    <span style="font-size: 0.75rem;">({{ $clearance['midterm_cleared'] ? 'CLEARED' : 'Due: ' . number_format($clearance['midterm_shortfall'], 2) }})</span>
                </div>
            </div>
            <div style="background: #fefce8; padding: 0.85rem 1rem; border-radius: 8px; border: 1px solid #fde68a;">
                <div style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: #854d0e;">Final Target (100% Clear)</div>
                <div style="font-size: 1.05rem; font-weight: 800; color: {{ $clearance['final_cleared'] ? '#059669' : '#dc2626' }};">
                    BDT {{ number_format($clearance['final_target'], 2) }}
                    <span style="font-size: 0.75rem;">({{ $clearance['final_cleared'] ? 'CLEARED' : 'Due: ' . number_format($clearance['final_shortfall'], 2) }})</span>
                </div>
            </div>
        </div>

        <!-- Visual Threshold Progress Bar -->
        <div style="position: relative; height: 12px; background: #e2e8f0; border-radius: 999px; overflow: hidden;">
            <div style="height: 100%; width: {{ min(100, $clearance['paid_percentage']) }}%; background: {{ $clearance['final_cleared'] ? '#10b981' : ($clearance['midterm_cleared'] ? '#2563eb' : '#f59e0b') }}; transition: width 0.3s ease;"></div>
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 0.72rem; color: var(--text-muted); margin-top: 0.35rem; font-weight: 600;">
            <span>0%</span>
            <span>40% Registration</span>
            <span style="color: #1e40af;">70% Midterm Threshold</span>
            <span style="color: #059669;">100% Final Threshold</span>
        </div>
    </div>

    <!-- ADMIT CARD DISPLAY OR LOCK NOTICE -->
    @if($registeredCourses->isEmpty())
        <div class="tc-card tc-no-print" style="padding: 2rem; text-align: center; color: var(--text-muted);">
            <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main);">No Registered Courses in {{ $selectedSemester->name }}</h3>
            <p style="font-size: 0.88rem; margin-top: 0.35rem;">Please complete Semester Registration before generating an Admit Card or Exam Permission.</p>
            <a href="{{ route('student.semester-registration', array_filter(['student_id' => request('student_id')])) }}" class="tc-btn tc-btn-primary" style="margin-top: 0.85rem; display: inline-flex;">Go to Semester Registration</a>
        </div>
    @elseif($isEligible)
        <!-- Action Toolbar -->
        <div class="tc-no-print" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 0.85rem 1.25rem; border-radius: 10px;">
            <div style="color: #065f46; font-weight: 700; font-size: 0.92rem;">
                &#10003; {{ $requiredLabel }} satisfied for {{ $selectedSemester->name }}. Official White Admit Card unlocked.
            </div>
            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                <button type="button" onclick="window.print()" class="tc-btn" style="background: #0f172a; color: #ffffff; font-weight: 700; padding: 0.5rem 1rem; border-radius: 8px; cursor: pointer;">
                    Print White Admit Card
                </button>
                <a href="{{ route('student.admit-card.pdf', array_filter(['semester_id' => $selectedSemester->id, 'exam_type' => $examType, 'student_id' => request('student_id')])) }}"
                   class="tc-btn" style="background: #2563eb; color: #ffffff; font-weight: 700; padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none;">
                    Download PDF
                </a>
            </div>
        </div>

        <!-- OFFICIAL PURE WHITE ADMIT CARD TEMPLATE (Matching Uploaded Image Structure) -->
        <div class="tc-admit-print-wrap" style="padding: 0.5rem 0;">
            <div class="tc-white-admit-outer">
                <div class="tc-white-admit-inner">
                    <!-- Top Header Row: University Seal | Institution Name + ADMIT CARD | Student Passport Photo -->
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

                    <!-- Student & Semester Metadata 2-Column Block -->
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

                    <!-- Registered Courses Table -->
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

                    <!-- Validity Statement -->
                    <div style="margin-top: 0.75rem; font-size: 0.86rem; font-weight: 700; color: #0f172a;">
                        Valid for {{ $examTitleUpper }}, {{ $selectedSemester->name }}
                    </div>

                    <!-- Signature & Verification Footer -->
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

                    <!-- Institutional Address Strip -->
                    <div style="margin-top: 1rem; padding-top: 0.5rem; border-top: 1px solid #0f172a; text-align: center; font-size: 0.74rem; color: #334155; font-weight: 500;">
                        {{ $campusAddress }}
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- LOCKED ADMIT CARD BANNER + "Take an Exam Permission" CTA -->
        <div class="tc-card tc-no-print" style="padding: 1.5rem; border: 2px solid #f59e0b; background: #fffbeb;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div style="max-width: 720px;">
                    <div style="display: inline-block; padding: 0.22rem 0.65rem; border-radius: 999px; background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; font-size: 0.74rem; font-weight: 800; text-transform: uppercase;">
                        {{ $examTitleUpper }} Admit Card Locked
                    </div>
                    <h2 style="font-size: 1.15rem; font-weight: 800; color: #78350f; margin: 0.6rem 0 0.35rem;">
                        @if($examType === 'final')
                            Please pay BDT {{ number_format($shortfallAmount, 2) }} (100% remaining payment) and get Admit Card to attend {{ $selectedSemester->name }} Final Exam.
                        @else
                            Please pay BDT {{ number_format($shortfallAmount, 2) }} (70% threshold from current due of BDT {{ number_format($clearance['current_due'], 2) }}) and get Admit Card to attend {{ $selectedSemester->name }} the Midterm Exam.
                        @endif
                    </h2>
                    <p style="font-size: 0.85rem; color: #92400e; margin: 0;">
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
                       class="tc-btn"
                       style="background: #2563eb; color: #ffffff; font-weight: 700; padding: 0.7rem 1.25rem; border-radius: 8px; text-decoration: none; box-shadow: 0 4px 10px rgba(37,99,235,0.25);">
                        Take an Exam Permission
                    </a>
                    <a href="{{ route('student.payment-information', array_filter(['student_id' => request('student_id')])) }}"
                       class="tc-btn"
                       style="background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; font-weight: 600; padding: 0.7rem 1rem; border-radius: 8px; text-decoration: none;">
                        Pay via Fee Invoices
                    </a>
                </div>
            </div>
        </div>
    @endif

    @if($registeredCourses->isNotEmpty())
    <!-- TAKE AN EXAM PERMISSION PANEL (Always Accessible for Course-Specific 1-Day Pass) -->
    <div id="examPermissionPanel" class="tc-card tc-no-print" style="padding: 1.5rem;" x-data="{ mode: '{{ old('submission_mode_tab', 'online') }}' }">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
            <div>
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--text-main); margin: 0;">
                    Take an Exam Permission (One-Day Course QR Pass)
                </h2>
                <p style="font-size: 0.82rem; color: var(--text-muted); margin-top: 0.25rem;">
                    Need exam hall permission for a specific course while clearing partial dues? Choose Instant Demo Online Partial Payment for immediate 1-day QR, or submit already-paid mobile banking details for Admin review.
                </p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <button type="button" @click="mode = 'online'"
                        :style="mode === 'online' ? 'background:#2563eb;color:#fff;' : 'background:#f1f5f9;color:#334155;'"
                        style="padding: 0.5rem 0.95rem; border: none; border-radius: 8px; font-weight: 700; font-size: 0.82rem; cursor: pointer;">
                    1. Online Partial Payment (Instant QR)
                </button>
                <button type="button" @click="mode = 'manual'"
                        :style="mode === 'manual' ? 'background:#0f172a;color:#fff;' : 'background:#f1f5f9;color:#334155;'"
                        style="padding: 0.5rem 0.95rem; border: none; border-radius: 8px; font-weight: 700; font-size: 0.82rem; cursor: pointer;">
                    2. Already Paid via Phone / Trx ID (Admin Review)
                </button>
            </div>
        </div>

        <!-- Option A: Demo Online Partial Payment Form -->
        <form x-show="mode === 'online'" method="POST" action="{{ route('student.admit-card.permission.online') }}"
              style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; background: #f8fafc; padding: 1.25rem; border-radius: 10px; border: 1px solid #e2e8f0;">
            @csrf
            <input type="hidden" name="submission_mode_tab" value="online">
            <input type="hidden" name="semester_id" value="{{ $selectedSemester->id }}">
            @if(request('student_id'))
                <input type="hidden" name="student_id" value="{{ request('student_id') }}">
            @endif

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Exam Type *</label>
                <select name="exam_type" class="tc-input" style="width: 100%;" required>
                    <option value="midterm" {{ $examType === 'midterm' ? 'selected' : '' }}>Mid Term Examination</option>
                    <option value="final" {{ $examType === 'final' ? 'selected' : '' }}>Final Examination</option>
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Course For Exam Permission *</label>
                <select name="course_id" class="tc-input" style="width: 100%;" required>
                    <option value="">-- Select Registered Course --</option>
                    @foreach($registeredCourses as $cr)
                        <option value="{{ $cr->course_id }}" {{ old('course_id') == $cr->course_id ? 'selected' : '' }}>
                            {{ $cr->course?->code }} &mdash; {{ $cr->course?->title }} (Sec {{ $cr->section?->name }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Valid Exam Date (One-Day Only) *</label>
                <input type="date" name="exam_date" min="{{ now()->toDateString() }}" value="{{ old('exam_date', now()->toDateString()) }}" class="tc-input" style="width: 100%;" required>
                <div style="font-size: 0.7rem; color: #b45309; margin-top: 0.2rem;">QR expires automatically after this date.</div>
            </div>

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Demo Payment Gateway *</label>
                <select name="payment_channel" class="tc-input" style="width: 100%;" required>
                    <option value="demo_sslcommerz">Demo SSLCommerz (Visa / MasterCard)</option>
                    <option value="demo_bkash">Demo bKash Checkout</option>
                    <option value="demo_nagad">Demo Nagad Checkout</option>
                    <option value="demo_card">Demo Debit / NexusPay</option>
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Partial Payment Amount (BDT) *</label>
                <input type="number" step="0.01" min="1" max="{{ max(1, (float) ($invoice?->due_amount ?? 0)) }}"
                       name="paid_amount"
                       value="{{ old('paid_amount', min(2000, max(1, (float) ($invoice?->due_amount ?? 2000)))) }}"
                       class="tc-input" style="width: 100%;" required>
                <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 0.2rem;">
                    Max allowed: BDT {{ number_format((float) ($invoice?->due_amount ?? 0), 2) }}
                </div>
            </div>

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Note (Optional)</label>
                <input type="text" name="student_note" value="{{ old('student_note') }}" placeholder="e.g. Partial payment for midterm room pass" class="tc-input" style="width: 100%;">
            </div>

            <div style="grid-column: 1 / -1; display: flex; justify-content: flex-end;">
                <button type="submit" class="tc-btn tc-btn-primary" style="font-weight: 700; padding: 0.65rem 1.4rem;">
                    Pay Partial Online &amp; Generate 1-Day QR Pass
                </button>
            </div>
        </form>

        <!-- Option B: Pre-Paid Phone/Mobile Banking Submission for Admin Review -->
        <form x-show="mode === 'manual'" x-cloak method="POST" action="{{ route('student.admit-card.permission.manual') }}"
              style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; background: #f8fafc; padding: 1.25rem; border-radius: 10px; border: 1px solid #e2e8f0;">
            @csrf
            <input type="hidden" name="submission_mode_tab" value="manual">
            <input type="hidden" name="semester_id" value="{{ $selectedSemester->id }}">
            @if(request('student_id'))
                <input type="hidden" name="student_id" value="{{ request('student_id') }}">
            @endif

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Exam Type *</label>
                <select name="exam_type" class="tc-input" style="width: 100%;" required>
                    <option value="midterm" {{ $examType === 'midterm' ? 'selected' : '' }}>Mid Term Examination</option>
                    <option value="final" {{ $examType === 'final' ? 'selected' : '' }}>Final Examination</option>
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Course Name &amp; Code *</label>
                <select name="course_id" class="tc-input" style="width: 100%;" required>
                    <option value="">-- Select Registered Course --</option>
                    @foreach($registeredCourses as $cr)
                        <option value="{{ $cr->course_id }}" {{ old('course_id') == $cr->course_id ? 'selected' : '' }}>
                            {{ $cr->course?->code }} &mdash; {{ $cr->course?->title }} (Sec {{ $cr->section?->name }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Exam Date *</label>
                <input type="date" name="exam_date" min="{{ now()->toDateString() }}" value="{{ old('exam_date', now()->toDateString()) }}" class="tc-input" style="width: 100%;" required>
            </div>

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Payment Channel *</label>
                <select name="payment_channel" class="tc-input" style="width: 100%;" required>
                    <option value="bkash">bKash</option>
                    <option value="nagad">Nagad</option>
                    <option value="rocket">Rocket</option>
                    <option value="upay">Upay</option>
                    <option value="bank">Online Bank Transfer</option>
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Sender Mobile Number *</label>
                <input type="text" name="sender_phone" value="{{ old('sender_phone') }}" placeholder="017XXXXXXXX" class="tc-input" style="width: 100%;" required>
            </div>

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Transaction ID *</label>
                <input type="text" name="transaction_id" value="{{ old('transaction_id') }}" placeholder="e.g. BKS94X8L20" class="tc-input" style="width: 100%;" required>
            </div>

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Paid Amount (BDT) *</label>
                <input type="number" step="0.01" min="1" name="paid_amount" value="{{ old('paid_amount') }}" placeholder="e.g. 3000" class="tc-input" style="width: 100%;" required>
            </div>

            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Additional Payment Info</label>
                <input type="text" name="student_note" value="{{ old('student_note') }}" placeholder="Reference / payment time / account note" class="tc-input" style="width: 100%;">
            </div>

            <div style="grid-column: 1 / -1; display: flex; justify-content: flex-end;">
                <button type="submit" class="tc-btn" style="background: #0f172a; color: #ffffff; font-weight: 700; padding: 0.65rem 1.4rem;">
                    Submit Payment Info for Admin Approval
                </button>
            </div>
        </form>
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
            @endphp
            <div style="border: 1px solid {{ $isRejected ? '#fecaca' : ($canShowQr ? '#a7f3d0' : '#e2e8f0') }}; border-radius: 10px; padding: 1.15rem; margin-bottom: 0.9rem; background: #ffffff; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.25rem;">
                <div style="flex: 1; min-width: 260px;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.45rem;">
                        <span style="font-weight: 800; font-size: 0.96rem; color: #0f172a;">
                            {{ $perm->course?->code }} &mdash; {{ $perm->course?->title }}
                        </span>
                        <span style="padding: 0.18rem 0.55rem; border-radius: 999px; font-size: 0.72rem; font-weight: 700; background: #eff6ff; color: #1d4ed8;">
                            {{ $perm->exam_type === 'final' ? 'Final Exam' : 'Midterm Exam' }}
                        </span>

                        @if($canShowQr && $perm->isValidToday())
                            <span style="padding: 0.2rem 0.6rem; border-radius: 999px; font-size: 0.72rem; font-weight: 800; background: #dcfce7; color: #166534;">
                                APPROVED &bull; VALID TODAY ({{ $perm->exam_date->format('d M Y') }})
                            </span>
                        @elseif($canShowQr)
                            <span style="padding: 0.2rem 0.6rem; border-radius: 999px; font-size: 0.72rem; font-weight: 800; background: #dbeafe; color: #1e40af;">
                                APPROVED &bull; VALID ON {{ $perm->exam_date->format('d M Y') }}
                            </span>
                        @elseif($isApproved && $isExpired)
                            <span style="padding: 0.2rem 0.6rem; border-radius: 999px; font-size: 0.72rem; font-weight: 800; background: #fee2e2; color: #991b1b;">
                                EXPIRED (Date Over: {{ $perm->exam_date->format('d M Y') }})
                            </span>
                        @elseif($isRejected)
                            <span style="padding: 0.2rem 0.6rem; border-radius: 999px; font-size: 0.72rem; font-weight: 800; background: #fee2e2; color: #991b1b;">
                                REJECTED
                            </span>
                        @else
                            <span style="padding: 0.2rem 0.6rem; border-radius: 999px; font-size: 0.72rem; font-weight: 800; background: #fef3c7; color: #92400e;">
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
                        <div style="margin-top: 0.65rem; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 0.6rem 0.85rem; border-radius: 6px; font-size: 0.82rem;">
                            <strong>Rejection Reason:</strong> {{ $perm->rejection_reason }}
                        </div>
                    @endif
                </div>

                <!-- Right Side: Active QR Box OR Expired/Status Notice -->
                <div style="min-width: 210px; text-align: center;">
                    @if($canShowQr)
                        <div style="background: #ffffff; border: 1.5px solid #0f172a; border-radius: 10px; padding: 0.75rem 1rem; display: inline-flex; flex-direction: column; align-items: center; gap: 0.45rem;">
                            <div>{!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(110)->margin(1)->generate($perm->public_verify_url) !!}</div>
                            <div style="font-family: 'JetBrains Mono', monospace; font-size: 0.92rem; font-weight: 800; color: #0f172a;">
                                CODE: #{{ $perm->short_code }}
                            </div>
                            <a href="{{ $perm->short_verify_url }}" target="_blank" style="font-size: 0.75rem; font-weight: 700; color: #2563eb; text-decoration: none;">
                                Open Public Verification &rarr;
                            </a>
                        </div>
                    @elseif($isApproved && $isExpired)
                        <div style="background: #fef2f2; border: 1px dashed #fca5a5; color: #991b1b; padding: 0.85rem 1rem; border-radius: 8px; font-size: 0.78rem; font-weight: 700;">
                            QR Code Removed (Exam Date Passed)
                        </div>
                    @elseif($isRejected)
                        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.78rem; font-weight: 700;">
                            No QR Issued (Rejected)
                        </div>
                    @else
                        <div style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.78rem; font-weight: 600;">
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
@endsection
