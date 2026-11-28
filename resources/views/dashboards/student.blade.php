@extends('layouts.app')

@section('title', 'Student Academic Portal')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Profile Status Alert Banner if not verified -->
    @if(!auth()->user()->isProfileApproved())
        <div class="tc-card" style="border-left: 5px solid var(--accent-warning); background: var(--bg-card);">
            <div class="tc-card-body" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; padding: 1.25rem 1.5rem;">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--accent-warning-bg); color: var(--accent-warning); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i data-lucide="shield-alert" style="width: 24px; height: 24px;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 1rem;">
                            Profile Status: 
                            @if(auth()->user()->profile_completion_status === 'submitted')
                                <span class="tc-badge tc-badge-info">Under Administrative Review</span>
                            @elseif(auth()->user()->profile_completion_status === 'correction_required')
                                <span class="tc-badge tc-badge-danger">Correction Requested by Administrator</span>
                            @else
                                <span class="tc-badge tc-badge-warning">Incomplete Profile</span>
                            @endif
                        </div>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.2rem;">
                            Official Student ID and Digital ID Card are issued automatically once your profile is verified and approved.
                        </p>
                    </div>
                </div>
                <div>
                    @if(auth()->user()->profile_completion_status === 'correction_required')
                        <a href="{{ route('profile.correction') }}" class="tc-btn tc-btn-danger">
                            <i data-lucide="edit-3" style="width: 16px; height: 16px;"></i> Complete Required Corrections
                        </a>
                    @elseif(!auth()->user()->isProfileApproved() && auth()->user()->profile_completion_status !== 'submitted')
                        <a href="{{ route('profile.edit') }}" class="tc-btn tc-btn-primary">
                            <i data-lucide="file-text" style="width: 16px; height: 16px;"></i> Complete Profile Now
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Student Academic Overview Banner -->
    <div class="tc-card" style="background: linear-gradient(135deg, #1E3A8A 0%, #101C3A 100%); color: #FFFFFF; border: none;">
        <div class="tc-card-body" style="padding: 2rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.5rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.5rem;">
                    @if(auth()->user()->official_id)
                        <span class="tc-badge tc-badge-success" style="font-family: monospace; font-size: 0.85rem; padding: 0.35rem 0.75rem;">
                            <i data-lucide="check-circle-2" style="width: 14px; height: 14px;"></i> {{ auth()->user()->official_id }}
                        </span>
                    @endif
                    <span style="font-size: 0.8rem; color: #93C5FD; font-weight: 600;">
                        {{ $profile?->program->name ?? 'Undergraduate Program' }} &bull; {{ $profile?->department->name ?? 'Dept of CSE' }}
                    </span>
                </div>

                <h1 style="font-size: 1.85rem; font-weight: 800; letter-spacing: -0.5px;">
                    {{ auth()->user()->name }}
                </h1>
                <p style="color: #CBD5E1; font-size: 0.9rem; margin-top: 0.25rem;">
                    Current Term: <strong>{{ $currentSemester?->name ?? 'Spring 2027' }}</strong> &bull; Batch: {{ $profile?->batch ?? 'Batch 58' }} &bull; Section: {{ $profile?->section ?? 'A' }}
                </p>
            </div>

            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <a href="{{ route('student.semester-registration') }}" class="tc-btn tc-btn-primary" style="background: #3B82F6; border-color: #3B82F6;">
                    <i data-lucide="clipboard-check" style="width: 18px; height: 18px;"></i>
                    Semester Registration
                </a>
                <a href="{{ route('student.course-plan') }}" class="tc-btn tc-btn-outline" style="border-color: rgba(255,255,255,0.3); color: white;">
                    <i data-lucide="book-open-check" style="width: 18px; height: 18px;"></i>
                    Course Plan
                </a>
                <a href="{{ route('digital-id.index') }}" class="tc-btn tc-btn-outline" style="border-color: rgba(255,255,255,0.3); color: white;">
                    <i data-lucide="credit-card" style="width: 18px; height: 18px;"></i>
                    Digital ID
                </a>
            </div>
        </div>
    </div>

    <!-- Academic KPI Metrics Grid -->
    <div class="tc-grid tc-grid-4">
        <!-- Cumulative CGPA -->
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="award" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Cumulative GPA</div>
                <div class="tc-stat-value">{{ number_format($profile?->current_cgpa ?? 3.82, 2) }} <span style="font-size: 0.9rem; font-weight: 500; color: var(--text-muted);">/ 4.00</span></div>
                <div class="tc-stat-sub">Academic Standing: Good</div>
            </div>
        </div>

        <!-- Current Semester Registered Courses -->
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.12); color: var(--accent-success);">
                <i data-lucide="book-open-check" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Registered Courses</div>
                <div class="tc-stat-value">{{ $registrations->count() }}</div>
                <div class="tc-stat-sub">{{ number_format($registrations->sum(fn($r) => $r->course?->credit_hours ?? 0), 1) }} credits active this term</div>
            </div>
        </div>

        <!-- Completed Credits -->
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(124, 58, 237, 0.12); color: #7C3AED;">
                <i data-lucide="graduation-cap" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Completed Credits</div>
                <div class="tc-stat-value">{{ number_format($profile?->completed_credits ?? 42.0, 1) }}</div>
                <div class="tc-stat-sub">{{ number_format($profile?->remaining_credits ?? 98.0, 1) }} credits remaining</div>
            </div>
        </div>

        <!-- Outstanding Fees -->
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: var(--accent-warning);">
                <i data-lucide="banknote" style="width: 26px; height: 26px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Semester Balance</div>
                <div class="tc-stat-value">৳{{ number_format($latestInvoice?->due_amount ?? 0) }}</div>
                <div class="tc-stat-sub">{{ $latestInvoice?->isPaid() ? 'Fully Cleared' : 'Payment Due' }}</div>
            </div>
        </div>
    </div>

    <!-- Middle Split (Today's Routine & Academic Intelligence) -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;" @media(max-width:1024px){grid-template-columns:1fr;}>
        <!-- Today's Routine Schedule -->
        <div class="tc-card">
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="clock" style="width: 20px; height: 20px; color: var(--primary);"></i>
                    Today's Class Schedule & Routine ({{ Carbon\Carbon::now()->format('l, F j') }})
                </h2>
                <a href="{{ route('routine.index') }}" class="tc-btn tc-btn-outline tc-btn-sm">Full Timetable</a>
            </div>
            <div class="tc-card-body" style="padding: 0;">
                <div class="tc-table-responsive">
                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Course</th>
                                <th>Room & Facility</th>
                                <th>Faculty</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($todayClasses as $cls)
                                <tr>
                                    <td style="font-weight: 700; white-space: nowrap;">
                                        {{ Carbon\Carbon::parse($cls->start_time)->format('g:i A') }} - {{ Carbon\Carbon::parse($cls->end_time)->format('g:i A') }}
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: var(--primary);">{{ $cls->section->course->code }}</div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $cls->section->course->title }}</div>
                                    </td>
                                    <td>
                                        <span class="tc-badge tc-badge-neutral">{{ $cls->room->name ?? 'Room ' . $cls->room->room_number }}</span>
                                    </td>
                                    <td>
                                        {{ $cls->faculty->name ?? 'Course Faculty' }}
                                    </td>
                                    <td>
                                        <span class="tc-badge tc-badge-success">Scheduled</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                        No lectures scheduled for today. Enjoy your study session!
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Student Intelligence & Academic Health -->
        <div class="tc-card">
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="trending-up" style="width: 20px; height: 20px; color: var(--primary);"></i>
                    Academic Intelligence
                </h2>
            </div>
            <div class="tc-card-body">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                    <span style="font-weight: 600; font-size: 0.85rem;">Academic Risk Index:</span>
                    <span class="tc-badge tc-badge-{{ $academicRisk['badge_color'] }}">
                        {{ $academicRisk['level'] }}
                    </span>
                </div>

                @if(!empty($academicRisk['indicators']))
                    <div style="margin-bottom: 1.25rem;">
                        @foreach($academicRisk['indicators'] as $ind)
                            <div style="font-size: 0.75rem; color: var(--accent-warning); margin-bottom: 0.35rem; display: flex; align-items: flex-start; gap: 0.4rem;">
                                <i data-lucide="alert-triangle" style="width: 14px; height: 14px; flex-shrink: 0; margin-top: 2px;"></i>
                                <span>{{ $ind }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size: 0.8rem; color: var(--accent-success); margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.4rem;">
                        <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                        <span>Zero academic risk factors detected. Outstanding performance!</span>
                    </div>
                @endif

                <!-- Graduation Progress Tracker -->
                <div style="border-top: 1px solid var(--border-subtle); padding-top: 1rem;">
                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.4rem;">
                        <span>Degree Completion Progress</span>
                        <span>{{ round((($profile?->completed_credits ?? 42.0) / 140.0) * 100) }}%</span>
                    </div>
                    <div style="width: 100%; height: 8px; background: var(--border-subtle); border-radius: 9999px; overflow: hidden;">
                        <div style="width: {{ round((($profile?->completed_credits ?? 42.0) / 140.0) * 100) }}%; height: 100%; background: var(--primary); border-radius: 9999px;"></div>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: var(--text-muted); margin-top: 0.4rem;">
                        <span>42.0 Earned</span>
                        <span>140.0 Total Required</span>
                    </div>
                </div>

                <!-- Digital ID Quick Card Preview -->
                <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border-subtle); text-align: center;">
                    <a href="{{ route('digital-id.index') }}" class="tc-btn tc-btn-outline tc-btn-sm" style="width: 100%; justify-content: center;">
                        <i data-lucide="qr-code" style="width: 16px; height: 16px;"></i> Show Digital ID QR
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

