@extends('layouts.app')

@section('title', 'Faculties, Departments & Curricula')

@section('content')
<div class="tc-page-header">
    <div>
        <div class="tc-breadcrumb">
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <span>&rsaquo;</span>
            <span>Administration</span>
            <span>&rsaquo;</span>
            <span>Academic Hierarchy</span>
        </div>
        <h1 class="tc-page-title">Faculties, Departments &amp; Degree Programs</h1>
        <p class="tc-page-subtitle">Institutional academic structure, OBE curricula definitions, and course catalog management.</p>
    </div>
</div>

@php
    $totalCatalogCourses = $departments->sum('courses_count');
    $deptCourseCountMap = $departments->pluck('courses_count', 'id');
    $curriculumYears = $curriculumGroups->pluck('year')->unique()->sort()->values();
@endphp

<!-- Executive KPI Summary Strip -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <div class="tc-card" style="padding: 1.1rem 1.25rem; display: flex; align-items: center; gap: 0.9rem;">
        <div style="width: 42px; height: 42px; border-radius: 10px; background: rgba(37, 99, 235, 0.12); color: var(--primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <i data-lucide="landmark" style="width: 20px; height: 20px;"></i>
        </div>
        <div>
            <div style="font-size: 0.75rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em;">Academic Faculties</div>
            <div style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); line-height: 1.2;">{{ $faculties->count() }}</div>
        </div>
    </div>

    <div class="tc-card" style="padding: 1.1rem 1.25rem; display: flex; align-items: center; gap: 0.9rem;">
        <div style="width: 42px; height: 42px; border-radius: 10px; background: rgba(14, 165, 233, 0.12); color: #0284c7; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <i data-lucide="building-2" style="width: 20px; height: 20px;"></i>
        </div>
        <div>
            <div style="font-size: 0.75rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em;">Departments</div>
            <div style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); line-height: 1.2;">{{ $departments->count() }}</div>
        </div>
    </div>

    <div class="tc-card" style="padding: 1.1rem 1.25rem; display: flex; align-items: center; gap: 0.9rem;">
        <div style="width: 42px; height: 42px; border-radius: 10px; background: rgba(16, 185, 129, 0.12); color: #059669; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <i data-lucide="graduation-cap" style="width: 20px; height: 20px;"></i>
        </div>
        <div>
            <div style="font-size: 0.75rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em;">Degree Programs</div>
            <div style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); line-height: 1.2;">{{ $programs->count() }}</div>
        </div>
    </div>

    <div class="tc-card" style="padding: 1.1rem 1.25rem; display: flex; align-items: center; gap: 0.9rem;">
        <div style="width: 42px; height: 42px; border-radius: 10px; background: rgba(245, 158, 11, 0.12); color: #d97706; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <i data-lucide="book-open" style="width: 20px; height: 20px;"></i>
        </div>
        <div>
            <div style="font-size: 0.75rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em;">Catalog Courses</div>
            <div style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); line-height: 1.2;">{{ $totalCatalogCourses }}</div>
        </div>
    </div>
</div>

