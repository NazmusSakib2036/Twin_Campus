<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>Official Receipt Verification - {{ $payment->receipt_number }}</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v={{ file_exists(public_path('favicon.png')) ? filemtime(public_path('favicon.png')) : '2' }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : '2' }}">
    <link rel="apple-touch-icon" href="{{ asset('images/tc-logo-sm.png') }}">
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
        .tc-status-banner {
            margin-top: 1.1rem;
            background: #ecfdf5;
            border: 1px solid #10b981;
            border-left: 4px solid #059669;
            padding: 0.85rem 1.05rem;
            border-radius: 6px;
            font-size: 0.86rem;
            color: #065f46;
            font-weight: 700;
        }
        .tc-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.15rem;
            font-size: 0.86rem;
            border: 1px solid #cbd5e1;
        }
        .tc-table th, .tc-table td {
            padding: 0.62rem 0.85rem;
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
        .tc-auth-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1.35rem;
            padding-top: 0.5rem;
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
    @php
        $paidDate = \Carbon\Carbon::parse($payment->payment_date ?? ($payment->paid_at ?? $payment->created_at));
    @endphp

    <!-- Top Print & PDF Action Bar -->
    <div class="tc-action-bar no-print">
        <div style="font-size: 0.84rem; font-weight: 700; color: #334155;">
            Official Payment Receipt Verification Registry
        </div>
        <div class="tc-btn-group">
            <button type="button" onclick="window.print()" class="tc-btn tc-btn-dark">
                Print Receipt
            </button>
            <a href="{{ route('finance.verify-public.pdf', $payment->receipt_number) }}" class="tc-btn tc-btn-primary">
                Download PDF
            </a>
            <a href="{{ auth()->check() ? (auth()->user()->isStudent() ? route('student.payment-information') : route('finance.index')) : route('home') }}"
               class="tc-btn tc-btn-outline">
                Back to Portal
            </a>
        </div>
    </div>

    <div class="tc-paper-outer">
        <div class="tc-paper-inner">
            <div class="tc-hdr">
                <div class="tc-hdr-left">
                    <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus University Logo" style="width: 54px; height: 54px; border-radius: 50%; object-fit: cover; display: block;">
                    <div>
                        <h1 style="font-size: 1.2rem; font-weight: 800; color: #0f172a; letter-spacing: -0.2px;">
                            TWIN CAMPUS UNIVERSITY
                        </h1>
                        <div style="font-size: 0.74rem; color: #475569; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700;">
                            Master Financial Ledger &bull; Treasury Registry
                        </div>
                    </div>
                </div>

                <div style="text-align: right; border: 1.5px solid #0f172a; padding: 0.35rem 0.75rem; background: #ffffff;">
                    <div style="font-size: 0.65rem; color: #64748b; text-transform: uppercase; font-weight: 700;">Receipt No.</div>
                    <div class="tc-mono" style="font-size: 0.96rem; font-weight: 800; color: #0f172a;">{{ $payment->receipt_number }}</div>
                </div>
            </div>

            <div class="tc-status-banner">
                &#10003; AUTHENTICATED: This payment voucher is officially registered and verified in the University Central Treasury.
            </div>

            <table class="tc-table">
                <tr>
                    <th>Receipt Number</th>
                    <td class="tc-mono" style="color: #1d4ed8; font-weight: 800;">{{ $payment->receipt_number }}</td>
                </tr>
                <tr>
                    <th>Payment Status</th>
                    <td style="color: #059669; font-weight: 800;">PAID &amp; SETTLED (VERIFIED)</td>
                </tr>
                <tr>
                    <th>Student Name</th>
                    <td>{{ $student?->name ?? 'Registered Student' }}</td>
                </tr>
                <tr>
                    <th>Student ID</th>
                    <td class="tc-mono">{{ $student?->official_id ?? ($student?->system_id ?? 'N/A') }}</td>
                </tr>
                <tr>
                    <th>Program / Dept</th>
                    <td class="tc-mono" style="color: #1d4ed8;">{{ $programShort }}</td>
                </tr>
                <tr>
                    <th>Academic Term</th>
                    <td>{{ $semester?->name ?? 'Current Academic Term' }}</td>
                </tr>
                <tr>
                    <th>Amount Paid</th>
                    <td class="tc-mono" style="color: #059669; font-size: 1rem; font-weight: 800;">BDT {{ number_format($payment->amount, 2) }}</td>
                </tr>
                <tr>
                    <th>Amount in Words</th>
                    <td style="font-style: italic;">{{ $payment->amount_in_words }}</td>
                </tr>
                <tr>
                    <th>Payment Channel</th>
                    <td>{{ $payment->formatted_payment_method }}</td>
                </tr>
                <tr>
                    <th>Transaction Ref</th>
                    <td class="tc-mono">{{ $payment->transaction_reference ?? 'TXN-DIRECT' }}</td>
                </tr>
                <tr>
                    <th>Clearance Date</th>
                    <td>{{ $paidDate->format('F d, Y h:i A') }}</td>
                </tr>
            </table>

            <div class="tc-auth-row">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    @if(!empty($qrSvgDataUri))
                        <div style="background: #ffffff; border: 1px solid #cbd5e1; padding: 5px;">
                            <img src="{{ $qrSvgDataUri }}" alt="Receipt QR" style="width: 74px; height: 74px; display: block;">
                        </div>
                    @endif
                    <div style="font-size: 0.74rem; color: #475569; max-width: 230px;">
                        <strong style="color: #0f172a;">Official Treasury Audit QR</strong><br>
                        Scan to verify authenticity directly from Twin Campus Central Treasury Registry.
                    </div>
                </div>

                <div style="text-align: right;">
                    @if(!empty($sigDataUri))
                        <img src="{{ $sigDataUri }}" alt="Authorised Signature" style="height: 34px; display: block; margin-left: auto; margin-bottom: 3px;">
                    @endif
                    <div style="width: 190px; border-top: 1px solid #0f172a; padding-top: 4px; font-size: 0.8rem; font-weight: 700;">
                        Accounts &amp; Treasury HQ
                    </div>
                </div>
            </div>

            <div class="tc-footer-addr">
                {{ $campusAddress }} &bull; Cryptographic Integrity Audit &bull; Verified at {{ now()->format('d M Y, h:i A') }}
            </div>
        </div>
    </div>
</body>
</html>
