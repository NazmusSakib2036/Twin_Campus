@extends('layouts.app')

@section('title', 'Central Treasury, Student Dues & Daily Payments - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;" x-data="{
    activeTab: '{{ request()->query('tab', ($dueFilter !== 'all' ? 'dues' : 'daily')) }}',
    collectModal: false,
    collectTarget: { invoiceId: null, studentName: '', invoiceNumber: '', dueAmount: 0 },
    openCollect(invoiceId, studentName, invoiceNumber, dueAmount) {
        this.collectTarget = { invoiceId, studentName, invoiceNumber, dueAmount };
        this.collectModal = true;
    }
}">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Institutional Treasury</span>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">Daily Payments &amp; Student Dues</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                University Treasury, Student Dues &amp; Daily Payment Ledger
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Monitor daily tuition inflows, track exact outstanding student dues across campus, collect counter payments, and issue official receipts.
            </p>
        </div>

        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <a href="{{ route('admin.users.index', ['type' => 'student']) }}" class="tc-btn tc-btn-outline tc-btn-sm">
                <i data-lucide="users" style="width: 15px; height: 15px;"></i> Student Directory
            </a>
        </div>
    </div>

    <!-- Executive Financial KPIs -->
    <div class="tc-grid tc-grid-4">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                <i data-lucide="calendar-check" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Today's Daily Payments</div>
                <div class="tc-stat-value" style="color: var(--accent-success);">৳{{ number_format($todayCollectionTotal, 2) }}</div>
                <div class="tc-stat-sub">{{ $todayCollectionCount }} payment(s) on {{ now()->format('M d, Y') }}</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="banknote" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Total Treasury Collected</div>
                <div class="tc-stat-value">৳{{ number_format($totalCollectedAll, 2) }}</div>
                <div class="tc-stat-sub">Gross Billed: ৳{{ number_format($totalBilledAll) }}</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: {{ $totalDueAll > 0 ? 'rgba(239, 68, 68, 0.12)' : 'rgba(16, 185, 129, 0.12)' }}; color: {{ $totalDueAll > 0 ? 'var(--accent-danger)' : 'var(--accent-success)' }};">
                <i data-lucide="alert-circle" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Total Student Due</div>
                <div class="tc-stat-value" style="color: {{ $totalDueAll > 0 ? 'var(--accent-danger)' : 'var(--accent-success)' }};">
                    ৳{{ number_format($totalDueAll, 2) }}
                </div>
                <div class="tc-stat-sub">{{ $studentsWithDueCount }} student(s) with unpaid balance</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: #F59E0B;">
                <i data-lucide="award" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Scholarships &amp; Waivers</div>
                <div class="tc-stat-value">৳{{ number_format($totalWaiversAll, 2) }}</div>
                <div class="tc-stat-sub">Approved merit tuition deductions</div>
            </div>
        </div>
    </div>

    <!-- Analytics Strip: 7-Day Daily Trend + Channel Breakdown -->
    <div style="display: grid; grid-template-columns: 1.6fr 1fr; gap: 1.5rem;" @media(max-width:1024px){grid-template-columns:1fr;}>
        <div class="tc-card">
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="bar-chart-3" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    Last 7 Days Daily Payment Collection Trend
                </h2>
                <span class="tc-badge tc-badge-success">Live Treasury</span>
            </div>
            <div class="tc-card-body">
                <div style="height: 210px; position: relative;">
                    <canvas id="dailyTreasuryChart"></canvas>
                </div>
            </div>
        </div>

        <div class="tc-card">
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="credit-card" style="width: 18px; height: 18px; color: var(--accent-success);"></i>
                    Collection by Payment Channel
                </h2>
            </div>
            <div class="tc-card-body" style="display: flex; flex-direction: column; gap: 0.7rem;">
                @foreach(['bkash' => 'bKash Mobile', 'nagad' => 'Nagad Mobile', 'bank' => 'Bank Deposit / Wire', 'card' => 'Debit / Credit Card', 'cash' => 'Accounts Cash Counter'] as $mKey => $mLabel)
                    @php
                        $row = $methodBreakdown->get($mKey);
                        $amt = $row ? (float) $row->total_amount : 0;
                        $cnt = $row ? (int) $row->tx_count : 0;
                    @endphp
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.55rem 0.75rem; border-radius: 8px; background: var(--bg-card-hover); border: 1px solid var(--border-subtle);">
                        <div>
                            <div style="font-weight: 700; font-size: 0.85rem;">{{ $mLabel }}</div>
                            <div style="font-size: 0.72rem; color: var(--text-muted);">{{ $cnt }} transaction(s)</div>
                        </div>
                        <div style="font-family: monospace; font-weight: 800; color: var(--primary);">
                            ৳{{ number_format($amt, 2) }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Filter & Search Controls + View Tabs -->
    <div class="tc-card" style="padding: 1.25rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem; padding-bottom: 0.85rem; border-bottom: 1px solid var(--border-subtle);">
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <button type="button" @click="activeTab = 'daily'" :class="activeTab === 'daily' ? 'tc-btn tc-btn-primary tc-btn-sm' : 'tc-btn tc-btn-outline tc-btn-sm'">
                    <i data-lucide="calendar" style="width: 14px; height: 14px;"></i>
                    Daily Payments ({{ $dailyCollectionCount }})
                </button>
                <button type="button" @click="activeTab = 'dues'" :class="activeTab === 'dues' ? 'tc-btn tc-btn-primary tc-btn-sm' : 'tc-btn tc-btn-outline tc-btn-sm'">
                    <i data-lucide="wallet" style="width: 14px; height: 14px;"></i>
                    Student Dues &amp; Balances ({{ $studentDues->count() }})
                </button>
                <button type="button" @click="activeTab = 'invoices'" :class="activeTab === 'invoices' ? 'tc-btn tc-btn-primary tc-btn-sm' : 'tc-btn tc-btn-outline tc-btn-sm'">
                    <i data-lucide="file-text" style="width: 14px; height: 14px;"></i>
                    All Invoices ({{ $allInvoices->count() }})
                </button>
            </div>

            <div style="font-size: 0.8rem; color: var(--text-muted); font-weight: 600;">
                @if($selectedDate === 'all')
                    Showing: <strong style="color: var(--primary);">All Dates</strong>
                @else
                    Date Filter: <strong style="color: var(--primary);">{{ \Carbon\Carbon::parse($selectedDate)->format('M d, Y') }}</strong>
                    &bull; Filtered Total: <strong style="color: var(--accent-success);">৳{{ number_format($dailyCollectionTotal, 2) }}</strong>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route('finance.index') }}" style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
            <input type="hidden" name="tab" x-model="activeTab">
            <div style="display: flex; align-items: center; gap: 0.4rem;">
                <label style="font-size: 0.78rem; font-weight: 700; color: var(--text-muted);">Date:</label>
                <input type="date" name="date" value="{{ $selectedDate === 'all' ? '' : $selectedDate }}" class="tc-input" style="height: 36px; width: auto; font-size: 0.82rem;">
                <a href="{{ route('finance.index', ['date' => 'all', 'method' => $methodFilter, 'due_filter' => $dueFilter, 'search' => $search]) }}" class="tc-btn {{ $selectedDate === 'all' ? 'tc-btn-primary' : 'tc-btn-outline' }} tc-btn-sm" style="height: 36px;">
                    All Dates
                </a>
            </div>

            <select name="method" class="tc-select" style="height: 36px; width: auto; font-size: 0.82rem;">
                <option value="all" {{ $methodFilter === 'all' ? 'selected' : '' }}>All Channels</option>
                <option value="bkash" {{ $methodFilter === 'bkash' ? 'selected' : '' }}>bKash</option>
                <option value="nagad" {{ $methodFilter === 'nagad' ? 'selected' : '' }}>Nagad</option>
                <option value="bank" {{ $methodFilter === 'bank' ? 'selected' : '' }}>Bank Wire</option>
                <option value="card" {{ $methodFilter === 'card' ? 'selected' : '' }}>Card</option>
                <option value="cash" {{ $methodFilter === 'cash' ? 'selected' : '' }}>Cash Counter</option>
            </select>

            <select name="due_filter" class="tc-select" style="height: 36px; width: auto; font-size: 0.82rem;">
                <option value="all" {{ $dueFilter === 'all' ? 'selected' : '' }}>All Students (Dues)</option>
                <option value="has_due" {{ $dueFilter === 'has_due' ? 'selected' : '' }}>Has Due Balance</option>
                <option value="cleared" {{ $dueFilter === 'cleared' ? 'selected' : '' }}>Fully Paid / Cleared</option>
                <option value="no_invoice" {{ $dueFilter === 'no_invoice' ? 'selected' : '' }}>No Invoice Yet</option>
            </select>

            <input type="text" name="search" value="{{ $search }}" placeholder="Search student, ID, receipt #..." class="tc-input" style="height: 36px; flex: 1; min-width: 210px; font-size: 0.82rem;">

            <button type="submit" class="tc-btn tc-btn-primary tc-btn-sm" style="height: 36px;">
                <i data-lucide="filter" style="width: 14px; height: 14px;"></i> Apply
            </button>
        </form>
    </div>

    <!-- TAB 1: DAILY PAYMENTS LEDGER -->
    <div x-show="activeTab === 'daily'" class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="receipt" style="width: 18px; height: 18px; color: var(--accent-success);"></i>
                Daily Payment Collection Log ({{ $selectedDate === 'all' ? 'All History' : \Carbon\Carbon::parse($selectedDate)->format('F d, Y') }})
            </h2>
            <span class="tc-badge tc-badge-success">Collected: ৳{{ number_format($dailyCollectionTotal, 2) }}</span>
        </div>
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Receipt #</th>
                            <th>Date &amp; Time</th>
                            <th>Student &amp; Official ID</th>
                            <th>Channel / Trx Ref</th>
                            <th>Invoice</th>
                            <th>Amount Paid</th>
                            <th>Verified By</th>
                            <th style="text-align: right;">Official Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dailyPayments as $pmt)
                            <tr>
                                <td style="font-family: monospace; font-weight: 800; color: var(--primary);">
                                    {{ $pmt->receipt_number }}
                                </td>
                                <td style="font-size: 0.8rem; color: var(--text-muted);">
                                    {{ \Carbon\Carbon::parse($pmt->payment_date ?? $pmt->created_at)->format('M d, Y h:i A') }}
                                </td>
                                <td>
                                    @if($pmt->student)
                                        <a href="{{ route('admin.users.show', $pmt->student) }}" style="font-weight: 700; color: var(--text-main);">
                                            {{ $pmt->student->name }}
                                        </a>
                                        <div style="font-size: 0.72rem; font-family: monospace; color: var(--text-muted);">
                                            {{ $pmt->student->official_id ?? $pmt->student->system_id }}
                                        </div>
                                    @else
                                        <span class="text-muted">Student Record</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="tc-badge tc-badge-neutral" style="text-transform: uppercase;">{{ $pmt->payment_method }}</span>
                                    <div style="font-size: 0.72rem; font-family: monospace; color: var(--text-muted); margin-top: 2px;">
                                        {{ $pmt->transaction_reference ?? 'N/A' }}
                                    </div>
                                </td>
                                <td style="font-family: monospace; font-size: 0.8rem;">
                                    @if($pmt->invoice)
                                        <a href="{{ route('finance.invoice', $pmt->invoice) }}" style="color: var(--primary); font-weight: 700;">
                                            {{ $pmt->invoice->invoice_number }}
                                        </a>
                                    @else
                                        N/A
                                    @endif
                                </td>
                                <td style="font-family: monospace; font-weight: 800; color: var(--accent-success);">
                                    ৳{{ number_format($pmt->amount, 2) }}
                                </td>
                                <td style="font-size: 0.8rem; color: var(--text-muted);">
                                    {{ $pmt->verifier?->name ?? 'Online Gateway' }}
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('finance.receipt', $pmt) }}" class="tc-btn tc-btn-outline tc-btn-sm">
                                        <i data-lucide="printer" style="width: 14px; height: 14px;"></i> Receipt
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                    No completed payments recorded for the selected date/filter.
                                    @if($selectedDate !== 'all')
                                        <a href="{{ route('finance.index', ['date' => 'all', 'tab' => 'daily']) }}" style="color: var(--primary); font-weight: 700; margin-left: 4px;">View all payment history &rarr;</a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: STUDENT DUES & CLEARANCE REGISTRY -->
    <div x-show="activeTab === 'dues'" style="display: none;" x-cloak class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="users" style="width: 18px; height: 18px; color: var(--primary);"></i>
                Student Fee Status &amp; Exact Due Balance Ledger
            </h2>
            <span class="tc-badge tc-badge-{{ $totalDueAll > 0 ? 'danger' : 'success' }}">
                Campus Total Due: ৳{{ number_format($totalDueAll, 2) }}
            </span>
        </div>
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Student &amp; Official ID</th>
                            <th>Department / Program</th>
                            <th>Payable Billed</th>
                            <th>Waiver</th>
                            <th>Total Paid</th>
                            <th>Exact Balance Due</th>
                            <th>Status</th>
                            <th style="text-align: right;">Treasury Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($studentDues as $row)
                            @php $stu = $row->student; @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('admin.users.show', $stu) }}" style="font-weight: 700; color: var(--text-main);">
                                        {{ $stu->name }}
                                    </a>
                                    <div style="font-size: 0.74rem; font-family: monospace; color: var(--primary); font-weight: 700;">
                                        {{ $stu->official_id ?? $stu->system_id }}
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 0.82rem; font-weight: 600;">{{ $stu->department?->code ?? 'GEN' }}</div>
                                    <div style="font-size: 0.72rem; color: var(--text-muted);">{{ $stu->studentProfile?->program?->code ?? 'Undergrad' }}</div>
                                </td>
                                <td style="font-family: monospace;">৳{{ number_format($row->billed, 2) }}</td>
                                <td style="font-family: monospace; color: var(--accent-success);">
                                    {{ $row->waived > 0 ? '-৳' . number_format($row->waived, 2) : '—' }}
                                </td>
                                <td style="font-family: monospace; font-weight: 700; color: var(--primary);">
                                    ৳{{ number_format($row->paid, 2) }}
                                </td>
                                <td style="font-family: monospace; font-weight: 900; font-size: 0.92rem; color: {{ $row->due > 0.01 ? 'var(--accent-danger)' : 'var(--accent-success)' }};">
                                    ৳{{ number_format($row->due, 2) }}
                                </td>
                                <td>
                                    @if($row->status === 'cleared')
                                        <span class="tc-badge tc-badge-success">Paid &amp; Cleared</span>
                                    @elseif($row->status === 'partial')
                                        <span class="tc-badge tc-badge-warning">Partial Due</span>
                                    @elseif($row->status === 'unpaid')
                                        <span class="tc-badge tc-badge-danger">Unpaid Due</span>
                                    @else
                                        <span class="tc-badge tc-badge-neutral">No Invoice</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 0.4rem; align-items: center; flex-wrap: wrap; justify-content: flex-end;">
                                        @if($row->latest_due_invoice)
                                            <button type="button"
                                                @click="openCollect({{ $row->latest_due_invoice->id }}, '{{ addslashes($stu->name) }}', '{{ $row->latest_due_invoice->invoice_number }}', {{ (float) $row->latest_due_invoice->due_amount }})"
                                                class="tc-btn tc-btn-primary tc-btn-sm">
                                                <i data-lucide="banknote" style="width: 13px; height: 13px;"></i> Collect Fee
                                            </button>
                                            <a href="{{ route('finance.invoice', $row->latest_due_invoice) }}" class="tc-btn tc-btn-outline tc-btn-sm">
                                                Invoice
                                            </a>
                                        @elseif($row->latest_invoice)
                                            <a href="{{ route('finance.invoice', $row->latest_invoice) }}" class="tc-btn tc-btn-outline tc-btn-sm">
                                                View Invoice
                                            </a>
                                        @else
                                            <form action="{{ route('finance.generate-invoice', $stu) }}" method="POST" style="display: inline;">
                                                @csrf
                                                <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm">
                                                    + Generate Invoice
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('admin.users.show', $stu) }}" class="tc-btn tc-btn-outline tc-btn-sm">360°</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                    No student records match the current filter criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: ALL INVOICES -->
    <div x-show="activeTab === 'invoices'" style="display: none;" x-cloak class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="file-text" style="width: 18px; height: 18px; color: var(--primary);"></i>
                Institutional Semester Fee Invoices
            </h2>
        </div>
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Student</th>
                            <th>Semester</th>
                            <th>Payable</th>
                            <th>Paid</th>
                            <th>Due Balance</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allInvoices as $inv)
                            <tr>
                                <td style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $inv->invoice_number }}</td>
                                <td>
                                    <div style="font-weight: 700;">{{ $inv->student?->name ?? 'N/A' }}</div>
                                    <div style="font-size: 0.72rem; font-family: monospace; color: var(--text-muted);">{{ $inv->student?->official_id ?? $inv->student?->system_id }}</div>
                                </td>
                                <td>{{ $inv->semester?->name ?? 'Current' }}</td>
                                <td style="font-family: monospace;">৳{{ number_format($inv->payable_amount, 2) }}</td>
                                <td style="font-family: monospace; color: var(--accent-success); font-weight: 700;">৳{{ number_format($inv->paid_amount, 2) }}</td>
                                <td style="font-family: monospace; font-weight: 800; color: {{ $inv->due_amount > 0 ? 'var(--accent-danger)' : 'var(--accent-success)' }};">
                                    ৳{{ number_format($inv->due_amount, 2) }}
                                </td>
                                <td>
                                    <span class="tc-badge tc-badge-{{ $inv->status === 'paid' ? 'success' : ($inv->status === 'partially_paid' ? 'warning' : 'danger') }}">
                                        {{ ucfirst(str_replace('_', ' ', $inv->status)) }}
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('finance.invoice', $inv) }}" class="tc-btn tc-btn-outline tc-btn-sm">
                                        {{ $inv->due_amount > 0 ? 'Collect / Inspect' : 'Details' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" style="text-align: center; padding: 2rem; color: var(--text-muted);">No semester invoices recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Collect Fee Modal -->
    <div x-show="collectModal" class="tc-modal-backdrop" style="display: none;" x-cloak>
        <div class="tc-modal" @click.outside="collectModal = false" style="max-width: 480px;">
            <div class="tc-modal-header">
                <h3 style="font-weight: 800; font-size: 1.05rem;">Record Tuition Fee Payment</h3>
                <button type="button" @click="collectModal = false" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                    <i data-lucide="x" style="width: 18px; height: 18px;"></i>
                </button>
            </div>
            <form :action="'{{ url('/finance/invoice') }}/' + collectTarget.invoiceId + '/pay'" method="POST">
                @csrf
                <div class="tc-modal-body" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem;">
                    <div style="padding: 0.85rem; border-radius: 10px; background: var(--bg-card-hover); border: 1px solid var(--border-subtle); font-size: 0.85rem;">
                        <div><strong>Student:</strong> <span x-text="collectTarget.studentName"></span></div>
                        <div><strong>Invoice #:</strong> <span style="font-family: monospace; color: var(--primary);" x-text="collectTarget.invoiceNumber"></span></div>
                        <div><strong>Remaining Due:</strong> <span style="font-family: monospace; font-weight: 800; color: var(--accent-danger);">৳<span x-text="Number(collectTarget.dueAmount).toLocaleString(undefined, {minimumFractionDigits: 2})"></span></span></div>
                    </div>

                    <div class="tc-form-group" style="margin-bottom: 0;">
                        <label class="tc-label">Collection Amount (BDT) <span class="required">*</span></label>
                        <input type="number" name="amount" step="0.01" min="1" :max="collectTarget.dueAmount" :value="collectTarget.dueAmount" required class="tc-input" style="font-family: monospace; font-weight: 700;">
                    </div>

                    <div class="tc-form-group" style="margin-bottom: 0;">
                        <label class="tc-label">Payment Channel <span class="required">*</span></label>
                        <select name="payment_method" class="tc-select" required>
                            <option value="cash">Accounts Cash Counter</option>
                            <option value="bank">Bank Deposit / Wire</option>
                            <option value="bkash">bKash Payment</option>
                            <option value="nagad">Nagad Payment</option>
                            <option value="card">Debit / Credit Card</option>
                        </select>
                    </div>

                    <div class="tc-form-group" style="margin-bottom: 0;">
                        <label class="tc-label">Slip / Transaction Reference</label>
                        <input type="text" name="transaction_reference" class="tc-input" placeholder="e.g. COUNTER-RCP-101 or bKash TrxID">
                    </div>
                </div>
                <div class="tc-modal-footer">
                    <button type="button" @click="collectModal = false" class="tc-btn tc-btn-outline">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-primary">Confirm Payment &amp; Issue Receipt</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('dailyTreasuryChart');
    if (canvas && window.Chart) {
        const trend = @json($dailyTrend);
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: trend.map(t => t.label),
                datasets: [{
                    label: 'Daily Collections (BDT)',
                    data: trend.map(t => t.amount),
                    backgroundColor: 'rgba(37, 99, 235, 0.78)',
                    borderColor: '#2563EB',
                    borderWidth: 1,
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }
});
</script>
@endpush
@endsection
