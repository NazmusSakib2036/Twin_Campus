@extends('layouts.app')

@section('title', 'Digital Twin Campus - 2D Interactive Map')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Title & Campus Selector -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                <span class="tc-badge tc-badge-info">DIGITAL TWIN ENGINE</span>
                <span class="tc-badge tc-badge-success">Recorded Telemetry Active</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                {{ $campus->name }} &bull; 2D Digital Twin
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted);">
                Click on any building to inspect floors, rooms, facilities, and live scheduled allocations.
            </p>
        </div>

        <!-- Campus Selector Dropdown -->
        <div style="display: flex; gap: 0.75rem; align-items: center;">
            <form action="{{ route('digital-twin.index') }}" method="GET" style="display: flex; align-items: center; gap: 0.5rem;">
                <select name="campus_id" class="tc-select" onchange="this.form.submit()" style="height: 38px; font-size: 0.85rem;">
                    @foreach($allCampuses as $c)
                        <option value="{{ $c->id }}" {{ $campus->id === $c->id ? 'selected' : '' }}>
                            {{ $c->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <!-- Campus Intelligence Bar -->
    <div class="tc-grid tc-grid-4">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="building-2" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Campus Buildings</div>
                <div class="tc-stat-value">{{ $buildings->count() }}</div>
                <div class="tc-stat-sub">Architectural structures</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: var(--accent-success);">
                <i data-lucide="door-open" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Available Rooms</div>
                <div class="tc-stat-value" style="color: var(--accent-success);">{{ $availableRooms }}</div>
                <div class="tc-stat-sub">Ready for bookings / study</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: var(--accent-warning);">
                <i data-lucide="users" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Occupied / In Session</div>
                <div class="tc-stat-value" style="color: var(--accent-warning);">{{ $occupiedRooms }}</div>
                <div class="tc-stat-sub">Recorded classes active</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(124, 58, 237, 0.12); color: #7C3AED;">
                <i data-lucide="pie-chart" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Facility Utilization</div>
                <div class="tc-stat-value">{{ $utilizationPct }}%</div>
                <div class="tc-stat-sub">Based on recorded schedule</div>
            </div>
        </div>
    </div>

    <!-- Map & Inspection Split View -->
    <div style="display: grid; grid-template-columns: 2.2fr 1fr; gap: 1.5rem;" @media(max-width:1024px){grid-template-columns:1fr;}>
        <!-- Interactive SVG Campus Map -->
        <div class="tc-map-container">
            <!-- Map Controls Toolbar -->
            <div class="tc-map-toolbar">
                <div style="display: flex; align-items: center; gap: 0.6rem; font-size: 0.85rem; font-weight: 700;">
                    <i data-lucide="compass" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    <span>Campus Floorplan Navigation</span>
                </div>

                <!-- Zoom Controls -->
                <div style="display: flex; gap: 0.4rem;">
                    <button type="button" onclick="window.TwinCampusMap.zoom(0.2)" class="tc-btn tc-btn-outline tc-btn-sm" title="Zoom In">
                        <i data-lucide="zoom-in" style="width: 14px; height: 14px;"></i>
                    </button>
                    <button type="button" onclick="window.TwinCampusMap.zoom(-0.2)" class="tc-btn tc-btn-outline tc-btn-sm" title="Zoom Out">
                        <i data-lucide="zoom-out" style="width: 14px; height: 14px;"></i>
                    </button>
                    <button type="button" onclick="window.TwinCampusMap.resetZoom()" class="tc-btn tc-btn-outline tc-btn-sm" title="Reset View">
                        <i data-lucide="rotate-ccw" style="width: 14px; height: 14px;"></i>
                    </button>
                </div>
            </div>

            <!-- SVG 2D Canvas -->
            <svg id="campus-2d-svg" class="tc-map-svg" viewBox="0 0 800 580" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <!-- Grid Pattern -->
                    <pattern id="campus-grid" width="40" height="40" patternUnits="userSpaceOnUse">
                        <path d="M 40 0 L 0 0 0 40" fill="none" stroke="var(--border-subtle)" stroke-width="0.8" opacity="0.6"/>
                    </pattern>
                </defs>

                <!-- Base Grounds with Grid -->
                <rect width="800" height="580" fill="var(--bg-main)" />
                <rect width="800" height="580" fill="url(#campus-grid)" />

                <g id="map-viewport" transform="scale(1.0)">
                    <!-- Campus Grounds & Landscape Elements -->
                    @foreach($mapElements as $elem)
                        @if($elem->element_type === 'walkway')
                            <rect x="{{ $elem->coordinates_data['x'] }}" y="{{ $elem->coordinates_data['y'] }}" width="{{ $elem->coordinates_data['width'] }}" height="{{ $elem->coordinates_data['height'] }}" rx="4" fill="{{ $elem->fill_color }}" opacity="0.85" />
                        @elseif($elem->element_type === 'garden' && isset($elem->coordinates_data['r']))
                            <circle cx="{{ $elem->coordinates_data['cx'] }}" cy="{{ $elem->coordinates_data['cy'] }}" r="{{ $elem->coordinates_data['r'] }}" fill="{{ $elem->fill_color }}" stroke="{{ $elem->stroke_color }}" stroke-width="2" opacity="0.8" />
                            <circle cx="{{ $elem->coordinates_data['cx'] }}" cy="{{ $elem->coordinates_data['cy'] }}" r="12" fill="#0284C7" />
                        @elseif($elem->element_type === 'garden')
                            <rect x="{{ $elem->coordinates_data['x'] }}" y="{{ $elem->coordinates_data['y'] }}" width="{{ $elem->coordinates_data['width'] }}" height="{{ $elem->coordinates_data['height'] }}" rx="8" fill="{{ $elem->fill_color }}" opacity="0.5" />
                        @elseif($elem->element_type === 'gate')
                            <rect x="{{ $elem->coordinates_data['x'] }}" y="{{ $elem->coordinates_data['y'] }}" width="{{ $elem->coordinates_data['width'] }}" height="{{ $elem->coordinates_data['height'] }}" rx="4" fill="{{ $elem->fill_color }}" stroke="{{ $elem->stroke_color }}" stroke-width="2" />
                            <text x="{{ $elem->coordinates_data['x'] + ($elem->coordinates_data['width'] / 2) }}" y="{{ $elem->coordinates_data['y'] + 19 }}" font-size="10" font-weight="700" fill="#FFFFFF" text-anchor="middle">MAIN GATE</text>
                        @endif
                    @endforeach

                    <!-- Interactive Buildings -->
                    @foreach($buildings as $bld)
                        <g class="tc-map-building"
                           data-building-id="{{ $bld->id }}"
                           data-building-code="{{ $bld->code }}"
                           data-building-name="{{ $bld->name }}"
                           data-building-floors="{{ $bld->total_floors }}"
                           data-building-use="{{ $bld->primary_use }}"
                           data-building-status="{{ $bld->status }}">
                            <!-- Building Footprint -->
                            <rect x="{{ $bld->svg_x }}"
                                  y="{{ $bld->svg_y }}"
                                  width="{{ $bld->svg_width }}"
                                  height="{{ $bld->svg_height }}"
                                  rx="10"
                                  fill="{{ $bld->svg_color }}"
                                  stroke="{{ $bld->accent_color }}"
                                  stroke-width="2"
                                  filter="drop-shadow(0 4px 6px rgba(0,0,0,0.15))" />

                            <!-- Header Bar -->
                            <rect x="{{ $bld->svg_x }}"
                                  y="{{ $bld->svg_y }}"
                                  width="{{ $bld->svg_width }}"
                                  height="26"
                                  rx="10"
                                  fill="{{ $bld->accent_color }}" />

                            <!-- Building Code Tag -->
                            <text x="{{ $bld->svg_x + 12 }}"
                                  y="{{ $bld->svg_y + 17 }}"
                                  font-size="11"
                                  font-weight="800"
                                  fill="#FFFFFF"
                                  letter-spacing="0.5">
                                {{ $bld->code }}
                            </text>

                            <!-- Status Dot -->
                            <circle cx="{{ $bld->svg_x + $bld->svg_width - 15 }}"
                                    cy="{{ $bld->svg_y + 13 }}"
                                    r="4"
                                    fill="{{ $bld->status === 'operational' ? '#34D399' : '#FBBF24' }}" />

                            <!-- Building Name Text inside card -->
                            <text x="{{ $bld->svg_x + ($bld->svg_width / 2) }}"
                                  y="{{ $bld->svg_y + ($bld->svg_height / 2) + 2 }}"
                                  font-size="11"
                                  font-weight="700"
                                  fill="#FFFFFF"
                                  text-anchor="middle"
                                  width="{{ $bld->svg_width - 20 }}">
                                {{ Str::limit($bld->name, 22) }}
                            </text>

                            <!-- Sub details -->
                            <text x="{{ $bld->svg_x + ($bld->svg_width / 2) }}"
                                  y="{{ $bld->svg_y + ($bld->svg_height / 2) + 22 }}"
                                  font-size="9"
                                  font-weight="500"
                                  fill="rgba(255,255,255,0.75)"
                                  text-anchor="middle">
                                {{ $bld->total_floors }} Floors &bull; {{ $bld->rooms->count() }} Rooms
                            </text>
                        </g>
                    @endforeach
                </g>
            </svg>
        </div>

        <!-- Right: Building Inspector Side Panel -->
        <div id="building-inspector-panel">
            @php $firstBld = $buildings->first(); @endphp
            @if($firstBld)
                <div class="tc-card">
                    <div class="tc-card-header">
                        <h3 class="tc-card-title">
                            <span class="tc-badge tc-badge-{{ $firstBld->status === 'operational' ? 'success' : 'warning' }}">
                                {{ strtoupper($firstBld->status) }}
                            </span>
                            {{ $firstBld->name }}
                        </h3>
                    </div>
                    <div class="tc-card-body">
                        <div style="margin-bottom: 1rem;">
                            <div style="font-size: 0.8rem; color: var(--text-muted); font-weight: 600;">BUILDING IDENTIFIER</div>
                            <div style="font-size: 1.1rem; font-weight: 700; color: var(--primary);">{{ $firstBld->code }}</div>
                        </div>

                        <p style="font-size: 0.825rem; color: var(--text-muted); line-height: 1.5; margin-bottom: 1.25rem;">
                            {{ $firstBld->description }}
                        </p>

                        <div class="tc-grid tc-grid-2" style="margin-bottom: 1.5rem;">
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">TOTAL FLOORS</div>
                                <div style="font-weight: 700;">{{ $firstBld->total_floors }} Levels</div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">TOTAL ROOMS</div>
                                <div style="font-weight: 700;">{{ $firstBld->rooms->count() }} Facilities</div>
                            </div>
                        </div>

                        <a href="{{ route('digital-twin.building', $firstBld) }}" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center;">
                            Inspect Digital Twin Rooms & Schedules &rarr;
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        window.TwinCampusMap.init('campus-2d-svg', 'building-inspector-panel');
    });
</script>
@endpush
@endsection

