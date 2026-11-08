@extends('layouts.app')

@section('title', 'Campus Facilities & Operations - Twin Campus')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Estate & Facilities</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Operations Center</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Campus Estate & Physical Infrastructure
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Manage university buildings, room scheduling conflicts, and maintenance work orders.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('digital-twin.index') }}" class="btn btn-primary flex items-center gap-2 shadow-sm">
                <i data-lucide="box" class="w-4 h-4"></i>
                <span>Open 2D Digital Twin Visualizer</span>
            </a>
        </div>
    </div>

    <!-- Buildings Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($buildings as $b)
            <div class="tc-card p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="font-mono text-xs font-bold text-muted">{{ $b->code }}</span>
                        <h3 class="font-bold text-base text-primary mt-0.5">{{ $b->name }}</h3>
                        <p class="text-xs text-muted mt-1">{{ $b->floors->count() }} Floors &bull; {{ $b->rooms->count() }} Managed Rooms</p>
                    </div>
                    <span class="badge badge-success text-2xs uppercase">Operational</span>
                </div>
                <div class="mt-4 pt-3 border-t flex items-center justify-between text-xs" style="border-color: var(--border-color);">
                    <span class="text-muted">Total Seating: {{ $b->rooms->sum('capacity') }} pax</span>
                    <a href="{{ route('digital-twin.building', $b) }}" class="text-blue-500 font-semibold hover:underline">
                        Inspect Floors &rarr;
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Room Booking Approvals -->
    <div class="tc-card p-6">
        <h2 class="text-lg font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
            <i data-lucide="calendar" class="w-5 h-5 text-blue-500"></i>
            <span>Pending Room Reservation Requests</span>
        </h2>

        @if($pendingBookings->isEmpty())
            <div class="text-center py-6 text-muted text-sm">
                <i data-lucide="check-circle" class="w-8 h-8 mx-auto mb-2 text-emerald-500 opacity-60"></i>
                <p>No pending room reservations requiring clearance.</p>
            </div>
        @else
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Event Title</th>
                            <th>Venue / Room</th>
                            <th>Time Schedule</th>
                            <th>Requested By</th>
                            <th>Purpose</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingBookings as $bk)
                            <tr>
                                <td class="font-bold">{{ $bk->event_title }}</td>
                                <td>
                                    <div class="font-medium">{{ $bk->room?->name }} ({{ $bk->room?->room_number }})</div>
                                    <div class="text-xs text-muted">{{ $bk->room?->building?->name }}</div>
                                </td>
                                <td>
                                    <div class="font-medium">{{ \Carbon\Carbon::parse($bk->start_time)->format('M d, Y') }}</div>
                                    <div class="text-xs text-muted">{{ \Carbon\Carbon::parse($bk->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($bk->end_time)->format('h:i A') }}</div>
                                </td>
                                <td>{{ $bk->requester?->name }}</td>
                                <td class="text-xs text-muted max-w-xs truncate">{{ $bk->purpose }}</td>
                                <td class="text-right">
                                    <form action="{{ route('admin.facilities.approve-booking', $bk) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn btn-primary text-xs py-1 px-3">
                                            Approve Booking
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Active Facilities Maintenance Tickets -->
    <div class="tc-card p-6">
        <h2 class="text-lg font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
            <i data-lucide="wrench" class="w-5 h-5 text-amber-500"></i>
            <span>Active Maintenance Work Orders</span>
        </h2>

        @if($maintenanceTickets->isEmpty())
            <div class="text-center py-6 text-muted text-sm">
                <p>All facility assets operating at peak health. No active work orders.</p>
            </div>
        @else
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Ticket #</th>
                            <th>Facility Location</th>
                            <th>Category</th>
                            <th>Issue Description</th>
                            <th>Priority</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($maintenanceTickets as $tkt)
                            <tr>
                                <td class="font-mono text-xs font-bold text-muted">{{ $tkt->ticket_number }}</td>
                                <td>
                                    <div class="font-medium">{{ $tkt->building?->name }}</div>
                                    <div class="text-xs text-muted">{{ $tkt->room?->room_number ?? 'General Facility' }}</div>
                                </td>
                                <td><span class="badge badge-secondary uppercase text-2xs">{{ $tkt->category }}</span></td>
                                <td class="text-xs text-muted max-w-sm truncate">{{ $tkt->description }}</td>
                                <td>
                                    <span class="badge {{ $tkt->priority === 'urgent' ? 'badge-danger' : ($tkt->priority === 'medium' ? 'badge-warning' : 'badge-info') }} text-2xs uppercase">
                                        {{ $tkt->priority }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge {{ $tkt->status === 'resolved' ? 'badge-success' : 'badge-warning' }} text-2xs uppercase">
                                        {{ $tkt->status }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
