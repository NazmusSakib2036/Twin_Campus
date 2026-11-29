<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>Exam Permission Verification - {{ $institutionName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            background: #ffffff;
            color: #0f172a;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            color-scheme: light;
        }
        body {
            padding: 1.75rem 1rem 2.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .tc-action-bar {
            width: 100%;
            max-width: 720px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-bottom: 1.1rem;
            padding: 0.75rem 1rem;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
        }
        .tc-btn-group {
            display: flex;
            gap: 0.6rem;
            flex-wrap: wrap;
        }
        .tc-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.55rem 1.05rem;
            border-radius: 8px;
            font-size: 0.84rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.15s ease;
        }
        .tc-btn-dark { background: #0f172a; color: #ffffff; }
        .tc-btn-dark:hover { background: #1e293b; }
        .tc-btn-primary { background: #2563eb; color: #ffffff; }
        .tc-btn-primary:hover { background: #1d4ed8; }
        .tc-btn-outline { background: #ffffff; color: #0f172a; border-color: #cbd5e1; }
        .tc-btn-outline:hover { background: #f1f5f9; }

        .tc-paper-outer {
            width: 100%;
            max-width: 720px;
            background: #ffffff;
            border: 2px solid #0f172a;
            padding: 5px;
            box-shadow: 0 12px 30px -10px rgba(15, 23, 42, 0.12);
        }
        .tc-paper-inner {
            border: 1px solid #334155;
            background: #ffffff;
            padding: 1.5rem 1.65rem 1.25rem;
        }
        .tc-hdr {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1.5px solid #0f172a;
        }
        .tc-hdr-left {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }
        .tc-code-pill {
            text-align: right;
            border: 1.5px solid #0f172a;
            padding: 0.4rem 0.85rem;
            background: #ffffff;
        }
        .tc-status {
            margin-top: 1.1rem;
            padding: 0.85rem 1.05rem;
            border-radius: 6px;
            font-size: 0.88rem;
            font-weight: 700;
            border: 1px solid;
        }
        .state-valid { background: #ecfdf5; border-color: #10b981; color: #065f46; }
        .state-upcoming { background: #fffbeb; border-color: #f59e0b; color: #92400e; }
        .state-expired, .state-rejected, .state-invalid { background: #fef2f2; border-color: #ef4444; color: #991b1b; }
        .state-pending { background: #f1f5f9; border-color: #94a3b8; color: #334155; }

        .tc-student-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1.15rem;
            padding: 0.95rem 1.1rem;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
        }
        .tc-student-id-wrap {
            display: flex;
            align-items: center;
            gap: 0.95rem;
        }
        .tc-photo {
            width: 68px;
            height: 82px;
            border: 1px solid #334155;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            color: #334155;
            overflow: hidden;
            flex-shrink: 0;
        }
        .tc-photo img { width: 100%; height: 100%; object-fit: cover; }

        .tc-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.1rem;
            font-size: 0.86rem;
            border: 1px solid #cbd5e1;
        }
        .tc-table th, .tc-table td {
            padding: 0.6rem 0.8rem;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
            vertical-align: top;
        }
        .tc-table th {
            width: 175px;
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            border-right: 1px solid #cbd5e1;
        }
        .tc-table td {
            color: #0f172a;
            font-weight: 600;
            background: #ffffff;
        }
        .tc-mono { font-family: 'JetBrains Mono', monospace; }
        .tc-sign-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1.5rem;
        }
        .tc-footer-addr {
            margin-top: 1rem;
            padding-top: 0.65rem;
            border-top: 1px solid #cbd5e1;
            text-align: center;
            font-size: 0.74rem;
            color: #475569;
        }

        @media print {
            .no-print { display: none !important; }
            body { padding: 0; background: #ffffff; }
            .tc-paper-outer { box-shadow: none; max-width: 100%; }
        }
    </style>
</head>
<body>
    <!-- Top Print & PDF Action Bar -->
    <div class="tc-action-bar no-print">
        <div style="font-size: 0.84rem; font-weight: 700; color: #334155;">
            Official Exam Hall Permission Verification Registry
        </div>
        <div class="tc-btn-group">
            <button type="button" onclick="window.print()" class="tc-btn tc-btn-dark">
                Print Pass
            </button>
            @if($found && $permission)
                <a href="{{ route('exam-permission.verify-public.pdf', array_filter(['code' => $permission->short_code, 'v' => request('v')])) }}"
                   class="tc-btn tc-btn-primary">
                    Download PDF
                </a>
            @endif
            <a href="{{ auth()->check() ? (auth()->user()->isStudent() ? route('student.admit-card') : route('admin.exam-permissions.index')) : route('home') }}"
               class="tc-btn tc-btn-outline">
                Back to Portal
            </a>
        </div>
    </div>

    <div class="tc-paper-outer">
        <div class="tc-paper-inner">
            <div class="tc-hdr">
                <div class="tc-hdr-left">
                    <svg viewBox="0 0 64 64" width="50" height="50" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="32" cy="32" r="29" fill="#ffffff" stroke="#0f172a" stroke-width="2.2"/>
                        <path d="M32 14L14 23L32 32L50 23L32 14Z" fill="#0f172a"/>
                        <path d="M19 29V41C19 46.5 24.8 50.5 32 52C39.2 50.5 45 46.5 45 41V29L32 35.5L19 29Z" fill="none" stroke="#0f172a" stroke-width="2"/>
                        <circle cx="32" cy="40" r="3" fill="#0f172a"/>
                    </svg>
                    <div>
                        <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.08em; color: #2563eb; font-weight: 800;">
                            Official One-Day Exam Hall Permission
                        </div>
                        <h1 style="font-size: 1.2rem; font-weight: 800; color: #0f172a; margin-top: 0.12rem;">
                            {{ $institutionName }}
                        </h1>
                    </div>
                </div>

                @if($found)
                    <div class="tc-code-pill">
                        <div style="font-size: 0.65rem; color: #64748b; text-transform: uppercase; font-weight: 700;">Permission Code</div>
                        <div class="tc-mono" style="font-size: 1.1rem; font-weight: 800; color: #0f172a;">#{{ $permission->short_code }}</div>
                    </div>
                @endif
            </div>

            @if(!$found)
                <div class="tc-status state-invalid">
                    INVALID PERMISSION CODE &mdash; No matching institutional exam permission record exists.
                </div>
                <p style="margin-top: 1rem; font-size: 0.86rem; color: #475569;">
                    Please verify the 6-digit permission code or inspect the student's Admit Card portal directly.
                </p>
            @else
                @if($verifyState === 'valid_today')
                    <div class="tc-status state-valid">
                        &#10003; VERIFIED &mdash; VALID FOR EXAM TODAY ({{ $permission->exam_date?->format('d M Y') }})
                        <div style="font-size: 0.78rem; font-weight: 500; margin-top: 0.2rem;">
                            Student is permitted to sit ONLY for the course listed below today.
                        </div>
                    </div>
                @elseif($verifyState === 'upcoming')
                    <div class="tc-status state-upcoming">
                        NOT VALID TODAY &mdash; Valid Only On {{ $permission->exam_date?->format('d M Y') }}
                        <div style="font-size: 0.78rem; font-weight: 500; margin-top: 0.2rem;">
                            This one-day pass is approved, but cannot be used before its scheduled exam date.
                        </div>
                    </div>
                @elseif($verifyState === 'expired')
                    <div class="tc-status state-expired">
                        &#10007; EXPIRED &mdash; EXAM DATE PASSED ({{ $permission->exam_date?->format('d M Y') }})
                        <div style="font-size: 0.78rem; font-weight: 500; margin-top: 0.2rem;">
                            One-day validity ended after {{ $permission->exam_date?->format('d M Y') }}. Student must obtain a new permission pass.
                        </div>
                    </div>
                @elseif($verifyState === 'rejected')
                    <div class="tc-status state-rejected">
                        &#10007; PERMISSION REJECTED BY ADMINISTRATION
                    </div>
                @else
                    <div class="tc-status state-pending">
                        PENDING VERIFICATION &mdash; Not Approved For Exam Hall Entry
                    </div>
                @endif

                <div class="tc-student-top">
                    <div class="tc-student-id-wrap">
                        <div class="tc-photo">
                            @if($studentPhotoUri)
                                <img src="{{ $studentPhotoUri }}" alt="{{ $permission->student->name }}">
                            @else
                                {{ strtoupper(substr($permission->student->name, 0, 2)) }}
                            @endif
                        </div>
                        <div>
                            <div style="font-size: 1.06rem; font-weight: 800; color: #0f172a;">
                                {{ $permission->student->studentProfile?->full_legal_name ?? $permission->student->name }}
                            </div>
                            <div class="tc-mono" style="font-size: 0.85rem; color: #2563eb; font-weight: 700; margin-top: 0.2rem;">
                                ID No.: {{ $permission->student->official_id ?? $permission->student->system_id }}
                            </div>
                            <div style="font-size: 0.8rem; color: #475569; margin-top: 0.2rem;">
                                {{ $permission->student->studentProfile?->program?->name ?? ($permission->student->department?->name ?? 'Registered Student') }}
                            </div>
                        </div>
                    </div>

                    @if(!empty($qrSvgDataUri))
                        <div style="background: #ffffff; border: 1px solid #cbd5e1; padding: 6px; text-align: center;">
                            <img src="{{ $qrSvgDataUri }}" alt="QR" style="width: 78px; height: 78px; display: block;">
                        </div>
                    @endif
                </div>

                <table class="tc-table">
                    <tr>
                        <th>Permitted Course</th>
                        <td style="color: #1d4ed8; font-weight: 800;">
                            {{ $permission->course?->code }} &mdash; {{ $permission->course?->title }}
                        </td>
                    </tr>
                    <tr>
                        <th>Section &amp; Room</th>
                        <td>
                            Sec {{ $permission->courseRegistration?->section?->name ?? 'A' }}
                            @if($permission->courseRegistration?->section?->room)
                                &bull; Room {{ $permission->courseRegistration->section->room->room_number }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Exam Session</th>
                        <td>{{ $permission->exam_type_label }} &bull; {{ $permission->semester?->name }}</td>
                    </tr>
                    <tr>
                        <th>Valid Exam Date</th>
                        <td style="color: {{ $verifyState === 'valid_today' ? '#059669' : ($verifyState === 'upcoming' ? '#b45309' : '#dc2626') }}; font-weight: 800;">
                            {{ $permission->exam_date?->format('d M Y') }} (Single-Day Pass)
                        </td>
                    </tr>
                    <tr>
                        <th>Verification Mode</th>
                        <td>{{ $permission->submission_mode === 'online_demo_partial' ? 'Auto-Verified Online Partial Payment' : 'Admin & Accounts Reviewed Pass' }}</td>
                    </tr>
                    <tr>
                        <th>Security Audit</th>
                        <td>
                            @if($signatureValid)
                                <span style="color: #059669;">Cryptographic QR Signature Verified</span>
                            @else
                                <span style="color: #1d4ed8;">6-Digit Registry Lookup Verified</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Verified At</th>
                        <td>{{ now()->format('d M Y, h:i A') }}</td>
                    </tr>
                </table>

                <div class="tc-sign-row">
                    <div>
                        @if(!empty($sigDataUri))
                            <img src="{{ $sigDataUri }}" alt="Signature" style="height: 34px; display: block; margin-bottom: 3px;">
                        @endif
                        <div style="width: 200px; border-top: 1px solid #0f172a; padding-top: 4px; font-size: 0.8rem; font-weight: 700;">
                            Controller of Examinations
                        </div>
                    </div>
                    <div style="text-align: right; font-size: 0.74rem; color: #475569;">
                        <div style="display: inline-block; border: 1.5px solid #0f172a; padding: 0.25rem 0.6rem; font-weight: 800; color: #0f172a;">
                            {{ $verifyState === 'valid_today' ? 'APPROVED GATE PASS' : ($verifyState === 'upcoming' ? 'SCHEDULED PASS' : strtoupper($verifyState)) }}
                        </div>
                    </div>
                </div>
            @endif

            <div class="tc-footer-addr">
                {{ $campusAddress ?? 'Twin Campus Examination Control Registry' }} &bull; Sensitive financial &amp; personal contact details masked for privacy.
            </div>
        </div>
    </div>
</body>
</html>
