@extends('layouts.app')

@section('title', 'Waiver Information - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.82rem; color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Home</a>
                <span>/</span>
                <span style="color: var(--primary); font-weight: 600;">WAIVER INFO</span>
                <span>/</span>
                <span>SHOW</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">
                Show Waiver Information
            </h1>
        </div>
        @if($student)
        <span class="tc-badge tc-badge-primary" style="font-size: 0.82rem; padding: 0.45rem 0.9rem;">
            ID: {{ $student->official_id ?? 'Pending' }} &bull; {{ $student->studentProfile?->program?->code ?? 'Program' }}
        </span>
        @endif
    </div>

    @include('student._student_selector')

    <div class="tc-grid tc-grid-3">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                <i data-lucide="percent" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="tc-stat-info">
                <div class="tc-stat-label">Active / Highest Waiver</div>
                <div class="tc-stat-value">
                    {{ number_format($waivers->where('status', 'approved')->max('discount_percentage') ?? ($admission?->waiver_percentage ?? 0), 1) }}%
                </div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="award" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="tc-stat-info">
                <div class="tc-stat-label">Admission Merit Basis</div>
                <div class="tc-stat-value" style="font-size: 1.05rem;">
                    @if($admission)
                        SSC {{ number_format($admission->ssc_gpa, 2) }} &bull; HSC {{ number_format($admission->hsc_gpa, 2) }}
                    @else
                        Direct Committee Grant
                    @endif
                </div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: #D97706;">
                <i data-lucide="wallet" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="tc-stat-info">
                <div class="tc-stat-label">Total Tuition Waived (BDT)</div>
                <div class="tc-stat-value">{{ number_format($totalWaivedAmount, 2) }}</div>
            </div>
        </div>
    </div>

    <div class="tc-card" style="padding: 0; overflow: hidden;">
        <div style="background: #d9edf7; color: #0c5460; padding: 0.9rem 1.25rem; font-weight: 700; font-size: 1rem; border-bottom: 1px solid #bee5eb;">
            Approved Student Waivers &amp; Scholarships
        </div>
        <div class="tc-table-container">
            <table class="tc-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Waiver / Scholarship Name</th>
                        <th>Code</th>
                        <th>Semester</th>
                        <th>Discount (%)</th>
                        <th>Approved By</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($waivers as $i => $waiver)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td style="font-weight: 600;">{{ $waiver->scholarship?->name ?? 'Institutional Merit Waiver' }}</td>
                            <td><span class="tc-badge tc-badge-info">{{ $waiver->scholarship?->code ?? 'MERIT' }}</span></td>
                            <td>{{ $waiver->semester?->name ?? 'Standing Waiver' }}</td>
                            <td style="font-weight: 700; color: #059669;">{{ number_format((float) $waiver->discount_percentage, 2) }}%</td>
                            <td>{{ $waiver->approver?->name ?? 'Admission & Finance Board' }}</td>
                            <td>
                                <span class="tc-badge {{ $waiver->status === 'approved' ? 'tc-badge-success' : 'tc-badge-warning' }}">
                                    {{ ucfirst($waiver->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                No semester scholarship or tuition waiver record is currently attached to this account.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="tc-card" style="padding: 0; overflow: hidden;">
        <div style="background: #f8fafc; padding: 0.9rem 1.25rem; font-weight: 700; border-bottom: 1px solid var(--border-color); color: var(--text-main);">
            University SSC &amp; HSC Merit Waiver Policy Matrix
        </div>
        <div class="tc-table-container">
            <table class="tc-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Results of SSC &amp; HSC</th>
                        <th style="text-align: right;">Waiver</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($meritPolicyTiers as $tier)
                        <tr>
                            <td>{{ $tier['condition'] }}</td>
                            <td style="text-align: right; font-weight: 700; color: var(--primary);">{{ $tier['waiver'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
