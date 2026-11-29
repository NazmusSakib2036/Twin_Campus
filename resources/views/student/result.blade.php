@extends('layouts.app')

@section('title', 'Course Result List - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Page Header & Breadcrumb (Matching Images 4 & 5) -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--text-main);">
                Course Result List
            </h1>
        </div>
        <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem; color: var(--text-muted);">
            <a href="{{ route('dashboard') }}" style="color: var(--primary); text-decoration: none;"><i data-lucide="home" style="width: 14px; height: 14px;"></i></a>
            <span>/</span>
            <span style="color: var(--primary); font-weight: 600;">COURSE RESULT</span>
            <span>/</span>
            <span>LIST</span>
        </div>
    </div>

    @include('student._student_selector')

    <!-- 3-Tab Course Result Card Container -->
    <div class="tc-card" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1.25rem;">
        <!-- Tabs matching Images 4 & 5: Academic Transcript | Semester-wise Transcript | Semester-wise Result -->
        <div style="display: flex; align-items: flex-end; gap: 0.25rem; border-bottom: 1px solid var(--border-color); flex-wrap: wrap;">
            @php
                $baseParams = array_filter(['student_id' => request('student_id')]);
                $tabStyle = fn ($isActive) => $isActive
                    ? 'display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.7rem 1.15rem; font-size: 0.88rem; font-weight: 600; color: var(--text-main); background: var(--bg-card); border: 1px solid var(--border-color); border-bottom-color: var(--bg-card); border-radius: 6px 6px 0 0; margin-bottom: -1px; text-decoration: none;'
                    : 'display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.7rem 1.15rem; font-size: 0.88rem; font-weight: 500; color: var(--text-muted); background: transparent; border: 1px solid transparent; border-radius: 6px 6px 0 0; text-decoration: none;';
            @endphp

            <a href="{{ route('student.result', array_merge($baseParams, ['tab' => 'transcript'])) }}" style="{{ $tabStyle($activeTab === 'transcript') }}">
                <i data-lucide="home" style="width: 14px; height: 14px;"></i>
                <span>Academic Transcript</span>
            </a>

            <a href="{{ route('student.result', array_merge($baseParams, ['tab' => 'sem_transcript'])) }}" style="{{ $tabStyle($activeTab === 'sem_transcript') }}">
                <i data-lucide="home" style="width: 14px; height: 14px;"></i>
                <span>Semester-wise Transcript</span>
            </a>

            <a href="{{ route('student.result', array_merge($baseParams, ['tab' => 'sem_result', 'semester_id' => $selectedSemester?->id])) }}" style="{{ $tabStyle($activeTab === 'sem_result') }}">
                <i data-lucide="home" style="width: 14px; height: 14px;"></i>
                <span>Semester-wise Result</span>
            </a>
        </div>

        <!-- TAB 1: ACADEMIC TRANSCRIPT (Matching Image 4 + Full 100-Mark Breakdown) -->
        @if($activeTab === 'transcript')
            <div style="background: #cdecf4; color: #1f6d82; padding: 0.9rem 1.25rem; border-radius: 6px; font-size: 1.15rem; font-weight: 600;">
                Transcript Copy
            </div>

            <div class="tc-table-container">
                <table class="tc-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th style="width: 130px;">Course Code</th>
                            <th>Course Title</th>
                            <th style="width: 120px;">Credit Hour</th>
                            <th style="width: 120px;">Grade Letter</th>
                            <th style="width: 120px;">Grade Point</th>
                            <th style="width: 100px;">TGP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($allResults as $idx => $res)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td style="font-weight: 600;">{{ $res->course?->code }}</td>
                                <td>{{ $res->course?->title }}</td>
                                <td>{{ number_format((float) ($res->course?->credit_hours ?? $res->credits_earned ?? 0), 1) }}</td>
                                <td style="font-weight: 700;">{{ $res->letter_grade }}</td>
                                <td>{{ number_format((float) $res->grade_point, 2) }}</td>
                                <td>{{ number_format($res->tgp, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background: #f1f5f9; font-weight: 700; border-top: 2px solid var(--border-color);">
                            <td colspan="3" style="text-align: right; padding-right: 1rem;">Total</td>
                            <td>{{ number_format($totalFullCredits, 1) }}</td>
                            <td></td>
                            <td></td>
                            <td>{{ number_format($totalFullTgp, 1) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Right-aligned Teal CGPA Pill matching Image 4 -->
            <div style="display: flex; justify-content: flex-end; margin-top: 0.25rem;">
                <div style="background: #cdecf4; color: #1f6d82; padding: 0.85rem 1.75rem; border-radius: 6px; font-size: 1.15rem; font-weight: 600;">
                    Total Credit: {{ number_format($totalCreditsEarned, 1) }} , Your CGPA:- {{ number_format($cgpa, 3) }}
                </div>
            </div>

            <!-- Detailed 100-Mark Assessment Breakdown Ledger -->
            @if($allResults->isNotEmpty())
                <div style="margin-top: 0.75rem;">
                    <div style="background: #f1f5f9; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 700; font-size: 0.92rem; color: var(--text-main); margin-bottom: 0.75rem;">
                        Complete 100-Mark Assessment Breakdown (Midterm 30 + Final 40 + Att 10 + CT 5 + Assign 5 + Pres 10)
                    </div>
                    <div class="tc-table-container">
                        <table class="tc-table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Semester</th>
                                    <th>Course</th>
                                    <th>Mid (30)</th>
                                    <th>Final (40)</th>
                                    <th>Att. (10)</th>
                                    <th>CT (5)</th>
                                    <th>Assign (5)</th>
                                    <th>Pres (10)</th>
                                    <th>Total (100)</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($allResults as $idx => $res)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td>{{ $res->semester?->name }}</td>
                                        <td><strong>{{ $res->course?->code }}</strong> &mdash; {{ $res->course?->title }}</td>
                                        <td>{{ number_format((float) $res->midterm_marks, 1) }}</td>
                                        <td>{{ number_format((float) $res->final_marks, 1) }}</td>
                                        <td>{{ number_format((float) $res->attendance_marks, 1) }}</td>
                                        <td>{{ number_format((float) $res->class_test_marks, 1) }}</td>
                                        <td>{{ number_format((float) $res->assignment_marks, 1) }}</td>
                                        <td>{{ number_format((float) $res->presentation_marks, 1) }}</td>
                                        <td style="font-weight: 700; color: var(--primary);">{{ number_format((float) $res->total_marks, 1) }}</td>
                                        <td><span class="tc-badge {{ $res->letter_grade === 'F' ? 'tc-badge-danger' : 'tc-badge-success' }}">{{ $res->letter_grade }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

        <!-- TAB 2: SEMESTER-WISE TRANSCRIPT -->
        @elseif($activeTab === 'sem_transcript')
            @forelse($semesterTranscripts as $semT)
                <div style="display: flex; flex-direction: column; gap: 0.85rem; margin-bottom: 1rem;">
                    <div style="background: #cdecf4; color: #1f6d82; padding: 0.85rem 1.25rem; border-radius: 6px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; font-size: 1.08rem; font-weight: 600;">
                        <span>Semester : {{ $semT['semester']?->name }}</span>
                        <span>Semester GPA :- {{ number_format($semT['gpa'], 3) }}</span>
                    </div>

                    <div class="tc-table-container">
                        <table class="tc-table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Course Code</th>
                                    <th>Course Title</th>
                                    <th>Credit Hour</th>
                                    <th>Grade Letter</th>
                                    <th>Grade Point</th>
                                    <th>TGP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($semT['results'] as $idx => $res)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td style="font-weight: 600;">{{ $res->course?->code }}</td>
                                        <td>{{ $res->course?->title }}</td>
                                        <td>{{ number_format((float) ($res->course?->credit_hours ?? $res->credits_earned ?? 0), 1) }}</td>
                                        <td style="font-weight: 700;">{{ $res->letter_grade }}</td>
                                        <td>{{ number_format((float) $res->grade_point, 2) }}</td>
                                        <td>{{ number_format($res->tgp, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr style="background: #f1f5f9; font-weight: 700; border-top: 2px solid var(--border-color);">
                                    <td colspan="3" style="text-align: right; padding-right: 1rem;">Total</td>
                                    <td>{{ number_format($semT['credits'], 1) }}</td>
                                    <td></td>
                                    <td></td>
                                    <td>{{ number_format($semT['tgp'], 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @empty
                <div style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                    No published semester transcripts found yet.
                </div>
            @endforelse

            <div style="display: flex; justify-content: flex-end;">
                <div style="background: #cdecf4; color: #1f6d82; padding: 0.85rem 1.75rem; border-radius: 6px; font-size: 1.15rem; font-weight: 600;">
                    Total Credit: {{ number_format($totalCreditsEarned, 1) }} , Your CGPA:- {{ number_format($cgpa, 3) }}
                </div>
            </div>

        <!-- TAB 3: SEMESTER-WISE RESULT (Matching Image 5 Dropdown + Result Table) -->
        @else
            <form method="GET" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <input type="hidden" name="tab" value="sem_result">
                @if(request('student_id'))
                    <input type="hidden" name="student_id" value="{{ request('student_id') }}">
                @endif
                <select name="semester_id" onchange="this.form.submit()" class="tc-input" style="background: #cdecf4; color: #166579; font-weight: 600; min-width: 230px; border-color: #9bd7e7;">
                    <option value="">Please Select Semester</option>
                    @foreach($semesters as $sem)
                        <option value="{{ $sem->id }}" {{ $selectedSemester?->id === $sem->id ? 'selected' : '' }}>
                            {{ $sem->name }}
                        </option>
                    @endforeach
                </select>
            </form>

            @if($selectedSemester)
                <div style="background: #cdecf4; color: #1f6d82; padding: 0.9rem 1.25rem; border-radius: 6px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; font-size: 1.15rem; font-weight: 600;">
                    <span>Semester :{{ $selectedSemester->name }}</span>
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
                                        No published course results found for {{ $selectedSemester->name }}.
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
            @endif
        @endif
    </div>

    @include('components.grading-scale-table')
</div>
@endsection
