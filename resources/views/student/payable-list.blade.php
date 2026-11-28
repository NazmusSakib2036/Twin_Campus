@extends('layouts.app')

@section('title', 'Show Payable Amount Information - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--text-main);">
            Show Payable Amount Information:
        </h1>
        <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem; color: var(--text-muted);">
            <a href="{{ route('dashboard') }}" style="color: var(--primary); text-decoration: none;"><i data-lucide="home" style="width: 14px; height: 14px;"></i></a>
            <span>/</span>
            <span style="color: var(--primary); font-weight: 600;">PAYABLE LIST</span>
            <span>/</span>
            <span>SHOW</span>
        </div>
    </div>

    @include('student._student_selector')

    <form method="GET" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
        @if(request('student_id'))
            <input type="hidden" name="student_id" value="{{ request('student_id') }}">
        @endif
        <label style="font-size: 0.85rem; font-weight: 600; color: var(--text-muted);">Filter Semester:</label>
        <select name="semester_id" onchange="this.form.submit()" class="tc-input" style="background: #dbeafe; color: #1e40af; font-weight: 600; min-width: 220px;">
            @foreach($semesters as $sem)
                <option value="{{ $sem->id }}" {{ $selectedSemester?->id === $sem->id ? 'selected' : '' }}>
                    {{ $sem->name }} {{ $sem->is_current ? '(Active)' : '' }}
                </option>
            @endforeach
        </select>
    </form>

    @if($selectedSemester && $breakdown)
    <div class="tc-card" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1.25rem;">
        <!-- Blue Header Bar matching Image 6 -->
        <div style="background: #cce3ff; color: #1d4e89; padding: 0.85rem 1.25rem; border-radius: 6px; font-size: 1.15rem; font-weight: 600; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
            <span>Semester: {{ $selectedSemester->name }}</span>
            <span style="font-size: 0.85rem;">Invoice #{{ $selectedInvoice?->invoice_number }}</span>
        </div>

        <div class="tc-table-container">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.92rem;">
                <tbody>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700; width: 30%;">Cost Package</td>
                        <td style="padding: 0.75rem 0.5rem; width: 20%; color: var(--primary); font-weight: 600;">{{ $costPackage?->serial_number ?? $costPackage?->package_code ?? 'Default' }}</td>
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700; width: 30%;">Per Credit Fee</td>
                        <td style="padding: 0.75rem 0.5rem; width: 20%; color: var(--text-muted);">{{ number_format((float) ($costPackage?->per_credit_fee ?? 2500.00), 2) }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700;">Waiver(%)</td>
                        <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ number_format($waiverPct, 1) }}</td>
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700;">Dues Upto Previous Semester</td>
                        <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ number_format($breakdown['previous_dues'], 1, '.', '') }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700;">Charge of Present Semester</td>
                        <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ number_format($breakdown['charge_present'], 1, '.', '') }}</td>
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700;">Total Receivable Amount</td>
                        <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ number_format($breakdown['total_receivable'], 1, '.', '') }}</td>
                    </tr>
                    <tr style="background: #eef1f5; border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700;">Total Received Amount</td>
                        <td style="padding: 0.75rem 0.5rem; font-weight: 600;">{{ number_format($breakdown['total_received'], 2, '.', '') }}</td>
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700;">Present Dues</td>
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700; color: {{ $breakdown['present_dues'] > 0 ? '#DC2626' : '#059669' }};">{{ number_format($breakdown['present_dues'], 1, '.', '') }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700;">40 Percent Payable (During Registration)</td>
                        <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ number_format($breakdown['first_payable'], 1, '.', '') }}</td>
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700;">40 Percent Dues</td>
                        <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ number_format($breakdown['first_dues'], 2, '.', '') }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700;">30 Percent Payable (Before Mid term)</td>
                        <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ number_format($breakdown['second_payable'], 1, '.', '') }}</td>
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700;">30 Percent Dues</td>
                        <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ number_format($breakdown['second_dues'], 2, '.', '') }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700;">30 Percent Payable (Before Final)</td>
                        <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ number_format($breakdown['third_payable'], 1, '.', '') }}</td>
                        <td style="padding: 0.75rem 0.5rem; font-weight: 700;">30 Percent/Present Dues</td>
                        <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ number_format($breakdown['third_dues'], 1, '.', '') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Teal Payable Details Banner matching Image 6 -->
        <div style="background: #cdecf4; color: #1f6d82; padding: 0.85rem 1.25rem; border-radius: 6px; font-size: 1.1rem; font-weight: 600;">
            Payable Details
        </div>

        <div class="tc-table-container">
            <table class="tc-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th>Cost Head</th>
                        <th>Credit Taken</th>
                        <th>Cost Amount</th>
                        <th>Deductive Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payableDetails as $detail)
                        <tr>
                            <td style="font-weight: 500;">{{ $detail['cost_head'] }}</td>
                            <td>{{ $detail['credit_taken'] }}</td>
                            <td>{{ number_format($detail['cost_amount'], 1, '.', '') }}</td>
                            <td>{{ number_format($detail['deductive_amount'], 1, '.', '') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">
                                No fee line items generated for this invoice yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @else
        <div class="tc-card" style="padding: 2.25rem; text-align: center; color: var(--text-muted);">
            No generated payable invoice exists for <strong>{{ $selectedSemester?->name ?? 'the selected semester' }}</strong> yet. Once courses are registered and an invoice is generated by Accounts / ERP Controls, the 40%/30%/30% breakdown will appear here.
        </div>
    @endif
</div>
@endsection
