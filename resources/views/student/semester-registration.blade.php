@extends('layouts.app')

@section('title', 'Semester Registration - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.82rem; color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Home</a>
                <span>/</span>
                <span style="color: var(--primary); font-weight: 600;">SEMESTER REGISTRATION</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">
                Semester Course Registration
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted);">
                Current Semester: <strong>{{ $semester?->name ?? 'N/A' }}</strong> &bull;
                Total Registered Credits: <strong>{{ number_format($totalRegisteredCredits, 1) }}</strong>
            </p>
        </div>
        <div>
            @if($registrationOpen)
                <span class="tc-badge tc-badge-success" style="padding: 0.5rem 1rem; font-size: 0.85rem;">
                    <i data-lucide="unlock" style="width: 14px; height: 14px;"></i> Registration Window OPEN
                </span>
            @else
                <span class="tc-badge tc-badge-danger" style="padding: 0.5rem 1rem; font-size: 0.85rem;">
                    <i data-lucide="lock" style="width: 14px; height: 14px;"></i> Registration CLOSED by Super Admin
                </span>
            @endif
        </div>
    </div>

    @include('student._student_selector')

    @if(!$registrationOpen)
        <div class="tc-card" style="background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.35); padding: 1.25rem; display: flex; align-items: center; gap: 1rem;">
            <div style="background: rgba(239, 68, 68, 0.15); color: #DC2626; padding: 0.7rem; border-radius: 10px;">
                <i data-lucide="shield-alert" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <h3 style="font-size: 1rem; font-weight: 700; color: #B91C1C;">Semester Registration Window is Currently Locked</h3>
                <p style="font-size: 0.85rem; color: #7F1D1D; margin-top: 0.2rem;">
                    Course addition and dropping for <strong>{{ $semester?->name ?? 'the current semester' }}</strong> have been closed by the Super Admin. Contact your Department Advisor or Registrar Office if special permission is required.
                </p>
            </div>
        </div>
    @endif

    <!-- Registered Courses Table -->
    <div class="tc-card" style="padding: 0; overflow: hidden;">
        <div style="background: #cdecf4; color: #1f6d82; padding: 0.9rem 1.25rem; font-weight: 700; display: flex; justify-content: space-between; align-items: center;">
            <span>Enrolled Courses &mdash; {{ $semester?->name ?? 'Current Semester' }}</span>
            <span>{{ $registeredCourses->count() }} Course(s) &bull; {{ number_format($totalRegisteredCredits, 1) }} Credits</span>
        </div>
        <div class="tc-table-container">
            <table class="tc-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Course Code</th>
                        <th>Course Title</th>
                        <th>Section</th>
                        <th>Instructor</th>
                        <th>Room</th>
                        <th>Credits</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($registeredCourses as $idx => $reg)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td style="font-weight: 700; color: var(--primary);">{{ $reg->course?->code }}</td>
                            <td>{{ $reg->course?->title }}</td>
                            <td><span class="tc-badge tc-badge-info">Sec {{ $reg->section?->name }}</span></td>
                            <td>{{ $reg->section?->faculty?->name ?? 'TBA' }}</td>
                            <td>{{ $reg->section?->room?->room_number ?? 'TBA' }}</td>
                            <td style="font-weight: 600;">{{ number_format((float) ($reg->course?->credit_hours ?? 0), 1) }}</td>
                            <td><span class="tc-badge tc-badge-success">{{ ucfirst($reg->status) }}</span></td>
                            <td style="text-align: right;">
                                @if($registrationOpen || $isAdminPreview)
                                    <form method="POST" action="{{ route('student.semester-registration.drop', $reg) }}" onsubmit="return confirm('Drop {{ $reg->course?->code }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tc-btn" style="padding: 0.35rem 0.7rem; font-size: 0.78rem; background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca;">
                                            Drop
                                        </button>
                                    </form>
                                @else
                                    <span style="font-size: 0.78rem; color: var(--text-muted);">Locked</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                No courses are currently registered for {{ $semester?->name ?? 'this semester' }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Available Sections for Registration -->
    <div class="tc-card" style="padding: 0; overflow: hidden;">
        <div style="background: #f8fafc; padding: 0.9rem 1.25rem; font-weight: 700; border-bottom: 1px solid var(--border-color); color: var(--text-main);">
            Available Offered Course Sections ({{ $semester?->name ?? 'Active Term' }})
        </div>
        <div class="tc-table-container">
            <table class="tc-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Title</th>
                        <th>Credits</th>
                        <th>Section</th>
                        <th>Instructor</th>
                        <th>Seats</th>
                        <th>Prerequisites</th>
                        <th style="text-align: right;">Enroll</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($availableSections as $sec)
                        @php
                            $isFull = $sec->enrolled_count >= $sec->capacity;
                            $lvl = $curriculumLevelMap[$sec->course_id] ?? null;
                            $yrLabel = $lvl ? ('Yr ' . (intdiv($lvl - 1, 3) + 1) . ' • Sem ' . ((($lvl - 1) % 3) + 1)) : null;
                        @endphp
                        <tr>
                            <td style="font-weight: 700;">
                                {{ $sec->course?->code }}
                                @if($yrLabel)
                                    <div style="font-size: 0.7rem; color: var(--primary); font-weight: 600;">{{ $yrLabel }}</div>
                                @endif
                            </td>
                            <td>{{ $sec->course?->title }}</td>
                            <td>{{ number_format((float) ($sec->course?->credit_hours ?? 0), 1) }}</td>
                            <td>Sec {{ $sec->name }}</td>
                            <td>{{ $sec->faculty?->name ?? 'TBA' }}</td>
                            <td>
                                <span class="tc-badge {{ $isFull ? 'tc-badge-danger' : 'tc-badge-info' }}">
                                    {{ $sec->enrolled_count }}/{{ $sec->capacity }}
                                </span>
                            </td>
                            <td>
                                @if($sec->course?->prerequisites->isNotEmpty())
                                    {{ $sec->course->prerequisites->pluck('code')->implode(', ') }}
                                @else
                                    <span style="color: var(--text-muted);">None</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                @if($registrationOpen || $isAdminPreview)
                                    <form method="POST" action="{{ route('student.semester-registration.register') }}">
                                        @csrf
                                        <input type="hidden" name="course_id" value="{{ $sec->course_id }}">
                                        <input type="hidden" name="section_id" value="{{ $sec->id }}">
                                        @if($isAdminPreview && $student)
                                            <input type="hidden" name="student_user_id" value="{{ $student->id }}">
                                        @endif
                                        <button type="submit" class="tc-btn tc-btn-primary" style="padding: 0.38rem 0.85rem; font-size: 0.8rem;" {{ $isFull ? 'disabled' : '' }}>
                                            {{ $isFull ? 'Section Full' : '+ Add Course' }}
                                        </button>
                                    </form>
                                @else
                                    <button type="button" class="tc-btn" disabled style="padding: 0.38rem 0.85rem; font-size: 0.8rem; opacity: 0.5; cursor: not-allowed;">
                                        Closed
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                No additional open course sections are available right now.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
