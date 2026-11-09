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
            background: #FFFFFF;
            color: #0F172A;
        }
        /* Top & Bottom Accent Stripes */
        .accent-top {
            position: absolute;
            top: 0;
            left: 0;
            width: 240pt;
            height: 4pt;
            background: #2563EB;
        }
        .accent-bottom {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 240pt;
            height: 3pt;
            background: #101C3A;
        }
        .content {
            padding: 10pt 14pt 8pt;
            position: relative;
            z-index: 10;
            height: 380pt;
            box-sizing: border-box;
        }
        /* Header Table */
        .header-table {
            width: 100%;
            border-bottom: 0.75pt solid #E2E8F0;
            padding-bottom: 4pt;
            margin-bottom: 5pt;
        }
        .logo-box {
            font-size: 10pt;
            font-weight: bold;
            color: #101C3A;
            letter-spacing: -0.2pt;
            line-height: 1.1;
        }
        .sub-header {
            font-size: 8.5pt;
            font-weight: bold;
            color: #2563EB;
            letter-spacing: 0.2pt;
            line-height: 1.1;
        }
        .motto {
            font-size: 4.8pt;
            color: #059669;
            font-weight: bold;
            margin-top: 1pt;
        }
        /* Photo Box */
        .photo-box {
            width: 68pt;
            height: 82pt;
            background-color: #F8FAFC;
            border: 1.5pt solid #E2E8F0;
            text-align: center;
            line-height: 82pt;
            font-size: 18pt;
            color: #2563EB;
            font-weight: bold;
            margin: 0 auto 4pt;
            overflow: hidden;
        }
        .photo-img {
            width: 68pt;
            height: 82pt;
        }
        .name {
            font-size: 10.5pt;
            font-weight: bold;
            text-align: center;
            color: #0F172A;
            margin-bottom: 1pt;
            line-height: 1.15;
        }
        .blood {
            font-size: 7.2pt;
            font-weight: bold;
            color: #0F172A;
            text-align: center;
            margin-bottom: 5pt;
        }
        /* Details Table */
        .info-table {
            width: 100%;
            font-size: 6.8pt;
            line-height: 1.35;
            margin-bottom: 4pt;
        }
        .info-table td {
            padding: 1.2pt 0;
            vertical-align: top;
        }
        .lbl {
            font-weight: bold;
            color: #0F172A;
            width: 44%;
            white-space: nowrap;
        }
        .col {
            width: 4%;
            text-align: center;
            font-weight: bold;
            color: #0F172A;
        }
        .val {
            font-weight: 600;
            color: #0F172A;
            width: 52%;
        }
        .val-id {
            font-family: 'Courier', monospace;
            font-weight: bold;
            color: #101C3A;
        }
        /* Centered Signature in Footer */
        .signature-center-box {
            text-align: center;
            margin-top: 4pt;
            padding-top: 2pt;
        }
        .sign-img {
            height: 24pt;
            max-width: 90pt;
            display: block;
            margin: 0 auto;
        }
        .sign-line {
            width: 100pt;
            border-bottom: 1pt solid #0F172A;
            margin: 2pt auto;
        }
        .sign-lbl {
            font-size: 5.5pt;
            color: #475569;
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3pt;
        }
        /* BACK PAGE STYLES */
        .back-header-table {
            width: 100%;
            border-bottom: 0.75pt solid #E2E8F0;
            padding-bottom: 4pt;
            margin-bottom: 6pt;
        }
        .back-rules {
            font-size: 5.8pt;
            line-height: 1.35;
            color: #334155;
            margin-bottom: 5pt;
        }
        .back-rules p {
            margin: 0 0 3pt 0;
        }
        .back-rules strong {
            color: #0F172A;
        }
        .back-contacts {
            background: #F8FAFC;
            border: 0.5pt solid #E2E8F0;
            padding: 5pt 7pt;
            margin: 4pt 0;
            font-size: 5.5pt;
            color: #475569;
            line-height: 1.3;
        }
        .back-contacts strong {
            color: #101C3A;
        }
        .back-qr {
            text-align: center;
            margin: 5pt 0;
        }
        .back-qr-inner {
            background: #FFFFFF;
            border: 0.5pt solid #CBD5E1;
            padding: 3pt;
            display: inline-block;
        }
        .barcode-box {
            text-align: center;
            border-top: 0.5pt solid #E2E8F0;
            padding-top: 3pt;
            margin-top: 5pt;
        }
        .barcode-text {
            font-family: 'Courier', monospace;
            font-size: 5.5pt;
            font-weight: bold;
            letter-spacing: 1.5pt;
            color: #475569;
            margin-top: 2pt;
        }
    </style>
