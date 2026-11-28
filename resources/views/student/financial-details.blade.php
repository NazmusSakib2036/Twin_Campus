@extends('layouts.app')

@section('title', 'Students Financial Report / Financial Details - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--text-main);">
                Students Financial Report / Financial Details
            </h1>
            <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--primary); text-decoration: none;"><i data-lucide="home" style="width: 14px; height: 14px;"></i></a>
                <span>/</span>
                <span style="color: var(--primary); font-weight: 600;">FINANCIAL DETAILS</span>
            </div>
        </div>
        @if($student)
            <button type="button" onclick="window.print()" class="tc-btn tc-btn-primary">
                <i data-lucide="printer" style="width: 16px; height: 16px;"></i>
                <span>Print Report</span>
            </button>
        @endif
    </div>

    @include('student._student_selector')

    @forelse($semesterReports as $rep)
    <div class="tc-card" style="padding: 0; overflow: hidden; border: 1px solid #cbd5e1;">
        <!-- Paired 2-Panel Header matching Image 5 -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; background: #cce3ff; color: #1e4e8c; font-weight: 700; font-size: 0.95rem; border-bottom: 1px solid #b6d4fe;">
            <div style="padding: 0.7rem 1rem; text-align: right; border-right: 1px solid #b6d4fe;">Semester:</div>
            <div style="padding: 0.7rem 1rem;">{{ $rep['semester_name'] }}</div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));">
            <!-- Left Panel: Cost Heads & Deductive Amounts -->
            <div style="border-right: 1px solid var(--border-color); display: flex; flex-direction: column; justify-content: space-between;">
                <table class="tc-table" style="width: 100%; border-collapse: collapse; font-size: 0.88rem;">
                    <thead>
                        <tr style="background: #f8fafc;">
                            <th>Cost Head/Waiver</th>
                            <th style="text-align: right;">Cost Amount</th>
                            <th style="text-align: right;">Deductive Amount</th>
                            <th style="text-align: right;">Payable</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rep['charges'] as $chg)
                            <tr>
                                <td>{{ $chg['head'] }}</td>
                                <td style="text-align: right;">{{ number_format($chg['cost'], 2, '.', '') }}</td>
                                <td style="text-align: right;">{{ number_format($chg['deductive'], 2, '.', '') }}</td>
                                <td style="text-align: right; font-weight: 600;">{{ number_format($chg['payable'], 2, '.', '') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div>
                    <div style="background: #d1e7dd; color: #0f5132; font-weight: 700; padding: 0.65rem 1rem; display: flex; justify-content: space-between; font-size: 0.88rem;">
                        <span>Total Cost in {{ $rep['semester_name'] }}</span>
                        <span>{{ number_format($rep['total_cost'], 2, '.', '') }}</span>
                    </div>
                    <div style="background: #e2e8f0; color: #334155; font-weight: 700; padding: 0.65rem 1rem; display: flex; justify-content: space-between; font-size: 0.88rem;">
                        <span>Dues in {{ $rep['semester_name'] }}</span>
                        <span>{{ number_format($rep['dues_in_sem'], 2, '.', '') }}</span>
                    </div>
                </div>
            </div>

            <!-- Right Panel: Money Receipts & Cumulative Dues -->
            <div style="display: flex; flex-direction: column; justify-content: space-between;">
                <table class="tc-table" style="width: 100%; border-collapse: collapse; font-size: 0.88rem;">
                    <thead>
                        <tr style="background: #f8fafc;">
                            <th>Payment Date</th>
                            <th>Money Receipt No</th>
                            <th style="text-align: right;">Paid Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rep['payments'] as $pay)
                            <tr>
                                <td>{{ $pay->payment_date?->format('d/m/Y') ?? $pay->created_at?->format('d/m/Y') }}</td>
                                <td style="font-weight: 600; color: var(--primary);">{{ $pay->receipt_number }}</td>
                                <td style="text-align: right; font-weight: 600;">{{ number_format((float) $pay->amount, 2, '.', '') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">
                                    No payment recorded for this semester yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div>
                    <div style="background: #d1e7dd; color: #0f5132; font-weight: 700; padding: 0.65rem 1rem; display: flex; justify-content: space-between; font-size: 0.88rem;">
                        <span>Total Paid in {{ $rep['semester_name'] }}</span>
                        <span>{{ number_format($rep['total_paid'], 2, '.', '') }}</span>
                    </div>
                    <div style="background: #e2e8f0; color: #334155; font-weight: 700; padding: 0.65rem 1rem; display: flex; justify-content: space-between; font-size: 0.88rem;">
                        <span>Dues till {{ $rep['semester_name'] }}</span>
                        <span>{{ number_format($rep['dues_till_sem'], 2, '.', '') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @empty
        <div class="tc-card" style="padding: 2.25rem; text-align: center; color: var(--text-muted);">
            No semester billing records found for this student account.
        </div>
    @endforelse
</div>
@endsection
