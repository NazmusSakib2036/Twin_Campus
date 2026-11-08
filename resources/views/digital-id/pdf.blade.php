<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Twin Campus ID Card - {{ $user->official_id }}</title>
    <style>
        @page {
            margin: 0;
            size: 240pt 380pt;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #FFFFFF;
            color: #0F172A;
            -webkit-print-color-adjust: exact;
        }
        .page {
            width: 240pt;
            height: 380pt;
            box-sizing: border-box;
            position: relative;
            overflow: hidden;
            background: #FFFFFF;
        }
        .page-back {
            page-break-before: always;
            background: #0E1626;
            color: #FFFFFF;
        }
        /* Corner geometric ribbons */
        .corner-ribbon-tl {
            position: absolute;
            top: 0;
            left: 0;
            width: 90pt;
            height: 60pt;
            background: #101C3A;
        }
        .corner-ribbon-blue {
            position: absolute;
            top: 0;
            left: 0;
            width: 75pt;
            height: 45pt;
            background: #2563EB;
        }
        .corner-ribbon-green {
            position: absolute;
            top: 0;
            left: 0;
            width: 50pt;
            height: 30pt;
            background: #10B981;
        }
        .content {
            padding: 12pt;
            position: relative;
            z-index: 10;
            height: 356pt;
            box-sizing: border-box;
        }
        .header {
            text-align: center;
            margin-bottom: 8pt;
            padding-left: 20pt;
        }
        .logo-box {
            font-size: 11pt;
            font-weight: bold;
            color: #101C3A;
            letter-spacing: -0.3pt;
        }
        .sub-header {
            font-size: 9pt;
            font-weight: bold;
            color: #2563EB;
            letter-spacing: 0.3pt;
        }
        .motto {
            font-size: 5pt;
            color: #059669;
            font-weight: bold;
            margin-top: 1pt;
        }
        .photo-box {
            width: 72pt;
            height: 86pt;
            background-color: #F1F5F9;
            border: 2pt solid #FFFFFF;
            box-shadow: 0 2pt 6pt rgba(0,0,0,0.2);
            text-align: center;
            line-height: 86pt;
            font-size: 20pt;
            color: #2563EB;
            font-weight: bold;
            margin: 0 auto 6pt;
            overflow: hidden;
        }
        .photo-img {
            width: 72pt;
            height: 86pt;
            object-fit: cover;
        }
        .name {
            font-size: 11pt;
            font-weight: bold;
            text-align: center;
            color: #0F172A;
            margin-bottom: 1pt;
        }
        .blood {
            font-size: 7.5pt;
            font-weight: bold;
            color: #DC2626;
            text-align: center;
            margin-bottom: 6pt;
        }
        .info-table {
            width: 100%;
            font-size: 6.8pt;
            line-height: 1.35;
            margin-bottom: 6pt;
        }
        .info-table td {
            padding: 1.5pt 0;
            vertical-align: top;
        }
        .lbl {
            font-weight: bold;
            color: #1E293B;
            width: 45%;
        }
        .col {
            width: 4%;
            text-align: center;
        }
        .val {
            font-weight: 600;
            color: #0F172A;
            width: 51%;
        }
        .val-id {
            font-family: 'Courier', monospace;
            font-weight: bold;
            color: #2563EB;
        }
        .footer-table {
            width: 100%;
            margin-top: 4pt;
            border-top: 0.5pt dashed #CBD5E1;
            padding-top: 4pt;
        }
        .sign-text {
            font-family: 'Brush Script MT', 'cursive', sans-serif;
            font-size: 14pt;
            color: #0F172A;
            text-align: right;
            line-height: 1;
        }
        .sign-line {
            border-bottom: 1pt solid #0F172A;
            margin-top: 1pt;
            margin-bottom: 2pt;
        }
        .sign-lbl {
            font-size: 5.5pt;
            color: #475569;
            text-align: right;
            font-weight: bold;
        }
        /* BACK PAGE STYLES */
        .magstrip {
            width: 100%;
            height: 24pt;
            background: #020617;
            margin-top: 12pt;
            margin-bottom: 8pt;
        }
        .back-content {
            padding: 10pt 14pt;
            font-size: 6pt;
            color: #94A3B8;
            line-height: 1.3;
        }
        .back-title {
            font-size: 7.5pt;
            font-weight: bold;
            color: #60A5FA;
            text-align: center;
            text-transform: uppercase;
            border-bottom: 0.5pt solid rgba(255,255,255,0.15);
            padding-bottom: 3pt;
            margin-bottom: 6pt;
        }
        .back-contacts {
            background: rgba(255,255,255,0.05);
            border: 0.5pt solid rgba(255,255,255,0.1);
            padding: 6pt;
            margin: 6pt 0;
            font-size: 5.8pt;
            color: #CBD5E1;
        }
        .back-contacts strong {
            color: #93C5FD;
        }
        .back-qr {
            text-align: center;
            margin: 6pt 0;
        }
        .barcode {
            text-align: center;
            font-family: 'Courier', monospace;
            font-size: 5pt;
            letter-spacing: 1pt;
            color: #94A3B8;
            border-top: 0.5pt solid rgba(255,255,255,0.1);
            padding-top: 4pt;
            margin-top: 6pt;
        }
    </style>
