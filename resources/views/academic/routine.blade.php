@extends('layouts.app')

@section('title', 'Institutional Class Routine')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                {{ !empty($isAdminOversight) ? 'University Master Class Timetable & Room Schedule' : 'Institutional Class Timetable & Routine' }}
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Official Academic Schedule &bull; {{ $semester?->name ?? 'Spring 2027' }} &bull; Conflict-checked timetable
            </p>
        </div>

        @if(!empty($isAdminOversight) && $departments->isNotEmpty())
            <form method="GET" action="{{ route('routine.index') }}" style="display: flex; align-items: center; gap: 0.5rem;">
                <input type="hidden" name="day" value="{{ $selectedDay }}">
                <select name="department_id" class="tc-select" style="height: 36px; font-size: 0.82rem; width: auto;" onchange="this.form.submit()">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ (string) ($departmentId ?? '') === (string) $dept->id ? 'selected' : '' }}>
                            {{ $dept->code }} &mdash; {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <!-- Day Navigation Filter Pills -->
    <div style="display: flex; gap: 0.5rem; overflow-x: auto; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
        <a href="{{ route('routine.index', ['day' => 'all', 'department_id' => $departmentId ?? null]) }}" class="tc-btn {{ $selectedDay === 'all' ? 'tc-btn-primary' : 'tc-btn-outline' }} tc-btn-sm">
            All Days
        </a>
        @foreach($days as $day)
            <a href="{{ route('routine.index', ['day' => $day, 'department_id' => $departmentId ?? null]) }}" class="tc-btn {{ $selectedDay === $day ? 'tc-btn-primary' : 'tc-btn-outline' }} tc-btn-sm">
                {{ $day }}
            </a>
        @endforeach
    </div>

    <!-- Routine Schedule Cards -->
    <div class="tc-card">
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Day & Time</th>
                            <th>Course</th>
                            <th>Section</th>
                            <th>Room / Facility</th>
                            <th>Faculty Member</th>
                            <th>Building</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($schedules as $sch)
                            <tr>
                                <td>
                                    <div style="font-weight: 700; color: var(--text-main);">{{ $sch->day_of_week }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); font-family: monospace;">
                                        {{ Carbon\Carbon::parse($sch->start_time)->format('g:i A') }} - {{ Carbon\Carbon::parse($sch->end_time)->format('g:i A') }}
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: var(--primary);">{{ $sch->section->course->code }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $sch->section->course->title }}</div>
                                </td>
                                <td>
                                    <span class="tc-badge tc-badge-neutral">Sec {{ $sch->section->name }}</span>
                                </td>
                                <td>
                                    <span class="tc-badge tc-badge-info">{{ $sch->room->name ?? 'Room ' . $sch->room->room_number }}</span>
                                </td>
                                <td>
                                    <div style="font-weight: 600;">{{ $sch->faculty->name ?? 'Course Faculty' }}</div>
                                </td>
                                <td>
                                    <span style="font-size: 0.8rem; color: var(--text-muted);">{{ $sch->room->building->name ?? 'Campus Building' }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                    No lectures scheduled for this selection.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

