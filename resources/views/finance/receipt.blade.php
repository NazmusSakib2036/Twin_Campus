@extends('layouts.app')

@section('title', 'Official Payment Receipt - ' . $payment->receipt_number)

@section('content')
@php
    $student = $payment->invoice?->student ?? $payment->student;
    $invoice = $payment->invoice;
    $semester = $invoice?->semester;

    $studentName = $student?->name ?? 'Registered Student';
    $studentId = $student?->official_id ?? ($student?->system_id ?? '412601600001');
    $semesterName = $semester?->name ?? 'Spring 2027';

    $category = strtolower($student?->studentProfile?->student_category ?? '');
    $isDiploma = in_array($category, ['diploma', 'evening', 'diploma_holder'])
        || str_contains($category, 'diploma')
        || str_contains($category, 'evening');

    $rawCode = strtoupper(trim($student?->studentProfile?->program?->code ?? ($student?->department?->code ?? '')));
    $progName = strtoupper(trim($student?->studentProfile?->program?->name ?? ($student?->department?->name ?? '')));

    if (str_contains($rawCode, 'CSE') || str_contains($progName, 'COMPUTER SCIENCE')) {
        $programShort = $isDiploma ? 'ECSE' : 'CSE';
    } elseif (str_contains($rawCode, 'EEE') || str_contains($progName, 'ELECTRICAL')) {
        $programShort = $isDiploma ? 'EEEE' : 'EEE';
    } elseif (str_contains($rawCode, 'BBA') || str_contains($progName, 'BUSINESS ADMINISTRATION')) {
        $programShort = 'BBA';
    } elseif (str_contains($rawCode, 'LLB') || str_contains($progName, 'LAW')) {
        $programShort = 'LLB';
    } elseif (str_contains($rawCode, 'ENG') || str_contains($progName, 'ENGLISH')) {
        $programShort = 'BA (ENG)';
    } elseif (!empty($rawCode)) {
        $clean = preg_replace('/^(BSC|MSC|B|M)\s*/', '', $rawCode);
        $programShort = $clean ?: $rawCode;
        if ($isDiploma && !str_starts_with($programShort, 'E')) {
            $programShort = 'E' . $programShort;
        }
    } else {
        $programShort = $isDiploma ? 'ECSE' : 'CSE';
    }

    $receiptNum = $payment->receipt_number;
    $invoiceNum = $invoice?->invoice_number ?? ('INV-' . date('Y') . '-' . str_pad($payment->student_invoice_id, 5, '0', STR_PAD_LEFT));
    $verifyUrl = route('finance.verify-public', $receiptNum);
    $paidDate = \Carbon\Carbon::parse($payment->payment_date ?? ($payment->paid_at ?? $payment->created_at));
    $paymentMethodFormatted = $payment->formatted_payment_method;
    $amountInWords = $payment->amount_in_words;
    $payerNumber = $payment->gateway_response['payer_number'] ?? null;
    $campusAddress = \App\Models\Campus::first()?->address ?? 'Academic Avenue, Tech Park, Dhaka-1230';

    $sigPath = public_path('images/auth-signature-transparent.png');
    if (!file_exists($sigPath)) {
        $sigPath = public_path('images/auth-signature.png');
    }
    $sigDataUri = file_exists($sigPath)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($sigPath))
        : asset('images/auth-signature-transparent.png');
@endphp

<style>
.tc-receipt-screen-wrap {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
    max-width: 780px;
    margin: 0 auto;
    width: 100%;
}
.tc-receipt-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
    background: var(--bg-card);
    border: 1px solid var(--border-subtle);
    padding: 0.85rem 1.25rem;
    border-radius: 12px;
    box-shadow: var(--shadow-sm);
}

