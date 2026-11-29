<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admit Card - {{ $student->official_id ?? $student->system_id }}</title>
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
        .outer-frame {
            border: 2px solid #0f172a;
            padding: 4px;
            background: #ffffff;
        }
        .inner-frame {
            border: 1px solid #334155;
            padding: 18px 22px 14px;
            background: #ffffff;
        }
        table.header-tbl { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .inst-name { font-size: 19px; font-weight: bold; color: #0f172a; }
        .admit-box {
            display: inline-block;
            margin-top: 6px;
            padding: 3px 18px;
            border: 1.5px solid #0f172a;
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .photo-box {
            width: 78px;
            height: 92px;
            border: 1px solid #334155;
            text-align: center;
            vertical-align: middle;
        }
        .photo-box img { width: 78px; height: 92px; object-fit: cover; }
        table.meta-tbl { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 11.5px; }
        table.meta-tbl td { padding: 3px 4px; }
        table.course-tbl { width: 100%; border-collapse: collapse; font-size: 11px; border: 1px solid #334155; }
        table.course-tbl th {
            background: #f8fafc;
            border-bottom: 1px solid #334155;
            border-right: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
        }
        table.course-tbl td {
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            padding: 6px 8px;
        }
        .valid-line { margin-top: 12px; font-size: 11.5px; font-weight: bold; }
        table.footer-tbl { width: 100%; border-collapse: collapse; margin-top: 26px; }
        .sig-rule { border-top: 1px solid #0f172a; width: 185px; padding-top: 4px; font-size: 11px; font-weight: bold; }
        .addr-strip {
            margin-top: 16px;
            padding-top: 6px;
            border-top: 1px solid #0f172a;
            text-align: center;
            font-size: 10px;
            color: #334155;
        }
    </style>
</head>
<body>
    <div class="outer-frame">
        <div class="inner-frame">
            <table class="header-tbl">
                <tr>
                    <td style="width: 68px; vertical-align: middle;">
                        <svg viewBox="0 0 64 64" width="54" height="54" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="32" cy="32" r="29" fill="#ffffff" stroke="#0f172a" stroke-width="2.2"/>
                            <path d="M32 14L14 23L32 32L50 23L32 14Z" fill="#0f172a"/>
                            <path d="M19 29V41C19 46.5 24.8 50.5 32 52C39.2 50.5 45 46.5 45 41V29L32 35.5L19 29Z" fill="none" stroke="#0f172a" stroke-width="2"/>
                        </svg>
                    </td>
                    <td style="text-align: center; vertical-align: middle;">
                        <div class="inst-name">{{ $institutionName }}</div>
                        <div class="admit-box">ADMIT CARD</div>
                    </td>
                    <td style="width: 82px; text-align: right; vertical-align: top;">
                        <div class="photo-box">
                            @if($studentPhotoUri)
                                <img src="{{ $studentPhotoUri }}" alt="Photo">
                            @else
                                <div style="padding-top: 34px; font-weight: bold; font-size: 14px; color: #475569;">
                                    {{ strtoupper(substr($student->name, 0, 2)) }}
                                </div>
                            @endif
                        </div>
                    </td>
                </tr>
            </table>

            <table class="meta-tbl">
                <tr>
                    <td style="width: 105px; font-weight: bold;">ID No.:</td>
                    <td style="font-weight: bold;">{{ $student->official_id ?? $student->system_id }}</td>
                    <td style="width: 130px; font-weight: bold;">Semester:</td>
                    <td style="font-weight: bold;">{{ $semester->name }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Student Name:</td>
                    <td>{{ $student->studentProfile?->full_legal_name ?? $student->name }}</td>
                    <td style="font-weight: bold;">Enrolled Semester:</td>
                    <td>{{ $clearance['enrolled_semester_no'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Program Name:</td>
                    <td colspan="3">
                        {{ $student->studentProfile?->program?->name ?? 'Bachelor / Master Program' }}
                        @if($student->studentProfile?->program?->code)
                            ({{ $student->studentProfile->program->code }})
                        @endif
                    </td>
                </tr>
            </table>

            <table class="course-tbl">
                <thead>
                    <tr>
                        <th style="width: 95px;">Course code</th>
                        <th>Course Title</th>
                        <th style="width: 65px; text-align: center;">Section</th>
                        <th style="width: 110px;">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($clearance['registered_courses'] as $cr)
                        <tr>
                            <td style="font-weight: bold;">{{ $cr->course?->code }}</td>
                            <td>{{ $cr->course?->title }}</td>
                            <td style="text-align: center;">{{ $cr->section?->name ?? 'A' }}</td>
                            <td>Allowed</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="valid-line">
                Valid for {{ $examType === 'final' ? 'Final Examination' : 'Mid Term Examination' }}, {{ $semester->name }}
            </div>

            <table class="footer-tbl">
                <tr>
                    <td style="width: 55%; vertical-align: bottom;">
                        @if($sigDataUri)
                            <img src="{{ $sigDataUri }}" alt="Signature" style="height: 32px; display: block; margin-bottom: 3px;">
                        @endif
                        <div class="sig-rule">Controller of Examinations</div>
                    </td>
                    <td style="width: 45%; text-align: right; vertical-align: bottom; font-size: 10px; color: #475569;">
                        <div style="display: inline-block; border: 1px solid #0f172a; padding: 3px 8px; font-weight: bold; color: #0f172a;">
                            CLEARED ({{ $examType === 'final' ? '100%' : '70%+' }})
                        </div>
                        <div style="margin-top: 3px;">Issued: {{ now()->format('d M Y, h:i A') }}</div>
                    </td>
                </tr>
            </table>

            <div class="addr-strip">{{ $campusAddress }}</div>
        </div>
    </div>
</body>
</html>
