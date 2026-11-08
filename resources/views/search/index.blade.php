@extends('layouts.app')

@section('title', 'Global Campus Search - Twin Campus')

@section('content')
<div class="space-y-6">
    <div>
        <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
            <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
            <i data-lucide="chevron-right" class="w-4 h-4"></i>
            <span>Global Search</span>
        </div>
        <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
            Campus Intelligence Search
        </h1>
        <p class="text-sm" style="color: var(--text-secondary);">
            Search across enrolled students, faculty profiles, official ID records, course catalogs, and digital twin rooms.
        </p>
    </div>

    <!-- Search Input Form -->
    <div class="tc-card p-4">
        <form action="{{ route('search') }}" method="GET" class="flex gap-3">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-muted"></i>
                <input type="text" name="q" value="{{ $query }}" placeholder="Search students, faculty, courses (e.g. CSE 101), room numbers, or official IDs..." class="form-input pl-10 text-sm">
            </div>
            <button type="submit" class="btn btn-primary px-6">
                Search
            </button>
        </form>
    </div>

    @if(empty($query))
        <div class="tc-card p-12 text-center text-muted">
            <i data-lucide="search" class="w-12 h-12 mx-auto mb-3 opacity-40"></i>
            <h3 class="text-lg font-bold text-primary">Enter a search query</h3>
            <p class="text-xs max-w-md mx-auto mt-1">
                Search by student or faculty name, institutional email, official identity sequence (TC-STU-...), course code, or building room number.
            </p>
        </div>
    @else
        <div class="text-xs font-semibold text-muted uppercase tracking-wider">
            Results matching: "<span class="text-primary">{{ $query }}</span>"
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Users Result Column -->
            <div class="tc-card p-6">
                <h2 class="text-base font-bold mb-4 flex items-center justify-between" style="color: var(--text-primary);">
                    <span class="flex items-center gap-2">
                        <i data-lucide="users" class="w-4 h-4 text-blue-500"></i>
                        People & Directory
                    </span>
                    <span class="badge badge-secondary text-2xs">{{ count($results['users'] ?? []) }} found</span>
                </h2>

                <div class="space-y-3">
                    @forelse($results['users'] as $usr)
                        <div class="p-3 rounded-xl border flex items-center justify-between" style="background: var(--bg-hover); border-color: var(--border-color);">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs" style="background: var(--brand-primary); color: #fff;">
                                    {{ strtoupper(substr($usr->name, 0, 2)) }}
                                </div>
                                <div>
                                    <h4 class="font-bold text-sm text-primary">{{ $usr->name }}</h4>
                                    <p class="text-2xs text-muted">{{ $usr->email }}</p>
                                    @if($usr->official_id)
                                        <span class="font-mono text-2xs font-semibold text-blue-500">{{ $usr->official_id }}</span>
                                    @endif
                                </div>
                            </div>
                            <span class="badge badge-secondary text-2xs uppercase">{{ $usr->account_type }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-muted py-4 text-center">No people matching "{{ $query }}".</p>
                    @endforelse
                </div>
            </div>

            <!-- Official ID Records -->
            <div class="tc-card p-6">
                <h2 class="text-base font-bold mb-4 flex items-center justify-between" style="color: var(--text-primary);">
                    <span class="flex items-center gap-2">
                        <i data-lucide="id-card" class="w-4 h-4 text-emerald-500"></i>
                        Official Identity Records
                    </span>
                    <span class="badge badge-secondary text-2xs">{{ count($results['official_ids'] ?? []) }} found</span>
                </h2>

                <div class="space-y-3">
                    @forelse($results['official_ids'] as $oid)
                        <div class="p-3 rounded-xl border flex items-center justify-between" style="background: var(--bg-hover); border-color: var(--border-color);">
                            <div>
                                <span class="font-mono font-bold text-sm text-primary">{{ $oid->official_id }}</span>
                                <p class="text-2xs text-muted">Owner: {{ $oid->user?->name }}</p>
                            </div>
                            <span class="badge badge-success text-2xs uppercase">{{ $oid->status }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-muted py-4 text-center">No official identity records found.</p>
                    @endforelse
                </div>
            </div>

            <!-- Course Catalog Results -->
            <div class="tc-card p-6">
                <h2 class="text-base font-bold mb-4 flex items-center justify-between" style="color: var(--text-primary);">
                    <span class="flex items-center gap-2">
                        <i data-lucide="book-open" class="w-4 h-4 text-amber-500"></i>
                        Course Catalog
                    </span>
                    <span class="badge badge-secondary text-2xs">{{ count($results['courses'] ?? []) }} found</span>
                </h2>

                <div class="space-y-3">
                    @forelse($results['courses'] as $crs)
                        <div class="p-3 rounded-xl border flex items-center justify-between" style="background: var(--bg-hover); border-color: var(--border-color);">
                            <div>
                                <span class="font-mono font-bold text-xs text-blue-500">{{ $crs->code }}</span>
                                <h4 class="font-bold text-sm text-primary">{{ $crs->title }}</h4>
                                <p class="text-2xs text-muted">{{ $crs->department?->name }}</p>
                            </div>
                            <span class="badge badge-info text-2xs">{{ number_format($crs->credits, 1) }} CH</span>
                        </div>
                    @empty
                        <p class="text-xs text-muted py-4 text-center">No courses matching "{{ $query }}".</p>
                    @endforelse
                </div>
            </div>

            <!-- Digital Twin Facility Rooms -->
            <div class="tc-card p-6">
                <h2 class="text-base font-bold mb-4 flex items-center justify-between" style="color: var(--text-primary);">
                    <span class="flex items-center gap-2">
                        <i data-lucide="map-pin" class="w-4 h-4 text-purple-500"></i>
                        Digital Twin Campus Rooms
                    </span>
                    <span class="badge badge-secondary text-2xs">{{ count($results['rooms'] ?? []) }} found</span>
                </h2>

                <div class="space-y-3">
                    @forelse($results['rooms'] as $rm)
                        <div class="p-3 rounded-xl border flex items-center justify-between" style="background: var(--bg-hover); border-color: var(--border-color);">
                            <div>
                                <div class="font-bold text-sm text-primary">{{ $rm->name }} ({{ $rm->room_number }})</div>
                                <p class="text-2xs text-muted">{{ $rm->building?->name }} &bull; Capacity: {{ $rm->capacity }} pax</p>
                            </div>
                            <span class="badge badge-secondary text-2xs uppercase">{{ $rm->room_type }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-muted py-4 text-center">No rooms matching "{{ $query }}".</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

