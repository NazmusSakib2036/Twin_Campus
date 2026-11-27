@extends('layouts.app')

@section('title', 'Courses & Student Enrollments Manager - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;" x-data="{ assignModal: false }">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Academic Oversight</span>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">Courses &amp; Enrollments</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Course Catalog, Sections &amp; Student Enrollment Oversight
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Review all active course offerings, faculty assignments, section seat utilization, and student registrations for <strong>{{ $semester?->name ?? 'Spring 2027' }}</strong>.
            </p>
        </div>

        <button type="button" @click="assignModal = true" class="tc-btn tc-btn-primary">
            <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i> Enroll Student in Course
        </button>
    </div>

    <!-- KPI Cards -->
    <div class="tc-grid tc-grid-4">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="book-open" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Active Courses</div>
                <div class="tc-stat-value">{{ $allCourses->count() }}</div>
                <div class="tc-stat-sub">Catalog subjects offered</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(13, 148, 136, 0.12); color: #0D9488;">
                <i data-lucide="grid" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Open Sections</div>
                <div class="tc-stat-value">{{ $sections->count() }}</div>
                <div class="tc-stat-sub">Allocated teaching sections</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                <i data-lucide="users" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Student Registrations</div>
                <div class="tc-stat-value">{{ $allRegistrations->count() }}</div>
                <div class="tc-stat-sub">Current semester enrollments</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: #F59E0B;">
                <i data-lucide="award" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Total Credits Registered</div>
                <div class="tc-stat-value">{{ number_format($allRegistrations->sum(fn($r) => $r->course?->credit_hours ?? 3.0), 1) }}</div>
                <div class="tc-stat-sub">Aggregate credit hours</div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="tc-card" style="padding: 1.15rem;">
        <form method="GET" action="{{ route('courses.index') }}" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <select name="department_id" class="tc-select" style="height: 36px; width: auto; font-size: 0.82rem;" onchange="this.form.submit()">
                <option value="">All Departments</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" {{ (string) $departmentId === (string) $dept->id ? 'selected' : '' }}>
                        {{ $dept->code }} &mdash; {{ $dept->name }}
                    </option>
                @endforeach
            </select>

            <input type="text" name="search" value="{{ $search }}" placeholder="Search student name, ID, or course code..." class="tc-input" style="height: 36px; flex: 1; min-width: 220px; font-size: 0.82rem;">

            <button type="submit" class="tc-btn tc-btn-primary tc-btn-sm" style="height: 36px;">
                <i data-lucide="search" style="width: 14px; height: 14px;"></i> Search
            </button>
        </form>
    </div>

    <!-- Student Course Registrations Table -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="clipboard-list" style="width: 18px; height: 18px; color: var(--primary);"></i>
                All Student Course Enrollments ({{ $allRegistrations->count() }})
            </h2>
        </div>
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Student &amp; Official ID</th>
                            <th>Course</th>
                            <th>Section</th>
                            <th>Course Faculty</th>
                            <th>Credits</th>
                            <th>Status</th>
                            <th style="text-align: right;">Inspector</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allRegistrations as $reg)
                            <tr>
                                <td>
                                    @if($reg->student)
                                        <a href="{{ route('admin.users.show', $reg->student) }}" style="font-weight: 700; color: var(--text-main);">
                                            {{ $reg->student->name }}
                                        </a>
                                        <div style="font-size: 0.72rem; font-family: monospace; color: var(--primary);">{{ $reg->student->official_id ?? $reg->student->system_id }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $reg->course?->code }}</span>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $reg->course?->title }}</div>
                                </td>
                                <td><span class="tc-badge tc-badge-info">Sec {{ $reg->section?->name ?? '01' }}</span></td>
                                <td>
                                    @if($reg->section?->faculty)
                                        <a href="{{ route('admin.users.show', $reg->section->faculty) }}" style="font-weight: 600;">
                                            {{ $reg->section->faculty->name }}
                                        </a>
                                    @else
                                        TBA
                                    @endif
                                </td>
                                <td style="font-family: monospace;">{{ number_format($reg->course?->credit_hours ?? 3.0, 1) }} CH</td>
                                <td>
                                    <span class="tc-badge tc-badge-{{ $reg->advisor_approved ? 'success' : 'warning' }}">
                                        {{ $reg->advisor_approved ? 'Enrolled & Approved' : ucfirst($reg->status) }}
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    @if($reg->student)
                                        <a href="{{ route('admin.users.show', $reg->student) }}" class="tc-btn tc-btn-outline tc-btn-sm">360° View</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                    No student course registrations found under the selected filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Course Catalog & Active Section Capacities -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="book-marked" style="width: 18px; height: 18px; color: var(--accent-success);"></i>
                University Course Catalog &amp; Teaching Sections
            </h2>
        </div>
        <div class="tc-card-body">
            <div class="tc-grid tc-grid-3">
                @foreach($allCourses as $course)
                    <div class="tc-card" style="padding: 1.25rem; border: 1px solid var(--border-subtle); background: var(--bg-card-hover);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                            <span class="tc-badge tc-badge-info" style="font-family: monospace; font-weight: 700;">{{ $course->code }}</span>
                            <span class="tc-badge tc-badge-neutral">{{ number_format($course->credit_hours, 1) }} CH</span>
                        </div>
                        <h3 style="font-size: 0.98rem; font-weight: 800; color: var(--text-main); margin-top: 0.35rem;">{{ $course->title }}</h3>
                        <p style="font-size: 0.76rem; color: var(--text-muted); margin-top: 2px;">{{ $course->department?->name ?? 'General' }}</p>

                        @if($course->sections->isNotEmpty())
                            <div style="margin-top: 0.85rem; padding-top: 0.7rem; border-top: 1px solid var(--border-subtle); display: flex; flex-direction: column; gap: 0.4rem;">
                                @foreach($course->sections as $sec)
                                    <div style="font-size: 0.76rem; display: flex; justify-content: space-between; align-items: center;">
                                        <span><strong>Sec {{ $sec->name }}</strong> &bull; {{ $sec->faculty?->name ?? 'TBA' }}</span>
                                        <span class="tc-badge tc-badge-neutral" style="font-family: monospace;">{{ $sec->enrolled_count }}/{{ $sec->capacity }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div style="margin-top: 0.85rem; padding-top: 0.7rem; border-top: 1px solid var(--border-subtle); font-size: 0.75rem; color: var(--text-muted);">
                                No sections scheduled for current semester
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Admin Assign Student Enrollment Modal -->
    <div x-show="assignModal" class="tc-modal-backdrop" style="display: none;" x-cloak>
        <div class="tc-modal" @click.outside="assignModal = false" style="max-width: 480px;">
            <div class="tc-modal-header">
                <h3 style="font-weight: 800; font-size: 1.05rem;">Enroll Student in Course Section</h3>
                <button type="button" @click="assignModal = false" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                    <i data-lucide="x" style="width: 18px; height: 18px;"></i>
                </button>
            </div>
            <form action="{{ route('courses.register') }}" method="POST">
                @csrf
                <div class="tc-modal-body" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem;">
                    <div class="tc-form-group" style="margin-bottom: 0;">
                        <label class="tc-label">Select Student <span class="required">*</span></label>
                        <select name="student_user_id" class="tc-select" required>
                            @foreach($students as $stu)
                                <option value="{{ $stu->id }}">{{ $stu->name }} ({{ $stu->official_id ?? $stu->system_id }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="tc-form-group" style="margin-bottom: 0;">
                        <label class="tc-label">Course &amp; Section <span class="required">*</span></label>
                        <select name="section_id" id="admin-section-select" class="tc-select" required onchange="document.getElementById('admin-course-id').value = this.options[this.selectedIndex].dataset.courseId">
                            @foreach($sections as $sec)
                                <option value="{{ $sec->id }}" data-course-id="{{ $sec->course_id }}">
                                    {{ $sec->course?->code }} - {{ $sec->course?->title }} (Sec {{ $sec->name }} • {{ $sec->enrolled_count }}/{{ $sec->capacity }})
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="course_id" id="admin-course-id" value="{{ $sections->first()?->course_id }}">
                    </div>
                </div>
                <div class="tc-modal-footer">
                    <button type="button" @click="assignModal = false" class="tc-btn tc-btn-outline">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-primary">Confirm Student Enrollment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
