@extends('layouts.app')

@section('title', 'Official Payment Receipt - ' . $payment->receipt_number)

@section('content')
@php
    $student = $payment->invoice?->student ?? $payment->student;
    $invoice = $payment->invoice;
    $semester = $invoice?->semester;
    
    // Resolve Student Details
    $studentName = $student?->name ?? 'Registered Student';
    $studentId = $student?->official_id ?? ($student?->system_id ?? 'TC-STU-2027-0001');
    $semesterName = $semester?->name ?? 'Spring 2027';

    // Resolve Program Short Name:
    // Regular Day Shift -> CSE, EEE, BBA, etc.
    // Diploma Holder / Evening Shift -> ECSE, EEEE, etc.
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
    
    // Receipt Identifiers & URL
    $receiptNum = $payment->receipt_number;
    $invoiceNum = $invoice?->invoice_number ?? ('INV-' . date('Y') . '-' . str_pad($payment->student_invoice_id, 5, '0', STR_PAD_LEFT));
    $verifyUrl = route('finance.verify-public', $receiptNum);
    $paidDate = \Carbon\Carbon::parse($payment->payment_date ?? ($payment->paid_at ?? $payment->created_at));
    $paymentMethodFormatted = $payment->formatted_payment_method;
    $amountInWords = $payment->amount_in_words;
    
    // Official University Signature
    $sigPath = public_path('images/auth-signature-transparent.png');
    $sigDataUri = file_exists($sigPath) 
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($sigPath)) 
        : asset('images/auth-signature-transparent.png');
@endphp

<style>
/* ==========================================================================
   TWIN CAMPUS - INSTITUTIONAL PAYMENT RECEIPT & MONEY VOUCHER STYLES
   Ultra-Compact, Single-Page Guaranteed, High-Prestige Typography
   ========================================================================== */

.tc-receipt-screen-wrap {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
    max-width: 720px;
    margin: 0 auto;
    width: 100%;
}

/* Action Control Toolbar (Hidden in Print) */
.tc-receipt-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
    background: var(--bg-card);
    border: 1px solid var(--border-subtle);
    padding: 0.75rem 1.25rem;
    border-radius: 12px;
    box-shadow: var(--shadow-sm);
}

.tc-receipt-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    font-size: 0.825rem;
    font-weight: 600;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.15s ease-in-out;
    text-decoration: none;
    border: 1px solid transparent;
}

.tc-receipt-btn-primary {
    background: var(--primary);
    color: #ffffff !important;
}
.tc-receipt-btn-primary:hover {
    background: var(--primary-hover);
    transform: translateY(-1px);
}

.tc-receipt-btn-outline {
    background: transparent;
    border-color: var(--border-subtle);
    color: var(--text-main);
}
.tc-receipt-btn-outline:hover {
    background: var(--bg-card-hover);
    border-color: var(--border-strong);
}

/* Physical Document Simulation Card */
.tc-receipt-voucher {
    background: #FFFFFF !important;
    color: #0F172A !important;
    border: 2px solid #0F172A;
    border-radius: 6px;
    padding: 22px 26px 18px 26px;
    position: relative;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    line-height: 1.35;
    overflow: hidden;
}

/* Authentic Concentric Inner Frame */
.tc-receipt-inner-frame {
    border: 1px solid #CBD5E1;
    padding: 16px 20px 14px 20px;
    border-radius: 4px;
    position: relative;
    background: #FFFFFF;
    overflow: hidden;
}

/* Subtle Watermark Emblem Behind Text */
.tc-receipt-watermark {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 240px;
    height: 240px;
    opacity: 0.035;
    pointer-events: none;
    z-index: 1;
}

/* University Header */
.tc-voucher-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 12px;
    border-bottom: 1.5px solid #0F172A;
    position: relative;
    z-index: 2;
    gap: 12px;
}

.tc-voucher-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    flex: 1;
    min-width: 0;
}

.tc-voucher-logo-box {
    width: 44px;
    height: 44px;
    border-radius: 8px;
    background: #0F172A;
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 900;
    font-size: 1.15rem;
    letter-spacing: -0.5px;
    flex-shrink: 0;
    border: 2px solid #2563EB;
}

