@extends('layouts.app')

@section('title', 'Student Accounts & Finance - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Accounts & Finance</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; margin-top: 0.25rem;">
                Student Tuition & Financial Account
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Manage semester tuition invoices, fee structures, scholarship waivers, and electronic payments.
            </p>
        </div>
    </div>

    <!-- Financial Ledger KPI Cards -->
    <div class="tc-grid tc-grid-3">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="file-text" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Total Semester Invoices</div>
                <div class="tc-stat-value" style="font-family: monospace;">BDT {{ number_format($totalPayable, 2) }}</div>
                <div class="tc-stat-sub">Accumulated fee assessment</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: var(--accent-success);">
                <i data-lucide="check-circle" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Total Amount Paid</div>
                <div class="tc-stat-value" style="font-family: monospace; color: var(--accent-success);">BDT {{ number_format($totalPaid, 2) }}</div>
                <div class="tc-stat-sub" style="color: var(--accent-success); font-weight: 600;">Cleared via electronic gateway</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: {{ $totalDue > 0 ? 'rgba(239, 68, 68, 0.12)' : 'rgba(16, 185, 129, 0.12)' }}; color: {{ $totalDue > 0 ? 'var(--accent-danger)' : 'var(--accent-success)' }};">
                <i data-lucide="{{ $totalDue > 0 ? 'alert-circle' : 'check-check' }}" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Outstanding Balance Due</div>
                <div class="tc-stat-value" style="font-family: monospace; color: {{ $totalDue > 0 ? 'var(--accent-danger)' : 'var(--accent-success)' }};">
                    BDT {{ number_format($totalDue, 2) }}
                </div>
                <div class="tc-stat-sub" style="color: {{ $totalDue > 0 ? 'var(--accent-danger)' : 'var(--text-muted)' }}; font-weight: 600;">
                    {{ $totalDue > 0 ? 'Payment required prior to midterm' : 'All accounts settled' }}
                </div>
            </div>
        </div>
    </div>

    <!-- Semester Invoices Table -->
    <div class="tc-card">
        <div class="tc-card-header">
            <div class="tc-card-title">
                <i data-lucide="receipt" style="width: 18px; height: 18px; color: var(--primary);"></i>
                <span>Semester Invoices</span>
            </div>
        </div>

        <div class="tc-card-body" style="padding: 0;">
            @if($invoices->isEmpty())
                <div style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                    <i data-lucide="folder-x" style="width: 40px; height: 40px; margin: 0 auto 0.5rem; opacity: 0.4;"></i>
                    <p style="font-size: 0.9rem;">No fee invoices have been generated for your account.</p>
                </div>
            @else
                <div class="tc-table-responsive">
                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Semester</th>
                                <th>Total Assessment</th>
                                <th>Waiver / Scholarship</th>
                                <th>Paid Amount</th>
                                <th>Balance Due</th>
                                <th>Status</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoices as $inv)
                                <tr>
                                    <td style="font-family: monospace; font-weight: 700; color: var(--primary);">
                                        {{ $inv->invoice_number }}
                                    </td>
                                    <td>{{ $inv->semester?->name ?? 'Current Semester' }}</td>
                                    <td style="font-family: monospace; font-weight: 600;">BDT {{ number_format($inv->total_amount, 2) }}</td>
                                    <td style="font-family: monospace; color: var(--accent-success);">-BDT {{ number_format($inv->waiver_amount, 2) }}</td>
                                    <td style="font-family: monospace; color: var(--primary);">BDT {{ number_format($inv->paid_amount, 2) }}</td>
                                    <td style="font-family: monospace; font-weight: 700; color: {{ $inv->due_amount > 0 ? 'var(--accent-danger)' : 'var(--accent-success)' }};">
                                        BDT {{ number_format($inv->due_amount, 2) }}
                                    </td>
                                    <td>
                                        <span class="tc-badge {{ $inv->status === 'paid' ? 'tc-badge-success' : ($inv->status === 'partial' ? 'tc-badge-warning' : 'tc-badge-danger') }}">
                                            {{ ucfirst($inv->status) }}
                                        </span>
                                    </td>
                                    <td style="text-align: right;">
                                        <a href="{{ route('finance.invoice', $inv) }}" class="tc-btn tc-btn-secondary tc-btn-sm">
                                            {{ $inv->due_amount > 0 ? 'View & Pay' : 'View Breakdown' }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Electronic Payment Transaction History -->
    <div class="tc-card">
        <div class="tc-card-header">
            <div class="tc-card-title">
                <i data-lucide="credit-card" style="width: 18px; height: 18px; color: var(--accent-success);"></i>
                <span>Payment Receipts & Electronic Logs</span>
            </div>
        </div>

        <div class="tc-card-body" style="padding: 0;">
            @if($payments->isEmpty())
                <div style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                    <i data-lucide="history" style="width: 40px; height: 40px; margin: 0 auto 0.5rem; opacity: 0.4;"></i>
                    <p style="font-size: 0.9rem;">No completed payments recorded yet.</p>
                </div>
            @else
                <div class="tc-table-responsive">
                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Receipt #</th>
                                <th>Date & Time</th>
                                <th>Method</th>
                                <th>Transaction Ref</th>
                                <th>Amount Paid</th>
                                <th>Status</th>
                                <th style="text-align: right;">Official Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payments as $pmt)
                                <tr>
                                    <td style="font-family: monospace; font-weight: 700; color: var(--text-main);">{{ $pmt->receipt_number }}</td>
                                    <td style="font-size: 0.85rem; color: var(--text-muted);">{{ \Carbon\Carbon::parse($pmt->paid_at ?? $pmt->created_at)->format('M d, Y h:i A') }}</td>
                                    <td>
                                        <span class="tc-badge tc-badge-neutral" style="text-transform: uppercase;">
                                            {{ $pmt->payment_method }}
                                        </span>
                                    </td>
                                    <td style="font-family: monospace; font-size: 0.75rem; color: var(--text-muted);">{{ $pmt->transaction_reference ?? 'N/A' }}</td>
                                    <td style="font-family: monospace; font-weight: 700; color: var(--accent-success);">BDT {{ number_format($pmt->amount, 2) }}</td>
                                    <td><span class="tc-badge tc-badge-success">Completed</span></td>
                                    <td style="text-align: right;">
                                        <a href="{{ route('finance.receipt', $pmt) }}" class="tc-btn tc-btn-secondary tc-btn-sm">
                                            <i data-lucide="receipt" style="width: 14px; height: 14px;"></i> Receipt
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($payments->hasPages())
                    <div style="padding: 1rem 1.5rem; border-top: 1px solid var(--border-subtle);">
                        {{ $payments->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection

