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
            padding: 16pt;
            background-color: #101C3A;
            color: #FFFFFF;
            -webkit-print-color-adjust: exact;
        }
        .header {
            border-bottom: 1.5pt solid rgba(255,255,255,0.2);
            padding-bottom: 8pt;
            margin-bottom: 12pt;
            text-align: center;
        }
        .logo-box {
            font-size: 14pt;
            font-weight: bold;
            color: #FFFFFF;
            letter-spacing: -0.5pt;
        }
        .sub-header {
            font-size: 7pt;
            color: #60A5FA;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
            margin-top: 2pt;
        }
        .photo-box {
            width: 75pt;
            height: 90pt;
            background-color: #1E293B;
            border: 1pt solid rgba(255,255,255,0.3);
            text-align: center;
            line-height: 90pt;
            font-size: 24pt;
            color: #93C5FD;
            font-weight: bold;
            margin: 0 auto 10pt;
        }
        .name {
            font-size: 13pt;
            font-weight: bold;
            text-align: center;
            margin-bottom: 2pt;
        }
        .code {
            font-family: 'Courier', monospace;
            font-size: 10pt;
            font-weight: bold;
            color: #60A5FA;
            text-align: center;
            margin-bottom: 10pt;
        }
        .info-row {
            font-size: 8pt;
            margin-bottom: 3pt;
            color: #CBD5E1;
            text-align: center;
        }
        .qr-section {
            text-align: center;
            margin-top: 10pt;
            padding-top: 8pt;
            border-top: 1pt solid rgba(255,255,255,0.15);
        }
        .dates {
            font-size: 6.5pt;
            color: #94A3B8;
            margin-top: 4pt;
        }
        .hologram {
            height: 4pt;
            background: #2563EB;
            margin-top: 8pt;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo-box">TWIN CAMPUS</div>
        <div class="sub-header">{{ strtoupper($user->account_type) }} IDENTITY CREDENTIAL</div>
    </div>

    <div class="photo-box">
        @if($user->avatar_url && file_exists(public_path($user->avatar_url)))
            <img src="{{ public_path($user->avatar_url) }}" style="width: 75pt; height: 90pt; object-fit: cover;" />
        @else
            {{ strtoupper(substr($user->name, 0, 2)) }}
        @endif
    </div>

    <div class="name">{{ $user->name }}</div>
    <div class="code">{{ $user->official_id }}</div>

    <div class="info-row">
        <strong>Dept:</strong> {{ $user->department?->name ?? 'Computer Science' }}
    </div>
    @if($user->isStudent())
        <div class="info-row">
            <strong>Program:</strong> {{ $user->studentProfile?->program->code ?? 'BSCSE' }} &bull; Session {{ date('Y') }}
        </div>
    @endif

    <div class="qr-section">
        <div style="background: #FFFFFF; display: inline-block; padding: 4pt;">
            <img src="data:image/svg+xml;base64,{{ base64_encode(\SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(55)->generate(route('digital-id.verify-public', $card->qr_token))) }}" width="55" height="55" />
        </div>
        <div class="dates">
            Issued: {{ $card->issue_date->format('M Y') }} &bull; Valid Thru: {{ $card->expiry_date?->format('M Y') ?? 'Indefinite' }}
        </div>
    </div>

    <div class="hologram"></div>
</body>
</html>