.tc-voucher-titles {
    min-width: 0;
}

.tc-voucher-titles h1 {
    font-size: 1.12rem;
    font-weight: 900;
    letter-spacing: 0.5px;
    color: #0F172A;
    text-transform: uppercase;
    margin: 0;
    line-height: 1.15;
    white-space: nowrap;
}

.tc-voucher-subdept {
    font-size: 0.68rem;
    font-weight: 700;
    color: #2563EB;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    margin-top: 2px;
    white-space: nowrap;
}

.tc-voucher-addr {
    font-size: 0.62rem;
    color: #64748B;
    margin-top: 1px;
    white-space: nowrap;
}

/* Top Right Badges & Barcode */
.tc-voucher-header-badges {
    text-align: right;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    justify-content: center;
    gap: 3px;
    flex-shrink: 0;
    white-space: nowrap;
}

.tc-copy-badge {
    background: #0F172A;
    color: #FFFFFF;
    font-size: 0.6rem;
    font-weight: 800;
    padding: 3px 8px;
    border-radius: 3px;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    display: inline-block;
}

.tc-barcode-svg {
    display: block;
    margin: 2px 0 1px auto;
}

/* Document Title Bar */
.tc-voucher-title-ribbon {
    text-align: center;
    padding: 6px 0;
    margin: 10px 0 12px 0;
    background: #F8FAFC;
    border: 1px dashed #CBD5E1;
    border-radius: 4px;
    position: relative;
    z-index: 2;
}

.tc-voucher-title-ribbon h2 {
    font-size: 0.85rem;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    margin: 0;
}

/* Metadata Grid */
.tc-voucher-meta-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px 20px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 4px;
    padding: 10px 14px;
    margin-bottom: 12px;
    position: relative;
    z-index: 2;
    font-size: 0.74rem;
}

.tc-meta-row {
    display: flex;
    align-items: baseline;
    gap: 6px;
    min-width: 0;
}

.tc-meta-lbl {
    color: #64748B;
    font-weight: 600;
    width: 96px;
    flex-shrink: 0;
    font-size: 0.72rem;
}

.tc-meta-val {
    color: #0F172A;
    font-weight: 700;
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.tc-meta-val-highlight {
    color: #2563EB;
    font-family: 'JetBrains Mono', monospace;
    font-weight: 800;
}

/* Particulars Table */
.tc-voucher-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 10px;
    position: relative;
    z-index: 2;
    font-size: 0.74rem;
}

.tc-voucher-table th {
    background: #0F172A;
    color: #FFFFFF;
    font-weight: 700;
    text-transform: uppercase;
    font-size: 0.67rem;
    letter-spacing: 0.5px;
    padding: 6px 10px;
    text-align: left;
    border: 1px solid #0F172A;
}

.tc-voucher-table th:last-child {
    text-align: right;
}

.tc-voucher-table td {
    padding: 7px 10px;
    border: 1px solid #CBD5E1;
    color: #0F172A;
    vertical-align: middle;
}

.tc-voucher-table tbody tr:nth-child(even) {
    background: #F8FAFC;
}

.tc-voucher-table .tc-amount-col {
    text-align: right;
    font-family: 'JetBrains Mono', monospace;
    font-weight: 700;
    font-size: 0.8rem;
}

.tc-voucher-table .tc-total-row td {
    background: #F1F5F9;
    font-weight: 800;
    border-top: 1.5px solid #0F172A;
    padding: 6px 10px;
}

/* Amount In Words Strip */
.tc-amount-words-strip {
    background: #EFF6FF;
    border: 1px solid #BFDBFE;
    border-radius: 4px;
    padding: 6px 10px;
    font-size: 0.72rem;
    margin-bottom: 12px;
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 6px;
}

.tc-amount-words-lbl {
    font-weight: 700;
    color: #1E40AF;
    text-transform: uppercase;
    font-size: 0.65rem;
    letter-spacing: 0.5px;
    flex-shrink: 0;
}

.tc-amount-words-val {
    color: #0F172A;
    font-weight: 700;
    font-style: italic;
}

