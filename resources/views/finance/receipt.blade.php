@extends('layouts.app')

@section('title', 'Official Payment Receipt - ' . $payment->receipt_number)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 no-print">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('finance.index') }}" class="hover:underline">Finance Ledger</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Receipt {{ $payment->receipt_number }}</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Official Fee Payment Receipt
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Receipt generated and registered in the University Central Treasury.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="window.print()" class="btn btn-primary flex items-center gap-2 shadow-sm">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Print Official Receipt</span>
            </button>
            <a href="{{ route('finance.index') }}" class="btn btn-secondary flex items-center gap-2">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Return to Ledger</span>
            </a>
        </div>
    </div>

    <!-- Printable Official Receipt Card -->
    <div class="tc-card p-10 max-w-2xl mx-auto border-2 print:border-none print:shadow-none print:p-0" style="background: var(--bg-card); border-color: var(--border-color);">
        <!-- University Header -->
        <div class="flex items-center justify-between pb-6 border-b-2" style="border-color: var(--border-color);">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: var(--brand-primary); color: #fff;">
                    <i data-lucide="graduation-cap" class="w-7 h-7"></i>
                </div>
                <div>
                    <h2 class="text-lg font-black uppercase tracking-wider" style="color: var(--brand-primary);">
                        TWIN CAMPUS UNIVERSITY
                    </h2>
                    <p class="text-2xs font-semibold uppercase tracking-wider text-muted">
                        Central Treasury & Accounts Department
                    </p>
                </div>
            </div>
            <div class="text-right">
                <span class="inline-block px-3 py-1 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 font-bold text-xs uppercase tracking-wider">
                    PAID / RECEIVED
                </span>
            </div>
        </div>

        <!-- Receipt Details Grid -->
        <div class="grid grid-cols-2 gap-4 my-6 p-4 rounded-xl text-xs" style="background: var(--bg-hover); border: 1px solid var(--border-color);">
            <div>
                <span class="text-muted block">Receipt Number:</span>
                <strong class="font-mono text-sm text-primary">{{ $payment->receipt_number }}</strong>
            </div>
            <div>
                <span class="text-muted block">Transaction Date:</span>
                <strong class="text-primary">{{ \Carbon\Carbon::parse($payment->paid_at ?? $payment->created_at)->format('M d, Y h:i A') }}</strong>
            </div>
            <div>
                <span class="text-muted block">Student Legal Name:</span>
                <strong class="text-primary">{{ $payment->student?->name }}</strong>
            </div>
            <div>
                <span class="text-muted block">Official University ID:</span>
                <strong class="font-mono text-primary">{{ $payment->student?->official_id ?? $payment->student?->system_id }}</strong>
            </div>
            <div>
                <span class="text-muted block">Invoice Associated:</span>
                <strong class="font-mono text-primary">{{ $payment->invoice?->invoice_number }}</strong>
            </div>
            <div>
                <span class="text-muted block">Academic Term:</span>
                <strong class="text-primary">{{ $payment->invoice?->semester?->name ?? 'Current' }}</strong>
            </div>
            <div>
                <span class="text-muted block">Payment Gateway / Method:</span>
                <strong class="text-primary uppercase">{{ $payment->payment_method }}</strong>
            </div>
            <div>
                <span class="text-muted block">Reference / Slip No:</span>
                <strong class="font-mono text-primary">{{ $payment->transaction_reference ?? 'DIRECT-SETTLEMENT' }}</strong>
            </div>
        </div>

        <!-- Amount Box -->
        <div class="p-6 rounded-2xl text-center my-6 border" style="background: rgba(37, 99, 235, 0.04); border-color: rgba(37, 99, 235, 0.2);">
            <span class="text-xs font-bold uppercase tracking-wider text-muted">Amount Received in Full</span>
            <div class="text-3xl font-black font-mono mt-1" style="color: var(--brand-primary);">
                BDT {{ number_format($payment->amount, 2) }}
            </div>
            <p class="text-xs text-muted mt-1 italic">
                Authorized electronic transaction. Non-refundable except by university senate policy.
            </p>
        </div>

        <!-- Footer Verification & QR -->
        <div class="pt-6 border-t flex items-center justify-between" style="border-color: var(--border-color);">
            <div class="text-left text-xs text-muted">
                <p class="font-semibold text-primary">Accounts & Finance Directorate</p>
                <p class="text-2xs">Digitally verified through Twin Campus Core Treasury.</p>
                <p class="font-mono text-2xs mt-1">Hash: {{ substr(md5($payment->receipt_number . $payment->created_at), 0, 16) }}</p>
            </div>
            <div class="p-2 bg-white rounded-lg border shadow-sm">
                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(64)->generate(route('finance.receipt', $payment)) !!}
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .no-print, header, aside, .sidebar, .topbar {
        display: none !important;
    }
    body {
        background: #fff !important;
        color: #000 !important;
    }
    .tc-card {
        border: none !important;
        box-shadow: none !important;
    }
}
</style>
@endsection

