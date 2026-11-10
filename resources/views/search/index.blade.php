@extends('layouts.app')

@section('title', 'Global Campus Search - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div>
        <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
            <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
            <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
            <span style="color: var(--primary); font-weight: 600;">Global Search</span>
        </div>
        <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
            Campus Intelligence Search
        </h1>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
            Search across enrolled students, faculty profiles, official ID records, course catalogs, and digital twin rooms.
        </p>
    </div>

    <!-- Search Input Form -->
    <div class="tc-card" style="padding: 1.15rem;">
        <form action="{{ route('search') }}" method="GET" style="display: flex; gap: 0.75rem; align-items: center;">
            <input type="text" name="q" value="{{ $query }}" placeholder="Search students, faculty, courses (e.g. CSE 101), room numbers, or official IDs..." class="tc-input" style="flex: 1;">
            <button type="submit" class="tc-btn tc-btn-primary">
                <i data-lucide="search" style="width: 16px; height: 16px;"></i> Search
            </button>
        </form>
    </div>

    @if(empty($query))
        <div class="tc-card">
            <div class="tc-card-body" style="padding: 3rem 1.5rem; text-align: center; color: var(--text-muted);">
                <i data-lucide="search" style="width: 44px; height: 44px; opacity: 0.4; margin: 0 auto 0.75rem; display: block;"></i>
                <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.35rem;">Enter a search query</h3>
                <p style="font-size: 0.85rem; max-width: 460px; margin: 0 auto;">
                    Search by student or faculty name, institutional email, official identity sequence (TC-STU-...), course code, or building room number.
                </p>
            </div>
        </div>
    @else
        <div style="font-size: 0.78rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
            Results matching: "<span style="color: var(--primary);">{{ $query }}</span>"
        </div>

        <div class="tc-grid tc-grid-2">
            <!-- Users Result Column -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title"><i data-lucide="users" style="width: 18px; height: 18px; color: var(--primary);"></i> People & Directory</h2>
                    <span class="tc-badge tc-badge-neutral">{{ count($results['users'] ?? []) }} found</span>
                </div>
                <div class="tc-card-body" style="display: flex; flex-direction: column; gap: 0.75rem;">
                    @forelse($results['users'] as $usr)
                        <div style="padding: 0.75rem 1rem; border-radius: 10px; border: 1px solid var(--border-subtle); background: var(--bg-card-hover); display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <div style="font-weight: 700; color: var(--text-main);">{{ $usr->name }}</div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $usr->email }}</div>
                                @if($usr->official_id)
                                    <span style="font-family: monospace; font-size: 0.72rem; font-weight: 700; color: var(--primary);">{{ $usr->official_id }}</span>
                                @endif
                            </div>
                            <span class="tc-badge tc-badge-neutral" style="text-transform: uppercase;">{{ $usr->account_type }}</span>
                        </div>
                    @empty
                        <p style="font-size: 0.82rem; color: var(--text-muted); text-align: center; padding: 1rem;">No people matching "{{ $query }}".</p>
                    @endforelse
                </div>
            </div>

            <!-- Official ID Records -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title"><i data-lucide="id-card" style="width: 18px; height: 18px; color: var(--accent-success);"></i> Official Identity Records</h2>
                    <span class="tc-badge tc-badge-neutral">{{ count($results['official_ids'] ?? []) }} found</span>
                </div>
                <div class="tc-card-body" style="display: flex; flex-direction: column; gap: 0.75rem;">
                    @forelse($results['official_ids'] as $oid)
                        <div style="padding: 0.75rem 1rem; border-radius: 10px; border: 1px solid var(--border-subtle); background: var(--bg-card-hover); display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <div style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $oid->official_id }}</div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">Owner: {{ $oid->user?->name }}</div>
                            </div>
                            <span class="tc-badge tc-badge-success" style="text-transform: uppercase;">{{ $oid->status }}</span>
                        </div>
                    @empty
                        <p style="font-size: 0.82rem; color: var(--text-muted); text-align: center; padding: 1rem;">No official identity records found.</p>
                    @endforelse
                </div>
            </div>

            <!-- Course Catalog Results -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title"><i data-lucide="book-open" style="width: 18px; height: 18px; color: var(--accent-warning);"></i> Course Catalog</h2>
                    <span class="tc-badge tc-badge-neutral">{{ count($results['courses'] ?? []) }} found</span>
                </div>
                <div class="tc-card-body" style="display: flex; flex-direction: column; gap: 0.75rem;">
                    @forelse($results['courses'] as $crs)
                        <div style="padding: 0.75rem 1rem; border-radius: 10px; border: 1px solid var(--border-subtle); background: var(--bg-card-hover); display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <span style="font-family: monospace; font-weight: 700; font-size: 0.75rem; color: var(--primary);">{{ $crs->code }}</span>
                                <div style="font-weight: 700; color: var(--text-main);">{{ $crs->title }}</div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $crs->department?->name }}</div>
                            </div>
                            <span class="tc-badge tc-badge-info">{{ number_format($crs->credit_hours, 1) }} CH</span>
                        </div>
                    @empty
                        <p style="font-size: 0.82rem; color: var(--text-muted); text-align: center; padding: 1rem;">No courses matching "{{ $query }}".</p>
                    @endforelse
                </div>
            </div>

            <!-- Digital Twin Facility Rooms -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title"><i data-lucide="map-pin" style="width: 18px; height: 18px; color: var(--primary);"></i> Digital Twin Campus Rooms</h2>
                    <span class="tc-badge tc-badge-neutral">{{ count($results['rooms'] ?? []) }} found</span>
                </div>
                <div class="tc-card-body" style="display: flex; flex-direction: column; gap: 0.75rem;">
                    @forelse($results['rooms'] as $rm)
                        <div style="padding: 0.75rem 1rem; border-radius: 10px; border: 1px solid var(--border-subtle); background: var(--bg-card-hover); display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <div style="font-weight: 700; color: var(--text-main);">{{ $rm->name }} ({{ $rm->room_number }})</div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $rm->building?->name }} &bull; Capacity: {{ $rm->capacity }} pax</div>
                            </div>
                            <span class="tc-badge tc-badge-neutral" style="text-transform: uppercase;">{{ $rm->room_type }}</span>
                        </div>
                    @empty
                        <p style="font-size: 0.82rem; color: var(--text-muted); text-align: center; padding: 1rem;">No rooms matching "{{ $query }}".</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