</head>
<body>
    @php
        $profile = $user->active_profile;
        $verifyUrl = route('digital-id.verify-public', $card->qr_token);
        $qrSvgData = base64_encode(\SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(36)->generate($verifyUrl));
        $qrLargeSvgData = base64_encode(\SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(65)->generate($verifyUrl));
        $sigPath = public_path('images/auth-signature.png');
        $hasSig = file_exists($sigPath);
    @endphp

    <!-- FRONT PAGE (Simple, Clean, Light-Themed Institutional ID) -->
    <div class="page">
        <div class="accent-top"></div>
        <div class="accent-bottom"></div>

        <div class="content">
            <!-- Header Table: Logo + Title + Top-Right Micro QR -->
            <table class="header-table" cellpadding="0" cellspacing="0">
                <tr>
                    <td style="vertical-align: middle;">
                        <div class="logo-box">TWIN CAMPUS</div>
                        <div class="sub-header">UNIVERSITY</div>
                        <div class="motto">Knowledge &bull; Innovation &bull; Integrity</div>
                    </td>
                    <td style="text-align: right; vertical-align: middle; width: 42pt;">
                        <div style="display: inline-block; text-align: center;">
                            <img src="data:image/svg+xml;base64,{{ $qrSvgData }}" width="32" height="32" style="border: 0.5pt solid #CBD5E1; padding: 1pt; background: #FFFFFF;" />
                            <div style="font-size: 4.5pt; color: #64748B; font-weight: bold; text-align: center; margin-top: 1pt;">VERIFY</div>
                        </div>
                    </td>
                </tr>
            </table>

            <!-- Photo Section -->
            <div class="photo-box">
                @if($user->avatar_url && file_exists(public_path($user->avatar_url)))
                    <img src="{{ public_path($user->avatar_url) }}" class="photo-img" />
                @else
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                @endif
            </div>

            <!-- Name & Blood Group -->
            <div class="name">{{ $profile?->full_legal_name ?? $user->name }}</div>
            <div class="blood">Blood Group: {{ $profile?->blood_group ?? 'O+' }}</div>

            <!-- Details Table -->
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

            <!-- Centered Authorised Signature at the Bottom -->
            <div class="signature-center-box">
                @if($hasSig)
                    <img src="{{ $sigPath }}" class="sign-img" />
                @else
                    <div style="font-size: 11pt; font-family: cursive; color: #0F172A;">T. Alam</div>
                @endif
                <div class="sign-line"></div>
                <div class="sign-lbl">Authorised Signature</div>
            </div>
        </div>
    </div>

    <!-- BACK PAGE (Unified Matching Light Institutional Theme) -->
    <div class="page page-back">
        <div class="accent-top"></div>
        <div class="accent-bottom"></div>

        <div class="content">
            <table class="back-header-table" cellpadding="0" cellspacing="0">
                <tr>
                    <td style="vertical-align: middle;">
                        <div style="font-size: 8pt; font-weight: bold; color: #101C3A; text-transform: uppercase;">TWIN CAMPUS UNIVERSITY</div>
                        <div style="font-size: 5pt; color: #64748B;">Knowledge &bull; Innovation &bull; Integrity</div>
                    </td>
                    <td style="text-align: right; vertical-align: middle;">
                        <span style="font-size: 5.5pt; font-weight: bold; color: #2563EB; background: #EFF6FF; border: 0.5pt solid #BFDBFE; padding: 2pt 4pt; border-radius: 2pt;">
                            OFFICIAL CREDENTIAL
                        </span>
                    </td>
                </tr>
            </table>

            <div class="back-rules">
                <p><strong>1.</strong> This card remains official property of Twin Campus University and is strictly non-transferable.</p>
                <p><strong>2.</strong> The cardholder is granted campus gate access, electronic library borrowing, and automated semester examination clearance.</p>
                <p><strong>3.</strong> If found, please return to: <strong>Office of the Registrar, Central Campus HQ</strong> or drop into any postal post box.</p>
            </div>

            <div class="back-contacts">
                <div><strong>Main Campus:</strong> Plot 12, Academic Avenue, Tech Park, Dhaka - 1230</div>
                <div style="margin-top: 1.5pt;"><strong>Hotline:</strong> +880 (02) 987-6543 / 16222</div>
                <div style="margin-top: 1.5pt;"><strong>Web Registry:</strong> www.twincampus.edu &bull; verify@twincampus.edu</div>
            </div>

            <div class="back-qr">
                <div class="back-qr-inner">
                    <img src="data:image/svg+xml;base64,{{ $qrLargeSvgData }}" width="60" height="60" />
                </div>
                <div style="font-size: 5pt; color: #64748B; margin-top: 2pt;">
                    Scan with camera to verify identity online
                </div>
            </div>

            <div class="barcode-box">
                <div style="height: 14pt; background: repeating-linear-gradient(90deg, #0F172A 0px, #0F172A 1.5px, transparent 1.5px, transparent 3px); width: 75%; margin: 0 auto;"></div>
                <div class="barcode-text">
                    {{ strtoupper(substr($card->card_uuid ?? $user->system_id, 0, 18)) }}
                </div>
            </div>
        </div>
    </div>
</body>
</html>
