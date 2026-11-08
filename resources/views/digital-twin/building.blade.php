@extends('layouts.app')

@section('title', 'Digital Twin - ' . $building->name)

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;" x-data="{ selectedRoom: null, bookingModal: false, maintenanceModal: false }">
    <!-- Header with Breadcrumbs & Action -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <a href="{{ route('digital-twin.index') }}" class="tc-btn tc-btn-outline tc-btn-sm">
                <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Campus Map
            </a>
            <div>
                <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main);">
                    {{ $building->name }} ({{ $building->code }})
                </h1>
                <div style="font-size: 0.8rem; color: var(--text-muted);">
                    {{ $building->campus->name }} &bull; {{ $building->total_floors }} Levels &bull; {{ $building->rooms->count() }} Classrooms & Laboratories
                </div>
            </div>
        </div>

        <div style="display: flex; gap: 0.75rem;">
            <button type="button" @click="maintenanceModal = true" class="tc-btn tc-btn-outline">
                <i data-lucide="wrench" style="width: 16px; height: 16px;"></i> Report Facility Issue
            </button>
        </div>
    </div>

    <!-- Floors & Rooms Section -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        @forelse($building->floors as $floor)
            <div class="tc-card">
                <div class="tc-card-header" style="background: var(--bg-card-hover);">
                    <h2 class="tc-card-title" style="font-size: 1rem;">
                        <i data-lucide="layers" style="width: 18px; height: 18px; color: var(--primary);"></i>
                        Level {{ $floor->floor_number }}: {{ $floor->floor_name }}
                    </h2>
                    <span class="tc-badge tc-badge-neutral">{{ $floor->rooms->count() }} Rooms</span>
                </div>
                <div class="tc-card-body">
                    <div class="tc-grid tc-grid-3">
                        @forelse($floor->rooms as $rm)
                            <div class="tc-card" style="border: 1px solid var(--border-subtle); background: var(--bg-card);">
                                <div class="tc-card-body" style="padding: 1.25rem;">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                                        <div>
                                            <div style="font-size: 1.1rem; font-weight: 800; color: var(--primary);">{{ $rm->room_number }}</div>
                                            <div style="font-size: 0.85rem; font-weight: 600;">{{ $rm->name ?? 'Classroom' }}</div>
                                        </div>
                                        @if($rm->status === 'available')
                                            <span class="tc-badge tc-badge-success">Available</span>
                                        @elseif($rm->status === 'occupied')
                                            <span class="tc-badge tc-badge-warning">In Session</span>
                                        @else
                                            <span class="tc-badge tc-badge-neutral">{{ ucfirst($rm->status) }}</span>
                                        @endif
                                    </div>

                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.75rem;">
                                        <div>Capacity: <strong>{{ $rm->capacity }} Seated</strong> &bull; Recorded: <strong>{{ $rm->current_occupancy_estimate }} Present</strong></div>
                                    </div>

                                    <!-- Facility Badges -->
                                    @if(!empty($rm->facilities))
                                        <div style="display: flex; flex-wrap: wrap; gap: 0.35rem; margin-bottom: 1rem;">
                                            @foreach($rm->facilities as $fac)
                                                <span class="tc-badge tc-badge-neutral" style="font-size: 0.65rem;">{{ $fac }}</span>
                                            @endforeach
                                        </div>
                                    @endif

                                    <!-- Quick Action -->
                                    <button type="button" @click="selectedRoom = {{ json_encode($rm) }}; bookingModal = true;" class="tc-btn tc-btn-primary tc-btn-sm" style="width: 100%; justify-content: center;">
                                        <i data-lucide="calendar-plus" style="width: 14px; height: 14px;"></i> Request Room Booking
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div style="grid-column: 1 / -1; color: var(--text-muted); font-size: 0.85rem; padding: 1rem;">
                                No rooms cataloged on this floor level.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        @empty
            <div class="tc-card">
                <div class="tc-card-body" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                    No architectural floor plans registered for this structure.
                </div>
            </div>
        @endforelse
    </div>

    <!-- Room Booking Modal -->
    <div x-show="bookingModal" class="tc-modal-backdrop" style="display: none;">
        <div class="tc-modal" @click.outside="bookingModal = false">
            <div class="tc-modal-header">
                <h3 style="font-weight: 700; font-size: 1.1rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i data-lucide="calendar" style="width: 20px; height: 20px; color: var(--primary);"></i>
                    Book Facility: <span x-text="selectedRoom?.name || selectedRoom?.room_number"></span>
                </h3>
                <button type="button" @click="bookingModal = false" style="background: none; border: none; cursor: pointer;">
                    <i data-lucide="x" style="width: 20px; height: 20px;"></i>
                </button>
            </div>
            <form :action="'/campus/room/' + (selectedRoom?.id || '') + '/book'" method="POST">
                @csrf
                <div class="tc-modal-body">
                    <div class="tc-form-group">
                        <label class="tc-label">Event Title <span class="required">*</span></label>
                        <input type="text" name="event_title" required class="tc-input" placeholder="e.g. AI Research Colloquium / IEEE Workshop">
                    </div>

                    <div class="tc-grid tc-grid-2">
                        <div class="tc-form-group">
                            <label class="tc-label">Event Category <span class="required">*</span></label>
                            <select name="event_type" required class="tc-select">
                                <option value="seminar">Academic Seminar</option>
                                <option value="workshop">Technical Workshop</option>
                                <option value="meeting">Faculty Meeting</option>
                                <option value="student_club">Student Activity</option>
                                <option value="exam">Examination Session</option>
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Booking Date <span class="required">*</span></label>
                            <input type="date" name="booking_date" required class="tc-input" value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Start Time <span class="required">*</span></label>
                            <input type="time" name="start_time" required class="tc-input" value="14:00">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">End Time <span class="required">*</span></label>
                            <input type="time" name="end_time" required class="tc-input" value="16:00">
                        </div>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Purpose & Special Audio/Visual Requirements</label>
                        <textarea name="purpose" class="tc-textarea" rows="2" placeholder="Describe event requirements..."></textarea>
                    </div>
                </div>
                <div class="tc-modal-footer">
                    <button type="button" @click="bookingModal = false" class="tc-btn tc-btn-outline">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-primary">Submit Booking Request</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Maintenance Ticket Modal -->
    <div x-show="maintenanceModal" class="tc-modal-backdrop" style="display: none;">
        <div class="tc-modal" @click.outside="maintenanceModal = false">
            <div class="tc-modal-header">
                <h3 style="font-weight: 700; font-size: 1.1rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i data-lucide="wrench" style="width: 20px; height: 20px; color: var(--accent-warning);"></i>
                    Report Facility Maintenance Issue
                </h3>
                <button type="button" @click="maintenanceModal = false" style="background: none; border: none; cursor: pointer;">
                    <i data-lucide="x" style="width: 20px; height: 20px;"></i>
                </button>
            </div>
            <form action="{{ route('digital-twin.maintenance', $building) }}" method="POST">
                @csrf
                <div class="tc-modal-body">
                    <div class="tc-form-group">
                        <label class="tc-label">Issue Title <span class="required">*</span></label>
                        <input type="text" name="title" required class="tc-input" placeholder="e.g. Projector HDMI port broken / AC unit leaking">
                    </div>

                    <div class="tc-grid tc-grid-2">
                        <div class="tc-form-group">
                            <label class="tc-label">Category <span class="required">*</span></label>
                            <select name="category" required class="tc-select">
                                <option value="electrical">Electrical & Lighting</option>
                                <option value="hvac">Air Conditioning & Ventilation</option>
                                <option value="it_network">IT & Network Infrastructure</option>
                                <option value="plumbing">Plumbing & Sanitation</option>
                                <option value="furniture">Furniture & Fixtures</option>
                                <option value="building">Doors / Structural</option>
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Priority <span class="required">*</span></label>
                            <select name="priority" required class="tc-select">
                                <option value="low">Low Priority</option>
                                <option value="medium" selected>Medium Priority</option>
                                <option value="high">High Priority</option>
                                <option value="emergency">Emergency (Interferes with Class)</option>
                            </select>
                        </div>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Select Room (Optional)</label>
                        <select name="room_id" class="tc-select">
                            <option value="">General Building Common Area</option>
                            @foreach($building->rooms as $rm)
                                <option value="{{ $rm->id }}">Room {{ $rm->room_number }} ({{ $rm->name ?? 'Classroom' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Detailed Description <span class="required">*</span></label>
                        <textarea name="description" required class="tc-textarea" placeholder="Detail the physical fault and location..."></textarea>
                    </div>
                </div>
                <div class="tc-modal-footer">
                    <button type="button" @click="maintenanceModal = false" class="tc-btn tc-btn-outline">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-primary">Dispatch Maintenance Work Order</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

