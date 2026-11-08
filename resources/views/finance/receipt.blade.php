@extends('layouts.app')

@section('title', 'Official Payment Receipt - ' . $payment->receipt_number)

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;" class="no-print">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">
                <a href="{{ route('finance.index') }}" style="color: var(--text-muted); text-decoration: none;">Finance Ledger</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Receipt {{ $payment->receipt_number }}</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; margin-top: 0.25rem;">
                Official Fee Payment Receipt
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Receipt generated and registered in the University Central Treasury.
            </p>
        </div>
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <button onclick="window.print()" class="tc-btn tc-btn-primary">
                <i data-lucide="printer" style="width: 18px; height: 18px;"></i>
                <span>Print Official Receipt</span>
            </button>
            <a href="{{ route('finance.index') }}" class="tc-btn tc-btn-secondary">
                <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
                <span>Return to Ledger</span>
            </a>
        </div>
    </div>

    <!-- Printable Official Receipt Card -->
    <div class="tc-card" style="padding: 2.5rem; max-width: 680px; margin: 0 auto; width: 100%; border: 1px solid var(--border-subtle); background: var(--bg-card);">
        <!-- University Header -->
        <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 1.5rem; border-bottom: 2px solid var(--border-subtle);">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: var(--primary); color: #fff;">
                    <i data-lucide="graduation-cap" style="width: 28px; height: 28px;"></i>
                </div>
                <div>
                    <h2 style="font-size: 1.15rem; font-weight: 900; text-transform: uppercase; letter-spacing: 0.05em; color: var(--primary);">
                        TWIN CAMPUS UNIVERSITY
                    </h2>
                    <p style="font-size: 0.7rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted);">
                        Central Treasury & Accounts Department
                    </p>
                </div>
            </div>
            <div>
                <span class="tc-badge tc-badge-success" style="font-size: 0.8rem; font-weight: 700; padding: 0.35rem 0.75rem;">
                    PAID / RECEIVED
                </span>
            </div>
        </div>

        <!-- Receipt Details Grid -->
        <div class="tc-grid tc-grid-2" style="margin: 1.5rem 0; padding: 1.25rem; border-radius: 10px; background: var(--bg-hover); border: 1px solid var(--border-subtle); font-size: 0.8rem;">
            <div>
                <span style="color: var(--text-muted); display: block;">Receipt Number:</span>
                <strong style="font-size: 0.95rem; color: var(--primary); font-family: monospace; display: block; margin-top: 0.2rem;">{{ $payment->receipt_number }}</strong>
            </div>
            <div>
                <span style="color: var(--text-muted); display: block;">Payment Timestamp:</span>
                <strong style="color: var(--text-main); display: block; margin-top: 0.2rem;">{{ \Carbon\Carbon::parse($payment->paid_at ?? $payment->created_at)->format('M d, Y h:i A') }}</strong>
            </div>
            <div>
                <span style="color: var(--text-muted); display: block;">Student / Payer:</span>
                <strong style="color: var(--text-main); display: block; margin-top: 0.2rem;">{{ $payment->invoice?->student?->name }}</strong>
            </div>
            <div>
                <span style="color: var(--text-muted); display: block;">Student Official ID:</span>
                <strong style="color: var(--text-main); font-family: monospace; display: block; margin-top: 0.2rem;">{{ $payment->invoice?->student?->official_id ?? $payment->invoice?->student?->system_id }}</strong>
            </div>
            <div>
                <span style="color: var(--text-muted); display: block;">Associated Invoice:</span>
                <strong style="color: var(--text-main); font-family: monospace; display: block; margin-top: 0.2rem;">{{ $payment->invoice?->invoice_number }}</strong>
            </div>
            <div>
                <span style="color: var(--text-muted); display: block;">Payment Channel:</span>
                <strong style="color: var(--text-main); text-transform: uppercase; display: block; margin-top: 0.2rem;">{{ $payment->payment_method }} (Online)</strong>
            </div>
        </div>

        <!-- Transaction Table -->
        <div style="margin-bottom: 1.5rem;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th>Reference / Slip</th>
                            <th style="text-align: right;">Amount Paid</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div style="font-weight: 600; color: var(--text-main);">Tuition & Institutional Fee Clearance</div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $payment->invoice?->semester?->name ?? 'Current Academic Semester' }}</div>
                            </td>
                            <td style="font-family: monospace; font-size: 0.8rem; color: var(--text-muted);">{{ $payment->transaction_reference ?? 'N/A' }}</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 800; font-size: 1rem; color: var(--accent-success);">
                                BDT {{ number_format($payment->amount, 2) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Amount in Words -->
        <div style="padding: 1rem; border-radius: 8px; background: var(--bg-hover); border: 1px solid var(--border-subtle); margin-bottom: 2rem; font-size: 0.8rem;">
            <span style="color: var(--text-muted);">Amount in Words:</span>
            <span style="font-weight: 700; color: var(--text-main); margin-left: 0.25rem;">
                Bangladeshi Taka {{ number_format($payment->amount, 2) }} Only
            </span>
        </div>

        <!-- Treasury Footer Signature -->
        <div style="display: flex; justify-content: space-between; align-items: flex-end; padding-top: 1.5rem; border-top: 2px solid var(--border-subtle);">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.75rem; font-family: monospace; color: var(--accent-success); margin-bottom: 0.25rem;">
                    <i data-lucide="shield-check" style="width: 16px; height: 16px;"></i>
                    <span>DIGITALLY VERIFIED TREASURY RECEIPT</span>
                </div>
                <p style="font-size: 0.7rem; color: var(--text-muted);">
                    Generated by Twin Campus Automated Central Finance Engine
                </p>
            </div>

            <div style="text-align: center;">
                <div style="width: 140px; border-bottom: 1px solid var(--text-muted); margin-bottom: 0.25rem;"></div>
                <p style="font-size: 0.75rem; font-weight: 700; color: var(--text-main);">Treasurer / Accounts Officer</p>
                <p style="font-size: 0.7rem; color: var(--text-muted);">Twin Campus Central Accounts</p>
            </div>
        </div>
    </div>
</div>
@endsection
