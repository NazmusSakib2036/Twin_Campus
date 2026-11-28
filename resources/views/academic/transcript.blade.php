@extends('layouts.app')

@section('title', 'Official Academic Transcript - ' . $user->name)

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;" class="no-print">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">
                <a href="{{ route('examinations.index') }}" style="color: var(--text-muted); text-decoration: none;">Examinations & Results</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Official Academic Transcript</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; margin-top: 0.25rem;">
                Academic Transcript & Grade Record
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Office of the Controller of Examinations &bull; Verification Token: <span style="font-family: monospace;">{{ substr($transcript->qr_code_token, 0, 16) }}</span>
            </p>
        </div>
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <button onclick="window.print()" class="tc-btn tc-btn-primary">
                <i data-lucide="printer" style="width: 18px; height: 18px;"></i>
                <span>Print Official Transcript</span>
            </button>
        </div>
    </div>

    <!-- Printable Official Document Container -->
    <div class="tc-card" style="padding: 2.5rem; max-width: 900px; margin: 0 auto; width: 100%; border: 1px solid var(--border-subtle); background: var(--bg-card);">
        <!-- University Official Header -->
        <div style="text-align: center; padding-bottom: 1.5rem; border-bottom: 2px solid var(--border-subtle);">
            <div style="display: inline-flex; align-items: center; justify-content: center; width: 56px; height: 56px; border-radius: 14px; margin-bottom: 0.75rem; background: var(--primary); color: #fff;">
                <i data-lucide="graduation-cap" style="width: 32px; height: 32px;"></i>
            </div>
            <h1 style="font-size: 1.75rem; font-weight: 900; letter-spacing: 0.05em; text-transform: uppercase; color: var(--primary);">
                TWIN CAMPUS UNIVERSITY
            </h1>
            <p style="font-size: 0.75rem; font-weight: 600; letter-spacing: 0.1em; text-transform: uppercase; color: var(--text-muted); margin-top: 0.25rem;">
                Office of the Controller of Examinations & Academic Records
            </p>
            <div style="margin-top: 0.75rem; display: inline-block; padding: 0.35rem 1rem; border-radius: 6px; border: 1px solid var(--border-subtle); font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; background: var(--bg-hover); color: var(--text-main);">
                Official Transcript of Academic Record
            </div>
        </div>

        <!-- Student & Program Metadata Grid -->
        <div class="tc-grid tc-grid-4" style="margin: 1.5rem 0; padding: 1.25rem; border-radius: 10px; background: var(--bg-hover); border: 1px solid var(--border-subtle); font-size: 0.8rem;">
            <div>
                <span style="color: var(--text-muted); display: block;">Student Full Name:</span>
                <strong style="font-size: 0.9rem; color: var(--text-main); display: block; margin-top: 0.2rem;">{{ $user->name }}</strong>
            </div>
            <div>
                <span style="color: var(--text-muted); display: block;">Official University ID:</span>
                <strong style="font-size: 0.9rem; color: var(--primary); font-family: monospace; display: block; margin-top: 0.2rem;">{{ $user->official_id ?? 'PENDING' }}</strong>
            </div>
            <div>
                <span style="color: var(--text-muted); display: block;">Degree Program:</span>
                <strong style="color: var(--text-main); display: block; margin-top: 0.2rem;">{{ $user->studentProfile?->program?->name ?? 'Bachelor of Science' }}</strong>
            </div>
            <div>
                <span style="color: var(--text-muted); display: block;">Date of Issue:</span>
                <strong style="color: var(--text-main); display: block; margin-top: 0.2rem;">{{ \Carbon\Carbon::parse($transcript->issued_at)->format('M d, Y') }}</strong>
            </div>
        </div>

        <!-- Academic Performance Summary -->
        <div class="tc-grid tc-grid-4" style="margin-bottom: 2rem;">
            <div class="tc-card tc-stat-card">
                <div>
                    <div class="tc-stat-label">Cumulative GPA</div>
                    <div class="tc-stat-value" style="color: var(--primary);">{{ number_format($transcript->cumulative_gpa ?? $cgpa, 2) }}</div>
                </div>
            </div>
            <div class="tc-card tc-stat-card">
                <div>
                    <div class="tc-stat-label">Total Credits Earned</div>
                    <div class="tc-stat-value">{{ number_format($transcript->total_credits_earned ?? $totalCredits, 1) }}</div>
                </div>
            </div>
            <div class="tc-card tc-stat-card">
                <div>
                    <div class="tc-stat-label">Total Points</div>
                    <div class="tc-stat-value">{{ number_format($totalGradePoints ?? 0, 1) }}</div>
                </div>
            </div>
            <div class="tc-card tc-stat-card">
                <div>
                    <div class="tc-stat-label">Academic Standing</div>
                    <div class="tc-stat-sub" style="font-size: 0.9rem; font-weight: 700; color: {{ ($transcript->academic_standing ?? 'Good Standing') === 'Good Standing' ? 'var(--accent-success)' : 'var(--accent-warning)' }};">
                        {{ $transcript->academic_standing ?? 'Good Standing' }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabulated Grades by Semester -->
        <div style="margin-bottom: 2rem;">
            <h2 style="font-size: 1.1rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.75rem;">
                Completed Coursework & Evaluated Grades
            </h2>
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Semester</th>
                            <th>Course Code</th>
                            <th>Course Title</th>
                            <th>Credits</th>
                            <th>Grade</th>
                            <th>Grade Point</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($results as $res)
                            <tr>
                                <td>{{ $res->semester?->name ?? 'N/A' }}</td>
                                <td style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $res->course->code }}</td>
                                <td>{{ $res->course->title }}</td>
                                <td>{{ number_format($res->credits_earned, 1) }}</td>
                                <td>
                                    <span class="tc-badge {{ in_array($res->letter_grade, ['A+', 'A', 'A-']) ? 'tc-badge-success' : 'tc-badge-info' }}">
                                        {{ $res->letter_grade }}
                                    </span>
                                </td>
                                <td style="font-family: monospace; font-weight: 700;">{{ number_format($res->grade_point, 2) }}</td>
                                <td><span class="tc-badge tc-badge-success">Passed</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                    No officially published semester grades recorded.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Official UGC Uniform Grading System Legend -->
        <div style="margin-bottom: 1.5rem; padding: 0.9rem 1rem; border: 1px solid var(--border-subtle); border-radius: 8px; background: var(--bg-hover); font-size: 0.74rem;">
            <strong style="display: block; margin-bottom: 0.45rem; color: var(--text-main);">Official UGC Grading Scale (Out of 100 Marks):</strong>
            <div style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 0.35rem 0.75rem; font-family: monospace; color: var(--text-muted);">
                <span>80-100: <strong>A+</strong> (4.00)</span>
                <span>75-79: <strong>A</strong> (3.75)</span>
                <span>70-74: <strong>A-</strong> (3.50)</span>
                <span>65-69: <strong>B+</strong> (3.25)</span>
                <span>60-64: <strong>B</strong> (3.00)</span>
                <span>55-59: <strong>B-</strong> (2.75)</span>
                <span>50-54: <strong>C+</strong> (2.50)</span>
                <span>45-49: <strong>C</strong> (2.25)</span>
                <span>40-44: <strong>D</strong> (2.00)</span>
                <span>00-39: <strong>F</strong> (0.00)</span>
            </div>
        </div>

        <!-- Document Security & Digital Authentication Section -->
        <div style="display: flex; justify-content: space-between; align-items: flex-end; padding-top: 1.5rem; border-top: 2px solid var(--border-subtle); margin-top: 2rem;">
            <div>
                <p style="font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.5rem;">
                    Institutional Security Cryptographic Seal:
                </p>
                <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.75rem; font-family: monospace; color: var(--text-muted);">
                    <i data-lucide="shield-check" style="width: 16px; height: 16px; color: var(--accent-success);"></i>
                    <span>SHA-256: {{ $transcript->qr_code_token }}</span>
                </div>
            </div>

            <div style="text-align: center;">
                <div style="width: 140px; border-bottom: 1px solid var(--text-muted); margin-bottom: 0.25rem;"></div>
                <p style="font-size: 0.75rem; font-weight: 700; color: var(--text-main);">Controller of Examinations</p>
                <p style="font-size: 0.7rem; color: var(--text-muted);">Twin Campus Central Registry</p>
            </div>
        </div>
    </div>
</div>
@endsection