<!-- 1. Faculties, Departments & Degree Programs Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 460px), 1fr)); gap: 1.25rem; margin-bottom: 1.5rem;">
    @foreach($faculties as $faculty)
        <div class="tc-card" style="padding: 1.35rem; display: flex; flex-direction: column; gap: 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; padding-bottom: 0.85rem; border-bottom: 1px solid var(--border-subtle);">
                <div style="min-width: 0;">
                    <div style="display: inline-flex; align-items: center; gap: 0.45rem; margin-bottom: 0.35rem;">
                        <span class="tc-badge tc-badge-muted" style="font-size: 0.7rem; font-weight: 700; letter-spacing: 0.04em; white-space: nowrap;">{{ $faculty->code }}</span>
                        <span style="font-size: 0.75rem; color: var(--text-muted);">Dean: <strong style="color: var(--text-main); font-weight: 600;">{{ $faculty->dean?->name ?? 'Office of the Provost' }}</strong></span>
                    </div>
                    <h2 style="font-size: 1.08rem; font-weight: 800; color: var(--text-main); margin: 0; line-height: 1.3;">{{ $faculty->name }}</h2>
                </div>
                <span class="tc-badge tc-badge-info" style="white-space: nowrap; flex-shrink: 0;">
                    {{ $faculty->departments->count() }} {{ \Illuminate\Support\Str::plural('Dept', $faculty->departments->count()) }}
                </span>
            </div>

            <div style="display: flex; flex-direction: column; gap: 0.8rem;">
                @foreach($faculty->departments as $dept)
                    @php
                        $deptCourseCount = $deptCourseCountMap[$dept->id] ?? $dept->courses()->count();
                    @endphp
                    <div style="padding: 0.9rem 1rem; border-radius: 10px; border: 1px solid var(--border-subtle); background: var(--bg-body);">
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; margin-bottom: 0.6rem;">
                            <div style="font-weight: 700; font-size: 0.88rem; color: var(--text-main); line-height: 1.35;">
                                {{ $dept->name }}
                                <span style="color: var(--primary); font-weight: 800;">({{ $dept->code }})</span>
                            </div>
                            <span class="tc-badge tc-badge-muted" style="white-space: nowrap; flex-shrink: 0; font-size: 0.72rem;">
                                {{ $deptCourseCount }} {{ \Illuminate\Support\Str::plural('Course', $deptCourseCount) }}
                            </span>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 0.4rem;">
                            @foreach($dept->programs as $prog)
                                @php
                                    $isSelectedProg = $selectedProgram && $selectedProgram->id === $prog->id;
                                @endphp
                                <a href="{{ route('admin.academics.index', array_merge(request()->query(), ['program_id' => $prog->id])) }}#curriculum-plan"
                                   style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; padding: 0.5rem 0.7rem; border-radius: 8px; text-decoration: none; font-size: 0.78rem; transition: border-color 0.15s ease, background 0.15s ease; border: 1px solid {{ $isSelectedProg ? 'var(--primary)' : 'var(--border-subtle)' }}; background: {{ $isSelectedProg ? 'rgba(37, 99, 235, 0.08)' : 'var(--bg-card)' }}; color: {{ $isSelectedProg ? 'var(--primary)' : 'var(--text-main)' }};">
                                    <span style="font-weight: 600; line-height: 1.35;">
                                        @if($isSelectedProg)
                                            <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: var(--primary); margin-right: 0.35rem; vertical-align: middle;"></span>
                                        @endif
                                        {{ $prog->name }}
                                    </span>
                                    <span style="white-space: nowrap; flex-shrink: 0; font-size: 0.72rem; font-weight: 700; color: {{ $isSelectedProg ? 'var(--primary)' : 'var(--text-muted)' }};">
                                        {{ number_format((float) $prog->total_credits_required, 0) }} Cr &bull; {{ $prog->total_semesters }} Sem
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>

