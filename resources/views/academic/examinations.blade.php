@extends('layouts.app')

@section('title', 'Examinations & Semester Results - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Academic Operations</span>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Examinations & Results</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; margin-top: 0.25rem;">
                Examination Schedules & Grade Sheets
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Active Academic Session: <strong>{{ $semester?->name ?? 'Spring 2027' }}</strong> &bull; Office of the Controller of Examinations.
            </p>
        </div>
        <div>
            <a href="{{ route('academic.transcript') }}" class="tc-btn tc-btn-primary">
                <i data-lucide="award" style="width: 18px; height: 18px;"></i>
                <span>View Official Academic Transcript</span>
            </a>
        </div>
    </div>

    <!-- Academic Standing & Performance KPI Cards -->
    <div class="tc-grid tc-grid-3">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="trending-up" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Cumulative GPA (CGPA)</div>
                <div class="tc-stat-value">{{ number_format($cgpa, 2) }} <span style="font-size: 0.85rem; font-weight: normal; color: var(--text-muted);">/ 4.00</span></div>
                <div class="tc-stat-sub" style="color: {{ $cgpa >= 3.0 ? 'var(--accent-success)' : ($cgpa >= 2.0 ? 'var(--accent-info)' : 'var(--accent-warning)') }}; font-weight: 600;">
                    {{ $cgpa >= 3.5 ? 'First Class Distinction' : ($cgpa >= 2.0 ? 'Good Standing' : 'Academic Probation') }}
                </div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: var(--accent-success);">
                <i data-lucide="check-circle" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Completed Credits</div>
                <div class="tc-stat-value">{{ number_format($totalCredits, 1) }} <span style="font-size: 0.85rem; font-weight: normal; color: var(--text-muted);">Credits</span></div>
                <div class="tc-stat-sub">Excludes uncompleted or F grades</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: var(--accent-warning);">
                <i data-lucide="calendar" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Scheduled Assessments</div>
                <div class="tc-stat-value">{{ $exams->count() }}</div>
                <div class="tc-stat-sub">Midterm & Final assessments</div>
            </div>
        </div>
    </div>

    <!-- Examination Schedule Table -->
    <div class="tc-card">
        <div class="tc-card-header">
            <div class="tc-card-title">
                <i data-lucide="file-text" style="width: 18px; height: 18px; color: var(--primary);"></i>
                <span>Active Examination Routine ({{ $semester?->name ?? 'Current' }})</span>
            </div>
        </div>

        <div class="tc-card-body" style="padding: 0;">
            @if($exams->isEmpty())
                <div style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                    <i data-lucide="calendar-x" style="width: 40px; height: 40px; margin: 0 auto 0.5rem; opacity: 0.4;"></i>
                    <p style="font-size: 0.9rem;">No examination routines have been published yet for this semester.</p>
                </div>
            @else
                <div class="tc-table-responsive">
                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Exam Type</th>
                                <th>Course</th>
                                <th>Date & Time</th>
                                <th>Room / Hall</th>
                                <th>Total Marks</th>
                                <th>Weightage</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($exams as $exam)
                                <tr>
                                    <td>
                                        <span class="tc-badge {{ $exam->exam_type === 'final' ? 'tc-badge-danger' : 'tc-badge-info' }}">
                                            {{ ucfirst($exam->exam_type) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: var(--primary);">{{ $exam->course->code }}</div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $exam->course->title }}</div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: var(--text-main);">{{ \Carbon\Carbon::parse($exam->exam_date)->format('M d, Y') }}</div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted); font-family: monospace;">{{ $exam->start_time }} - {{ $exam->end_time }}</div>
                                    </td>
                                    <td><span class="tc-badge tc-badge-neutral">{{ $exam->room?->room_number ?? 'Examination Hall A' }}</span></td>
                                    <td style="font-family: monospace; font-weight: 700;">{{ $exam->total_marks }}</td>
                                    <td style="font-family: monospace;">{{ $exam->weightage_percentage }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Official Published Grades Breakdown -->
    <div class="tc-card">
        <div class="tc-card-header">
            <div class="tc-card-title">
                <i data-lucide="award" style="width: 18px; height: 18px; color: var(--accent-success);"></i>
                <span>Published Semester Grade Sheets</span>
            </div>
        </div>

        <div class="tc-card-body" style="padding: 0;">
            @if($results->isEmpty())
                <div style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                    <i data-lucide="clock" style="width: 40px; height: 40px; margin: 0 auto 0.5rem; opacity: 0.4;"></i>
                    <p style="font-size: 0.9rem;">Grades are currently being tabulated by the Examination Controller.</p>
                </div>
            @else
                <div class="tc-table-responsive">
                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Semester</th>
                                <th>Course</th>
                                <th>Credits</th>
                                <th>Letter Grade</th>
                                <th>Grade Point</th>
                                <th>Published Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($results as $res)
                                <tr>
                                    <td style="font-weight: 600; color: var(--text-main);">{{ $res->semester?->name ?? 'N/A' }}</td>
                                    <td>
                                        <div style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $res->course->code }}</div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $res->course->title }}</div>
                                    </td>
                                    <td>{{ number_format($res->credits_earned, 1) }}</td>
                                    <td>
                                        <span class="tc-badge {{ in_array($res->letter_grade, ['A+', 'A', 'A-']) ? 'tc-badge-success' : (in_array($res->letter_grade, ['B+', 'B', 'B-']) ? 'tc-badge-info' : 'tc-badge-danger') }}">
                                            {{ $res->letter_grade }}
                                        </span>
                                    </td>
                                    <td style="font-family: monospace; font-weight: 700;">{{ number_format($res->grade_point, 2) }}</td>
                                    <td style="font-size: 0.75rem; color: var(--text-muted);">{{ $res->published_at ? \Carbon\Carbon::parse($res->published_at)->format('M d, Y') : 'Official' }}</td>
                                    <td><span class="tc-badge tc-badge-success">Verified</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

