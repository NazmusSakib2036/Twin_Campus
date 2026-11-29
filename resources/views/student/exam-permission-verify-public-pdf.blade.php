<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Exam Permission Verification - #{{ $permission->short_code }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            background: #ffffff;
            color: #0f172a;
            margin: 0;
            padding: 0;
        }
        .outer-frame { border: 2px solid #0f172a; padding: 4px; background: #ffffff; }
        .inner-frame { border: 1px solid #334155; padding: 18px 22px 14px; background: #ffffff; }
        table.hdr-tbl { width: 100%; border-collapse: collapse; border-bottom: 1.5px solid #0f172a; padding-bottom: 10px; }
        .status-box { margin-top: 12px; padding: 10px 12px; font-size: 11px; font-weight: bold; border: 1px solid; }
        .state-valid { background: #ecfdf5; border-color: #10b981; color: #065f46; }
        .state-upcoming { background: #fffbeb; border-color: #f59e0b; color: #92400e; }
        .state-expired { background: #fef2f2; border-color: #ef4444; color: #991b1b; }
        table.stu-tbl { width: 100%; border-collapse: collapse; margin-top: 12px; border: 1px solid #cbd5e1; background: #f8fafc; }
        table.detail-tbl { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 11px; border: 1px solid #cbd5e1; }
        table.detail-tbl th { width: 155px; background: #f8fafc; color: #475569; padding: 7px 10px; border-bottom: 1px solid #e2e8f0; border-right: 1px solid #cbd5e1; text-align: left; }
        table.detail-tbl td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; color: #0f172a; font-weight: bold; }
        .sig-rule { width: 185px; border-top: 1px solid #0f172a; padding-top: 4px; font-size: 10.5px; font-weight: bold; }
        .footer-addr { margin-top: 14px; padding-top: 6px; border-top: 1px solid #cbd5e1; text-align: center; font-size: 9.5px; color: #475569; }
    </style>
</head>
<body>
    <div class="outer-frame">
        <div class="inner-frame">
            <table class="hdr-tbl">
                <tr>
                    <td style="vertical-align: middle;">
                        <div style="font-size: 9.5px; color: #2563eb; font-weight: bold; text-transform: uppercase;">Official One-Day Exam Hall Permission</div>
                        <div style="font-size: 17px; font-weight: bold; color: #0f172a; margin-top: 2px;">{{ $institutionName }}</div>
                    </td>
                    <td style="text-align: right; vertical-align: middle; width: 130px;">
                        <div style="border: 1.5px solid #0f172a; padding: 5px 10px; display: inline-block;">
                            <div style="font-size: 8.5px; color: #64748b; font-weight: bold;">PERMISSION CODE</div>
                            <div style="font-size: 14px; font-weight: bold;">#{{ $permission->short_code }}</div>
                        </div>
                    </td>
                </tr>
            </table>

            <div class="status-box {{ $verifyState === 'valid_today' ? 'state-valid' : ($verifyState === 'upcoming' ? 'state-upcoming' : 'state-expired') }}">
                @if($verifyState === 'valid_today')
                    VERIFIED &mdash; VALID FOR EXAM TODAY ({{ $permission->exam_date?->format('d M Y') }})
                @elseif($verifyState === 'upcoming')
                    NOT VALID TODAY &mdash; Valid Only On {{ $permission->exam_date?->format('d M Y') }}
                @elseif($verifyState === 'rejected')
                    PERMISSION REJECTED BY ADMINISTRATION
                @elseif($verifyState === 'pending')
                    PENDING VERIFICATION &mdash; Not Approved
                @else
                    EXPIRED &mdash; EXAM DATE PASSED ({{ $permission->exam_date?->format('d M Y') }})
                @endif
            </div>

            <table class="stu-tbl">
                <tr>
                    <td style="width: 78px; padding: 10px; vertical-align: middle;">
                        <div style="width: 66px; height: 80px; border: 1px solid #334155; background: #ffffff; text-align: center;">
                            @if($studentPhotoUri)
                                <img src="{{ $studentPhotoUri }}" alt="Photo" style="width: 66px; height: 80px; object-fit: cover;">
                            @else
                                <div style="padding-top: 30px; font-weight: bold; font-size: 13px;">{{ strtoupper(substr($permission->student->name, 0, 2)) }}</div>
                            @endif
                        </div>
                    </td>
                    <td style="padding: 10px; vertical-align: middle;">
                        <div style="font-size: 14px; font-weight: bold;">{{ $permission->student->studentProfile?->full_legal_name ?? $permission->student->name }}</div>
                        <div style="font-size: 11px; color: #2563eb; font-weight: bold; margin-top: 3px;">ID No.: {{ $permission->student->official_id ?? $permission->student->system_id }}</div>
                        <div style="font-size: 10.5px; color: #475569; margin-top: 3px;">{{ $permission->student->studentProfile?->program?->name ?? ($permission->student->department?->name ?? 'Registered Student') }}</div>
                    </td>
                    <td style="width: 95px; padding: 10px; text-align: right; vertical-align: middle;">
                        @if(!empty($qrSvgDataUri))
                            <img src="{{ $qrSvgDataUri }}" alt="QR" style="width: 74px; height: 74px;">
                        @endif
                    </td>
                </tr>
            </table>

            <table class="detail-tbl">
                <tr>
                    <th>Permitted Course</th>
                    <td style="color: #1d4ed8;">{{ $permission->course?->code }} &mdash; {{ $permission->course?->title }}</td>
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
                    <td>{{ $permission->exam_date?->format('d M Y') }} (Single-Day Pass)</td>
                </tr>
                <tr>
                    <th>Verification Mode</th>
                    <td>{{ $permission->submission_mode === 'online_demo_partial' ? 'Auto-Verified Online Partial Payment' : 'Admin & Accounts Reviewed Pass' }}</td>
                </tr>
                <tr>
                    <th>Printed / Checked</th>
                    <td>{{ now()->format('d M Y, h:i A') }}</td>
                </tr>
            </table>

            <table style="width: 100%; border-collapse: collapse; margin-top: 24px;">
                <tr>
                    <td style="width: 55%; vertical-align: bottom;">
                        @if(!empty($sigDataUri))
                            <img src="{{ $sigDataUri }}" alt="Signature" style="height: 30px; display: block; margin-bottom: 3px;">
                        @endif
                        <div class="sig-rule">Controller of Examinations</div>
                    </td>
                    <td style="width: 45%; text-align: right; vertical-align: bottom;">
                        <div style="display: inline-block; border: 1.5px solid #0f172a; padding: 4px 10px; font-size: 10px; font-weight: bold;">
                            {{ $verifyState === 'valid_today' ? 'APPROVED GATE PASS' : strtoupper($verifyState) }}
                        </div>
                    </td>
                </tr>
            </table>

            <div class="footer-addr">
                {{ $campusAddress }} &bull; Sensitive financial &amp; personal contact details masked for privacy.
            </div>
        </div>
    </div>
</body>
</html>
