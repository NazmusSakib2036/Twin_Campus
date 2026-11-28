@extends('layouts.app')

@section('title', 'Payment Information - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.82rem; color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Home</a>
                <span>/</span>
                <span style="color: var(--primary); font-weight: 600;">PAYMENT INFORMATION</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">
                Payment Information &amp; Receipts
            </h1>
        </div>
        <a href="{{ route('finance.index') }}" class="tc-btn tc-btn-primary">
            <i data-lucide="banknote" style="width: 16px; height: 16px;"></i>
            <span>Full Billing Workspace</span>
        </a>
    </div>

    @include('student._student_selector')

    <div class="tc-grid tc-grid-3">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                <i data-lucide="check-circle-2" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="tc-stat-info">
                <div class="tc-stat-label">Total Verified Payments</div>
                <div class="tc-stat-value">BDT {{ number_format($totalPaid, 2) }}</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(239, 68, 68, 0.12); color: #EF4444;">
                <i data-lucide="alert-circle" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="tc-stat-info">
                <div class="tc-stat-label">Outstanding Payable Dues</div>
                <div class="tc-stat-value">BDT {{ number_format($totalDue, 2) }}</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="receipt" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="tc-stat-info">
                <div class="tc-stat-label">Money Receipts Issued</div>
                <div class="tc-stat-value">{{ $payments->count() }} Receipt(s)</div>
            </div>
        </div>
    </div>

    @if($openInvoices->isNotEmpty())
    <div class="tc-card" style="padding: 1.25rem; border-left: 4px solid #F59E0B;">
        <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: 0.75rem; color: var(--text-main);">
            Pending Dues &mdash; Make Online Payment
        </h3>
        <div style="display: flex; flex-direction: column; gap: 0.85rem;">
            @foreach($openInvoices as $inv)
                <form method="POST" action="{{ route('finance.pay', $inv) }}" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; padding: 0.85rem; background: #f8fafc; border-radius: 8px; border: 1px solid var(--border-color);">
                    @csrf
                    <div>
                        <div style="font-weight: 700;">{{ $inv->semester?->name }} &bull; {{ $inv->invoice_number }}</div>
                        <div style="font-size: 0.82rem; color: var(--text-muted);">
                            Payable: BDT {{ number_format((float) $inv->payable_amount, 2) }} |
                            Remaining Due: <strong style="color: #DC2626;">BDT {{ number_format((float) $inv->due_amount, 2) }}</strong>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <input type="number" step="0.01" min="1" max="{{ $inv->due_amount }}" name="amount" value="{{ $inv->due_amount }}" class="tc-input" style="width: 130px; padding: 0.45rem;" required>
                        <select name="payment_method" class="tc-input" style="width: 140px; padding: 0.45rem;">
                            <option value="bkash">bKash</option>
                            <option value="nagad">Nagad</option>
                            <option value="card">Visa / Mastercard</option>
                            <option value="bank">Bank Transfer</option>
                        </select>
                        <button type="submit" class="tc-btn tc-btn-primary" style="padding: 0.45rem 0.9rem;">
                            Pay Now
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
    @endif

    <div class="tc-card" style="padding: 0; overflow: hidden;">
        <div style="background: #cdecf4; color: #1f6d82; padding: 0.9rem 1.25rem; font-weight: 700;">
            Verified Payment Transaction Ledger
        </div>
        <div class="tc-table-container">
            <table class="tc-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Payment Date</th>
                        <th>Money Receipt No</th>
                        <th>Semester / Invoice</th>
                        <th>Gateway / Method</th>
                        <th>Transaction Reference</th>
                        <th>Paid Amount (BDT)</th>
                        <th>Status</th>
                        <th style="text-align: right;">Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $idx => $pay)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>{{ $pay->payment_date?->format('d/m/Y h:i A') ?? $pay->created_at?->format('d/m/Y') }}</td>
                            <td style="font-weight: 700; color: var(--primary);">{{ $pay->receipt_number }}</td>
                            <td>
                                <div>{{ $pay->invoice?->semester?->name ?? 'N/A' }}</div>
                                <div style="font-size: 0.78rem; color: var(--text-muted);">{{ $pay->invoice?->invoice_number }}</div>
                            </td>
                            <td><span class="tc-badge tc-badge-info">{{ strtoupper($pay->payment_method) }}</span></td>
                            <td style="font-family: monospace; font-size: 0.82rem;">{{ $pay->transaction_reference }}</td>
                            <td style="font-weight: 700; color: #059669;">{{ number_format((float) $pay->amount, 2) }}</td>
                            <td><span class="tc-badge tc-badge-success">{{ ucfirst($pay->status) }}</span></td>
                            <td style="text-align: right;">
                                <a href="{{ route('finance.receipt', $pay) }}" class="tc-btn" style="padding: 0.35rem 0.7rem; font-size: 0.78rem; border: 1px solid var(--border-color);">
                                    Print Receipt
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                No payment transactions recorded for this student yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
