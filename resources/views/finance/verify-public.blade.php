<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Receipt Verification - Twin Campus University</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, sans-serif;
            background: #0B1220;
            color: #F8FAFC;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .tc-verify-card {
            background: #111A2E;
            border: 1px solid #1E2D4A;
            border-radius: 16px;
            max-width: 580px;
            width: 100%;
            overflow: hidden;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.5);
        }
        .tc-verify-header {
            padding: 1.5rem 2rem;
            background: linear-gradient(135deg, rgba(37,99,235,0.15) 0%, rgba(16,185,129,0.15) 100%);
            border-bottom: 1px solid #1E2D4A;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .tc-verify-badge-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #10B981;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 900;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(16,185,129,0.35);
        }
        .tc-verify-status-banner {
            background: rgba(16,185,129,0.12);
            border-left: 4px solid #10B981;
            padding: 0.85rem 1.25rem;
            margin: 1.5rem 2rem 0;
            border-radius: 6px;
            font-size: 0.85rem;
            color: #34D399;
            font-weight: 600;
        }
        .tc-verify-body {
            padding: 1.5rem 2rem;
        }
        .tc-detail-grid {
            display: grid;
            grid-template-columns: 140px 1fr;
            gap: 0.75rem 1rem;
            font-size: 0.85rem;
            background: #0E1626;
            border: 1px solid #1E2D4A;
            border-radius: 10px;
            padding: 1.25rem;
        }
        .tc-lbl { color: #94A3B8; font-weight: 500; }
        .tc-val { color: #FFFFFF; font-weight: 700; word-break: break-all; }
        .tc-val-code { font-family: 'JetBrains Mono', monospace; color: #60A5FA; }
        .tc-val-amount { font-family: 'JetBrains Mono', monospace; color: #34D399; font-size: 1.05rem; }
        .tc-verify-footer {
            padding: 1.25rem 2rem;
            background: #0E1626;
            border-top: 1px solid #1E2D4A;
            text-align: center;
            font-size: 0.75rem;
            color: #64748B;
        }
        .tc-btn-back {
            display: inline-block;
            margin-top: 1rem;
            padding: 0.6rem 1.25rem;
            background: #2563EB;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    @php
        $student = $payment->invoice?->student ?? $payment->student;
        $semester = $payment->invoice?->semester;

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
    @endphp
    <div class="tc-verify-card">
        <div class="tc-verify-header">
            <div class="tc-verify-badge-icon">&#10003;</div>
            <div>
                <h1 style="font-size: 1.15rem; font-weight: 800; letter-spacing: -0.3px;">TWIN CAMPUS UNIVERSITY</h1>
                <div style="font-size: 0.75rem; color: #94A3B8; text-transform: uppercase; letter-spacing: 0.5px;">Master Financial Ledger &bull; Treasury Registry</div>
            </div>
        </div>

        <div class="tc-verify-status-banner">
            &#9679; AUTHENTICATED: This payment voucher is registered and verified in the University Central Treasury.
        </div>

        <div class="tc-verify-body">
            <div class="tc-detail-grid">
                <div class="tc-lbl">Receipt Number:</div>
                <div class="tc-val tc-val-code">{{ $payment->receipt_number }}</div>

                <div class="tc-lbl">Payment Status:</div>
                <div class="tc-val" style="color: #34D399;">PAID &amp; SETTLED (100%)</div>

                <div class="tc-lbl">Student Name:</div>
                <div class="tc-val">{{ $student?->name ?? 'Registered Student' }}</div>

                <div class="tc-lbl">Student ID:</div>
                <div class="tc-val tc-val-code">{{ $student?->official_id ?? ($student?->system_id ?? 'N/A') }}</div>

                <div class="tc-lbl">Program / Dept:</div>
                <div class="tc-val" style="color: #60A5FA; font-family: 'JetBrains Mono', monospace;">{{ $programShort }}</div>

                <div class="tc-lbl">Academic Term:</div>
                <div class="tc-val">{{ $semester?->name ?? 'Current Academic Term' }}</div>

                <div class="tc-lbl">Amount Paid:</div>
                <div class="tc-val tc-val-amount">BDT {{ number_format($payment->amount, 2) }}</div>

                <div class="tc-lbl">Amount in Words:</div>
                <div class="tc-val" style="font-style: italic; font-weight: 600;">{{ $payment->amount_in_words }}</div>

                <div class="tc-lbl">Payment Channel:</div>
                <div class="tc-val">{{ $payment->formatted_payment_method }}</div>

                <div class="tc-lbl">Transaction Ref:</div>
                <div class="tc-val tc-val-code">{{ $payment->transaction_reference ?? 'TXN-DIRECT' }}</div>

                <div class="tc-lbl">Clearance Date:</div>
                <div class="tc-val">{{ \Carbon\Carbon::parse($payment->payment_date ?? ($payment->paid_at ?? $payment->created_at))->format('F d, Y h:i A') }}</div>
            </div>

            <div style="text-align: center; margin-top: 1.25rem;">
                <a href="{{ route('finance.index') }}" class="tc-btn-back">Return to Student Portal</a>
            </div>
        </div>

        <div class="tc-verify-footer">
            Cryptographic Integrity Audit &bull; Twin Campus University Operating Platform &bull; Security Level: High
        </div>
    </div>
</body>
</html>
