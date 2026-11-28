@extends('layouts.app')

@section('title', 'Show Financial Summary - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--text-main);">
            Show Financial Summary
        </h1>
        <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem; color: var(--text-muted);">
            <a href="{{ route('dashboard') }}" style="color: var(--primary); text-decoration: none;"><i data-lucide="home" style="width: 14px; height: 14px;"></i></a>
            <span>/</span>
            <span style="color: var(--primary); font-weight: 600;">FINANCIAL SUMMARY</span>
            <span>/</span>
            <span>SHOW</span>
        </div>
    </div>

    @include('student._student_selector')

    <div class="tc-card" style="padding: 1.5rem;">
        <div class="tc-table-container">
            <table class="tc-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="width: 60px;">#</th>
                        <th>Semester</th>
                        <th style="text-align: right;">Payable</th>
                        <th style="text-align: right;">Paid</th>
                        <th style="text-align: right;">Dues</th>
                        <th style="text-align: right;">Cumulative Dues</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row['sl'] }}</td>
                            <td style="font-weight: 500;">{{ $row['semester'] }}</td>
                            <td style="text-align: right;">{{ number_format($row['payable'], 1, '.', '') }}</td>
                            <td style="text-align: right;">{{ number_format($row['paid'], 1, '.', '') }}</td>
                            <td style="text-align: right; color: {{ $row['dues'] > 0 ? '#DC2626' : ($row['dues'] < 0 ? '#059669' : 'var(--text-main)') }};">
                                {{ number_format($row['dues'], 2, '.', '') }}
                            </td>
                            <td style="text-align: right; font-weight: 600;">{{ number_format($row['cumulative_dues'], 2, '.', '') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                No semester financial history is available yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if(!empty($rows))
                <tfoot>
                    <tr style="background: #cdecf4; color: #165263; font-weight: 700;">
                        <td colspan="2" style="padding: 0.85rem 0.75rem;">Total</td>
                        <td style="text-align: right; padding: 0.85rem 0.75rem;">{{ number_format($totalPayable, 1, '.', '') }}</td>
                        <td style="text-align: right; padding: 0.85rem 0.75rem;">{{ number_format($totalPaid, 1, '.', '') }}</td>
                        <td style="text-align: right; padding: 0.85rem 0.75rem;">{{ number_format($totalDues, 1, '.', '') }}</td>
                        <td style="background: #ffffff;"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