<!-- 2. Program Course Plan & Semester Syllabus -->
<div class="tc-card" id="curriculum-plan" style="padding: 1.4rem; margin-bottom: 1.5rem;" x-data="{ activeYear: 'all' }">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-subtle); margin-bottom: 1.15rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
                <h2 style="font-size: 1.1rem; font-weight: 800; color: var(--text-main); margin: 0;">
                    Program Course Plan &amp; Semester Syllabus
                </h2>
                @if($selectedProgram)
                    <span class="tc-badge tc-badge-info" style="white-space: nowrap;">{{ $selectedProgram->code }}</span>
                @endif
            </div>
            @if($selectedProgram)
                <p style="font-size: 0.82rem; color: var(--text-muted); margin: 0.3rem 0 0 0;">
                    {{ $selectedProgram->name }} &bull; Total {{ number_format((float) $selectedProgram->total_credits_required, 1) }} Credits &bull; {{ $selectedProgram->total_semesters }} Semesters
                </p>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.academics.index') }}#curriculum-plan" style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
            @if(request('department_id'))
                <input type="hidden" name="department_id" value="{{ request('department_id') }}">
            @endif
            @if(request('search'))
                <input type="hidden" name="search" value="{{ request('search') }}">
            @endif
            <label for="programSwitcher" style="font-size: 0.78rem; font-weight: 700; color: var(--text-muted); white-space: nowrap;">Program:</label>
            <select id="programSwitcher" name="program_id" class="tc-select" onchange="this.form.submit()" style="min-height: 40px; height: auto; padding: 0.45rem 2.2rem 0.45rem 0.85rem; line-height: 1.4; min-width: 280px; width: auto;">
                @foreach($programs as $prog)
                    <option value="{{ $prog->id }}" {{ $selectedProgram?->id === $prog->id ? 'selected' : '' }}>
                        {{ $prog->code }} &mdash; {{ $prog->name }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    @if($curriculumGroups->isNotEmpty())
        @if($curriculumYears->count() > 1)
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1.1rem;">
                <span style="font-size: 0.76rem; font-weight: 700; color: var(--text-muted); margin-right: 0.25rem;">Filter by Year:</span>
                <button type="button"
                    @click="activeYear = 'all'"
                    :class="activeYear === 'all' ? 'tc-btn tc-btn-primary' : 'tc-btn tc-btn-outline'"
                    style="padding: 0.34rem 0.8rem; font-size: 0.78rem; border-radius: 999px;">
                    All Years ({{ $curriculumGroups->count() }} Semesters)
                </button>
                @foreach($curriculumYears as $yr)
                    <button type="button"
                        @click="activeYear = '{{ $yr }}'"
                        :class="activeYear === '{{ $yr }}' ? 'tc-btn tc-btn-primary' : 'tc-btn tc-btn-outline'"
                        style="padding: 0.34rem 0.8rem; font-size: 0.78rem; border-radius: 999px;">
                        Year {{ $yr }}
                    </button>
                @endforeach
            </div>
        @endif

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 440px), 1fr)); gap: 1.15rem;">
            @foreach($curriculumGroups as $semGroup)
                <div x-show="activeYear === 'all' || activeYear === '{{ $semGroup['year'] }}'"
                     style="border: 1px solid var(--border-subtle); border-radius: 12px; overflow: hidden; background: var(--bg-body); display: flex; flex-direction: column;">
                    <div style="padding: 0.7rem 1rem; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; background: linear-gradient(135deg, rgba(37, 99, 235, 0.11), rgba(14, 165, 233, 0.08)); border-bottom: 1px solid var(--border-subtle);">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 6px; background: var(--primary); color: #ffffff; font-size: 0.72rem; font-weight: 800;">
                                {{ $semGroup['level'] }}
                            </span>
                            <span style="font-weight: 800; font-size: 0.86rem; color: var(--text-main);">
                                Year {{ $semGroup['year'] }} &bull; Semester {{ $semGroup['semester_in_year'] }}
                            </span>
                        </div>
                        <span class="tc-badge tc-badge-info" style="white-space: nowrap; font-size: 0.73rem;">
                            {{ number_format($semGroup['credits'], 1) }} Cr
                        </span>
                    </div>

                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">
                            <thead>
                                <tr style="background: var(--bg-card); color: var(--text-muted); font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.04em; border-bottom: 1px solid var(--border-subtle);">
                                    <th style="padding: 0.55rem 0.85rem; text-align: left; white-space: nowrap; width: 96px;">Code</th>
                                    <th style="padding: 0.55rem 0.65rem; text-align: left;">Course Title</th>
                                    <th style="padding: 0.55rem 0.6rem; text-align: center; white-space: nowrap; width: 52px;">Cr.</th>
                                    <th style="padding: 0.55rem 0.85rem; text-align: left; white-space: nowrap; width: 105px;">Pre-Req</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($semGroup['items'] as $currItem)
                                    @php $c = $currItem->course; @endphp
                                    @if($c)
                                        <tr style="border-top: 1px solid var(--border-subtle);">
                                            <td style="padding: 0.58rem 0.85rem; font-weight: 700; color: var(--primary); white-space: nowrap;">
                                                {{ $c->code }}
                                            </td>
                                            <td style="padding: 0.58rem 0.65rem; color: var(--text-main); font-weight: 500; line-height: 1.35;">
                                                {{ $c->title }}
                                            </td>
                                            <td style="padding: 0.58rem 0.6rem; text-align: center; font-weight: 700; color: var(--text-main); white-space: nowrap;">
                                                {{ number_format((float) $c->credit_hours, 1) }}
                                            </td>
                                            <td style="padding: 0.58rem 0.85rem; font-size: 0.73rem; color: var(--text-muted); white-space: nowrap;">
                                                @if($c->prerequisites->isNotEmpty())
                                                    <span class="tc-badge tc-badge-muted" style="font-size: 0.68rem; white-space: nowrap;">
                                                        {{ $c->prerequisites->pluck('code')->implode(', ') }}
                                                    </span>
                                                @else
                                                    &mdash;
                                                @endif
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div style="padding: 2.25rem; text-align: center; color: var(--text-muted); border: 1px dashed var(--border-subtle); border-radius: 10px;">
            No curriculum courses mapped yet for this program.
        </div>
    @endif