</head>
<body>
    @php
        $profile = $user->active_profile;
        $qrSvgData = base64_encode(\SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(45)->generate(route('digital-id.verify-public', $card->qr_token)));
        $qrLargeSvgData = base64_encode(\SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(70)->generate(route('digital-id.verify-public', $card->qr_token)));
    @endphp

    <!-- FRONT PAGE -->
    <div class="page">
        <!-- Corner Graphics -->
        <div class="corner-ribbon-tl"></div>
        <div class="corner-ribbon-blue"></div>
        <div class="corner-ribbon-green"></div>

        <div class="content">
            <div class="header">
                <div class="logo-box">TWIN CAMPUS</div>
                <div class="sub-header">UNIVERSITY</div>
                <div class="motto">Knowledge & Innovation for Digital Future</div>
            </div>

            <div class="photo-box">
                @if($user->avatar_url && file_exists(public_path($user->avatar_url)))
                    <img src="{{ public_path($user->avatar_url) }}" class="photo-img" />
                @else
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                @endif
            </div>

            <div class="name">{{ $profile?->full_legal_name ?? $user->name }}</div>
            <div class="blood">Blood Group: {{ $profile?->blood_group ?? 'O+' }}</div>

            <table class="info-table" cellpadding="0" cellspacing="0">
                @if($user->isStudent())
                    <tr>
                        <td class="lbl">Student ID Number</td>
                        <td class="col">:</td>
                        <td class="val val-id">{{ $user->official_id ?? 'TC-STU-2027-0001' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Semester Enrolled</td>
                        <td class="col">:</td>
                        <td class="val">{{ $user->studentProfile?->admissionSemester?->name ?? 'Spring ' . date('Y') }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Valid Until</td>
                        <td class="col">:</td>
                        <td class="val">{{ $card->expiry_date?->format('F Y') ?? 'Fall 2031' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Program</td>
                        <td class="col">:</td>
                        <td class="val">{{ $user->studentProfile?->program?->code ?? 'CSE' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Department</td>
                        <td class="col">:</td>
                        <td class="val">{{ $user->studentProfile?->department?->name ?? 'Computer Science' }}</td>
                    </tr>
                @elseif($user->isFaculty())
                    <tr>
                        <td class="lbl">Faculty ID Number</td>
                        <td class="col">:</td>
                        <td class="val val-id">{{ $user->official_id }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Designation</td>
                        <td class="col">:</td>
                        <td class="val">{{ $user->facultyProfile?->designation?->title ?? 'Faculty Member' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Department</td>
                        <td class="col">:</td>
                        <td class="val">{{ $user->facultyProfile?->department?->name ?? 'Computer Science' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Valid Until</td>
                        <td class="col">:</td>
                        <td class="val">{{ $card->expiry_date?->format('F Y') ?? 'Indefinite' }}</td>
                    </tr>
                @else
                    <tr>
                        <td class="lbl">Employee ID Number</td>
                        <td class="col">:</td>
                        <td class="val val-id">{{ $user->official_id }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Designation</td>
                        <td class="col">:</td>
                        <td class="val">{{ $user->role_name }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Office</td>
                        <td class="col">:</td>
                        <td class="val">Central Administration HQ</td>
                    </tr>
                    <tr>
                        <td class="lbl">Valid Thru</td>
                        <td class="col">:</td>
                        <td class="val">{{ $card->expiry_date?->format('F Y') ?? 'Indefinite' }}</td>
                    </tr>
                @endif
            </table>

            <table class="footer-table" cellpadding="0" cellspacing="0">
                <tr>
                    <td style="vertical-align: bottom;">
                        <img src="data:image/svg+xml;base64,{{ $qrSvgData }}" width="45" height="45" />
                    </td>
                    <td style="text-align: right; vertical-align: bottom; width: 100pt;">
                        <div class="sign-text">T. Alam</div>
                        <div class="sign-line"></div>
                        <div class="sign-lbl">Authorised Signature</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <!-- BACK PAGE -->
    <div class="page page-back">
        <div class="magstrip"></div>

        <div class="back-content">
            <div class="back-title">
                Twin Campus University &bull; Official Credential
            </div>

            <p>1. This card is official property of Twin Campus University and is strictly non-transferable.</p>
            <p>2. The cardholder is granted full campus access, electronic library borrowing, and automated exam clearance.</p>
            <p>3. If found, please return to: Office of the Registrar, Central Campus HQ or drop into any post box.</p>

            <div class="back-contacts">
                <div><strong>Tech Campus:</strong> Plot 12, Academic Avenue, Tech Park, Dhaka - 1230</div>
                <div style="margin-top: 2pt;"><strong>Hotline:</strong> +880 (02) 987-6543 / 16222</div>
                <div style="margin-top: 2pt;"><strong>Web:</strong> www.twincampus.edu &bull; info@twincampus.edu</div>
            </div>

            <div class="back-qr">
                <div style="background: #FFFFFF; display: inline-block; padding: 4pt; border-radius: 4pt;">
                    <img src="data:image/svg+xml;base64,{{ $qrLargeSvgData }}" width="70" height="70" />
                </div>
                <div style="font-size: 5pt; color: #94A3B8; margin-top: 2pt;">
                    Scan with smartphone camera to verify identity online
                </div>
            </div>

            <div class="barcode">
                {{ strtoupper(substr($card->card_uuid ?? $user->system_id, 0, 18)) }}
            </div>
        </div>
    </div>
</body>
</html>
