@extends('layouts.app')

@section('title', 'Show Cost Package - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--text-main);">
            Show Cost Package
        </h1>
        <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem; color: var(--text-muted);">
            <a href="{{ route('dashboard') }}" style="color: var(--primary); text-decoration: none;"><i data-lucide="home" style="width: 14px; height: 14px;"></i></a>
            <span>/</span>
            <span style="color: var(--primary); font-weight: 600;">COST PACKAGE</span>
            <span>/</span>
            <span>SHOW</span>
        </div>
    </div>

    @include('student._student_selector')

    @if($package)
    <div class="tc-card" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1.25rem;">
        <!-- 2-Column Package Metadata Table -->
        <table style="width: 100%; border-collapse: collapse; font-size: 0.92rem;">
            <tbody>
                <tr style="border-top: 1px solid var(--border-color); border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 0.75rem 0.5rem; font-weight: 700; width: 22%; color: var(--text-main);">Package Code</td>
                    <td style="padding: 0.75rem 0.5rem; width: 28%; color: var(--text-muted);">{{ $package->package_code }}</td>
                    <td style="padding: 0.75rem 0.5rem; font-weight: 700; width: 22%; color: var(--text-main);">Package Name</td>
                    <td style="padding: 0.75rem 0.5rem; width: 28%; color: var(--text-muted);">{{ $package->package_name }}</td>
                </tr>
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 0.75rem 0.5rem; font-weight: 700; color: var(--text-main);">Serial Number</td>
                    <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ $package->serial_number ?? $package->id }}</td>
                    <td style="padding: 0.75rem 0.5rem; font-weight: 700; color: var(--text-main);">Currency</td>
                    <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ $package->currency }}</td>
                </tr>
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 0.75rem 0.5rem; font-weight: 700; color: var(--text-main);">Is Active</td>
                    <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ $package->is_active ? 'Yes' : 'No' }}</td>
                    <td style="padding: 0.75rem 0.5rem; font-weight: 700; color: var(--text-main);">Program</td>
                    <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ $package->program?->code ?? 'All Programs' }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Cost Rates Banner matching Reference Image -->
        <div style="background: #cdecf4; color: #1f6d82; padding: 0.85rem 1.25rem; border-radius: 6px; font-size: 1.1rem; font-weight: 600;">
            Cost Rates
        </div>

        <div class="tc-table-container">
            <table class="tc-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="width: 70px;">#</th>
                        <th>Cost Head</th>
                        <th>Cost Amount</th>
                        <th>Frequency Type</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $rates = $package->rates->isNotEmpty()
                            ? $package->rates
                            : collect([
                                (object)['cost_head' => 'Foundation Course Fee', 'cost_amount' => $package->foundation_course_fee, 'frequency_type' => 'Per Non-Credit'],
                                (object)['cost_head' => 'Semester Fee', 'cost_amount' => $package->semester_fee, 'frequency_type' => 'Per Semester'],
                                (object)['cost_head' => 'Admission Fee', 'cost_amount' => $package->admission_fee, 'frequency_type' => 'One Time'],
                                (object)['cost_head' => 'Computer Lab & Library Fee', 'cost_amount' => $package->lab_library_fee, 'frequency_type' => 'One Time'],
                                (object)['cost_head' => 'Per Credit Fee', 'cost_amount' => $package->per_credit_fee, 'frequency_type' => 'Per Credit'],
                            ]);
                    @endphp
                    @foreach($rates as $idx => $rate)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td style="font-weight: 500;">{{ $rate->cost_head }}</td>
                            <td>{{ number_format((float) $rate->cost_amount, 1, '.', '') }}</td>
                            <td>{{ $rate->frequency_type }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @else
        <div class="tc-card" style="padding: 2rem; text-align: center; color: var(--text-muted);">
            No active Cost Package is configured yet. Please contact the Super Admin or Accounts Office.
        </div>
    @endif
</div>
@endsection