</div>

<!-- 3. University Course Directory & Prerequisite Architecture -->
<div class="tc-card" style="padding: 1.4rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.1rem;">
        <div>
            <h2 style="font-size: 1.08rem; font-weight: 800; color: var(--text-main); margin: 0;">
                University Course Directory &amp; Prerequisites
            </h2>
            <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0.25rem 0 0 0;">
                Showing {{ $courses->firstItem() ?? 0 }}&ndash;{{ $courses->lastItem() ?? 0 }} of {{ $courses->total() }} catalog courses.
            </p>
        </div>

        <form method="GET" action="{{ route('admin.academics.index') }}" style="display: flex; gap: 0.55rem; align-items: center; flex-wrap: wrap;">
            @if($selectedProgram)
                <input type="hidden" name="program_id" value="{{ $selectedProgram->id }}">
            @endif
            <select name="department_id" class="tc-select" style="min-height: 40px; height: auto; padding: 0.45rem 2.2rem 0.45rem 0.85rem; line-height: 1.4; width: auto; min-width: 170px;" onchange="this.form.submit()">
                <option value="">All Departments</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" {{ (int) ($deptFilterId ?? 0) === $dept->id ? 'selected' : '' }}>
                        {{ $dept->code }} ({{ $dept->courses_count }})
                    </option>
                @endforeach
            </select>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search code or title..." class="tc-input" style="min-height: 40px; width: 220px;">
            <button type="submit" class="tc-btn tc-btn-primary" style="min-height: 40px; padding: 0 1rem;">Filter</button>
            @if(request('department_id') || request('search'))
                <a href="{{ route('admin.academics.index', $selectedProgram ? ['program_id' => $selectedProgram->id] : []) }}" class="tc-btn tc-btn-outline" style="min-height: 40px; padding: 0 0.85rem; display: inline-flex; align-items: center;">Reset</a>
            @endif
        </form>
    </div>

    <div class="tc-table-container">
        <table class="tc-table">
            <thead>
                <tr>
                    <th style="white-space: nowrap;">Course Code</th>
                    <th>Course Title &amp; Department</th>
                    <th style="white-space: nowrap;">Credits</th>
                    <th style="white-space: nowrap;">Format</th>
                    <th>Prerequisites</th>
                    <th style="text-align: right; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($courses as $course)
                    <tr>
                        <td style="font-weight: 800; color: var(--primary); white-space: nowrap;">{{ $course->code }}</td>
                        <td>
                            <div style="font-weight: 600; color: var(--text-main);">{{ $course->title }}</div>
                            <div style="font-size: 0.74rem; color: var(--text-muted); margin-top: 0.15rem;">
                                {{ $course->department?->code }} &mdash; {{ $course->department?->name ?? 'University Core' }}
                            </div>
                        </td>
                        <td style="white-space: nowrap;">
                            <span class="tc-badge tc-badge-muted" style="font-weight: 700;">{{ number_format((float) $course->credit_hours, 1) }} Cr</span>
                        </td>
                        <td style="white-space: nowrap;">
                            <span class="tc-badge tc-badge-info" style="font-size: 0.72rem; text-transform: capitalize;">
                                {{ str_replace('_', ' ', $course->course_type ?? 'theory') }}
                            </span>
                        </td>
                        <td>
                            @if($course->prerequisites->isNotEmpty())
                                <div style="display: flex; flex-wrap: wrap; gap: 0.3rem;">
                                    @foreach($course->prerequisites as $pre)
                                        <span class="tc-badge tc-badge-warning" style="font-size: 0.7rem; white-space: nowrap;">Requires {{ $pre->code }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span style="font-size: 0.76rem; color: var(--text-muted);">No prerequisites</span>
                            @endif
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <form method="POST" action="{{ route('admin.courses.destroy', $course) }}" style="display: inline;" onsubmit="return confirm('Move {{ $course->code }} to Recycle Bin?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="tc-btn tc-btn-outline" style="padding: 0.3rem 0.65rem; font-size: 0.74rem; color: #ef4444; border-color: rgba(239, 68, 68, 0.3);" title="Move to Recycle Bin">
                                    <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                            No courses found matching your filter criteria.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($courses->hasPages())
        <div style="margin-top: 1rem;">
            {{ $courses->links() }}
        </div>
    @endif
</div>
@endsection
