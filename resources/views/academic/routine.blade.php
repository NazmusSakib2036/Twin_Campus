@extends('layouts.app')

@section('title', 'Institutional Class Routine & Room Allocation')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                {{ !empty($isAdminOversight) ? 'University Master Class Timetable & Room Schedule' : 'Institutional Class Timetable & Routine' }}
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Official Academic Schedule &bull; {{ $semester?->name ?? 'Spring 2027' }} &bull; Automated room &amp; instructor conflict detection
            </p>
        </div>

        @if(!empty($isAdminOversight) && $departments->isNotEmpty())
            <form method="GET" action="{{ route('routine.index') }}" style="display: flex; align-items: center; gap: 0.5rem;">
                <input type="hidden" name="day" value="{{ $selectedDay }}">
                <select name="department_id" class="tc-select" style="min-height: 40px; height: auto; padding: 0.45rem 2.2rem 0.45rem 0.85rem; line-height: 1.4; font-size: 0.84rem; min-width: 240px; width: auto;" onchange="this.form.submit()">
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

    <!-- Course, Room & Instructor Assignment -> Auto-Create Routine (Super Admin & Dept Head) -->
    @if(!empty($canManageRoutine) && $semester)
        @php
            $routineCoursesPayload = $assignableCourses->map(fn ($c) => [
                'id' => (int) $c->id,
                'department_id' => $c->department_id ? (int) $c->department_id : null,
                'dept_code' => $c->department?->code ?? 'CORE',
                'label' => $c->code . ' — ' . \Illuminate\Support\Str::limit($c->title, 34) . ' (' . ($c->department?->code ?? 'CORE') . ')',
            ])->values();

            $routineFacultiesPayload = $facultyUsers->map(fn ($fac) => [
                'id' => (int) $fac->id,
                'department_id' => $fac->department_id ? (int) $fac->department_id : null,
                'dept_code' => $fac->department?->code ?? 'Faculty',
                'label' => $fac->name . ' (' . ($fac->department?->code ?? 'Faculty') . ' • ' . ($fac->official_id ?? $fac->system_id) . ')',
            ])->values();
        @endphp

        <div class="tc-card"
             style="padding: 1.35rem; border: 1px solid rgba(37, 99, 235, 0.2);"
             x-data="{
                lockedDeptId: {{ $departmentId ? (int) $departmentId : 'null' }},
                lockedDeptCode: @js($selectedDepartment?->code),
                courses: @js($routineCoursesPayload),
                faculties: @js($routineFacultiesPayload),
                selectedCourseId: @js((string) old('course_id', '')),
                selectedFacultyId: @js((string) old('faculty_user_id', '')),
                activeCourse() {
                    if (!this.selectedCourseId) return null;
                    return this.courses.find(c => String(c.id) === String(this.selectedCourseId)) || null;
                },
                activeDeptId() {
                    const course = this.activeCourse();
                    return course ? course.department_id : this.lockedDeptId;
                },
                activeDeptCode() {
                    const course = this.activeCourse();
                    return course ? course.dept_code : (this.lockedDeptCode || '');
                },
                filteredFaculties() {
                    const deptId = this.activeDeptId();
                    if (!deptId) return [];
                    return this.faculties.filter(f => String(f.department_id) === String(deptId));
                },
                syncFacultyForCourse() {
                    const allowed = this.filteredFaculties();
                    if (!allowed.some(f => String(f.id) === String(this.selectedFacultyId))) {
                        this.selectedFacultyId = '';
                    }
                }
             }">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem;">
                <div>
                    <h2 style="font-size: 1.05rem; font-weight: 800; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem;">
                        <i data-lucide="calendar-plus" style="width: 18px; height: 18px; color: var(--primary);"></i>
                        Course, Instructor &amp; Room Assignment (Auto-Generates Class Routine)
                    </h2>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.15rem;">
                        Assigning a course, section, room, and time slot automatically opens registration and publishes the class routine for {{ $semester->name }}.
                    </p>
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    @if($selectedDepartment)
                        <span class="tc-badge tc-badge-info" style="white-space: nowrap;">
                            Filtered: {{ $selectedDepartment->code }} &bull; {{ $assignableCourses->count() }} {{ \Illuminate\Support\Str::plural('Course', $assignableCourses->count()) }} &bull; {{ $facultyUsers->count() }} Faculty
                        </span>
                    @else
                        <span class="tc-badge tc-badge-muted" x-show="!activeCourse()" style="white-space: nowrap;">
                            All Departments &bull; Select course to lock faculty
                        </span>
                        <span class="tc-badge tc-badge-info" x-show="activeCourse()" x-cloak style="white-space: nowrap;"
                              x-text="'Dept Scoped: ' + activeDeptCode() + ' (' + filteredFaculties().length + ' faculty)'">
                        </span>
                    @endif
                    <span class="tc-badge tc-badge-primary">{{ $semester->name }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('routine.assign') }}" style="display: flex; flex-direction: column; gap: 1rem;">
                @csrf
                <input type="hidden" name="semester_id" value="{{ $semester->id }}">

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.85rem;">
                    <div>
                        <label class="tc-label" style="font-size: 0.78rem;">Course <span class="required">*</span></label>
                        <select name="course_id" class="tc-select" x-model="selectedCourseId" @change="syncFacultyForCourse()" required>
                            <option value="">Select Course...</option>
                            @foreach($assignableCourses as $c)
                                <option value="{{ $c->id }}">
                                    {{ $c->code }} &mdash; {{ Str::limit($c->title, 34) }} ({{ $c->department?->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="tc-label" style="font-size: 0.78rem;">Section Name <span class="required">*</span></label>
                        <input type="text" name="section_name" value="A" required maxlength="20" class="tc-input" placeholder="e.g. A, B, Sec-1">
                    </div>

                    <div>
                        <label class="tc-label" style="font-size: 0.78rem;">Assigned Classroom / Lab <span class="required">*</span></label>
                        <select name="room_id" class="tc-select" required>
                            <option value="">Select Room...</option>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}">
                                    {{ $room->room_number }} &mdash; {{ $room->name }} (Cap {{ $room->capacity }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="tc-label" style="font-size: 0.78rem;">Course Instructor (Faculty) <span class="required">*</span></label>
                        <select name="faculty_user_id" class="tc-select" x-model="selectedFacultyId" required>
                            <option value=""
                                x-text="!activeDeptId()
                                    ? 'Select a Course first...'
                                    : (filteredFaculties().length ? 'Select ' + activeDeptCode() + ' Faculty...' : 'No active faculty in ' + activeDeptCode())">
                                Select Faculty...
                            </option>
                            <template x-for="fac in filteredFaculties()" :key="fac.id">
                                <option :value="String(fac.id)" x-text="fac.label"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="tc-label" style="font-size: 0.78rem;">Start Time <span class="required">*</span></label>
                        <input type="time" name="start_time" value="10:00" required class="tc-input">
                    </div>

                    <div>
                        <label class="tc-label" style="font-size: 0.78rem;">End Time <span class="required">*</span></label>
                        <input type="time" name="end_time" value="11:30" required class="tc-input">
                    </div>

                    <div>
                        <label class="tc-label" style="font-size: 0.78rem;">Seat Capacity</label>
                        <input type="number" name="capacity" value="45" min="5" max="250" class="tc-input">
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; padding-top: 0.25rem;">
                    <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 0.65rem;">
                        <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-main);">Class Days:</span>
                        @foreach($days as $d)
                            <label style="display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.82rem; padding: 0.25rem 0.55rem; border: 1px solid var(--border-color); border-radius: 6px; cursor: pointer;">
                                <input type="checkbox" name="days[]" value="{{ $d }}" {{ in_array($d, ['Sunday', 'Tuesday']) ? 'checked' : '' }}>
                                <span>{{ substr($d, 0, 3) }}</span>
                            </label>
                        @endforeach
                    </div>

                    <button type="submit" class="tc-btn tc-btn-primary">
                        <i data-lucide="sparkles" style="width: 16px; height: 16px;"></i>
                        <span>Assign &amp; Generate Routine</span>
                    </button>
                </div>
            </form>
        </div>
    @endif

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
                            <th>Day &amp; Time</th>
                            <th>Course</th>
                            <th>Section</th>
                            <th>Room / Facility</th>
                            <th>Faculty Member</th>
                            <th>Building</th>
                            @if(!empty($canManageRoutine))
                                <th style="text-align: right;">Action</th>
                            @endif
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
                                    <div style="font-weight: 700; color: var(--primary);">{{ $sch->section?->course?->code }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $sch->section?->course?->title }}</div>
                                </td>
                                <td>
                                    <span class="tc-badge tc-badge-neutral">Sec {{ $sch->section?->name }}</span>
                                </td>
                                <td>
                                    <span class="tc-badge tc-badge-info">
                                        {{ $sch->room?->name ?? ($sch->room?->room_number ? 'Room ' . $sch->room->room_number : 'TBA') }}
                                    </span>
                                </td>
                                <td>
                                    <div style="font-weight: 600;">{{ $sch->faculty?->name ?? 'Course Faculty' }}</div>
                                </td>
                                <td>
                                    <span style="font-size: 0.8rem; color: var(--text-muted);">{{ $sch->room?->building?->name ?? 'Campus Building' }}</span>
                                </td>
                                @if(!empty($canManageRoutine))
                                    <td style="text-align: right;">
                                        <form method="POST" action="{{ route('routine.schedule.destroy', $sch) }}" style="display: inline;" onsubmit="return confirm('Remove this routine slot?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm" style="color: var(--accent-danger); padding: 0.25rem 0.55rem;" title="Remove Slot">
                                                <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ !empty($canManageRoutine) ? 7 : 6 }}" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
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
