@extends('layouts.app')

@section('title', 'Academic Structure & Curricula - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Administration</span>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Academic Hierarchy</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; margin-top: 0.25rem;">
                Faculties, Departments & Degree Programs
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Institutional academic structure, OBE curricula definitions, and course catalog management.
            </p>
        </div>
    </div>

    <!-- Faculties Overview Grid -->
    <div class="tc-grid tc-grid-2">
        @foreach($faculties as $faculty)
            <div class="tc-card" style="padding: 1.5rem;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 1rem; border-bottom: 1px solid var(--border-subtle);">
                    <div>
                        <span style="font-family: monospace; font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">{{ $faculty->code }}</span>
                        <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--primary); margin-top: 0.2rem;">{{ $faculty->name }}</h2>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">Dean: <strong>{{ $faculty->dean?->name ?? 'Office of the Provost' }}</strong></p>
                    </div>
                    <span class="tc-badge tc-badge-info">{{ $faculty->departments->count() }} Departments</span>
                </div>

                <div style="margin-top: 1rem; display: flex; flex-direction: column; gap: 0.75rem;">
                    @foreach($faculty->departments as $dept)
                        <div style="padding: 1rem; border-radius: 8px; border: 1px solid var(--border-subtle); background: var(--bg-hover);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                <h3 style="font-size: 0.9rem; font-weight: 700; color: var(--text-main);">
                                    {{ $dept->name }} ({{ $dept->code }})
                                </h3>
                                <span style="font-size: 0.75rem; font-family: monospace; color: var(--text-muted);">{{ $dept->courses->count() }} Courses</span>
                            </div>

                            @if($dept->programs->isNotEmpty())
                                <div style="display: flex; flex-wrap: wrap; gap: 0.35rem; margin-top: 0.5rem;">
                                    @foreach($dept->programs as $prog)
                                        <span class="tc-badge tc-badge-neutral" style="font-size: 0.75rem;">
                                            {{ $prog->name }} ({{ $prog->total_credits_required }} Credits)
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <!-- Course Catalog Table -->
    <div class="tc-card">
        <div class="tc-card-header">
            <div class="tc-card-title">
                <i data-lucide="book" style="width: 18px; height: 18px; color: var(--primary);"></i>
                <span>University Course Directory & Prerequisite Architecture</span>
            </div>
        </div>

        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Course Code</th>
                            <th>Title</th>
                            <th>Credit Hours</th>
                            <th>Department</th>
                            <th>Mandatory Prerequisites</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($courses as $course)
                            <tr>
                                <td style="font-family: monospace; font-weight: 700; color: var(--primary);">
                                    {{ $course->code }}
                                </td>
                                <td style="font-weight: 600; color: var(--text-main);">{{ $course->title }}</td>
                                <td style="font-family: monospace;">{{ number_format($course->credits ?? $course->credit_hours, 1) }} CH</td>
                                <td>{{ $course->department?->name ?? 'General' }}</td>
                                <td>
                                    @if($course->prerequisites->isEmpty())
                                        <span style="font-size: 0.75rem; color: var(--text-muted);">None</span>
                                    @else
                                        <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
                                            @foreach($course->prerequisites as $prereq)
                                                <span class="tc-badge tc-badge-warning" style="font-family: monospace; font-size: 0.7rem;">
                                                    {{ $prereq->code }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="tc-badge tc-badge-success" style="text-transform: uppercase;">{{ $course->status }}</span>
                                </td>
                                <td style="text-align: right;">
                                    <form action="{{ route('admin.courses.destroy', $course) }}" method="POST" style="display: inline;" onsubmit="return confirm('Move course {{ $course->code }} to Recycle Bin and disable active enrollment?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm" style="color: var(--accent-danger); padding: 0.25rem 0.5rem;" title="Move to Recycle Bin">
                                            <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($courses->hasPages())
                <div style="padding: 1rem 1.5rem; border-top: 1px solid var(--border-subtle);">
                    {{ $courses->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
