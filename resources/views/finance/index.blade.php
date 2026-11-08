@extends('layouts.app')

@section('title', 'Student Accounts & Finance - Twin Campus')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Accounts & Finance</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Student Tuition & Financial Account
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Manage semester tuition invoices, fee structures, scholarship waivers, and electronic payments.
            </p>
        </div>
    </div>

    <!-- Financial Ledger KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(37, 99, 235, 0.1); color: var(--brand-primary);">
                <i data-lucide="file-text" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="stat-label">Total Semester Invoices</p>
                <h3 class="stat-value font-mono">BDT {{ number_format($totalPayable, 2) }}</h3>
                <span class="text-xs text-muted">Accumulated fee assessment</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1); color: #10B981;">
                <i data-lucide="check-circle" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="stat-label">Total Amount Paid</p>
                <h3 class="stat-value font-mono text-emerald-500">BDT {{ number_format($totalPaid, 2) }}</h3>
                <span class="text-xs text-emerald-600 font-semibold">Cleared via electronic gateway</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: {{ $totalDue > 0 ? 'rgba(239, 68, 68, 0.1)' : 'rgba(16, 185, 129, 0.1)' }}; color: {{ $totalDue > 0 ? '#EF4444' : '#10B981' }};">
                <i data-lucide="alert-circle" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="stat-label">Outstanding Balance Due</p>
                <h3 class="stat-value font-mono {{ $totalDue > 0 ? 'text-rose-500' : 'text-emerald-500' }}">
                    BDT {{ number_format($totalDue, 2) }}
                </h3>
                <span class="text-xs font-semibold {{ $totalDue > 0 ? 'text-rose-500' : 'text-muted' }}">
                    {{ $totalDue > 0 ? 'Payment required prior to midterm' : 'All accounts settled' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Semester Invoices Table -->
    <div class="tc-card p-6">
        <h2 class="text-lg font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
            <i data-lucide="receipt" class="w-5 h-5 text-blue-500"></i>
            <span>Semester Invoices</span>
        </h2>

        @if($invoices->isEmpty())
            <div class="text-center py-8" style="color: var(--text-muted);">
                <i data-lucide="folder-x" class="w-10 h-10 mx-auto mb-2 opacity-40"></i>
                <p>No fee invoices have been generated for your account.</p>
            </div>
        @else
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Semester</th>
                            <th>Total Assessment</th>
                            <th>Waiver / Scholarship</th>
                            <th>Paid Amount</th>
                            <th>Balance Due</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoices as $inv)
                            <tr>
                                <td class="font-mono font-bold" style="color: var(--brand-primary);">
                                    {{ $inv->invoice_number }}
                                </td>
                                <td>{{ $inv->semester?->name ?? 'Current Semester' }}</td>
                                <td class="font-mono font-medium">BDT {{ number_format($inv->total_amount, 2) }}</td>
                                <td class="font-mono text-emerald-500">-BDT {{ number_format($inv->waiver_amount, 2) }}</td>
                                <td class="font-mono text-blue-500">BDT {{ number_format($inv->paid_amount, 2) }}</td>
                                <td class="font-mono font-bold {{ $inv->due_amount > 0 ? 'text-rose-500' : 'text-emerald-500' }}">
                                    BDT {{ number_format($inv->due_amount, 2) }}
                                </td>
                                <td>
                                    <span class="badge {{ $inv->status === 'paid' ? 'badge-success' : ($inv->status === 'partial' ? 'badge-warning' : 'badge-danger') }}">
                                        {{ ucfirst($inv->status) }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('finance.invoice', $inv) }}" class="btn btn-secondary text-xs py-1 px-3">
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

    <!-- Electronic Payment Transaction History -->
    <div class="tc-card p-6">
        <h2 class="text-lg font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
            <i data-lucide="credit-card" class="w-5 h-5 text-emerald-500"></i>
            <span>Payment Receipts & Electronic Logs</span>
        </h2>

        @if($payments->isEmpty())
            <div class="text-center py-8" style="color: var(--text-muted);">
                <i data-lucide="history" class="w-10 h-10 mx-auto mb-2 opacity-40"></i>
                <p>No completed payments recorded yet.</p>
            </div>
        @else
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Receipt #</th>
                            <th>Date & Time</th>
                            <th>Method</th>
                            <th>Transaction Ref</th>
                            <th>Amount Paid</th>
                            <th>Status</th>
                            <th class="text-right">Official Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $pmt)
                            <tr>
                                <td class="font-mono font-bold">{{ $pmt->receipt_number }}</td>
                                <td>{{ \Carbon\Carbon::parse($pmt->paid_at ?? $pmt->created_at)->format('M d, Y h:i A') }}</td>
                                <td>
                                    <span class="badge badge-secondary uppercase tracking-wider font-semibold">
                                        {{ $pmt->payment_method }}
                                    </span>
                                </td>
                                <td class="font-mono text-xs">{{ $pmt->transaction_reference ?? 'N/A' }}</td>
                                <td class="font-mono font-bold text-emerald-500">BDT {{ number_format($pmt->amount, 2) }}</td>
                                <td><span class="badge badge-success">Completed</span></td>
                                <td class="text-right">
                                    <a href="{{ route('finance.receipt', $pmt) }}" class="btn btn-secondary text-xs py-1 px-3 flex items-center gap-1 inline-flex">
                                        <i data-lucide="receipt" class="w-3.5 h-3.5"></i> Receipt
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $payments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

