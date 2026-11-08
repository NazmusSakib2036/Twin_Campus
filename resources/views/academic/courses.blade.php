@extends('layouts.app')

@section('title', 'Course Catalog & Registration - Twin Campus')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Academic Operations</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Courses & Registration</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Course Catalog & Enrollment
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Active Semester: <strong>{{ $semester?->name ?? 'Spring 2027' }}</strong> &bull; Review prerequisites and manage course sections.
            </p>
        </div>
    </div>

    <!-- Active Registered Courses Section -->
    <div class="tc-card p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold flex items-center gap-2" style="color: var(--text-primary);">
                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-500"></i>
                <span>My Registered Courses ({{ $userRegistrations->count() }})</span>
            </h2>
            <div class="text-sm font-semibold px-3 py-1 rounded-full" style="background: rgba(37, 99, 235, 0.1); color: var(--brand-primary);">
                Total Registered Credits: {{ $userRegistrations->sum(fn($r) => $r->course->credits) }} CH
            </div>
        </div>

        @if($userRegistrations->isEmpty())
            <div class="text-center py-8" style="color: var(--text-muted);">
                <i data-lucide="book-open" class="w-12 h-12 mx-auto mb-2 opacity-40"></i>
                <p>You have not registered for any courses in {{ $semester?->name ?? 'this semester' }}.</p>
                <p class="text-xs">Browse the catalog below to select and enroll in required courses.</p>
            </div>
        @else
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Course Title</th>
                            <th>Credits</th>
                            <th>Section</th>
                            <th>Faculty Advisor</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($userRegistrations as $reg)
                            <tr>
                                <td class="font-bold font-mono" style="color: var(--brand-primary);">{{ $reg->course->code }}</td>
                                <td class="font-medium">{{ $reg->course->title }}</td>
                                <td>{{ number_format($reg->course->credits, 1) }}</td>
                                <td><span class="badge badge-info">Sec {{ $reg->section?->name ?? '01' }}</span></td>
                                <td>{{ $reg->section?->faculty?->name ?? 'TBA' }}</td>
                                <td>
                                    @if($reg->advisor_approved)
                                        <span class="badge badge-success">Enrolled & Approved</span>
                                    @else
                                        <span class="badge badge-warning">Pending Approval</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Full Course Catalog -->
    <div class="tc-card p-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-lg font-bold" style="color: var(--text-primary);">Department Course Catalog</h2>
                <p class="text-xs" style="color: var(--text-muted);">Check credit weightage, syllabus requirements, and mandatory prerequisites.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($allCourses as $course)
                @php
                    $isRegistered = $userRegistrations->contains('course_id', $course->id);
                @endphp
                <div class="p-5 rounded-xl border flex flex-col justify-between transition hover:shadow-md" style="background: var(--bg-hover); border-color: var(--border-color);">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-mono text-sm font-bold px-2 py-1 rounded" style="background: rgba(37, 99, 235, 0.15); color: var(--brand-primary);">
                                {{ $course->code }}
                            </span>
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full" style="background: var(--bg-card); color: var(--text-secondary); border: 1px solid var(--border-color);">
                                {{ number_format($course->credits, 1) }} Credits
                            </span>
                        </div>
                        <h3 class="font-bold text-base mt-2" style="color: var(--text-primary);">
                            {{ $course->title }}
                        </h3>
                        <p class="text-xs mt-1" style="color: var(--text-muted);">
                            Department: {{ $course->department?->name ?? 'N/A' }}
                        </p>

                        @if($course->prerequisites->isNotEmpty())
                            <div class="mt-3 pt-3 border-t text-xs" style="border-color: var(--border-color);">
                                <span class="font-semibold text-amber-500 flex items-center gap-1">
                                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                    Prerequisite(s):
                                </span>
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @foreach($course->prerequisites as $prereq)
                                        <span class="font-mono px-1.5 py-0.5 rounded text-2xs" style="background: rgba(245, 158, 11, 0.15); color: #D97706;">
                                            {{ $prereq->code }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="mt-3 pt-3 border-t text-xs" style="border-color: var(--border-color); color: var(--text-muted);">
                                No prerequisites required
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 pt-3 border-t flex items-center justify-between" style="border-color: var(--border-color);">
                        @if($isRegistered)
                            <span class="badge badge-success flex items-center gap-1">
                                <i data-lucide="check" class="w-3.5 h-3.5"></i> Already Enrolled
                            </span>
                        @else
                            @if(auth()->user()->isStudent())
                                @php
                                    $firstSection = \App\Models\Section::where('course_id', $course->id)->first();
                                @endphp
                                @if($firstSection)
                                    <form action="{{ route('academic.register-course') }}" method="POST" class="w-full">
                                        @csrf
                                        <input type="hidden" name="course_id" value="{{ $course->id }}">
                                        <input type="hidden" name="section_id" value="{{ $firstSection->id }}">
                                        <button type="submit" class="btn btn-primary w-full text-xs py-2">
                                            Enroll in Sec {{ $firstSection->name }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-muted">No sections open</span>
                                @endif
                            @else
                                <span class="text-xs text-muted">Institutional View</span>
                            @endif
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

