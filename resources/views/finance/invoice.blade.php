@extends('layouts.app')

@section('title', 'Invoice Details #' . $invoice->invoice_number)

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">
                <a href="{{ route('finance.index') }}" style="color: var(--text-muted); text-decoration: none;">Finance Ledger</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Invoice {{ $invoice->invoice_number }}</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; margin-top: 0.25rem;">
                Semester Fee Invoice
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Academic Term: {{ $invoice->semester?->name ?? 'Current' }} &bull; Due Date: {{ $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('M d, Y') : 'Prior to Midterms' }}
            </p>
        </div>
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <a href="{{ route('finance.index') }}" class="tc-btn tc-btn-secondary">
                <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
                <span>Back to Ledger</span>
            </a>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
        <!-- Invoice Details & Line Items (Left 2 Columns) -->
        <div class="tc-card" style="padding: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 1.5rem; border-bottom: 1px solid var(--border-subtle);">
                <div>
                    <span style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: var(--text-muted);">Invoice Reference</span>
                    <h2 style="font-size: 1.25rem; font-weight: 800; font-family: monospace; color: var(--primary); margin-top: 0.25rem;">{{ $invoice->invoice_number }}</h2>
                    <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Generated: {{ $invoice->created_at->format('M d, Y') }}</p>
                </div>
                <div style="text-align: right;">
                    <span class="tc-badge {{ $invoice->status === 'paid' ? 'tc-badge-success' : ($invoice->status === 'partial' ? 'tc-badge-warning' : 'tc-badge-danger') }}" style="font-size: 0.8rem; padding: 0.35rem 0.75rem;">
                        {{ strtoupper($invoice->status) }}
                    </span>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.5rem;">Billed to: <strong style="color: var(--text-main);">{{ $invoice->student?->name }}</strong></p>
                    <p style="font-size: 0.75rem; font-family: monospace; color: var(--text-muted);">ID: {{ $invoice->student?->official_id ?? $invoice->student?->system_id }}</p>
                </div>
            </div>

            <!-- Line Items Table -->
            <div style="margin: 1.5rem 0;">
                <h3 style="font-size: 0.85rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-main); margin-bottom: 0.75rem;">
                    Itemized Fee Assessment
                </h3>
                <div class="tc-table-responsive">
                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Fee Head / Description</th>
                                <th style="text-align: right;">Assessment Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($invoice->items as $item)
                                <tr>
                                    <td style="font-weight: 500;">{{ $item->description }}</td>
                                    <td style="text-align: right; font-family: monospace; font-weight: 600;">BDT {{ number_format($item->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td style="font-weight: 500;">Standard Semester Tuition & Institutional Facilities</td>
                                    <td style="text-align: right; font-family: monospace; font-weight: 600;">BDT {{ number_format($invoice->total_amount, 2) }}</td>
                                </tr>
                            @endforelse

                            @if($invoice->waiver_amount > 0)
                                <tr style="background: rgba(16, 185, 129, 0.05);">
                                    <td style="color: var(--accent-success); font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
                                        <i data-lucide="award" style="width: 16px; height: 16px;"></i>
                                        Institutional Scholarship / Merit Waiver
                                    </td>
                                    <td style="text-align: right; font-family: monospace; color: var(--accent-success); font-weight: 700;">
                                        - BDT {{ number_format($invoice->waiver_amount, 2) }}
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Summary Breakdown -->
            <div style="padding: 1.25rem; border-radius: 10px; border: 1px solid var(--border-subtle); background: var(--bg-hover); display: flex; flex-direction: column; gap: 0.5rem;">
                <div style="display: flex; justify-content: space-between; font-size: 0.85rem;">
                    <span style="color: var(--text-muted);">Gross Assessment:</span>
                    <span style="font-family: monospace; font-weight: 600;">BDT {{ number_format($invoice->total_amount, 2) }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 0.85rem;">
                    <span style="color: var(--text-muted);">Merit Waiver Deductions:</span>
                    <span style="font-family: monospace; color: var(--accent-success); font-weight: 600;">- BDT {{ number_format($invoice->waiver_amount, 2) }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 0.95rem; font-weight: 700; padding-top: 0.5rem; border-top: 1px solid var(--border-subtle);">
                    <span>Net Payable Amount:</span>
                    <span style="font-family: monospace; color: var(--primary);">BDT {{ number_format($invoice->payable_amount, 2) }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 0.85rem;">
                    <span style="color: var(--text-muted);">Cleared via Payments:</span>
                    <span style="font-family: monospace; color: var(--primary); font-weight: 600;">BDT {{ number_format($invoice->paid_amount, 2) }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 1.15rem; font-weight: 900; padding-top: 0.5rem; border-top: 1px solid var(--border-subtle);">
                    <span style="color: {{ $invoice->due_amount > 0 ? 'var(--accent-danger)' : 'var(--accent-success)' }};">Remaining Due Balance:</span>
                    <span style="font-family: monospace; color: {{ $invoice->due_amount > 0 ? 'var(--accent-danger)' : 'var(--accent-success)' }};">
                        BDT {{ number_format($invoice->due_amount, 2) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Electronic Payment Form / Clearance Confirmation (Right Column) -->
        <div class="tc-card" style="padding: 1.5rem; display: flex; flex-direction: column; justify-content: space-between;">
            @if($invoice->due_amount > 0)
                <div>
                    <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                        <i data-lucide="credit-card" style="width: 18px; height: 18px; color: var(--primary);"></i>
                        <span>Process Payment</span>
                    </h3>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                        Support for bKash, Nagad, Bank Wire, and Card payments. Immediate ledger clearance.
                    </p>

                    <form action="{{ route('finance.pay', $invoice) }}" method="POST" style="display: flex; flex-direction: column; gap: 1rem;">
                        @csrf
                        <input type="hidden" name="require_account_info" value="1">
                        <div>
                            <label class="tc-label">Payment Amount (BDT)</label>
                            <input type="number" step="0.01" name="amount" class="tc-input" style="font-family: monospace; font-weight: 700;" min="1" max="{{ $invoice->due_amount }}" value="{{ old('amount', $invoice->due_amount) }}" required>
                            <span style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem; display: block;">Full or partial payment accepted.</span>
                        </div>

                        <div>
                            <label class="tc-label">Payment Channel</label>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-top: 0.25rem;">
                                <label style="border: 1px solid var(--border-subtle); padding: 0.6rem; border-radius: 8px; display: flex; align-items: center; gap: 0.5rem; cursor: pointer; background: var(--bg-hover);">
                                    <input type="radio" name="payment_method" value="bkash" checked>
                                    <span style="font-size: 0.8rem; font-weight: 700; color: #E11D48;">bKash</span>
                                </label>
                                <label style="border: 1px solid var(--border-subtle); padding: 0.6rem; border-radius: 8px; display: flex; align-items: center; gap: 0.5rem; cursor: pointer; background: var(--bg-hover);">
                                    <input type="radio" name="payment_method" value="nagad">
                                    <span style="font-size: 0.8rem; font-weight: 700; color: #EA580C;">Nagad</span>
                                </label>
                                <label style="border: 1px solid var(--border-subtle); padding: 0.6rem; border-radius: 8px; display: flex; align-items: center; gap: 0.5rem; cursor: pointer; background: var(--bg-hover);">
                                    <input type="radio" name="payment_method" value="bank">
                                    <span style="font-size: 0.8rem; font-weight: 700; color: var(--primary);">Bank Wire</span>
                                </label>
                                <label style="border: 1px solid var(--border-subtle); padding: 0.6rem; border-radius: 8px; display: flex; align-items: center; gap: 0.5rem; cursor: pointer; background: var(--bg-hover);">
                                    <input type="radio" name="payment_method" value="card">
                                    <span style="font-size: 0.8rem; font-weight: 700; color: #6366F1;">Debit Card</span>
                                </label>
                                @if(auth()->user()->isAdmin() || auth()->user()->hasRole('accounts-officer'))
                                    <label style="border: 1px solid var(--border-subtle); padding: 0.6rem; border-radius: 8px; display: flex; align-items: center; gap: 0.5rem; cursor: pointer; background: var(--bg-hover); grid-column: 1 / -1;">
                                        <input type="radio" name="payment_method" value="cash">
                                        <span style="font-size: 0.8rem; font-weight: 700; color: var(--accent-success);">Accounts Cash Counter Payment</span>
                                    </label>
                                @endif
                            </div>
                        </div>

                        <div>
                            <label class="tc-label">Mobile / Account / Card Number <span class="required">*</span></label>
                            <input type="text" name="payer_number" class="tc-input" value="{{ old('payer_number') }}" placeholder="e.g. 017XXXXXXXX or Account No." required>
                        </div>

                        <div>
                            <label class="tc-label">Transaction Reference / Bank Slip</label>
                            <input type="text" name="transaction_reference" class="tc-input" style="font-family: monospace;" placeholder="e.g. TXN98721634" value="{{ old('transaction_reference', 'TXN' . rand(10000000, 99999999)) }}">
                        </div>

                        <div>
                            <label class="tc-label">Payer Name / Note (Optional)</label>
                            <input type="text" name="payment_note" class="tc-input" value="{{ old('payment_note') }}" placeholder="Optional payment details">
                        </div>

                        <div style="padding-top: 0.5rem;">
                            <button type="submit" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center; font-weight: 700;">
                                <i data-lucide="shield-check" style="width: 18px; height: 18px;"></i>
                                <span>Complete Electronic Payment</span>
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div style="text-align: center; padding: 2.5rem 1rem;">
                    <div style="width: 60px; height: 60px; border-radius: 50%; margin: 0 auto 1rem; display: flex; align-items: center; justify-content: center; background: rgba(16, 185, 129, 0.15); color: var(--accent-success);">
                        <i data-lucide="check-circle" style="width: 36px; height: 36px;"></i>
                    </div>
                    <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--accent-success);">Invoice Fully Cleared</h3>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.35rem; max-width: 260px; margin-left: auto; margin-right: auto;">
                        There is no outstanding balance due on this semester invoice. All fee assessments have been satisfied.
                    </p>
                </div>
            @endif

            <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--border-subtle); font-size: 0.75rem; color: var(--text-muted); display: flex; align-items: center; gap: 0.5rem;">
                <i data-lucide="lock" style="width: 14px; height: 14px; color: var(--accent-success);"></i>
                <span>256-bit encrypted transaction tunnel. Payment logs recorded in institutional ledger.</span>
            </div>
        </div>
    </div>
</div>
@endsection
