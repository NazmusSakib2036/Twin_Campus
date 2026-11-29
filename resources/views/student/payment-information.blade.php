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
        <a href="{{ route('finance.index') }}" class="tc-btn tc-btn-primary" style="text-decoration: none;">
            <i data-lucide="banknote" style="width: 16px; height: 16px;"></i>
            <span>Full Billing Workspace</span>
        </a>
    </div>

    @include('student._student_selector')

    @if($errors->any())
        <div class="tc-alert tc-alert-danger">
            <div>
                <strong>Unable to process payment:</strong>
                <ul style="margin: 0.35rem 0 0 1.2rem;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="tc-grid tc-grid-3">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: var(--accent-success-bg); color: var(--accent-success);">
                <i data-lucide="check-circle-2" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="tc-stat-info">
                <div class="tc-stat-label">Total Verified Payments</div>
                <div class="tc-stat-value">BDT {{ number_format($totalPaid, 2) }}</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: var(--accent-danger-bg); color: var(--accent-danger);">
                <i data-lucide="alert-circle" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="tc-stat-info">
                <div class="tc-stat-label">Outstanding Payable Dues</div>
                <div class="tc-stat-value">BDT {{ number_format($totalDue, 2) }}</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: var(--primary-light); color: var(--primary);">
                <i data-lucide="receipt" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="tc-stat-info">
                <div class="tc-stat-label">Money Receipts Issued</div>
                <div class="tc-stat-value">{{ $payments->count() }} Receipt(s)</div>
            </div>
        </div>
    </div>

    @if($openInvoices->isNotEmpty())
    <div class="tc-card" style="padding: 1.35rem; border-left: 4px solid var(--accent-warning);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem;">
            <div>
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--text-main); margin: 0;">
                    Pending Dues &mdash; Make Online Payment
                </h3>
                <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.2rem;">
                    Direct online tuition &amp; fee payment. Enter your payment method, mobile/account number, and optional payer details for an instant Money Receipt.
                </p>
            </div>
            <span class="tc-badge tc-badge-success">Instant Ledger Settlement</span>
        </div>

        <div style="display: flex; flex-direction: column; gap: 1rem;">
            @foreach($openInvoices as $inv)
                <form method="POST" action="{{ route('finance.pay', $inv) }}"
                      style="padding: 1.15rem; background: var(--bg-card-hover); border-radius: 10px; border: 1px solid var(--border-subtle);">
                    @csrf
                    <input type="hidden" name="require_account_info" value="1">

                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; padding-bottom: 0.85rem; margin-bottom: 0.9rem; border-bottom: 1px solid var(--border-subtle);">
                        <div>
                            <div style="font-weight: 800; color: var(--text-main); font-size: 0.98rem;">
                                {{ $inv->semester?->name }} &bull; {{ $inv->invoice_number }}
                            </div>
                            <div style="font-size: 0.82rem; color: var(--text-muted); margin-top: 0.15rem;">
                                Net Payable: <strong>BDT {{ number_format((float) $inv->payable_amount, 2) }}</strong> &bull;
                                Remaining Due: <strong style="color: var(--accent-danger);">BDT {{ number_format((float) $inv->due_amount, 2) }}</strong>
                            </div>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(195px, 1fr)); gap: 0.85rem;">
                        <div>
                            <label class="tc-label">Payment Amount (BDT) <span class="required">*</span></label>
                            <input type="number" step="0.01" min="1" max="{{ $inv->due_amount }}" name="amount" value="{{ old('amount', $inv->due_amount) }}" class="tc-input" required>
                        </div>

                        <div>
                            <label class="tc-label">Payment Method <span class="required">*</span></label>
                            <select name="payment_method"
                                    class="tc-select tc-pay-method-select"
                                    data-target-label="payerLabel{{ $inv->id }}"
                                    data-target-input="payerInput{{ $inv->id }}"
                                    required>
                                <option value="bkash">bKash</option>
                                <option value="nagad">Nagad</option>
                                <option value="rocket">Rocket</option>
                                <option value="upay">Upay</option>
                                <option value="card">Visa / MasterCard</option>
                                <option value="bank">Bank Transfer</option>
                            </select>
                        </div>

                        <div>
                            <label id="payerLabel{{ $inv->id }}" class="tc-label">bKash Mobile Number <span class="required">*</span></label>
                            <input id="payerInput{{ $inv->id }}" type="text" name="payer_number" value="{{ old('payer_number') }}" placeholder="017XXXXXXXX" class="tc-input" required>
                        </div>

                        <div>
                            <label class="tc-label">Transaction ID / Ref (Optional)</label>
                            <input type="text" name="transaction_reference" value="{{ old('transaction_reference') }}" placeholder="Auto-generated if blank" class="tc-input">
                        </div>

                        <div>
                            <label class="tc-label">Payer Info / Note (Optional)</label>
                            <input type="text" name="payment_note" value="{{ old('payment_note') }}" placeholder="Account holder name / remarks" class="tc-input">
                        </div>

                        <div style="display: flex; align-items: flex-end;">
                            <button type="submit" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center;">
                                <i data-lucide="shield-check" style="width: 16px; height: 16px;"></i>
                                <span>Pay Now</span>
                            </button>
                        </div>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
    @endif

    <div class="tc-card" style="padding: 0; overflow: hidden;">
        <div style="background: var(--primary-light); color: var(--primary); padding: 0.95rem 1.25rem; font-weight: 800; border-bottom: 1px solid var(--border-subtle);">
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
                        <th>Gateway / Account</th>
                        <th>Transaction Reference</th>
                        <th>Paid Amount (BDT)</th>
                        <th>Status</th>
                        <th style="text-align: right;">Receipt &amp; Verify</th>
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
                            <td>
                                <span class="tc-badge tc-badge-info">{{ strtoupper($pay->payment_method) }}</span>
                                @if(!empty($pay->gateway_response['payer_number']))
                                    <div style="font-size: 0.74rem; color: var(--text-muted); font-family: monospace; margin-top: 0.25rem;">
                                        {{ $pay->gateway_response['payer_number'] }}
                                    </div>
                                @endif
                            </td>
                            <td style="font-family: monospace; font-size: 0.82rem;">{{ $pay->transaction_reference }}</td>
                            <td style="font-weight: 700; color: var(--accent-success);">{{ number_format((float) $pay->amount, 2) }}</td>
                            <td><span class="tc-badge tc-badge-success">{{ ucfirst($pay->status) }}</span></td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 0.4rem;">
                                    <a href="{{ route('finance.receipt', $pay) }}" class="tc-btn tc-btn-outline tc-btn-sm" style="text-decoration: none;">
                                        Print Receipt
                                    </a>
                                    <a href="{{ route('finance.verify-public', $pay->receipt_number) }}" target="_blank" class="tc-btn tc-btn-primary tc-btn-sm" style="text-decoration: none;">
                                        Verify
                                    </a>
                                </div>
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const labelMap = {
        bkash: ['bKash Mobile Number', '017XXXXXXXX'],
        nagad: ['Nagad Mobile Number', '018XXXXXXXX'],
        rocket: ['Rocket Account Number', '017XXXXXXXX9'],
        upay: ['Upay Mobile Number', '019XXXXXXXX'],
        card: ['Card Reference / Last 4 Digits', 'e.g. 4242-XXXX'],
        bank: ['Bank Account / Routing No.', 'e.g. AC-10928374']
    };
    document.querySelectorAll('.tc-pay-method-select').forEach(sel => {
        const updateField = () => {
            const meta = labelMap[sel.value] || ['Account / Mobile Number', 'Enter number'];
            const lbl = document.getElementById(sel.getAttribute('data-target-label'));
            const inp = document.getElementById(sel.getAttribute('data-target-input'));
            if (lbl) lbl.innerHTML = meta[0] + ' <span class="required">*</span>';
            if (inp) inp.placeholder = meta[1];
        };
        sel.addEventListener('change', updateField);
        updateField();
    });
});
</script>
@endsection
