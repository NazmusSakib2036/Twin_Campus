<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Verified Payment Receipt - {{ $payment->receipt_number }}</title>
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
        .status-box { margin-top: 12px; padding: 10px 12px; font-size: 11px; font-weight: bold; background: #ecfdf5; border: 1px solid #10b981; color: #065f46; }
        table.detail-tbl { width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 11px; border: 1px solid #cbd5e1; }
        table.detail-tbl th { width: 165px; background: #f8fafc; color: #475569; padding: 7px 10px; border-bottom: 1px solid #e2e8f0; border-right: 1px solid #cbd5e1; text-align: left; }
        table.detail-tbl td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; color: #0f172a; font-weight: bold; }
        .sig-rule { width: 185px; border-top: 1px solid #0f172a; padding-top: 4px; font-size: 10.5px; font-weight: bold; margin-left: auto; }
        .footer-addr { margin-top: 14px; padding-top: 6px; border-top: 1px solid #cbd5e1; text-align: center; font-size: 9.5px; color: #475569; }
    </style>
</head>
<body>
    @php
        $paidDate = \Carbon\Carbon::parse($payment->payment_date ?? ($payment->paid_at ?? $payment->created_at));
    @endphp
    <div class="outer-frame">
        <div class="inner-frame">
            <table class="hdr-tbl">
                <tr>
                    @php $tcLogoUri = file_exists(public_path('images/tc-logo-sm.png')) ? 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/tc-logo-sm.png'))) : null; @endphp
                    @if($tcLogoUri)
                        <td style="width: 58px; vertical-align: middle;">
                            <img src="{{ $tcLogoUri }}" alt="Logo" style="width: 48px; height: 48px; border-radius: 50%;">
                        </td>
                    @endif
                    <td style="vertical-align: middle;">
                        <div style="font-size: 17px; font-weight: bold; color: #0f172a;">TWIN CAMPUS UNIVERSITY</div>
                        <div style="font-size: 9.5px; color: #475569; font-weight: bold; text-transform: uppercase; margin-top: 2px;">Master Financial Ledger &bull; Treasury Registry</div>
                    </td>
                    <td style="text-align: right; vertical-align: middle; width: 155px;">
                        <div style="border: 1.5px solid #0f172a; padding: 5px 10px; display: inline-block;">
                            <div style="font-size: 8.5px; color: #64748b; font-weight: bold;">RECEIPT NO.</div>
                            <div style="font-size: 12px; font-weight: bold;">{{ $payment->receipt_number }}</div>
                        </div>
                    </td>
                </tr>
            </table>

            <div class="status-box">
                AUTHENTICATED: This payment voucher is officially registered and verified in the University Central Treasury.
            </div>

            <table class="detail-tbl">
                <tr>
                    <th>Receipt Number</th>
                    <td style="color: #1d4ed8;">{{ $payment->receipt_number }}</td>
                </tr>
                <tr>
                    <th>Payment Status</th>
                    <td style="color: #059669;">PAID &amp; SETTLED (VERIFIED)</td>
                </tr>
                <tr>
                    <th>Student Name</th>
                    <td>{{ $student?->name ?? 'Registered Student' }}</td>
                </tr>
                <tr>
                    <th>Student ID</th>
                    <td>{{ $student?->official_id ?? ($student?->system_id ?? 'N/A') }}</td>
                </tr>
                <tr>
                    <th>Program / Dept</th>
                    <td style="color: #1d4ed8;">{{ $programShort }}</td>
                </tr>
                <tr>
                    <th>Academic Term</th>
                    <td>{{ $semester?->name ?? 'Current Academic Term' }}</td>
                </tr>
                <tr>
                    <th>Amount Paid</th>
                    <td style="color: #059669; font-size: 12.5px;">BDT {{ number_format($payment->amount, 2) }}</td>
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
                    <td>{{ $payment->transaction_reference ?? 'TXN-DIRECT' }}</td>
                </tr>
                <tr>
                    <th>Clearance Date</th>
                    <td>{{ $paidDate->format('F d, Y h:i A') }}</td>
                </tr>
            </table>

            <table style="width: 100%; border-collapse: collapse; margin-top: 22px;">
                <tr>
                    <td style="width: 55%; vertical-align: middle;">
                        @if(!empty($qrSvgDataUri))
                            <img src="{{ $qrSvgDataUri }}" alt="QR" style="width: 72px; height: 72px;">
                        @endif
                    </td>
                    <td style="width: 45%; text-align: right; vertical-align: bottom;">
                        @if(!empty($sigDataUri))
                            <img src="{{ $sigDataUri }}" alt="Signature" style="height: 30px; display: block; margin-left: auto; margin-bottom: 3px;">
                        @endif
                        <div class="sig-rule">Accounts &amp; Treasury HQ</div>
                    </td>
                </tr>
            </table>

            <div class="footer-addr">
                {{ $campusAddress }} &bull; Verified at {{ now()->format('d M Y, h:i A') }}
            </div>
        </div>
    </div>
</body>
</html>
