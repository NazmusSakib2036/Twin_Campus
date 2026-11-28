@extends('layouts.app')

@section('title', 'Course Plan & Program Syllabus - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.82rem; color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Home</a>
                <span>/</span>
                <span style="color: var(--primary); font-weight: 600;">COURSE PLAN &amp; SYLLABUS</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">
                Official Degree Program Course Plan
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted);">
                Complete semester-by-semester roadmap, credit distribution, and prerequisite architecture.
            </p>
        </div>
    </div>

    @include('student._student_selector')

    <!-- Program Switcher & Summary Card -->
    <div class="tc-card" style="padding: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <form method="GET" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; flex: 1;">
            @if(request('student_id'))
                <input type="hidden" name="student_id" value="{{ request('student_id') }}">
            @endif
            <label style="font-size: 0.85rem; font-weight: 700; color: var(--text-main);">Degree Program:</label>
            <select name="program_id" onchange="this.form.submit()" class="tc-input" style="min-width: 320px; font-weight: 600;">
                @foreach($programs as $prog)
                    <option value="{{ $prog->id }}" {{ $selectedProgram?->id === $prog->id ? 'selected' : '' }}>
                        {{ $prog->code }} &mdash; {{ $prog->name }} ({{ number_format((float) $prog->total_credits, 0) }} Cr | {{ $prog->duration_semesters }} Semesters)
                    </option>
                @endforeach
            </select>
        </form>

        @if($selectedProgram)
            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                <span class="tc-badge tc-badge-primary" style="padding: 0.45rem 0.85rem;">
                    Total Credits: {{ number_format($totalMappedCredits > 0 ? $totalMappedCredits : (float) $selectedProgram->total_credits, 1) }}
                </span>
                <span class="tc-badge tc-badge-info" style="padding: 0.45rem 0.85rem;">
                    Duration: {{ $selectedProgram->duration_semesters }} Semesters
                </span>
                <span class="tc-badge tc-badge-neutral" style="padding: 0.45rem 0.85rem;">
                    {{ $selectedProgram->department?->code }}
                </span>
            </div>
        @endif
    </div>

    @if($semesterGroups->isEmpty())
        <div class="tc-card" style="padding: 2.5rem; text-align: center; color: var(--text-muted);">
            No curriculum course plan entries have been mapped for this program yet.
        </div>
    @else
        <!-- Semester-wise Course Plan Cards (Year 1..4 / Semester 1..3) -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            @foreach($semesterGroups as $group)
                <div class="tc-card" style="padding: 0; overflow: hidden;">
                    <div style="background: #cdecf4; color: #166579; padding: 0.85rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; font-weight: 700;">
                        <span style="font-size: 1.05rem;">
                            Year: {{ $group['year'] }} &nbsp;&nbsp;&bull;&nbsp;&nbsp; Semester: {{ $group['semester_in_year'] }}
                            <span style="font-size: 0.82rem; font-weight: 500; color: #1f6d82; margin-left: 0.5rem;">(Level {{ $group['level'] }})</span>
                        </span>
                        <span style="font-size: 0.88rem;">
                            Total Credit Hours: <strong>{{ number_format($group['credits'], 1) }}</strong>
                        </span>
                    </div>

                    <div class="tc-table-container">
                        <table class="tc-table" style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
                            <thead>
                                <tr>
                                    <th style="width: 140px;">Course Code</th>
                                    <th>Course Title</th>
                                    <th style="width: 110px; text-align: center;">Cr. Hours</th>
                                    <th style="width: 240px;">Pre-requisite</th>
                                    <th style="width: 120px; text-align: right;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($group['items'] as $entry)
                                    @php
                                        $c = $entry->course;
                                        $prereqList = $c?->prerequisites->pluck('code')->implode(', ') ?? '';
                                        $isPassed = $c && in_array($c->id, $passedCourseIds, true);
                                        $isEnrolled = $c && in_array($c->id, $activeCourseIds, true);
                                    @endphp
                                    @if($c)
                                    <tr>
                                        <td style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $c->code }}</td>
                                        <td style="font-weight: 500; color: var(--text-main);">
                                            {{ $c->title }}
                                            @if($c->course_type !== 'theory')
                                                <span class="tc-badge tc-badge-neutral" style="font-size: 0.68rem; margin-left: 0.35rem; text-transform: uppercase;">{{ $c->course_type }}</span>
                                            @endif
                                        </td>
                                        <td style="text-align: center; font-weight: 600;">{{ number_format((float) $c->credit_hours, 1) }}</td>
                                        <td style="font-family: monospace; font-size: 0.82rem; color: var(--text-muted);">
                                            {{ $prereqList !== '' ? $prereqList : '—' }}
                                        </td>
                                        <td style="text-align: right;">
                                            @if($isPassed)
                                                <span class="tc-badge tc-badge-success">Completed</span>
                                            @elseif($isEnrolled)
                                                <span class="tc-badge tc-badge-info">Enrolled</span>
                                            @else
                                                <span style="font-size: 0.78rem; color: var(--text-muted);">Upcoming</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endif
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr style="background: #f8fafc; font-weight: 700; border-top: 2px solid var(--border-color);">
                                    <td colspan="2" style="text-align: right; padding-right: 1rem;">Total Credit Hours</td>
                                    <td style="text-align: center; color: var(--primary);">{{ number_format($group['credits'], 1) }}</td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endforeach

            @if(in_array($selectedProgram?->code, ['BSCSE', 'ECSE'], true))
                <div class="tc-card" style="padding: 1rem 1.25rem; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 0.88rem;">
                    <strong>Note:</strong> Course no. <strong>CSE 4000 (Project and Thesis)</strong> is a <strong>4 Credit Course</strong>, which has to be completed during the period of 4<sup>th</sup> year (i.e. within the final year semesters).
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
