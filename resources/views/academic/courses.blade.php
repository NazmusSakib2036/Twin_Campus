@extends('layouts.app')

@section('title', 'Course Catalog & Registration - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Academic Operations</span>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Courses & Registration</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; margin-top: 0.25rem;">
                Course Catalog & Enrollment
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Active Semester: <strong>{{ $semester?->name ?? 'Spring 2027' }}</strong> &bull; Review prerequisites and manage course sections.
            </p>
        </div>
    </div>

    @if(isset($assignedCourses) || isset($teachingSections))
        @if(isset($assignedCourses))
            <div class="tc-card">
                <div class="tc-card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                    <div class="tc-card-title">
                        <i data-lucide="clipboard-list" style="width: 18px; height: 18px; color: var(--primary);"></i>
                        <span>Department &amp; Admin Allocated Courses ({{ $assignedCourses->count() }})</span>
                    </div>
                    <span class="tc-badge tc-badge-info" style="font-weight: 700;">
                        Total Assigned Load: {{ number_format($assignedCourses->sum(fn ($a) => (float) ($a->course?->credit_hours ?? 0)), 1) }} Credits
                    </span>
                </div>
                <div class="tc-card-body" style="padding: 0;">
                    @if($assignedCourses->isEmpty())
                        <div style="text-align: center; padding: 1.75rem; color: var(--text-muted); font-size: 0.88rem;">
                            No courses have been formally allocated to you by Super Admin or Department Head for {{ $semester?->name ?? 'the current semester' }}.
                        </div>
                    @else
                        <div class="tc-table-responsive">
                            <table class="tc-table">
                                <thead>
                                    <tr>
                                        <th>Course Code</th>
                                        <th>Course Title</th>
                                        <th>Credits</th>
                                        <th>Section</th>
                                        <th>Role</th>
                                        <th>Allocated By</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($assignedCourses as $asgn)
                                        <tr>
                                            <td style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $asgn->course?->code }}</td>
                                            <td style="font-weight: 600;">{{ $asgn->course?->title }}</td>
                                            <td>{{ number_format((float) ($asgn->course?->credit_hours ?? 0), 1) }} CH</td>
                                            <td><span class="tc-badge tc-badge-info">Sec {{ $asgn->section_label ?? $asgn->section?->name ?? 'All' }}</span></td>
                                            <td><span class="tc-badge tc-badge-neutral">{{ ucfirst(str_replace('-', ' ', $asgn->role_type)) }}</span></td>
                                            <td style="font-size: 0.8rem; color: var(--text-muted);">{{ $asgn->assigner?->name ?? 'Administration' }}</td>
                                            <td>
                                                @if($asgn->section_id)
                                                    <a href="{{ route('faculty.results.index', ['section_id' => $asgn->section_id]) }}" class="tc-btn tc-btn-outline tc-btn-sm">Gradebook</a>
                                                @else
                                                    <span style="font-size: 0.75rem; color: var(--text-muted);">Assigned</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- Faculty Allocated Teaching Sections -->
        <div class="tc-card">
            <div class="tc-card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div class="tc-card-title">
                    <i data-lucide="book-open" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    <span>My Allocated Teaching Sections ({{ $teachingSections->count() }})</span>
                </div>
            </div>
            <div class="tc-card-body" style="padding: 0;">
                @if($teachingSections->isEmpty())
                    <div style="text-align: center; padding: 2rem; color: var(--text-muted);">
                        No teaching sections allocated for {{ $semester?->name ?? 'this semester' }}.
                    </div>
                @else
                    <div class="tc-table-responsive">
                        <table class="tc-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Course Title</th>
                                    <th>Section</th>
                                    <th>Room</th>
                                    <th>Enrolled</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($teachingSections as $sec)
                                    <tr>
                                        <td style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $sec->course?->code }}</td>
                                        <td style="font-weight: 600;">{{ $sec->course?->title }}</td>
                                        <td><span class="tc-badge tc-badge-info">Sec {{ $sec->name }}</span></td>
                                        <td>{{ $sec->room?->room_number ?? 'TBA' }}</td>
                                        <td style="font-family: monospace;">{{ $sec->enrolled_count }} / {{ $sec->capacity }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @else
        <!-- Active Registered Courses Section -->
        <div class="tc-card">
            <div class="tc-card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div class="tc-card-title">
                    <i data-lucide="check-circle" style="width: 18px; height: 18px; color: var(--accent-success);"></i>
                    <span>My Registered Courses ({{ $userRegistrations->count() }})</span>
                </div>
                <div class="tc-badge tc-badge-info" style="font-size: 0.8rem; font-weight: 700;">
                    Total Registered Credits: {{ $userRegistrations->sum(fn($r) => $r->course->credits) }} CH
                </div>
            </div>

            <div class="tc-card-body" style="padding: 0;">
                @if($userRegistrations->isEmpty())
                    <div style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                        <i data-lucide="book-open" style="width: 40px; height: 40px; margin: 0 auto 0.5rem; opacity: 0.4;"></i>
                        <p style="font-size: 0.9rem;">You have not registered for any courses in {{ $semester?->name ?? 'this semester' }}.</p>
                        <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Browse the catalog below to select and enroll in required courses.</p>
                    </div>
                @else
                    <div class="tc-table-responsive">
                        <table class="tc-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Course Title</th>
                                    <th>Credits</th>
                                    <th>Section</th>
                                    <th>Faculty Advisor</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($userRegistrations as $reg)
                                    <tr>
                                        <td style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $reg->course->code }}</td>
                                        <td style="font-weight: 600; color: var(--text-main);">{{ $reg->course->title }}</td>
                                        <td>{{ number_format($reg->course->credits, 1) }}</td>
                                        <td><span class="tc-badge tc-badge-info">Sec {{ $reg->section?->name ?? '01' }}</span></td>
                                        <td>{{ $reg->section?->faculty?->name ?? 'TBA' }}</td>
                                        <td>
                                            @if($reg->advisor_approved)
                                                <span class="tc-badge tc-badge-success">Enrolled & Approved</span>
                                            @else
                                                <span class="tc-badge tc-badge-warning">Pending Approval</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- Full Course Catalog -->
    <div class="tc-card">
        <div class="tc-card-header">
            <div>
                <div class="tc-card-title">Department Course Catalog</div>
                <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.2rem;">Check credit weightage, syllabus requirements, and mandatory prerequisites.</p>
            </div>
        </div>

        <div class="tc-card-body">
            <div class="tc-grid tc-grid-3">
                @foreach($allCourses as $course)
                    @php
                        $isRegistered = $userRegistrations->contains('course_id', $course->id);
                    @endphp
                    <div class="tc-card" style="padding: 1.25rem; display: flex; flex-direction: column; justify-content: space-between; border: 1px solid var(--border-subtle); background: var(--bg-card);">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                <span class="tc-badge tc-badge-info" style="font-family: monospace; font-size: 0.85rem; font-weight: 700;">
                                    {{ $course->code }}
                                </span>
                                <span class="tc-badge tc-badge-neutral" style="font-size: 0.75rem;">
                                    {{ number_format($course->credits, 1) }} Credits
                                </span>
                            </div>
                            <h3 style="font-size: 1rem; font-weight: 700; color: var(--text-main); margin-top: 0.5rem; line-height: 1.3;">
                                {{ $course->title }}
                            </h3>
                            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
                                Department: {{ $course->department?->name ?? 'N/A' }}
                            </p>

                            @if($course->prerequisites->isNotEmpty())
                                <div style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); font-size: 0.75rem;">
                                    <span style="color: var(--accent-warning); font-weight: 600; display: flex; align-items: center; gap: 0.25rem;">
                                        <i data-lucide="alert-circle" style="width: 13px; height: 13px;"></i>
                                        Prerequisite(s):
                                    </span>
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.25rem; margin-top: 0.25rem;">
                                        @foreach($course->prerequisites as $prereq)
                                            <span class="tc-badge tc-badge-warning" style="font-family: monospace; font-size: 0.7rem; padding: 0.15rem 0.4rem;">
                                                {{ $prereq->code }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <div style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); font-size: 0.75rem; color: var(--text-muted);">
                                    No prerequisites required
                                </div>
                            @endif
                        </div>

                        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle);">
                            @if($isRegistered)
                                <span class="tc-badge tc-badge-success" style="display: flex; align-items: center; justify-content: center; gap: 0.35rem; width: 100%; padding: 0.5rem;">
                                    <i data-lucide="check" style="width: 14px; height: 14px;"></i> Already Enrolled
                                </span>
                            @else
                                @if(auth()->user()->isStudent())
                                    @php
                                        $firstSection = $course->relationLoaded('sections')
                                            ? $course->sections->first()
                                            : \App\Models\Section::where('course_id', $course->id)->when($semester, fn ($q) => $q->where('semester_id', $semester->id))->first();
                                    @endphp
                                    @if($firstSection)
                                        <form action="{{ route('courses.register') }}" method="POST" style="width: 100%;">
                                            @csrf
                                            <input type="hidden" name="course_id" value="{{ $course->id }}">
                                            <input type="hidden" name="section_id" value="{{ $firstSection->id }}">
                                            <button type="submit" class="tc-btn tc-btn-primary" style="width: 100%; font-size: 0.8rem; padding: 0.45rem;">
                                                Enroll in Sec {{ $firstSection->name }}
                                            </button>
                                        </form>
                                    @else
                                        <span style="font-size: 0.75rem; color: var(--text-muted); display: block; text-align: center;">No sections open</span>
                                    @endif
                                @else
                                    <span style="font-size: 0.75rem; color: var(--text-muted); display: block; text-align: center;">Institutional View</span>
                                @endif
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

