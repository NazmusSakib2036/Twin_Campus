@extends('layouts.app')

@section('title', 'Examinations & Semester Results - Twin Campus')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Academic Operations</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Examinations & Results</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Examination Schedules & Grade Sheets
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Active Academic Session: <strong>{{ $semester?->name ?? 'Spring 2027' }}</strong> &bull; Office of the Controller of Examinations.
            </p>
        </div>
        <div>
            <a href="{{ route('academic.transcript') }}" class="btn btn-primary flex items-center gap-2 shadow-sm">
                <i data-lucide="award" class="w-4 h-4"></i>
                <span>View Official Academic Transcript</span>
            </a>
        </div>
    </div>

    <!-- Academic Standing & Performance KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(37, 99, 235, 0.1); color: var(--brand-primary);">
                <i data-lucide="trending-up" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="stat-label">Cumulative GPA (CGPA)</p>
                <h3 class="stat-value">{{ number_format($cgpa, 2) }} <span class="text-sm font-normal text-muted">/ 4.00</span></h3>
                <span class="text-xs font-semibold {{ $cgpa >= 3.0 ? 'text-emerald-500' : 'text-amber-500' }}">
                    {{ $cgpa >= 3.5 ? 'First Class Distinction' : ($cgpa >= 2.0 ? 'Good Standing' : 'Academic Probation') }}
                </span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1); color: #10B981;">
                <i data-lucide="check-circle-2" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="stat-label">Completed Credits</p>
                <h3 class="stat-value">{{ number_format($totalCredits, 1) }} <span class="text-sm font-normal text-muted">Credits</span></h3>
                <span class="text-xs text-muted">Excludes uncompleted or F grades</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(245, 158, 11, 0.1); color: #F59E0B;">
                <i data-lucide="calendar" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="stat-label">Scheduled Assessments</p>
                <h3 class="stat-value">{{ $exams->count() }}</h3>
                <span class="text-xs text-muted">Midterm & Final assessments</span>
            </div>
        </div>
    </div>

    <!-- Examination Schedule Table -->
    <div class="tc-card p-6">
        <h2 class="text-lg font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
            <i data-lucide="file-text" class="w-5 h-5 text-blue-500"></i>
            <span>Active Examination Routine ({{ $semester?->name ?? 'Current' }})</span>
        </h2>

        @if($exams->isEmpty())
            <div class="text-center py-8" style="color: var(--text-muted);">
                <i data-lucide="calendar-x" class="w-10 h-10 mx-auto mb-2 opacity-40"></i>
                <p>No examination routines have been published yet for this semester.</p>
            </div>
        @else
            <div class="table-container">
                <table class="table">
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
                                    <span class="badge {{ $exam->exam_type === 'final' ? 'badge-danger' : 'badge-info' }}">
                                        {{ ucfirst($exam->exam_type) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="font-bold" style="color: var(--text-primary);">{{ $exam->course->code }}</div>
                                    <div class="text-xs text-muted">{{ $exam->course->title }}</div>
                                </td>
                                <td>
                                    <div class="font-medium">{{ \Carbon\Carbon::parse($exam->exam_date)->format('M d, Y') }}</div>
                                    <div class="text-xs text-muted">{{ $exam->start_time }} - {{ $exam->end_time }}</div>
                                </td>
                                <td><span class="badge badge-secondary">{{ $exam->room?->room_number ?? 'Examination Hall A' }}</span></td>
                                <td class="font-mono font-bold">{{ $exam->total_marks }}</td>
                                <td class="font-mono">{{ $exam->weightage_percentage }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Official Published Grades Breakdown -->
    <div class="tc-card p-6">
        <h2 class="text-lg font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
            <i data-lucide="award" class="w-5 h-5 text-emerald-500"></i>
            <span>Published Semester Grade Sheets</span>
        </h2>

        @if($results->isEmpty())
            <div class="text-center py-8" style="color: var(--text-muted);">
                <i data-lucide="clock" class="w-10 h-10 mx-auto mb-2 opacity-40"></i>
                <p>Grades are currently being tabulated by the Examination Controller.</p>
            </div>
        @else
            <div class="table-container">
                <table class="table">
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
                                <td class="font-medium">{{ $res->semester?->name ?? 'N/A' }}</td>
                                <td>
                                    <span class="font-mono font-bold" style="color: var(--brand-primary);">{{ $res->course->code }}</span>
                                    <div class="text-xs text-muted">{{ $res->course->title }}</div>
                                </td>
                                <td>{{ number_format($res->credits_earned, 1) }}</td>
                                <td>
                                    <span class="font-bold text-sm px-2 py-0.5 rounded {{ in_array($res->letter_grade, ['A+', 'A', 'A-']) ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200' : (in_array($res->letter_grade, ['B+', 'B', 'B-']) ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200' : 'bg-rose-100 text-rose-800 dark:bg-rose-900 dark:text-rose-200') }}">
                                        {{ $res->letter_grade }}
                                    </span>
                                </td>
                                <td class="font-mono font-bold">{{ number_format($res->grade_point, 2) }}</td>
                                <td class="text-xs text-muted">{{ $res->published_at ? \Carbon\Carbon::parse($res->published_at)->format('M d, Y') : 'Official' }}</td>
                                <td><span class="badge badge-success">Verified</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

