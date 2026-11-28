@extends('layouts.app')

@section('title', 'Course Result - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Header Bar + View Mode Switcher -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--text-main);">
                @if($viewMode === 'semester')
                    Course Result | Semester-wise List
                @else
                    Academic Result | Complete Performance Ledger (100 Marks)
                @endif
            </h1>
            <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--primary); text-decoration: none;"><i data-lucide="home" style="width: 14px; height: 14px;"></i></a>
                <span>/</span>
                <span style="color: var(--primary); font-weight: 600;">
                    {{ $viewMode === 'semester' ? 'COURSE RESULT | SEMESTER-WISE' : 'FULL RESULT LEDGER' }}
                </span>
                <span>/</span>
                <span>LIST</span>
            </div>
        </div>

        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
            <a href="{{ route('student.result', array_filter(['view' => 'full', 'student_id' => request('student_id')])) }}"
               class="tc-btn {{ $viewMode === 'full' ? 'tc-btn-primary' : 'tc-btn-outline' }}"
               style="{{ $viewMode === 'full' ? '' : 'background: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-main);' }}">
                <i data-lucide="layers" style="width: 16px; height: 16px;"></i>
                <span>Full Result (All Semesters &amp; 100 Marks)</span>
            </a>

            <a href="{{ route('student.result', array_filter(['view' => 'semester', 'semester_id' => $selectedSemester?->id, 'student_id' => request('student_id')])) }}"
               class="tc-btn {{ $viewMode === 'semester' ? 'tc-btn-primary' : 'tc-btn-outline' }}"
               style="{{ $viewMode === 'semester' ? '' : 'background: #cdecf4; border: 1px solid #9bd7e7; color: #166579; font-weight: 600;' }}">
                <i data-lucide="calendar-check" style="width: 16px; height: 16px;"></i>
                <span>Semester-wise Result</span>
            </a>
        </div>
    </div>

    @include('student._student_selector')

    @if($viewMode === 'semester')
        <!-- SEMESTER-WISE RESULT VIEW (Matching Reference Image 3) -->
        <div class="tc-card" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1.25rem;">
            <form method="GET" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <input type="hidden" name="view" value="semester">
                @if(request('student_id'))
                    <input type="hidden" name="student_id" value="{{ request('student_id') }}">
                @endif
                <select name="semester_id" onchange="this.form.submit()" class="tc-input" style="background: #cdecf4; color: #166579; font-weight: 600; min-width: 220px; border-color: #9bd7e7;">
                    @foreach($semesters as $sem)
                        <option value="{{ $sem->id }}" {{ $selectedSemester?->id === $sem->id ? 'selected' : '' }}>
                            {{ $sem->name }}
                        </option>
                    @endforeach
                </select>
                <span style="font-size: 0.85rem; color: var(--text-muted);">Cumulative CGPA: <strong>{{ number_format($cgpa, 2) }}</strong></span>
            </form>

            <div style="background: #cdecf4; color: #1f6d82; padding: 0.9rem 1.25rem; border-radius: 6px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; font-size: 1.15rem; font-weight: 600;">
                <span>Semester :{{ $selectedSemester?->name ?? 'N/A' }}</span>
                <span>Semester GPA:-{{ number_format($semesterGpa, 3) }}</span>
            </div>

            <div class="tc-table-container">
                <table class="tc-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Course Code</th>
                            <th>Course Title</th>
                            <th>Credit Hour</th>
                            <th>Letter Grade</th>
                            <th>Grade Point</th>
                            <th>TGP</th>
                            <th>Is Final</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($semesterResults as $idx => $res)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td style="font-weight: 600;">{{ $res->course?->code }}</td>
                                <td>{{ $res->course?->title }}</td>
                                <td>{{ number_format((float) ($res->course?->credit_hours ?? $res->credits_earned ?? 0), 1) }}</td>
                                <td style="font-weight: 700;">{{ $res->letter_grade }}</td>
                                <td>{{ number_format((float) $res->grade_point, 2) }}</td>
                                <td>{{ number_format($res->tgp, 2) }}</td>
                                <td>{{ $res->is_final ? 'Yes' : 'Draft' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                    No published course results found for {{ $selectedSemester?->name ?? 'this semester' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($semesterResults->isNotEmpty())
                    <tfoot>
                        <tr style="background: #f8fafc; font-weight: 700; border-top: 2px solid var(--border-color);">
                            <td colspan="3">Total</td>
                            <td>{{ number_format($semesterCredits, 1) }}</td>
                            <td></td>
                            <td></td>
                            <td>{{ number_format($semesterTgp, 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @else
        <!-- DEFAULT FULL CUMULATIVE RESULT VIEW WITH COMPLETE 100-MARK COMPONENT BREAKDOWN -->
        <div class="tc-grid tc-grid-3">
            <div class="tc-card tc-stat-card">
                <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                    <i data-lucide="award" style="width: 22px; height: 22px;"></i>
                </div>
                <div class="tc-stat-info">
                    <div class="tc-stat-label">Cumulative CGPA</div>
                    <div class="tc-stat-value">{{ number_format($cgpa, 2) }} / 4.00</div>
                </div>
            </div>

            <div class="tc-card tc-stat-card">
                <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                    <i data-lucide="book-open-check" style="width: 22px; height: 22px;"></i>
                </div>
                <div class="tc-stat-info">
                    <div class="tc-stat-label">Total Credits Earned</div>
                    <div class="tc-stat-value">{{ number_format($totalCreditsEarned, 1) }} Cr</div>
                </div>
            </div>

            <div class="tc-card tc-stat-card">
                <div class="tc-stat-icon-wrapper" style="background: rgba(14, 165, 233, 0.12); color: #0284C7;">
                    <i data-lucide="calculator" style="width: 22px; height: 22px;"></i>
                </div>
                <div class="tc-stat-info">
                    <div class="tc-stat-label">Total Grade Points (TGP)</div>
                    <div class="tc-stat-value">{{ number_format($totalFullTgp, 2) }}</div>
                </div>
            </div>
        </div>

        <div class="tc-card" style="padding: 0; overflow: hidden;">
            <div style="background: #cdecf4; color: #1f6d82; padding: 0.9rem 1.25rem; font-weight: 700; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <span>Full Result Sheet &mdash; 100% Mark Distribution (Midterm 30 + Final 40 + Att 10 + CT 5 + Assign 5 + Pres 10)</span>
                <span style="font-size: 0.85rem;">Total Courses: {{ $allResults->count() }}</span>
            </div>
            <div class="tc-table-container">
                <table class="tc-table" style="width: 100%; border-collapse: collapse; font-size: 0.88rem;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Semester</th>
                            <th>Course</th>
                            <th>Cr.</th>
                            <th>Mid (30)</th>
                            <th>Final (40)</th>
                            <th>Att. (10)</th>
                            <th>CT (5)</th>
                            <th>Assign (5)</th>
                            <th>Pres (10)</th>
                            <th>Total (100)</th>
                            <th>Grade</th>
                            <th>GP</th>
                            <th>TGP</th>
                            <th>Final?</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allResults as $idx => $res)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>{{ $res->semester?->name }}</td>
                                <td>
                                    <div style="font-weight: 700;">{{ $res->course?->code }}</div>
                                    <div style="font-size: 0.78rem; color: var(--text-muted);">{{ $res->course?->title }}</div>
                                </td>
                                <td>{{ number_format((float) ($res->course?->credit_hours ?? $res->credits_earned ?? 0), 1) }}</td>
                                <td>{{ number_format((float) $res->midterm_marks, 1) }}</td>
                                <td>{{ number_format((float) $res->final_marks, 1) }}</td>
                                <td>{{ number_format((float) $res->attendance_marks, 1) }}</td>
                                <td>{{ number_format((float) $res->class_test_marks, 1) }}</td>
                                <td>{{ number_format((float) $res->assignment_marks, 1) }}</td>
                                <td>{{ number_format((float) $res->presentation_marks, 1) }}</td>
                                <td style="font-weight: 700; color: var(--primary);">{{ number_format((float) $res->total_marks, 1) }}</td>
                                <td>
                                    <span class="tc-badge {{ $res->letter_grade === 'F' ? 'tc-badge-danger' : 'tc-badge-success' }}">
                                        {{ $res->letter_grade }}
                                    </span>
                                </td>
                                <td style="font-weight: 600;">{{ number_format((float) $res->grade_point, 2) }}</td>
                                <td>{{ number_format($res->tgp, 2) }}</td>
                                <td>{{ $res->is_final ? 'Yes' : 'Draft' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="15" style="text-align: center; padding: 2.25rem; color: var(--text-muted);">
                                    No published course results are available yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($allResults->isNotEmpty())
                    <tfoot>
                        <tr style="background: #f8fafc; font-weight: 700; border-top: 2px solid var(--border-color);">
                            <td colspan="3">Cumulative Total</td>
                            <td>{{ number_format($totalFullCredits, 1) }}</td>
                            <td colspan="7">CGPA: {{ number_format($cgpa, 2) }}</td>
                            <td></td>
                            <td></td>
                            <td>{{ number_format($totalFullTgp, 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endif

    @include('components.grading-scale-table')
</div>
@endsection
