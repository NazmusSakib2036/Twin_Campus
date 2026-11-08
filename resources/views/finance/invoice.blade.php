@extends('layouts.app')

@section('title', 'Invoice Details #' . $invoice->invoice_number)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('finance.index') }}" class="hover:underline">Finance Ledger</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Invoice {{ $invoice->invoice_number }}</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Semester Fee Invoice
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Academic Term: {{ $invoice->semester?->name ?? 'Current' }} &bull; Due Date: {{ $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('M d, Y') : 'Prior to Midterms' }}
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('finance.index') }}" class="btn btn-secondary flex items-center gap-2">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Back to Ledger</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Invoice Details & Line Items (Left 2 Columns) -->
        <div class="lg:col-span-2 tc-card p-8">
            <div class="flex items-start justify-between pb-6 border-b" style="border-color: var(--border-color);">
                <div>
                    <span class="text-xs uppercase font-bold text-muted">Invoice Reference</span>
                    <h2 class="text-xl font-bold font-mono text-primary">{{ $invoice->invoice_number }}</h2>
                    <p class="text-xs text-muted mt-1">Generated: {{ $invoice->created_at->format('M d, Y') }}</p>
                </div>
                <div class="text-right">
                    <span class="badge {{ $invoice->status === 'paid' ? 'badge-success' : ($invoice->status === 'partial' ? 'badge-warning' : 'badge-danger') }} text-sm py-1 px-3">
                        {{ strtoupper($invoice->status) }}
                    </span>
                    <p class="text-xs text-muted mt-2">Billed to: <strong>{{ $invoice->student?->name }}</strong></p>
                    <p class="text-xs font-mono text-muted">ID: {{ $invoice->student?->official_id ?? $invoice->student?->system_id }}</p>
                </div>
            </div>

            <!-- Line Items Table -->
            <div class="my-6">
                <h3 class="text-sm font-bold uppercase tracking-wider mb-3" style="color: var(--text-primary);">Itemized Fee Assessment</h3>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b" style="border-color: var(--border-color); color: var(--text-muted);">
                            <th class="py-2 text-left">Fee Head / Description</th>
                            <th class="py-2 text-right">Assessment Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoice->items as $item)
                            <tr class="border-b" style="border-color: var(--border-color);">
                                <td class="py-3 font-medium">{{ $item->description }}</td>
                                <td class="py-3 text-right font-mono">BDT {{ number_format($item->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr class="border-b" style="border-color: var(--border-color);">
                                <td class="py-3 font-medium">Standard Semester Tuition & Institutional Facilities</td>
                                <td class="py-3 text-right font-mono">BDT {{ number_format($invoice->total_amount, 2) }}</td>
                            </tr>
                        @endforelse

                        @if($invoice->waiver_amount > 0)
                            <tr class="border-b" style="border-color: var(--border-color); background: rgba(16, 185, 129, 0.05);">
                                <td class="py-3 text-emerald-600 font-semibold flex items-center gap-2">
                                    <i data-lucide="award" class="w-4 h-4"></i>
                                    Institutional Scholarship / Merit Waiver
                                </td>
                                <td class="py-3 text-right font-mono text-emerald-600 font-bold">
                                    - BDT {{ number_format($invoice->waiver_amount, 2) }}
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            <!-- Summary Breakdown -->
            <div class="p-4 rounded-xl border flex flex-col gap-2" style="background: var(--bg-hover); border-color: var(--border-color);">
                <div class="flex justify-between text-sm">
                    <span class="text-muted">Gross Assessment:</span>
                    <span class="font-mono font-medium">BDT {{ number_format($invoice->total_amount, 2) }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-muted">Merit Waiver Deductions:</span>
                    <span class="font-mono text-emerald-500 font-medium">- BDT {{ number_format($invoice->waiver_amount, 2) }}</span>
                </div>
                <div class="flex justify-between text-base font-bold pt-2 border-t" style="border-color: var(--border-color);">
                    <span>Net Payable Amount:</span>
                    <span class="font-mono text-primary">BDT {{ number_format($invoice->payable_amount, 2) }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-muted">Cleared via Payments:</span>
                    <span class="font-mono text-blue-500 font-medium">BDT {{ number_format($invoice->paid_amount, 2) }}</span>
                </div>
                <div class="flex justify-between text-lg font-black pt-2 border-t" style="border-color: var(--border-color);">
                    <span class="{{ $invoice->due_amount > 0 ? 'text-rose-500' : 'text-emerald-500' }}">Remaining Due Balance:</span>
                    <span class="font-mono {{ $invoice->due_amount > 0 ? 'text-rose-500' : 'text-emerald-500' }}">
                        BDT {{ number_format($invoice->due_amount, 2) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Electronic Payment Form / Clearance Confirmation (Right Column) -->
        <div class="tc-card p-6 flex flex-col justify-between">
            @if($invoice->due_amount > 0)
                <div>
                    <h3 class="text-lg font-bold mb-1 flex items-center gap-2" style="color: var(--text-primary);">
                        <i data-lucide="credit-card" class="w-5 h-5 text-blue-500"></i>
                        <span>Process Payment</span>
                    </h3>
                    <p class="text-xs text-muted mb-6">
                        Support for bKash, Nagad, Bank Wire, and Card payments. Immediate ledger clearance.
                    </p>

                    <form action="{{ route('finance.pay', $invoice) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="form-label">Payment Amount (BDT)</label>
                            <input type="number" name="amount" class="form-input font-mono font-bold" min="100" max="{{ $invoice->due_amount }}" value="{{ $invoice->due_amount }}" required>
                            <span class="text-2xs text-muted mt-1 block">Full or partial payment accepted.</span>
                        </div>

                        <div>
                            <label class="form-label">Payment Channel</label>
                            <div class="grid grid-cols-2 gap-2 mt-1">
                                <label class="border p-2.5 rounded-lg flex items-center gap-2 cursor-pointer hover:border-blue-500" style="border-color: var(--border-color); background: var(--bg-hover);">
                                    <input type="radio" name="payment_method" value="bkash" checked class="text-pink-600">
                                    <span class="text-xs font-bold text-pink-600">bKash</span>
                                </label>
                                <label class="border p-2.5 rounded-lg flex items-center gap-2 cursor-pointer hover:border-blue-500" style="border-color: var(--border-color); background: var(--bg-hover);">
                                    <input type="radio" name="payment_method" value="nagad" class="text-orange-500">
                                    <span class="text-xs font-bold text-orange-500">Nagad</span>
                                </label>
                                <label class="border p-2.5 rounded-lg flex items-center gap-2 cursor-pointer hover:border-blue-500" style="border-color: var(--border-color); background: var(--bg-hover);">
                                    <input type="radio" name="payment_method" value="bank" class="text-blue-600">
                                    <span class="text-xs font-bold text-blue-600">Bank Wire</span>
                                </label>
                                <label class="border p-2.5 rounded-lg flex items-center gap-2 cursor-pointer hover:border-blue-500" style="border-color: var(--border-color); background: var(--bg-hover);">
                                    <input type="radio" name="payment_method" value="card" class="text-indigo-600">
                                    <span class="text-xs font-bold text-indigo-600">Debit Card</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="form-label">Transaction Reference / Bank Slip</label>
                            <input type="text" name="transaction_reference" class="form-input font-mono" placeholder="e.g. TXN98721634" value="{{ 'TXN' . rand(10000000, 99999999) }}">
                        </div>

                        <div class="pt-2">
                            <button type="submit" class="btn btn-primary w-full py-2.5 text-sm font-bold flex items-center justify-center gap-2 shadow-md">
                                <i data-lucide="shield-check" class="w-4 h-4"></i>
                                <span>Complete Electronic Payment</span>
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="text-center py-12">
                    <div class="w-16 h-16 rounded-full mx-auto flex items-center justify-center mb-4" style="background: rgba(16, 185, 129, 0.15); color: #10B981;">
                        <i data-lucide="check-circle-2" class="w-10 h-10"></i>
                    </div>
                    <h3 class="text-lg font-bold text-emerald-600">Invoice Fully Cleared</h3>
                    <p class="text-xs text-muted mt-1 max-w-xs mx-auto">
                        There is no outstanding balance due on this semester invoice. All fee assessments have been satisfied.
                    </p>
                </div>
            @endif

            <div class="mt-6 pt-4 border-t text-2xs text-muted flex items-center gap-2" style="border-color: var(--border-color);">
                <i data-lucide="lock" class="w-3.5 h-3.5 text-emerald-500"></i>
                <span>256-bit encrypted transaction tunnel. Payment logs recorded in institutional ledger.</span>
            </div>
        </div>
    </div>
</div>
@endsection

