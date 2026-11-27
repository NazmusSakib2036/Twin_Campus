@extends('layouts.app')

@section('title', 'Examination & Student Results Ledger - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Academic Oversight</span>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">Exams &amp; Student Results</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                University Examinations, Student Results &amp; Transcript Ledger
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Inspect student academic standing, course grades, CGPA rankings, and official academic transcripts for <strong>{{ $semester?->name ?? 'Spring 2027' }}</strong>.
            </p>
        </div>
    </div>

    <!-- Executive Examination KPIs -->
    <div class="tc-grid tc-grid-4">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="users" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Active Students Audited</div>
                <div class="tc-stat-value">{{ $studentResultsSummary->count() }}</div>
                <div class="tc-stat-sub">Enrolled student grade records</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                <i data-lucide="trending-up" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Campus Average CGPA</div>
                <div class="tc-stat-value">{{ number_format($avgCgpa, 2) }}</div>
                <div class="tc-stat-sub">Out of 4.00 UGC scale</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(124, 58, 237, 0.12); color: #7C3AED;">
                <i data-lucide="award" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Dean's Honors (3.50+)</div>
                <div class="tc-stat-value">{{ $honorsCount }}</div>
                <div class="tc-stat-sub">First-class distinction scholars</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: #F59E0B;">
                <i data-lucide="file-check" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Published Grade Entries</div>
                <div class="tc-stat-value">{{ $allPublishedResults->count() }}</div>
                <div class="tc-stat-sub">Verified course assessments</div>
            </div>
        </div>
    </div>

    <!-- Search Bar -->
    <div class="tc-card" style="padding: 1.15rem;">
        <form method="GET" action="{{ route('examinations.index') }}" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search student name, Official ID, or course code (e.g. CSE101)..." class="tc-input" style="height: 36px; flex: 1; min-width: 240px; font-size: 0.85rem;">
            <button type="submit" class="tc-btn tc-btn-primary tc-btn-sm" style="height: 36px;">
                <i data-lucide="search" style="width: 14px; height: 14px;"></i> Search Results
            </button>
        </form>
    </div>

    <!-- Student Results & CGPA Standing Table -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="graduation-cap" style="width: 18px; height: 18px; color: var(--primary);"></i>
                Student Cumulative Results &amp; Transcripts
            </h2>
        </div>
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Student &amp; Official ID</th>
                            <th>Department / Program</th>
                            <th>Credits Earned</th>
                            <th>CGPA</th>
                            <th>Published Course Grades</th>
                            <th style="text-align: right;">Transcript &amp; 360°</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($studentResultsSummary as $row)
                            @php $stu = $row->student; @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('admin.users.show', $stu) }}" style="font-weight: 700; color: var(--text-main);">
                                        {{ $stu->name }}
                                    </a>
                                    <div style="font-size: 0.72rem; font-family: monospace; color: var(--primary);">{{ $stu->official_id ?? $stu->system_id }}</div>
                                </td>
                                <td>
                                    <div style="font-weight: 600; font-size: 0.82rem;">{{ $stu->department?->code ?? 'GEN' }}</div>
                                    <div style="font-size: 0.72rem; color: var(--text-muted);">{{ $stu->studentProfile?->program?->code ?? 'Undergrad' }}</div>
                                </td>
                                <td style="font-family: monospace; font-weight: 700;">{{ number_format($row->earned_credits, 1) }} CH</td>
                                <td>
                                    <span style="font-family: monospace; font-weight: 900; font-size: 0.95rem; color: {{ $row->cgpa >= 3.5 ? 'var(--accent-success)' : ($row->cgpa >= 2.0 ? 'var(--primary)' : 'var(--text-muted)') }};">
                                        {{ number_format($row->cgpa, 2) }}
                                    </span>
                                    <span style="font-size: 0.72rem; color: var(--text-muted);">/ 4.00</span>
                                </td>
                                <td>
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                                        @forelse($row->results->take(4) as $res)
                                            <span class="tc-badge tc-badge-{{ in_array($res->letter_grade, ['A+', 'A', 'A-']) ? 'success' : 'info' }}" style="font-family: monospace; font-size: 0.72rem;">
                                                {{ $res->course?->code }}: {{ $res->letter_grade }} ({{ number_format($res->grade_point, 2) }})
                                            </span>
                                        @empty
                                            <span style="font-size: 0.78rem; color: var(--text-muted);">No published grades yet</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 0.4rem; flex-wrap: wrap; justify-content: flex-end;">
                                        <a href="{{ route('academic.transcript', ['student_id' => $stu->id]) }}" class="tc-btn tc-btn-primary tc-btn-sm">
                                            <i data-lucide="file-text" style="width: 13px; height: 13px;"></i> Transcript
                                        </a>
                                        <a href="{{ route('admin.users.show', $stu) }}" class="tc-btn tc-btn-outline tc-btn-sm">360°</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">No student academic records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- All Published Course Grade Sheets -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="award" style="width: 18px; height: 18px; color: var(--accent-success);"></i>
                Detailed Published Result Ledger
            </h2>
        </div>
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Semester</th>
                            <th>Total Marks</th>
                            <th>Grade</th>
                            <th>Grade Point</th>
                            <th>Published</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allPublishedResults as $res)
                            <tr>
                                <td>
                                    <div style="font-weight: 700;">{{ $res->student?->name }}</div>
                                    <div style="font-size: 0.72rem; font-family: monospace; color: var(--text-muted);">{{ $res->student?->official_id ?? $res->student?->system_id }}</div>
                                </td>
                                <td>
                                    <span style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $res->course?->code }}</span>
                                    <span style="font-size: 0.78rem; color: var(--text-muted);"> &mdash; {{ $res->course?->title }}</span>
                                </td>
                                <td>{{ $res->semester?->name ?? 'N/A' }}</td>
                                <td style="font-family: monospace;">{{ number_format($res->total_marks, 1) }}</td>
                                <td>
                                    <span class="tc-badge tc-badge-{{ in_array($res->letter_grade, ['A+', 'A', 'A-']) ? 'success' : 'info' }}">{{ $res->letter_grade }}</span>
                                </td>
                                <td style="font-family: monospace; font-weight: 700;">{{ number_format($res->grade_point, 2) }}</td>
                                <td style="font-size: 0.75rem; color: var(--text-muted);">{{ $res->published_at?->format('M d, Y') ?? 'Verified' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-muted);">No published results recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Scheduled University Exams -->
    @if($exams->isNotEmpty())
        <div class="tc-card">
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="calendar" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    Scheduled Examinations ({{ $semester?->name ?? 'Current' }})
                </h2>
            </div>
            <div class="tc-card-body" style="padding: 0;">
                <div class="tc-table-responsive">
                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Assessment Title</th>
                                <th>Type</th>
                                <th>Course</th>
                                <th>Schedule Window</th>
                                <th>Weightage</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($exams as $exam)
                                <tr>
                                    <td style="font-weight: 700;">{{ $exam->title }}</td>
                                    <td><span class="tc-badge tc-badge-{{ $exam->exam_type === 'final' ? 'danger' : 'info' }}">{{ ucfirst($exam->exam_type) }}</span></td>
                                    <td>{{ $exam->course?->code ?? 'All' }} {{ $exam->course?->title ? '— ' . $exam->course->title : '' }}</td>
                                    <td style="font-size: 0.8rem;">{{ $exam->start_date?->format('M d') }} &ndash; {{ $exam->end_date?->format('M d, Y') }}</td>
                                    <td style="font-family: monospace;">{{ number_format($exam->weightage, 0) }}%</td>
                                    <td><span class="tc-badge tc-badge-{{ $exam->is_published ? 'success' : 'neutral' }}">{{ $exam->is_published ? 'Published' : 'Scheduled' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