/* Official Crisp White Money Voucher Card */
.tc-receipt-voucher {
    background: #ffffff !important;
    color: #0f172a !important;
    border: 2px solid #0f172a;
    padding: 6px;
    box-shadow: var(--shadow-lg);
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    line-height: 1.4;
}
.tc-receipt-inner-frame {
    border: 1px solid #334155;
    padding: 20px 24px 16px;
    position: relative;
    background: #ffffff;
    overflow: hidden;
}
.tc-receipt-watermark {
    position: absolute;
    top: 52%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 240px;
    height: 240px;
    opacity: 0.035;
    pointer-events: none;
    z-index: 1;
}
.tc-voucher-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 14px;
    border-bottom: 1.5px solid #0f172a;
    position: relative;
    z-index: 2;
    gap: 14px;
    flex-wrap: wrap;
}
.tc-voucher-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    flex: 1;
    min-width: 240px;
}
.tc-voucher-titles h1 {
    font-size: 1.18rem;
    font-weight: 800;
    letter-spacing: 0.02em;
    color: #0f172a;
    text-transform: uppercase;
    margin: 0;
}
.tc-voucher-subdept {
    font-size: 0.72rem;
    font-weight: 700;
    color: #2563eb;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    margin-top: 2px;
}
.tc-voucher-addr {
    font-size: 0.68rem;
    color: #475569;
    margin-top: 2px;
}
.tc-voucher-header-badges {
    text-align: right;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 4px;
}
.tc-copy-badge {
    background: #0f172a;
    color: #ffffff;
    font-size: 0.62rem;
    font-weight: 800;
    padding: 3px 9px;
    border-radius: 3px;
    letter-spacing: 0.07em;
    text-transform: uppercase;
}
.tc-barcode-svg {
    display: block;
}
.tc-voucher-title-ribbon {
    text-align: center;
    padding: 7px 12px;
    margin: 12px 0;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    position: relative;
    z-index: 2;
}
.tc-voucher-title-ribbon h2 {
    font-size: 0.88rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    margin: 0;
}
.tc-voucher-meta-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px 24px;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    padding: 12px 14px;
    margin-bottom: 12px;
    position: relative;
    z-index: 2;
    font-size: 0.78rem;
}
@media (max-width: 640px) {
    .tc-voucher-meta-grid {
        grid-template-columns: 1fr;
    }
}
.tc-meta-row {
    display: flex;
    align-items: baseline;
    gap: 8px;
}
.tc-meta-lbl {
    color: #475569;
    font-weight: 600;
    width: 112px;
    flex-shrink: 0;
}
.tc-meta-val {
    color: #0f172a;
    font-weight: 700;
    word-break: break-word;
}
.tc-meta-val-highlight {
    color: #1d4ed8;
    font-family: 'JetBrains Mono', monospace;
    font-weight: 800;
}
.tc-voucher-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 10px;
    position: relative;
    z-index: 2;
    font-size: 0.78rem;
}
.tc-voucher-table th {
    background: #0f172a;
    color: #ffffff;
    font-weight: 700;
    text-transform: uppercase;
    font-size: 0.69rem;
    letter-spacing: 0.05em;
    padding: 7px 10px;
    text-align: left;
    border: 1px solid #0f172a;
}
.tc-voucher-table th:last-child {
    text-align: right;
}
.tc-voucher-table td {
    padding: 7px 10px;
    border: 1px solid #cbd5e1;
    color: #0f172a;
    vertical-align: middle;
}
.tc-voucher-table tbody tr:nth-child(even) {
    background: #f8fafc;
}
.tc-voucher-table .tc-amount-col {
    text-align: right;
    font-family: 'JetBrains Mono', monospace;
    font-weight: 700;
    font-size: 0.82rem;
}
.tc-voucher-table .tc-total-row td {
    background: #f1f5f9;
    font-weight: 800;
    border-top: 1.5px solid #0f172a;
}
.tc-amount-words-strip {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    padding: 7px 11px;
    font-size: 0.76rem;
    margin-bottom: 10px;
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.tc-amount-words-lbl {
    font-weight: 800;
    color: #1e40af;
    text-transform: uppercase;
    font-size: 0.68rem;
    letter-spacing: 0.05em;
}
.tc-amount-words-val {
    color: #0f172a;
    font-weight: 700;
    font-style: italic;
}
.tc-balance-strip {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    padding: 8px 12px;
    margin-bottom: 12px;
    font-size: 0.74rem;
    position: relative;
    z-index: 2;
}
.tc-voucher-auth-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding-top: 12px;
    border-top: 1.5px solid #0f172a;
    position: relative;
    z-index: 2;
    flex-wrap: wrap;
}
.tc-voucher-qr-box {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
    min-width: 210px;
}
.tc-voucher-qr-img {
    width: 64px;
    height: 64px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    padding: 3px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.tc-voucher-qr-info {
    font-size: 0.66rem;
    color: #475569;
    line-height: 1.3;
}
.tc-voucher-qr-info strong {
    color: #059669;
    font-weight: 800;
    display: block;
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 2px;
}
.tc-treasury-stamp {
    width: 68px;
    height: 68px;
    border: 1.5px solid #059669;
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: #059669;
    padding: 2px;
    transform: rotate(-3deg);
    flex-shrink: 0;
    box-shadow: inset 0 0 0 1px #059669;
    background: #ffffff;
}
.tc-stamp-inst { font-size: 0.44rem; font-weight: 900; text-transform: uppercase; line-height: 1; }
.tc-stamp-status { font-size: 0.54rem; font-weight: 900; border-top: 1px solid #059669; border-bottom: 1px solid #059669; padding: 1px 0; margin: 2px 0; width: 88%; line-height: 1; }
.tc-stamp-date { font-size: 0.45rem; font-weight: 800; font-family: 'JetBrains Mono', monospace; line-height: 1; }
.tc-stamp-dept { font-size: 0.38rem; font-weight: 700; line-height: 1; margin-top: 1px; }
.tc-voucher-sign-box {
    text-align: center;
    width: 155px;
    flex-shrink: 0;
}
.tc-voucher-sign-img {
    height: 36px;
    width: auto;
    max-width: 125px;
    display: block;
    margin: 0 auto;
    mix-blend-mode: multiply;
}
.tc-voucher-sign-line {
    border-bottom: 1.5px solid #0f172a;
    margin: 2px 0 4px;
}
.tc-voucher-sign-title { font-size: 0.7rem; font-weight: 800; color: #0f172a; text-transform: uppercase; margin: 0; }
.tc-voucher-sign-sub { font-size: 0.6rem; color: #475569; margin: 0; }
.tc-voucher-disclaimer {
    margin-top: 10px;
    padding-top: 7px;
    border-top: 1px dashed #cbd5e1;
    font-size: 0.62rem;
    color: #475569;
    text-align: center;
    position: relative;
    z-index: 2;
}

@media print {
    .tc-topbar, .tc-sidebar, .tc-sidebar-backdrop, footer, .no-print, .tc-receipt-actions, #sidebar-toggle-btn, #topbar-sidebar-toggle {
        display: none !important;
    }
    html, body {
        background: #ffffff !important;
        color: #000000 !important;
        margin: 0 !important;
        padding: 0 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .tc-app-layout, .tc-main-wrapper, .tc-content-container, .tc-receipt-screen-wrap {
        margin: 0 !important;
        padding: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        display: block !important;
    }
    .tc-receipt-voucher {
        box-shadow: none !important;
        width: 100% !important;
        max-width: 100% !important;
        page-break-inside: avoid !important;
    }
    @page { size: A4 portrait; margin: 10mm; }
}
</style>

<div class="tc-receipt-screen-wrap">
    <!-- Top Action & Navigation Controls (Web Only) -->
    <div class="tc-receipt-actions no-print">
        <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.84rem; color: var(--text-muted);">
            <a href="{{ auth()->user()?->isStudent() ? route('student.payment-information') : route('finance.index') }}"
               style="color: var(--text-muted); text-decoration: none; display: flex; align-items: center; gap: 0.3rem;">
                <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i>
                <span>{{ auth()->user()?->isStudent() ? 'Payment Information' : 'Finance Ledger' }}</span>
            </a>
            <i data-lucide="chevron-right" style="width: 13px; height: 13px;"></i>
            <span style="font-weight: 800; color: var(--primary); font-family: monospace;">{{ $receiptNum }}</span>
        </div>

        <div style="display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
            <button type="button" onclick="navigator.clipboard.writeText('{{ $receiptNum }}'); alert('Receipt reference {{ $receiptNum }} copied!');" class="tc-btn tc-btn-outline tc-btn-sm">
                <i data-lucide="copy" style="width: 14px; height: 14px;"></i>
                <span>Copy Ref</span>
            </button>

            <a href="{{ $verifyUrl }}" target="_blank" class="tc-btn tc-btn-outline tc-btn-sm" style="text-decoration: none;">
                <i data-lucide="shield-check" style="width: 14px; height: 14px; color: var(--accent-success);"></i>
                <span>Verify Online</span>
            </a>

            <a href="{{ route('finance.receipt.pdf', $payment) }}" class="tc-btn tc-btn-secondary tc-btn-sm" style="text-decoration: none;">
                <i data-lucide="download" style="width: 14px; height: 14px;"></i>
                <span>Download PDF</span>
            </a>

            <button type="button" onclick="window.print()" class="tc-btn tc-btn-primary tc-btn-sm">
                <i data-lucide="printer" style="width: 14px; height: 14px;"></i>
                <span>Print Official Receipt</span>
            </button>
        </div>
    </div>

    <!-- Official White Money Voucher Card -->
    <div class="tc-receipt-voucher">
        <div class="tc-receipt-inner-frame">
            <svg class="tc-receipt-watermark" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                <polygon points="50,10 90,35 50,60 10,35" stroke="#0F172A" stroke-width="4" fill="none"/>
                <path d="M25,48 L25,70 Q50,88 75,70 L75,48" stroke="#0F172A" stroke-width="4" fill="none"/>
                <circle cx="50" cy="50" r="45" stroke="#0F172A" stroke-width="1.5" stroke-dasharray="3,3"/>
            </svg>

            <!-- 1. Header -->
            <div class="tc-voucher-header">
                <div class="tc-voucher-brand">
                    <svg viewBox="0 0 64 64" width="52" height="52" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="32" cy="32" r="29" fill="#ffffff" stroke="#0f172a" stroke-width="2.2"/>
                        <path d="M32 14L14 23L32 32L50 23L32 14Z" fill="#0f172a"/>
                        <path d="M19 29V41C19 46.5 24.8 50.5 32 52C39.2 50.5 45 46.5 45 41V29L32 35.5L19 29Z" fill="none" stroke="#0f172a" stroke-width="2"/>
                        <circle cx="32" cy="40" r="3" fill="#0f172a"/>
                    </svg>
                    <div class="tc-voucher-titles">
                        <h1>TWIN CAMPUS UNIVERSITY</h1>
                        <div class="tc-voucher-subdept">Office of the Central Comptroller &amp; Treasury</div>
                        <div class="tc-voucher-addr">{{ $campusAddress }} &bull; www.twincampus.edu</div>
                    </div>
                </div>

                <div class="tc-voucher-header-badges">
                    <span class="tc-copy-badge">STUDENT ACKNOWLEDGEMENT COPY</span>
                    <svg class="tc-barcode-svg" width="130" height="20" viewBox="0 0 130 20" fill="#0F172A" xmlns="http://www.w3.org/2000/svg">
                        <rect x="0" y="0" width="2" height="20"/><rect x="3" y="0" width="1" height="20"/>
                        <rect x="6" y="0" width="3" height="20"/><rect x="11" y="0" width="1" height="20"/>
                        <rect x="14" y="0" width="2" height="20"/><rect x="18" y="0" width="4" height="20"/>
                        <rect x="24" y="0" width="1" height="20"/><rect x="27" y="0" width="3" height="20"/>
                        <rect x="32" y="0" width="2" height="20"/><rect x="36" y="0" width="1" height="20"/>
                        <rect x="39" y="0" width="3" height="20"/><rect x="44" y="0" width="2" height="20"/>
                        <rect x="48" y="0" width="4" height="20"/><rect x="54" y="0" width="1" height="20"/>
                        <rect x="57" y="0" width="2" height="20"/><rect x="61" y="0" width="3" height="20"/>
                        <rect x="66" y="0" width="1" height="20"/><rect x="69" y="0" width="4" height="20"/>
                        <rect x="75" y="0" width="2" height="20"/><rect x="79" y="0" width="1" height="20"/>
                        <rect x="82" y="0" width="3" height="20"/><rect x="87" y="0" width="2" height="20"/>
                        <rect x="91" y="0" width="1" height="20"/><rect x="94" y="0" width="4" height="20"/>
                        <rect x="100" y="0" width="2" height="20"/><rect x="104" y="0" width="1" height="20"/>
                        <rect x="107" y="0" width="3" height="20"/><rect x="112" y="0" width="2" height="20"/>
                        <rect x="116" y="0" width="4" height="20"/><rect x="122" y="0" width="1" height="20"/>
                        <rect x="125" y="0" width="3" height="20"/>
                    </svg>
                    <div style="font-size: 0.66rem; color: #334155; font-family: 'JetBrains Mono', monospace; font-weight: 700;">{{ $receiptNum }}</div>
                </div>
            </div>

            <!-- 2. Document Title Ribbon -->
            <div class="tc-voucher-title-ribbon">
                <h2>OFFICIAL STUDENT FEE PAYMENT RECEIPT / MONEY VOUCHER</h2>
            </div>

            <!-- 3. Metadata Grid -->
            <div class="tc-voucher-meta-grid">
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <div class="tc-meta-row">
                        <span class="tc-meta-lbl">Receipt Number:</span>
                        <span class="tc-meta-val tc-meta-val-highlight">{{ $receiptNum }}</span>
                    </div>
                    <div class="tc-meta-row">
                        <span class="tc-meta-lbl">Student Name:</span>
                        <span class="tc-meta-val">{{ $studentName }}</span>
                    </div>
                    <div class="tc-meta-row">
                        <span class="tc-meta-lbl">Student ID:</span>
                        <span class="tc-meta-val tc-meta-val-highlight">{{ $studentId }}</span>
                    </div>
                    <div class="tc-meta-row">
                        <span class="tc-meta-lbl">Program / Dept:</span>
                        <span class="tc-meta-val" style="color: #1d4ed8; font-weight: 800;">{{ $programShort }}</span>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <div class="tc-meta-row">
                        <span class="tc-meta-lbl">Payment Date:</span>
                        <span class="tc-meta-val">{{ $paidDate->format('M d, Y • h:i A') }}</span>
                    </div>
                    <div class="tc-meta-row">
                        <span class="tc-meta-lbl">Invoice Ref:</span>
                        <span class="tc-meta-val" style="font-family: 'JetBrains Mono', monospace;">{{ $invoiceNum }}</span>
                    </div>
                    <div class="tc-meta-row">
                        <span class="tc-meta-lbl">Academic Term:</span>
                        <span class="tc-meta-val">{{ $semesterName }}</span>
                    </div>
                    <div class="tc-meta-row">
                        <span class="tc-meta-lbl">Payment Mode:</span>
                        <span class="tc-meta-val" style="color: #059669;">{{ $paymentMethodFormatted }}</span>
                    </div>
                    @if($payerNumber)
                        <div class="tc-meta-row">
                            <span class="tc-meta-lbl">Account / Phone:</span>
                            <span class="tc-meta-val" style="font-family: 'JetBrains Mono', monospace;">{{ $payerNumber }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- 4. Particulars Table -->
            <table class="tc-voucher-table">
                <thead>
                    <tr>
                        <th style="width: 38px; text-align: center;">SL</th>
                        <th>Fee Particulars / Billing Head</th>
                        <th style="width: 155px;">Transaction Reference</th>
                        <th style="width: 135px; text-align: right;">Amount (BDT)</th>
                    </tr>
                </thead>
                <tbody>
                    @if($invoice && $invoice->items && $invoice->items->count() > 0)
                        @foreach($invoice->items as $index => $item)
                            <tr>
                                <td style="text-align: center; color: #475569;">{{ $index + 1 }}</td>
                                <td>
                                    <div style="font-weight: 700;">{{ $item->description ?? ucfirst(str_replace('_', ' ', $item->fee_type)) }}</div>
                                    <div style="font-size: 0.68rem; color: #64748b;">{{ $semesterName }} Invoice Head</div>
                                </td>
                                <td style="font-family: 'JetBrains Mono', monospace; font-size: 0.72rem; color: #334155;">{{ $payment->transaction_reference ?? 'TXN-DIRECT' }}</td>
                                <td class="tc-amount-col">BDT {{ number_format($item->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td style="text-align: center; color: #475569;">1</td>
                            <td>
                                <div style="font-weight: 700;">Tuition &amp; Institutional Fee Clearance</div>
                                <div style="font-size: 0.68rem; color: #64748b;">Official Semester Fee Payment &bull; {{ $semesterName }}</div>
                            </td>
                            <td style="font-family: 'JetBrains Mono', monospace; font-size: 0.72rem; color: #334155;">{{ $payment->transaction_reference ?? 'TXN-DIRECT' }}</td>
                            <td class="tc-amount-col">BDT {{ number_format($payment->amount, 2) }}</td>
                        </tr>
                    @endif

                    <tr class="tc-total-row">
                        <td colspan="2">
                            <span style="color: #475569; font-size: 0.7rem; text-transform: uppercase;">Transaction Status:</span>
                            <span style="margin-left: 6px; color: #059669; font-weight: 800; font-size: 0.74rem;">&#10003; RECEIVED &amp; CREDITED</span>
                        </td>
                        <td style="text-align: right; font-weight: 800; text-transform: uppercase; font-size: 0.74rem;">This Payment Paid:</td>
                        <td class="tc-amount-col" style="color: #059669; font-size: 0.94rem;">
                            BDT {{ number_format($payment->amount, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Invoice Allocation Snapshot -->
            @if($invoice)
                <div class="tc-balance-strip">
                    <div>
                        <span style="color: #64748b; font-weight: 600;">Invoice Net Payable:</span>
                        <strong style="margin-left: 4px;">BDT {{ number_format((float) $invoice->payable_amount, 2) }}</strong>
                    </div>
                    <div>
                        <span style="color: #64748b; font-weight: 600;">Cumulative Paid:</span>
                        <strong style="margin-left: 4px; color: #059669;">BDT {{ number_format((float) $invoice->paid_amount, 2) }}</strong>
                    </div>
                    <div style="text-align: right;">
                        <span style="color: #64748b; font-weight: 600;">Remaining Balance:</span>
                        <strong style="margin-left: 4px; color: {{ (float) $invoice->due_amount > 0 ? '#dc2626' : '#059669' }};">
                            BDT {{ number_format((float) $invoice->due_amount, 2) }}
                        </strong>
                    </div>
                </div>
            @endif

            <!-- 5. Amount in Words & Optional Payer Info -->
            <div class="tc-amount-words-strip">
                <span class="tc-amount-words-lbl">Amount in Words:</span>
                <span class="tc-amount-words-val">{{ $amountInWords }}</span>
            </div>

            @if(!empty($payment->notes) && $payment->notes !== 'Online payment successfully processed.')
                <div style="font-size: 0.72rem; color: #334155; background: #f8fafc; border: 1px solid #e2e8f0; padding: 6px 10px; margin-bottom: 12px; position: relative; z-index: 2;">
                    <strong>Payment Notes:</strong> {{ $payment->notes }}
                </div>
            @endif

            <!-- 6. Authentication, QR Verification, Circular Seal & Signature -->
            <div class="tc-voucher-auth-row">
                <div class="tc-voucher-qr-box">
                    <div class="tc-voucher-qr-img">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(56)->margin(0)->generate($verifyUrl) !!}
                    </div>
                    <div class="tc-voucher-qr-info">
                        <strong>Official QR Audit</strong>
                        <div>Scan to verify this voucher in the Master Treasury Registry.</div>
                        <div style="font-family: monospace; font-size: 0.62rem; color: #64748b; margin-top: 2px;">Trx: {{ $payment->transaction_reference ?? 'TXN-DIRECT' }}</div>
                    </div>
                </div>

                <div class="tc-treasury-stamp">
                    <div class="tc-stamp-inst">TWIN CAMPUS UNIV.</div>
                    <div class="tc-stamp-status">PAID &bull; VERIFIED</div>
                    <div class="tc-stamp-date">{{ $paidDate->format('d-M-Y') }}</div>
                    <div class="tc-stamp-dept">TREASURY HQ</div>
                </div>

                <div class="tc-voucher-sign-box">
                    <img src="{{ $sigDataUri }}" alt="Authorised Signature" class="tc-voucher-sign-img">
                    <div class="tc-voucher-sign-line"></div>
                    <p class="tc-voucher-sign-title">Authorised Officer</p>
                    <p class="tc-voucher-sign-sub">Comptroller &amp; Central Treasury</p>
                </div>
            </div>

            <!-- 7. Disclaimer -->
            <div class="tc-voucher-disclaimer">
                This is a computer-generated institutional money voucher issued by Twin Campus University Central Treasury. Electronically authenticated via official QR registry. Retain for semester clearance and examination records.
            </div>
        </div>
    </div>
</div>
@endsection
