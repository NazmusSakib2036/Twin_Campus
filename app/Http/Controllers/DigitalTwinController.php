<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Campus;
use App\Models\CampusMapElement;
use App\Models\MaintenanceRequest;
use App\Models\Room;
use App\Models\RoomBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DigitalTwinController extends Controller
{
    /**
     * Interactive 2D Digital Twin Campus Map
     */
    public function index(Request $request)
    {
        $selectedCampusId = $request->query('campus_id');
        $campus = $selectedCampusId ? Campus::find($selectedCampusId) : Campus::where('is_main', true)->first();

        if (!$campus) {
            $campus = Campus::first();
        }

        $allCampuses = Campus::all();
        $buildings = $campus ? Building::where('campus_id', $campus->id)->with('rooms')->get() : collect();
        $mapElements = $campus ? CampusMapElement::where('campus_id', $campus->id)->get() : collect();

        // Campus Intelligence Summary
        $totalRooms = Room::whereIn('building_id', $buildings->pluck('id'))->count();
        $availableRooms = Room::whereIn('building_id', $buildings->pluck('id'))->where('status', 'available')->count();
        $occupiedRooms = Room::whereIn('building_id', $buildings->pluck('id'))->where('status', 'occupied')->count();
        $utilizationPct = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0;

        return view('digital-twin.index', compact(
            'campus',
            'allCampuses',
            'buildings',
            'mapElements',
            'totalRooms',
            'availableRooms',
            'occupiedRooms',
            'utilizationPct'
        ));
    }

    /**
     * Inspect individual building Digital Twin (floors, rooms, facilities, schedules)
     */
    public function building(Building $building)
    {
        $building->load(['campus', 'floors.rooms.bookings', 'maintenanceRequests.reporter']);
        return view('digital-twin.building', compact('building'));
    }

    /**
     * Book a room/lab/auditorium with conflict detection
     */
    public function bookRoom(Request $request, Room $room)
    {
        $data = $request->validate([
            'event_title' => ['required', 'string', 'max:150'],
            'event_type' => ['required', 'string', 'in:class,seminar,exam,meeting,workshop,student_club'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required'],
            'end_time' => ['required', 'after:start_time'],
            'purpose' => ['nullable', 'string'],
        ]);

        // Conflict Detection
        $conflict = RoomBooking::where('room_id', $room->id)
            ->where('booking_date', $data['booking_date'])
            ->where('status', 'approved')
            ->where(function ($q) use ($data) {
                $q->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                  ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']]);
            })
            ->exists();

        if ($conflict) {
            return back()->with('error', "Scheduling Conflict: {$room->name} is already booked for an approved event during the selected time slot.")->withInput();
        }

        RoomBooking::create([
            'room_id' => $room->id,
            'requested_by_user_id' => Auth::id(),
            'event_title' => $data['event_title'],
            'event_type' => $data['event_type'],
            'booking_date' => $data['booking_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'purpose' => $data['purpose'] ?? null,
            'status' => 'pending',
            'conflict_checked' => true,
        ]);

        return back()->with('success', "Booking request for {$room->name} submitted. Awaiting facility administrator confirmation.");
    }

    /**
     * Submit facility maintenance request
     */
    public function submitMaintenance(Request $request, Building $building)
    {
        $data = $request->validate([
            'room_id' => ['nullable', 'exists:rooms,id'],
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'in:electrical,plumbing,hvac,furniture,it_network,building'],
            'priority' => ['required', 'string', 'in:low,medium,high,emergency'],
            'description' => ['required', 'string'],
        ]);

        MaintenanceRequest::create([
            'building_id' => $building->id,
            'room_id' => $data['room_id'] ?? null,
            'reported_by_user_id' => Auth::id(),
            'title' => $data['title'],
            'category' => $data['category'],
            'priority' => $data['priority'],
            'description' => $data['description'],
            'status' => 'submitted',
        ]);

        return back()->with('success', 'Maintenance work ticket created and dispatched to campus engineering.');
    }
}
