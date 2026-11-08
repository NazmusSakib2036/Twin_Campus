@extends('layouts.app')

@section('title', 'Academic Structure & Curricula - Twin Campus')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Administration</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Academic Hierarchy</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Faculties, Departments & Degree Programs
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Institutional academic structure, OBE curricula definitions, and course catalog management.
            </p>
        </div>
    </div>

    <!-- Faculties Overview Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        @foreach($faculties as $faculty)
            <div class="tc-card p-6">
                <div class="flex items-start justify-between pb-4 border-b" style="border-color: var(--border-color);">
                    <div>
                        <span class="font-mono text-xs font-bold text-muted uppercase">{{ $faculty->code }}</span>
                        <h2 class="text-lg font-bold text-primary mt-0.5">{{ $faculty->name }}</h2>
                        <p class="text-xs text-muted mt-1">Dean: <strong>{{ $faculty->dean?->name ?? 'Office of the Provost' }}</strong></p>
                    </div>
                    <span class="badge badge-info text-2xs">{{ $faculty->departments->count() }} Departments</span>
                </div>

                <div class="mt-4 space-y-4">
                    @foreach($faculty->departments as $dept)
                        <div class="p-4 rounded-xl border" style="background: var(--bg-hover); border-color: var(--border-color);">
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="font-bold text-sm" style="color: var(--text-primary);">
                                    {{ $dept->name }} ({{ $dept->code }})
                                </h3>
                                <span class="text-2xs font-mono font-semibold text-muted">{{ $dept->courses->count() }} Courses</span>
                            </div>

                            @if($dept->programs->isNotEmpty())
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach($dept->programs as $prog)
                                        <span class="px-2 py-0.5 rounded text-2xs font-medium" style="background: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-primary);">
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
    <div class="tc-card p-6">
        <h2 class="text-lg font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
            <i data-lucide="book" class="w-5 h-5 text-blue-500"></i>
            <span>University Course Directory & Prerequisite Architecture</span>
        </h2>

        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Title</th>
                        <th>Credit Hours</th>
                        <th>Department</th>
                        <th>Mandatory Prerequisites</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($courses as $course)
                        <tr>
                            <td class="font-mono font-bold" style="color: var(--brand-primary);">
                                {{ $course->code }}
                            </td>
                            <td class="font-medium">{{ $course->title }}</td>
                            <td class="font-mono">{{ number_format($course->credits, 1) }} CH</td>
                            <td>{{ $course->department?->name ?? 'General' }}</td>
                            <td>
                                @if($course->prerequisites->isEmpty())
                                    <span class="text-2xs text-muted">None</span>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($course->prerequisites as $prereq)
                                            <span class="badge badge-warning text-2xs font-mono">
                                                {{ $prereq->code }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-success text-2xs uppercase">{{ $course->status }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $courses->links() }}
        </div>
    </div>
</div>
@endsection

