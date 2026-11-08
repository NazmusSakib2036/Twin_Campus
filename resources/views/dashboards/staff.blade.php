@extends('layouts.app')

@section('title', 'Staff Operational Dashboard')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Welcome Banner -->
    <div class="tc-card" style="background: linear-gradient(135deg, #1E293B 0%, #0F172A 100%); color: #FFFFFF; border: none;">
        <div class="tc-card-body" style="padding: 2rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <span class="tc-badge tc-badge-warning" style="margin-bottom: 0.5rem;">CAMPUS OPERATIONS</span>
                <h1 style="font-size: 1.75rem; font-weight: 800;">
                    Welcome, {{ auth()->user()->name }}
                </h1>
                <p style="color: #94A3B8; font-size: 0.9rem; margin-top: 0.25rem;">
                    {{ auth()->user()->staffProfile?->designation?->title ?? 'Staff Member' }} &bull; Official Staff ID: <strong>{{ auth()->user()->official_id ?? 'Issued' }}</strong>
                </p>
            </div>
            <div>
                <a href="{{ route('digital-id.index') }}" class="tc-btn tc-btn-primary">
                    <i data-lucide="credit-card" style="width: 18px; height: 18px;"></i>
                    Digital Staff Card
                </a>
            </div>
        </div>
    </div>

    <!-- Quick Operational Cards -->
    <div class="tc-grid tc-grid-3">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="wrench" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Assigned Work Tickets</div>
                <div class="tc-stat-value">3</div>
                <div class="tc-stat-sub">Campus facilities & maintenance</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: var(--accent-success);">
                <i data-lucide="calendar-check" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Leave Balance</div>
                <div class="tc-stat-value">18 Days</div>
                <div class="tc-stat-sub">Casual & Earned Leave available</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: var(--accent-warning);">
                <i data-lucide="bell" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Department Notices</div>
                <div class="tc-stat-value">2 New</div>
                <div class="tc-stat-sub">Institutional administrative alerts</div>
            </div>
        </div>
    </div>
</div>
@endsection

