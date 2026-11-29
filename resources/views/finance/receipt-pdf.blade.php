<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Official Receipt - {{ $payment->receipt_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            background: #ffffff;
            color: #0f172a;
            margin: 0;
            padding: 0;
            font-size: 11px;
        }
        .outer-frame { border: 2px solid #0f172a; padding: 4px; background: #ffffff; }
        .inner-frame { border: 1px solid #334155; padding: 16px 20px 14px; background: #ffffff; }
        table.hdr-tbl { width: 100%; border-collapse: collapse; border-bottom: 1.5px solid #0f172a; padding-bottom: 10px; }
        .ribbon { text-align: center; background: #f8fafc; border: 1px solid #cbd5e1; padding: 6px 8px; margin: 10px 0; font-weight: bold; font-size: 12px; letter-spacing: 0.5px; }
        table.meta-tbl { width: 100%; border-collapse: collapse; background: #f8fafc; border: 1px solid #cbd5e1; margin-bottom: 10px; font-size: 10.5px; }
        table.meta-tbl td { padding: 4px 8px; }
        table.items-tbl { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 10.5px; }
        table.items-tbl th { background: #0f172a; color: #ffffff; padding: 6px 8px; text-align: left; border: 1px solid #0f172a; font-size: 9.5px; }
        table.items-tbl td { padding: 6px 8px; border: 1px solid #cbd5e1; }
        .words-box { background: #eff6ff; border: 1px solid #bfdbfe; padding: 6px 10px; margin-bottom: 10px; font-size: 10.5px; }
        .bal-box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 6px 10px; margin-bottom: 10px; font-size: 10px; }
        .sig-rule { width: 170px; border-top: 1px solid #0f172a; padding-top: 4px; font-size: 10px; font-weight: bold; margin-left: auto; }
        .disclaimer { margin-top: 10px; padding-top: 6px; border-top: 1px dashed #cbd5e1; font-size: 8.5px; color: #475569; text-align: center; }
    </style>
</head>
<body>
    @php
        $invoice = $payment->invoice;
        $paidDate = \Carbon\Carbon::parse($payment->payment_date ?? ($payment->paid_at ?? $payment->created_at));
        $payerNumber = $payment->gateway_response['payer_number'] ?? null;
        $invoiceNum = $invoice?->invoice_number ?? ('INV-' . date('Y') . '-' . str_pad($payment->student_invoice_id, 5, '0', STR_PAD_LEFT));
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
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">TWIN CAMPUS UNIVERSITY</div>
                        <div style="font-size: 9px; color: #2563eb; font-weight: bold; text-transform: uppercase;">Office of the Central Comptroller &amp; Treasury</div>
                        <div style="font-size: 8.5px; color: #475569;">{{ $campusAddress }}</div>
                    </td>
                    <td style="text-align: right; vertical-align: middle; width: 165px;">
                        <div style="background: #0f172a; color: #ffffff; font-size: 8.5px; font-weight: bold; padding: 3px 8px; display: inline-block;">
                            STUDENT COPY
                        </div>
                        <div style="font-weight: bold; font-size: 11px; margin-top: 3px;">{{ $payment->receipt_number }}</div>
                    </td>
                </tr>
            </table>

            <div class="ribbon">OFFICIAL STUDENT FEE PAYMENT RECEIPT / MONEY VOUCHER</div>

            <table class="meta-tbl">
                <tr>
                    <td style="width: 110px; color: #475569;"><strong>Receipt No.:</strong></td>
                    <td style="color: #1d4ed8; font-weight: bold;">{{ $payment->receipt_number }}</td>
                    <td style="width: 110px; color: #475569;"><strong>Payment Date:</strong></td>
                    <td>{{ $paidDate->format('M d, Y h:i A') }}</td>
                </tr>
                <tr>
                    <td style="color: #475569;"><strong>Student Name:</strong></td>
                    <td style="font-weight: bold;">{{ $student?->name ?? 'Registered Student' }}</td>
                    <td style="color: #475569;"><strong>Invoice Ref:</strong></td>
                    <td>{{ $invoiceNum }}</td>
                </tr>
                <tr>
                    <td style="color: #475569;"><strong>Student ID:</strong></td>
                    <td style="font-weight: bold;">{{ $student?->official_id ?? ($student?->system_id ?? 'N/A') }}</td>
                    <td style="color: #475569;"><strong>Academic Term:</strong></td>
                    <td>{{ $semester?->name ?? 'Spring 2027' }}</td>
                </tr>
                <tr>
                    <td style="color: #475569;"><strong>Program:</strong></td>
                    <td style="color: #1d4ed8; font-weight: bold;">{{ $programShort }}</td>
                    <td style="color: #475569;"><strong>Payment Mode:</strong></td>
                    <td style="color: #059669; font-weight: bold;">{{ $payment->formatted_payment_method }}</td>
                </tr>
                @if($payerNumber)
                <tr>
                    <td style="color: #475569;"><strong>Account / Phone:</strong></td>
                    <td colspan="3" style="font-weight: bold;">{{ $payerNumber }}</td>
                </tr>
                @endif
            </table>

            <table class="items-tbl">
                <thead>
                    <tr>
                        <th style="width: 30px; text-align: center;">SL</th>
                        <th>Fee Particulars / Billing Head</th>
                        <th style="width: 130px;">Transaction Ref</th>
                        <th style="width: 115px; text-align: right;">Amount (BDT)</th>
                    </tr>
                </thead>
                <tbody>
                    @if($invoice && $invoice->items && $invoice->items->count() > 0)
                        @foreach($invoice->items as $index => $item)
                            <tr>
                                <td style="text-align: center;">{{ $index + 1 }}</td>
                                <td>{{ $item->description ?? ucfirst(str_replace('_', ' ', $item->fee_type)) }}</td>
                                <td>{{ $payment->transaction_reference ?? 'TXN-DIRECT' }}</td>
                                <td style="text-align: right; font-weight: bold;">BDT {{ number_format($item->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td style="text-align: center;">1</td>
                            <td>Tuition &amp; Institutional Fee Clearance ({{ $semester?->name ?? 'Spring 2027' }})</td>
                            <td>{{ $payment->transaction_reference ?? 'TXN-DIRECT' }}</td>
                            <td style="text-align: right; font-weight: bold;">BDT {{ number_format($payment->amount, 2) }}</td>
                        </tr>
                    @endif
                    <tr style="background: #f1f5f9; font-weight: bold;">
                        <td colspan="2" style="color: #059669;">PAID &amp; CREDITED</td>
                        <td style="text-align: right;">This Payment Paid:</td>
                        <td style="text-align: right; color: #059669; font-size: 11.5px;">BDT {{ number_format($payment->amount, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            @if($invoice)
                <div class="bal-box">
                    <strong>Invoice Payable:</strong> BDT {{ number_format((float) $invoice->payable_amount, 2) }} &nbsp;|&nbsp;
                    <strong>Cumulative Paid:</strong> BDT {{ number_format((float) $invoice->paid_amount, 2) }} &nbsp;|&nbsp;
                    <strong>Remaining Due:</strong> BDT {{ number_format((float) $invoice->due_amount, 2) }}
                </div>
            @endif

            <div class="words-box">
                <strong style="color: #1e40af;">AMOUNT IN WORDS:</strong>
                <em>{{ $payment->amount_in_words }}</em>
            </div>

            <table style="width: 100%; border-collapse: collapse; margin-top: 16px;">
                <tr>
                    <td style="width: 60%; vertical-align: middle;">
                        @if(!empty($qrSvgDataUri))
                            <img src="{{ $qrSvgDataUri }}" alt="QR" style="width: 64px; height: 64px; vertical-align: middle;">
                        @endif
                    </td>
                    <td style="width: 40%; text-align: right; vertical-align: bottom;">
                        @if(!empty($sigDataUri))
                            <img src="{{ $sigDataUri }}" alt="Signature" style="height: 30px; display: block; margin-left: auto; margin-bottom: 3px;">
                        @endif
                        <div class="sig-rule">Authorised Officer &bull; Treasury HQ</div>
                    </td>
                </tr>
            </table>

            <div class="disclaimer">
                Computer-generated institutional money voucher issued by Twin Campus University Central Treasury. Scan QR code to verify online.
            </div>
        </div>
    </div>
</body>
</html>