/* Authentication & Signatures Footer Row (Centered, Contained, Zero Border Overflow) */
.tc-voucher-auth-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 8px 0 10px 0;
    border-top: 1.5px solid #0F172A;
    position: relative;
    z-index: 2;
}

/* Left: Scannable QR Code */
.tc-voucher-qr-box {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
}

.tc-voucher-qr-img {
    width: 62px;
    height: 62px;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 4px;
    padding: 2px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.tc-voucher-qr-info {
    font-size: 0.62rem;
    color: #64748B;
    line-height: 1.25;
}

.tc-voucher-qr-info strong {
    color: #059669;
    font-weight: 800;
    display: block;
    font-size: 0.66rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 2px;
}

/* Center: Treasury Circular Stamp (Strictly Contained Inside Box) */
.tc-treasury-stamp {
    width: 64px;
    height: 64px;
    border: 1.5px solid #059669;
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: #059669;
    padding: 2px;
    transform: rotate(-2deg);
    flex-shrink: 0;
    box-shadow: inset 0 0 0 1px #059669;
    margin: 0 auto;
    overflow: hidden;
    background: rgba(16, 185, 129, 0.02);
}

.tc-stamp-inst {
    font-size: 0.42rem;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    line-height: 1;
}

.tc-stamp-status {
    font-size: 0.56rem;
    font-weight: 900;
    letter-spacing: 0.5px;
    border-top: 1px solid #059669;
    border-bottom: 1px solid #059669;
    padding: 1px 0;
    margin: 1.5px 0;
    width: 86%;
    line-height: 1;
}

.tc-stamp-date {
    font-size: 0.44rem;
    font-weight: 800;
    font-family: 'JetBrains Mono', monospace;
    line-height: 1;
}

.tc-stamp-dept {
    font-size: 0.36rem;
    letter-spacing: 0.4px;
    font-weight: 700;
    line-height: 1;
    margin-top: 1px;
}

/* Right: Authorized Signature */
.tc-voucher-sign-box {
    text-align: center;
    width: 140px;
    flex-shrink: 0;
}

.tc-voucher-sign-img {
    height: 36px;
    width: auto;
    max-width: 120px;
    display: block;
    margin: 0 auto;
    mix-blend-mode: multiply;
}

.tc-voucher-sign-line {
    border-bottom: 1.5px solid #0F172A;
    margin: 2px 0 3px 0;
}

.tc-voucher-sign-title {
    font-size: 0.68rem;
    font-weight: 800;
    color: #0F172A;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin: 0;
}

.tc-voucher-sign-sub {
    font-size: 0.58rem;
    color: #64748B;
    margin: 0;
}

/* Micro-Notes Disclaimer */
.tc-voucher-disclaimer {
    margin-top: 8px;
    padding-top: 6px;
    border-top: 1px dashed #E2E8F0;
    font-size: 0.58rem;
    color: #64748B;
    text-align: center;
    position: relative;
    z-index: 2;
    line-height: 1.25;
}

/* ==========================================================================
   PRINT STYLESHEET (Single-Page Strict Enforcement)
   ========================================================================== */
@media print {
    /* Hide ALL platform navigation, sidebars, headers, and buttons */
    .tc-topbar,
    .tc-sidebar,
    .tc-sidebar-backdrop,
    footer,
    .no-print,
    .tc-receipt-actions,
    #sidebar-toggle-btn,
    #topbar-sidebar-toggle {
        display: none !important;
    }

    /* Reset Body & Containers */
    html, body {
        background: #FFFFFF !important;
        color: #000000 !important;
        margin: 0 !important;
        padding: 0 !important;
        font-size: 10pt !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .tc-app-layout,
    .tc-main-wrapper,
    .tc-content-container,
    .tc-receipt-screen-wrap {
        margin: 0 !important;
        padding: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        display: block !important;
    }

    /* Strictly constrain voucher to single page */
    .tc-receipt-voucher {
        box-shadow: none !important;
        border: 1.5px solid #000000 !important;
        border-radius: 0 !important;
        padding: 12mm 16mm 8mm 16mm !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 auto !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        page-break-after: avoid !important;
        break-after: avoid !important;
    }

    .tc-receipt-inner-frame {
        border: 1px solid #000000 !important;
        padding: 12px 14px !important;
    }

    .tc-voucher-watermark {
        opacity: 0.05 !important;
    }

    /* Print Page Rules */
    @page {
        size: A4 portrait;
        margin: 8mm 10mm;
    }
}
</style>

<div class="tc-receipt-screen-wrap">
    <!-- Top Action & Navigation Controls (Web Only) -->
    <div class="tc-receipt-actions no-print">
        <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.825rem; color: var(--text-muted);">
            <a href="{{ route('finance.index') }}" style="color: var(--text-muted); text-decoration: none; display: flex; align-items: center; gap: 0.25rem;">
                <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i>
                <span>Finance Ledger</span>
            </a>
            <i data-lucide="chevron-right" style="width: 12px; height: 12px;"></i>
            <span style="font-weight: 700; color: var(--primary); font-family: monospace;">{{ $receiptNum }}</span>
        </div>

        <div style="display: flex; align-items: center; gap: 0.6rem;">
            <!-- Copy Reference Button -->
            <button type="button" onclick="navigator.clipboard.writeText('{{ $receiptNum }}'); alert('Receipt reference {{ $receiptNum }} copied to clipboard!');" class="tc-receipt-btn tc-receipt-btn-outline" title="Copy Reference Number">
                <i data-lucide="copy" style="width: 15px; height: 15px;"></i>
                <span>Copy Ref</span>
            </button>

            <!-- Verify Online Button -->
            <a href="{{ $verifyUrl }}" target="_blank" class="tc-receipt-btn tc-receipt-btn-outline" title="Open Public Verification Link">
                <i data-lucide="shield-check" style="width: 15px; height: 15px; color: var(--accent-success);"></i>
                <span>Verify Online</span>
            </a>

            <!-- Print / Save as PDF Button -->
            <button type="button" onclick="window.print()" class="tc-receipt-btn tc-receipt-btn-primary" title="Print 1-Page Official Receipt">
                <i data-lucide="printer" style="width: 16px; height: 16px;"></i>
                <span>Print Official Receipt</span>
            </button>
        </div>
    </div>

    <!-- Official Printable Money Voucher Card -->
    <div class="tc-receipt-voucher">
        <!-- Inner Institutional Border Frame -->
        <div class="tc-receipt-inner-frame">
            <!-- Background Security Watermark -->
            <svg class="tc-receipt-watermark" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                <polygon points="50,10 90,35 50,60 10,35" stroke="#0F172A" stroke-width="4" fill="none"/>
                <path d="M25,48 L25,70 Q50,88 75,70 L75,48" stroke="#0F172A" stroke-width="4" fill="none"/>
                <circle cx="50" cy="50" r="45" stroke="#0F172A" stroke-width="1.5" stroke-dasharray="3,3"/>
            </svg>

            <!-- 1. University Header -->
            <div class="tc-voucher-header">
                <div class="tc-voucher-brand">
                    <div class="tc-voucher-logo-box">TC</div>
                    <div class="tc-voucher-titles">
                        <h1>TWIN CAMPUS UNIVERSITY</h1>
                        <div class="tc-voucher-subdept">Office of the Central Comptroller & Treasury</div>
                        <div class="tc-voucher-addr">Academic Avenue, Tech Park, Dhaka-1230 &bull; Tel: +880 (02) 987-6543 &bull; www.twincampus.edu</div>
                    </div>
                </div>

                <!-- Top Right Badges & Authentic Vector SVG Barcode -->
                <div class="tc-voucher-header-badges">
                    <span class="tc-copy-badge">STUDENT ACKNOWLEDGEMENT COPY</span>
                    <svg class="tc-barcode-svg" width="130" height="20" viewBox="0 0 130 20" fill="#0F172A" xmlns="http://www.w3.org/2000/svg">
                        <rect x="0" y="0" width="2" height="20"/>
                        <rect x="3" y="0" width="1" height="20"/>
                        <rect x="6" y="0" width="3" height="20"/>
                        <rect x="11" y="0" width="1" height="20"/>
                        <rect x="14" y="0" width="2" height="20"/>
                        <rect x="18" y="0" width="4" height="20"/>
                        <rect x="24" y="0" width="1" height="20"/>
                        <rect x="27" y="0" width="3" height="20"/>
                        <rect x="32" y="0" width="2" height="20"/>
                        <rect x="36" y="0" width="1" height="20"/>
                        <rect x="39" y="0" width="3" height="20"/>
                        <rect x="44" y="0" width="2" height="20"/>
                        <rect x="48" y="0" width="4" height="20"/>
                        <rect x="54" y="0" width="1" height="20"/>
                        <rect x="57" y="0" width="2" height="20"/>
                        <rect x="61" y="0" width="3" height="20"/>
                        <rect x="66" y="0" width="1" height="20"/>
                        <rect x="69" y="0" width="4" height="20"/>
                        <rect x="75" y="0" width="2" height="20"/>
                        <rect x="79" y="0" width="1" height="20"/>
                        <rect x="82" y="0" width="3" height="20"/>
                        <rect x="87" y="0" width="2" height="20"/>
                        <rect x="91" y="0" width="1" height="20"/>
                        <rect x="94" y="0" width="4" height="20"/>
                        <rect x="100" y="0" width="2" height="20"/>
                        <rect x="104" y="0" width="1" height="20"/>
                        <rect x="107" y="0" width="3" height="20"/>
                        <rect x="112" y="0" width="2" height="20"/>
                        <rect x="116" y="0" width="4" height="20"/>
                        <rect x="122" y="0" width="1" height="20"/>
                        <rect x="125" y="0" width="3" height="20"/>
                    </svg>
                    <div style="font-size: 0.62rem; color: #475569; font-family: 'JetBrains Mono', monospace; font-weight: 700; letter-spacing: 0.5px;">{{ $receiptNum }}</div>
                </div>
            </div>

            <!-- 2. Document Title Ribbon -->
            <div class="tc-voucher-title-ribbon">
                <h2>OFFICIAL STUDENT FEE PAYMENT RECEIPT / MONEY VOUCHER</h2>
            </div>

            <!-- 3. Receipt & Student Identification Metadata Grid -->
            <div class="tc-voucher-meta-grid">
                <!-- Left Column -->
                <div style="display: flex; flex-direction: column; gap: 5px;">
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
                        <span class="tc-meta-val" style="font-family: monospace;">{{ $studentId }}</span>
                    </div>
                    <div class="tc-meta-row">
                        <span class="tc-meta-lbl">Program / Dept:</span>
                        <span class="tc-meta-val" style="color: #2563EB; font-weight: 800; font-family: 'JetBrains Mono', monospace;">{{ $programShort }}</span>
                    </div>
                </div>

                <!-- Right Column -->
                <div style="display: flex; flex-direction: column; gap: 5px;">
                    <div class="tc-meta-row">
                        <span class="tc-meta-lbl">Payment Date:</span>
                        <span class="tc-meta-val">{{ $paidDate->format('M d, Y') }}</span>
                    </div>
                    <div class="tc-meta-row">
                        <span class="tc-meta-lbl">Invoice Ref:</span>
                        <span class="tc-meta-val" style="font-family: monospace;">{{ $invoiceNum }}</span>
                    </div>
                    <div class="tc-meta-row">
                        <span class="tc-meta-lbl">Academic Term:</span>
                        <span class="tc-meta-val">{{ $semesterName }}</span>
                    </div>
                    <div class="tc-meta-row">
                        <span class="tc-meta-lbl">Payment Mode:</span>
                        <span class="tc-meta-val" style="color: #059669;">{{ $paymentMethodFormatted }}</span>
                    </div>
                </div>
            </div>

            <!-- 4. Fee Particulars Table -->
            <table class="tc-voucher-table">
                <thead>
                    <tr>
                        <th style="width: 32px; text-align: center;">SL</th>
                        <th>Fee Particulars / Billing Head</th>
                        <th style="width: 140px;">Billing Reference</th>
                        <th style="width: 120px; text-align: right;">Amount Paid</th>
                    </tr>
                </thead>
                <tbody>
                    @if($invoice && $invoice->items && $invoice->items->count() > 0)
                        @foreach($invoice->items as $index => $item)
                            <tr>
                                <td style="text-align: center; color: #64748B;">{{ $index + 1 }}</td>
                                <td>
                                    <div style="font-weight: 700;">{{ $item->description ?? ucfirst(str_replace('_', ' ', $item->fee_type)) }}</div>
                                    <div style="font-size: 0.65rem; color: #64748B;">{{ $semesterName }} Assessment</div>
                                </td>
                                <td style="font-family: monospace; font-size: 0.7rem; color: #475569;">{{ $payment->transaction_reference ?? 'TXN-DIRECT' }}</td>
                                <td class="tc-amount-col">BDT {{ number_format($item->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td style="text-align: center; color: #64748B;">1</td>
                            <td>
                                <div style="font-weight: 700;">Tuition & Institutional Fee Clearance</div>
                                <div style="font-size: 0.65rem; color: #64748B;">Official Course Registration & Examinations Assessment &bull; {{ $semesterName }}</div>
                            </td>
                            <td style="font-family: monospace; font-size: 0.7rem; color: #475569;">{{ $payment->transaction_reference ?? 'TXN99650106' }}</td>
                            <td class="tc-amount-col">BDT {{ number_format($payment->amount, 2) }}</td>
                        </tr>
                    @endif

                    <!-- Subtotal & Status Row -->
                    <tr class="tc-total-row">
                        <td colspan="2" style="text-align: left;">
                            <span style="color: #64748B; font-size: 0.7rem; text-transform: uppercase;">Transaction Clearance:</span>
                            <span style="margin-left: 6px; color: #059669; font-weight: 800; font-size: 0.72rem;">&#10003; 100% RECEIVED & RECORDED</span>
                        </td>
                        <td style="text-align: right; font-weight: 800; text-transform: uppercase; font-size: 0.72rem;">Total Received:</td>
                        <td class="tc-amount-col" style="color: #059669; font-size: 0.9rem;">
                            BDT {{ number_format($payment->amount, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- 5. Amount in Words Strip -->
            <div class="tc-amount-words-strip">
                <span class="tc-amount-words-lbl">Amount in Words:</span>
                <span class="tc-amount-words-val">{{ $amountInWords }}</span>
            </div>

            <!-- 6. Authentication, QR Verification, Circular Seal, and Signature (Centered, Contained, Zero Border Overflow) -->
            <div class="tc-voucher-auth-row">
                <!-- Left: Verified QR Code -->
                <div class="tc-voucher-qr-box">
                    <div class="tc-voucher-qr-img">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(58)->margin(0)->generate($verifyUrl) !!}
                    </div>
                    <div class="tc-voucher-qr-info">
                        <strong>Official QR Audit</strong>
                        <div>Scan with smartphone camera to verify this receipt in the Master Treasury Registry.</div>
                        <div style="font-family: monospace; font-size: 0.58rem; color: #94A3B8; margin-top: 1px;">Trx: {{ $payment->transaction_reference ?? 'TXN99650106' }}</div>
                    </div>
                </div>

                <!-- Center: Official Circular Treasury Stamp (Contained within Row) -->
                <div class="tc-treasury-stamp">
                    <div class="tc-stamp-inst">TWIN CAMPUS UNIV.</div>
                    <div class="tc-stamp-status">PAID &bull; VERIFIED</div>
                    <div class="tc-stamp-date">{{ $paidDate->format('d-M-Y') }}</div>
                    <div class="tc-stamp-dept">TREASURY HQ</div>
                </div>

                <!-- Right: Authorised Official Signature -->
                <div class="tc-voucher-sign-box">
                    <img src="{{ $sigDataUri }}" alt="Authorised Signature" class="tc-voucher-sign-img">
                    <div class="tc-voucher-sign-line"></div>
                    <p class="tc-voucher-sign-title">Authorised Officer</p>
                    <p class="tc-voucher-sign-sub">Comptroller & Central Treasury</p>
                </div>
            </div>

            <!-- 7. Micro Disclaimer -->
            <div class="tc-voucher-disclaimer">
                This is a computer-generated institutional money voucher issued by Twin Campus University Central Treasury. It is electronically registered and legally valid without physical seals if authenticated via the QR code or official portal. Retain this slip for exam hall admittance, semester clearance, and degree conferment.
            </div>
        </div>
    </div>
</div>
@endsection
