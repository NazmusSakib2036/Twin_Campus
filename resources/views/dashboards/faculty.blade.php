@extends('layouts.app')

@section('title', 'Faculty Academic Dashboard')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Welcome Banner -->
    <div class="tc-card" style="background: linear-gradient(135deg, #0F766E 0%, #101C3A 100%); color: #FFFFFF; border: none;">
        <div class="tc-card-body" style="padding: 2rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.5rem;">
            <div>
                <span class="tc-badge tc-badge-info" style="margin-bottom: 0.5rem;">FACULTY OPERATIONS</span>
                <h1 style="font-size: 1.75rem; font-weight: 800; letter-spacing: -0.5px;">
                    Welcome, {{ auth()->user()->name }}
                </h1>
                <p style="color: #99F6E4; font-size: 0.9rem; margin-top: 0.25rem;">
                    {{ auth()->user()->facultyProfile?->designation?->title ?? 'Faculty Member' }} &bull; {{ auth()->user()->facultyProfile?->department?->name ?? 'Department of CSE' }}
                </p>
            </div>
            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <a href="{{ route('routine.index') }}" class="tc-btn tc-btn-primary" style="background: #0D9488; border-color: #0D9488;">
                    <i data-lucide="calendar-plus" style="width: 18px; height: 18px;"></i>
                    Courses, Rooms &amp; Routine
                </a>
                <a href="{{ route('faculty.results.index') }}" class="tc-btn tc-btn-outline" style="border-color: rgba(255,255,255,0.35); color: #ffffff;">
                    <i data-lucide="file-spreadsheet" style="width: 18px; height: 18px;"></i>
                    Publish Results (100M)
                </a>
            </div>
        </div>
    </div>

    <!-- Assigned Courses Grid -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="book-open" style="width: 20px; height: 20px; color: var(--primary);"></i>
                My Assigned Courses & Sections ({{ \App\Models\SystemSetting::get('academic_semester', 'Spring 2027') }})
            </h2>
        </div>
        <div class="tc-card-body">
            <div class="tc-grid tc-grid-3">
                @forelse($assignedSections as $sec)
                    <div class="tc-card" style="border: 1px solid var(--border-subtle); background: var(--bg-card-hover);">
                        <div class="tc-card-body">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
                                <div>
                                    <span class="tc-badge tc-badge-primary" style="font-weight: 700;">{{ $sec->course->code }}</span>
                                    <h3 style="font-size: 1.05rem; font-weight: 700; margin-top: 0.4rem;">{{ $sec->course->title }}</h3>
                                </div>
                                <span class="tc-badge tc-badge-neutral">Sec {{ $sec->name }}</span>
                            </div>
                            <div style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1rem;">
                                <div>Enrolled: <strong>{{ $sec->enrolled_count }}</strong> / {{ $sec->capacity }} students</div>
                                <div>Assigned Room: <strong>{{ $sec->room?->name ?? ($sec->room?->room_number ? 'Room ' . $sec->room->room_number : 'TBA') }}</strong></div>
                            </div>
                            <div style="display: flex; gap: 0.5rem;">
                                <a href="{{ route('faculty.results.index', ['section_id' => $sec->id]) }}" class="tc-btn tc-btn-primary tc-btn-sm" style="flex: 1; justify-content: center;">
                                    <i data-lucide="file-spreadsheet" style="width: 14px; height: 14px;"></i> Gradebook (100M)
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: var(--text-muted);">
                        No courses allocated for the current semester.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Today's Classes Routine -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="calendar" style="width: 20px; height: 20px; color: var(--primary);"></i>
                Today's Teaching Schedule ({{ Carbon\Carbon::now()->format('l') }})
            </h2>
            <a href="{{ route('routine.index') }}" class="tc-btn tc-btn-outline tc-btn-sm">Weekly Routine</a>
        </div>
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Course</th>
                            <th>Section</th>
                            <th>Room / Lab</th>
                            <th>Quick Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($todayClasses as $cls)
                            <tr>
                                <td style="font-weight: 700;">
                                    {{ Carbon\Carbon::parse($cls->start_time)->format('g:i A') }} - {{ Carbon\Carbon::parse($cls->end_time)->format('g:i A') }}
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: var(--primary);">{{ $cls->section->course->code }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $cls->section->course->title }}</div>
                                </td>
                                <td>Section {{ $cls->section->name }}</td>
                                <td>
                                    <span class="tc-badge tc-badge-neutral">{{ $cls->room?->name ?? ($cls->room?->room_number ? 'Room ' . $cls->room->room_number : 'TBA') }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('faculty.results.index', ['section_id' => $cls->section_id]) }}" class="tc-btn tc-btn-primary tc-btn-sm">
                                        <i data-lucide="file-spreadsheet" style="width: 14px; height: 14px;"></i> Open Gradebook
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                    No lectures scheduled for today.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

