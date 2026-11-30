@extends('layouts.app')

@section('title', 'Student Info Lookup - Twin Campus')

@section('content')
@php
    $directoryPayload = $directoryStudents->map(function ($s) use ($isDeptLocked, $selectedDeptId) {
        $idCode = $s->official_id ?? $s->system_id;
        $deptCode = $s->studentProfile?->department?->code ?? ($s->department?->code ?? 'N/A');
        $progCode = $s->studentProfile?->program?->code ?? $deptCode;
        $batch = $s->studentProfile?->batch ?? '';
        $cat = ucfirst((string) ($s->studentProfile?->student_category ?? 'regular'));
        return [
            'id' => (int) $s->id,
            'name' => $s->studentProfile?->full_legal_name ?? $s->name,
            'code' => $idCode,
            'dept_code' => $deptCode,
            'prog_code' => $progCode,
            'batch' => $batch,
            'category' => $cat,
            'url' => route('student-info.index', array_filter([
                'department_id' => $isDeptLocked ? null : $selectedDeptId,
                'student_id' => $s->id,
            ])),
            'search' => strtolower("{$idCode} {$s->system_id} {$s->name} {$progCode} {$deptCode}"),
        ];
    })->values();
@endphp

<style>
    .tc-si-combo { position: relative; }
    .tc-si-input-box { position: relative; display: flex; align-items: center; }
    .tc-si-icon { position: absolute; left: 0.9rem; width: 17px; height: 17px; color: var(--text-muted); pointer-events: none; }
    .tc-si-input {
        width: 100%;
        padding: 0.72rem 2.7rem 0.72rem 2.6rem;
        border: 1.5px solid var(--border-subtle);
        border-radius: 10px;
        background: var(--bg-card);
        color: var(--text-main);
        font-size: 0.9rem;
        font-weight: 500;
    }
    .tc-si-input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
    }
@unless($isDeptLocked)
    .tc-si-menu {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        z-index: 60;
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: 12px;
        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.18);
        max-height: 290px;
        overflow-y: auto;
        padding: 0.35rem;
    }
    .tc-si-item {
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
        padding: 0.6rem 0.85rem;
        border-radius: 8px;
        border-bottom: 1px solid var(--border-subtle);
        text-decoration: none;
        color: var(--text-main);
    }
    .tc-si-item:last-child { border-bottom: none; }
    .tc-si-item:hover { background: rgba(37, 99, 235, 0.08); }
@endunless
</style>

<div style="display: flex; flex-direction: column; gap: 1.5rem;"
     x-data="{
        students: @js($directoryPayload),
        query: @js($searchQuery !== '' ? $searchQuery : ($selectedStudent ? ($selectedStudent->official_id ?? $selectedStudent->system_id) : '')),
        openList: false,
        filtered() {
            const q = (this.query || '').trim().toLowerCase();
            if (!q) return this.students.slice(0, 15);
            return this.students.filter(s => s.search.includes(q)).slice(0, 25);
        }
     }">

    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">Student Info</span>
            </div>
            <h1 style="font-size: 1.55rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Student Academic, Financial &amp; Exam Clearance Lookup
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Search any student by ID or Name to inspect credit progress, CGPA, payment clearance, and running semester schedule.
            </p>
        </div>

        <div>
            @if($isDeptLocked)
                <span class="tc-badge tc-badge-warning" style="padding: 0.45rem 0.85rem; font-weight: 700;">
                    <i data-lucide="lock" style="width: 13px; height: 13px;"></i>
                    Department Locked: {{ $departments->first()?->code ?? 'Own Department' }}
                </span>
            @else
                <span class="tc-badge tc-badge-info" style="padding: 0.45rem 0.85rem; font-weight: 700;">
                    All Departments Access ({{ $selectedDeptId ? ($departments->firstWhere('id', $selectedDeptId)?->code ?? 'Filtered') : 'Institutional' }})
                </span>
            @endif
        </div>
    </div>

    <!-- Search & Department Scope Filter Card -->
    <div class="tc-card" style="overflow: visible;">
        <div class="tc-card-body" style="overflow: visible;">
            <form method="GET" action="{{ route('student-info.index') }}" style="display: grid; grid-template-columns: minmax(220px, 1fr) minmax(280px, 2fr) auto; gap: 1rem; align-items: end;">
                <!-- Department Filter (Locked for Faculty, All Depts for Super Admin / Admin) -->
                <div class="tc-form-group" style="margin-bottom: 0;">
                    <label class="tc-label">
                        Department
                        @if($isDeptLocked)
                            <span style="color: var(--accent-warning); font-weight: 700;">(Fixed — Not Changeable)</span>
                        @endif
                    </label>
                    @if($isDeptLocked)
                        <select class="tc-select" disabled style="background: var(--bg-body); opacity: 0.9; font-weight: 700;">
                            @forelse($departments as $dept)
                                <option value="{{ $dept->id }}" selected>{{ $dept->code }} &mdash; {{ $dept->name }}</option>
                            @empty
                                <option selected>Unassigned Department</option>
                            @endforelse
                        </select>
                    @else
                        <select name="department_id" class="tc-select" onchange="this.form.submit()">
                            <option value="">All Departments</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ (string) $selectedDeptId === (string) $dept->id ? 'selected' : '' }}>
                                    {{ $dept->code }} &mdash; {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <!-- Searchbar: Exact Full ID/Name Input for Faculty (No Dropdown), Interactive Dropdown + Search for Super Admin -->
                <div class="tc-form-group" style="margin-bottom: 0;">
                    <label class="tc-label">
                        {{ $isDeptLocked ? 'Search Student by Exact Full ID or Full Name' : 'Search Student by Official ID or Name' }}
                    </label>
                    @if($isDeptLocked)
                        <div class="tc-si-input-box">
                            <i data-lucide="search" class="tc-si-icon"></i>
                            <input type="text"
                                   name="q"
                                   value="{{ $searchQuery }}"
                                   autocomplete="off"
                                   class="tc-si-input"
                                   placeholder="Enter exact full Student ID or exact full Name...">
                            @if($selectedStudent || $searchQuery !== '')
                                <a href="{{ route('student-info.index') }}"
                                   style="position: absolute; right: 0.75rem; color: var(--text-muted); text-decoration: none; display: inline-flex;"
                                   title="Clear search">
                                    <i data-lucide="x" style="width: 15px; height: 15px;"></i>
                                </a>
                            @endif
                        </div>
                    @else
                        <div class="tc-si-combo" @click.outside="openList = false" @keydown.escape="openList = false">
                            <div class="tc-si-input-box">
                                <i data-lucide="search" class="tc-si-icon"></i>
                                <input type="text"
                                       name="q"
                                       x-model="query"
                                       @focus="openList = true"
                                       @input="openList = true"
                                       class="tc-si-input"
                                       placeholder="Enter Student ID (e.g. 412601600002) or Name...">
                                @if($selectedStudent || $searchQuery !== '')
                                    <a href="{{ route('student-info.index', array_filter(['department_id' => $selectedDeptId])) }}"
                                       style="position: absolute; right: 0.75rem; color: var(--text-muted); text-decoration: none; display: inline-flex;"
                                       title="Clear search">
                                        <i data-lucide="x" style="width: 15px; height: 15px;"></i>
                                    </a>
                                @endif
                            </div>

                            <div x-show="openList" x-cloak class="tc-si-menu">
                                <template x-if="filtered().length === 0">
                                    <div style="padding: 0.9rem; text-align: center; font-size: 0.82rem; color: var(--text-muted);">
                                        No matching student found in allowed department scope.
                                    </div>
                                </template>
                                <template x-for="s in filtered()" :key="s.id">
                                    <a :href="s.url" class="tc-si-item">
                                        <div style="display: flex; justify-content: space-between; align-items: center;">
                                            <strong style="font-family: monospace; color: var(--primary); font-size: 0.9rem;" x-text="s.code"></strong>
                                            <span class="tc-badge tc-badge-neutral" style="font-size: 0.68rem;" x-text="s.prog_code + ' • ' + s.category"></span>
                                        </div>
                                        <div style="font-size: 0.8rem; color: var(--text-muted);" x-text="s.name + (s.batch ? ' • Batch ' + s.batch : '')"></div>
                                    </a>
                                </template>
                            </div>
                        </div>
                    @endif
                </div>

                <button type="submit" class="tc-btn tc-btn-primary" style="padding: 0.72rem 1.4rem; font-weight: 700;">
                    <i data-lucide="search" style="width: 16px; height: 16px;"></i>
                    <span>Search Student</span>
                </button>
            </form>

            @if($scopeWarning)
                <div class="tc-alert tc-alert-warning" style="margin-top: 1rem; padding: 0.85rem 1.1rem; border-radius: 10px;">
                    {{ $scopeWarning }}
                </div>
            @endif
        </div>
    </div>

    <!-- Multiple Search Results Picker -->
    @if(!$selectedStudent && $searchMatches->isNotEmpty())
        <div class="tc-card">
            <div class="tc-card-header">
                <div class="tc-card-title">
                    <i data-lucide="users" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    <span>Matching Students ({{ $searchMatches->count() }}) &mdash; Select one to inspect</span>
                </div>
            </div>
            <div class="tc-card-body" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(265px, 1fr)); gap: 0.85rem;">
                @foreach($searchMatches as $match)
                    <a href="{{ route('student-info.index', array_filter(['department_id' => $isDeptLocked ? null : $selectedDeptId, 'student_id' => $match->id])) }}"
                       style="border: 1px solid var(--border-subtle); border-radius: 10px; padding: 0.9rem; background: var(--bg-body); text-decoration: none; color: inherit; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-weight: 800; color: var(--text-main);">{{ $match->studentProfile?->full_legal_name ?? $match->name }}</div>
                            <div style="font-size: 0.78rem; font-family: monospace; color: var(--primary); font-weight: 700;">{{ $match->official_id ?? $match->system_id }}</div>
                            <div style="font-size: 0.74rem; color: var(--text-muted);">{{ $match->studentProfile?->program?->code ?? $match->department?->code }}</div>
                        </div>
                        <span class="tc-btn tc-btn-outline tc-btn-sm">View</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Comprehensive Student Info Dossier -->
    @if($selectedStudent && $dossier)
        <!-- 1. Identity & Status Header Card -->
        <div class="tc-card">
            <div class="tc-card-body" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.25rem;">
                <div style="display: flex; align-items: center; gap: 1.15rem; flex-wrap: wrap;">
                    @if($selectedStudent->avatar_url)
                        <img src="{{ asset($selectedStudent->avatar_url) }}" alt="{{ $dossier['name'] }}" style="width: 68px; height: 68px; border-radius: 14px; object-fit: cover; border: 2px solid var(--border-subtle);">
                    @else
                        <div style="width: 68px; height: 68px; border-radius: 14px; background: rgba(37, 99, 235, 0.12); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.35rem;">
                            {{ strtoupper(substr($dossier['name'], 0, 2)) }}
                        </div>
                    @endif
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--text-main); margin: 0;">{{ $dossier['name'] }}</h2>
                            <span class="tc-badge tc-badge-{{ $dossier['is_regular_track'] ? 'primary' : 'warning' }}" style="font-weight: 700;">
                                Status: {{ $dossier['track_label'] }}
                            </span>
                            <span class="tc-badge tc-badge-{{ $dossier['account_status'] === 'Active' ? 'success' : 'danger' }}">
                                {{ $dossier['account_status'] }} &bull; {{ $dossier['academic_status'] }}
                            </span>
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.85rem; margin-top: 0.4rem; font-size: 0.85rem; color: var(--text-muted);">
                            <span><strong>Student ID:</strong> <code style="font-family: monospace; color: var(--primary); font-weight: 800;">{{ $dossier['official_id'] }}</code></span>
                            <span>&bull;</span>
                            <span><strong>Program:</strong> {{ $dossier['program_code'] }} ({{ $dossier['department_name'] }})</span>
                            <span>&bull;</span>
                            <span><strong>Batch:</strong> {{ $dossier['batch'] }}</span>
                        </div>
                    </div>
                </div>

                @if(auth()->user()->hasAnyRole(['super-admin', 'registrar', 'accounts-officer', 'admission-officer']))
                    <a href="{{ route('admin.users.show', $selectedStudent) }}" class="tc-btn tc-btn-outline tc-btn-sm">
                        Open 360° Inspector &rarr;
                    </a>
                @endif
            </div>
        </div>

        <!-- 2. Core Academic & Financial KPI Strip -->
        <div class="tc-grid tc-grid-4">
            <div class="tc-card tc-stat-card">
                <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                    <i data-lucide="book-check" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div class="tc-stat-label">Total Complete Credit</div>
                    <div class="tc-stat-value">{{ number_format($dossier['total_completed_credits'], 1) }} CH</div>
                    <div class="tc-stat-sub">Enrolled this term: {{ number_format($dossier['running_registered_credits'], 1) }} CH</div>
                </div>
            </div>

            <div class="tc-card tc-stat-card">
                <div class="tc-stat-icon-wrapper" style="background: rgba(13, 148, 136, 0.12); color: #0D9488;">
                    <i data-lucide="award" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div class="tc-stat-label">Total CGPA</div>
                    <div class="tc-stat-value">{{ number_format($dossier['total_cgpa'], 2) }}</div>
                    <div class="tc-stat-sub">Out of 4.00 (Published)</div>
                </div>
            </div>

            <div class="tc-card tc-stat-card">
                <div class="tc-stat-icon-wrapper" style="background: rgba(124, 58, 237, 0.12); color: #7C3AED;">
                    <i data-lucide="calendar-range" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div class="tc-stat-label">Running Semester &amp; Section</div>
                    <div class="tc-stat-value" style="font-size: 1.15rem;">{{ $dossier['running_semester_name'] }}</div>
                    <div class="tc-stat-sub">Term #{{ $dossier['enrolled_semester_no'] }} &bull; Section <strong>{{ $dossier['running_section'] }}</strong></div>
                </div>
            </div>

            <div class="tc-card tc-stat-card">
                <div class="tc-stat-icon-wrapper" style="background: {{ $dossier['running_due'] > 0 ? 'rgba(239, 68, 68, 0.12)' : 'rgba(16, 185, 129, 0.12)' }}; color: {{ $dossier['running_due'] > 0 ? 'var(--accent-danger)' : 'var(--accent-success)' }};">
                    <i data-lucide="wallet" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div class="tc-stat-label">Running Due / Total Payment</div>
                    <div class="tc-stat-value" style="font-size: 1.15rem; color: {{ $dossier['running_due'] > 0 ? 'var(--accent-danger)' : 'var(--accent-success)' }};">
                        ৳{{ number_format($dossier['running_due'], 2) }}
                    </div>
                    <div class="tc-stat-sub">
                        Total Given: <strong>৳{{ number_format($dossier['total_given_payment'], 2) }}</strong>
                        @if(abs($dossier['overall_due'] - $dossier['running_due']) > 0.01)
                            &bull; Overall Due: ৳{{ number_format($dossier['overall_due'], 2) }}
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Midterm & Final Exam Financial Clearance Cards -->
        <div class="tc-grid tc-grid-2">
            <!-- Before Midterm (40% + 30% = 70% Rule) -->
            <div class="tc-card" style="border-left: 4px solid {{ $dossier['midterm_cleared'] ? 'var(--accent-success)' : 'var(--accent-warning)' }};">
                <div class="tc-card-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <div class="tc-card-title">
                        <i data-lucide="file-check-2" style="width: 18px; height: 18px; color: var(--primary);"></i>
                        <span>Before Midterm Requirement ({{ $dossier['running_semester_name'] }})</span>
                    </div>
                    <span class="tc-badge tc-badge-{{ $dossier['midterm_cleared'] ? 'success' : 'danger' }}" style="font-weight: 800;">
                        {{ $dossier['midterm_cleared'] ? 'MIDTERM CLEARED' : 'MIDTERM NOT CLEARED' }}
                    </span>
                </div>
                <div class="tc-card-body" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.75rem;">
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">REQUIRED BEFORE MID (70% + PREV DUE)</div>
                        <div style="font-size: 1.05rem; font-weight: 800;">৳{{ number_format($dossier['midterm_required_total'], 2) }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">PAID THIS SEMESTER</div>
                        <div style="font-size: 1.05rem; font-weight: 800; color: var(--accent-success);">৳{{ number_format($dossier['running_paid'], 2) }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">STILL NEED TO PAY FOR MID</div>
                        <div style="font-size: 1.05rem; font-weight: 800; color: {{ $dossier['midterm_cleared'] ? 'var(--accent-success)' : 'var(--accent-danger)' }};">
                            ৳{{ number_format($dossier['midterm_need_to_pay'], 2) }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Before Final (100% Rule) -->
            <div class="tc-card" style="border-left: 4px solid {{ $dossier['final_cleared'] ? 'var(--accent-success)' : 'var(--accent-danger)' }};">
                <div class="tc-card-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <div class="tc-card-title">
                        <i data-lucide="shield-check" style="width: 18px; height: 18px; color: var(--primary);"></i>
                        <span>Before Final Exam Requirement ({{ $dossier['running_semester_name'] }})</span>
                    </div>
                    <span class="tc-badge tc-badge-{{ $dossier['final_cleared'] ? 'success' : 'danger' }}" style="font-weight: 800;">
                        {{ $dossier['final_cleared'] ? 'FINAL CLEARED (100%)' : 'FINAL NOT CLEARED' }}
                    </span>
                </div>
                <div class="tc-card-body" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.75rem;">
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">REQUIRED BEFORE FINAL (100% + PREV DUE)</div>
                        <div style="font-size: 1.05rem; font-weight: 800;">৳{{ number_format($dossier['final_required_total'], 2) }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">PAID THIS SEMESTER</div>
                        <div style="font-size: 1.05rem; font-weight: 800; color: var(--accent-success);">৳{{ number_format($dossier['running_paid'], 2) }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">STILL NEED TO PAY FOR FINAL</div>
                        <div style="font-size: 1.05rem; font-weight: 800; color: {{ $dossier['final_cleared'] ? 'var(--accent-success)' : 'var(--accent-danger)' }};">
                            ৳{{ number_format($dossier['final_need_to_pay'], 2) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Running Semester Course Schedule & Registered Courses -->
        <div class="tc-grid tc-grid-2">
            <!-- Course Class Schedule -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <div class="tc-card-title">
                        <i data-lucide="clock" style="width: 18px; height: 18px; color: var(--primary);"></i>
                        <span>Running Semester Course Schedule ({{ $dossier['running_semester_name'] }})</span>
                    </div>
                </div>
                <div class="tc-card-body" style="padding: 0;">
                    @if($dossier['schedules']->isEmpty())
                        <div style="padding: 2rem; text-align: center; color: var(--text-muted); font-size: 0.86rem;">
                            No class schedule slots published for the student's registered courses in {{ $dossier['running_semester_name'] }}.
                        </div>
                    @else
                        <div class="tc-table-responsive">
                            <table class="tc-table">
                                <thead>
                                    <tr>
                                        <th>Day &amp; Time</th>
                                        <th>Course</th>
                                        <th>Section</th>
                                        <th>Room</th>
                                        <th>Faculty</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($dossier['schedules'] as $slot)
                                        <tr>
                                            <td>
                                                <div style="font-weight: 700;">{{ $slot->day_of_week }}</div>
                                                <div style="font-size: 0.74rem; color: var(--text-muted); font-family: monospace;">
                                                    {{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }} &ndash; {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}
                                                </div>
                                            </td>
                                            <td>
                                                <div style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $slot->section?->course?->code }}</div>
                                                <div style="font-size: 0.78rem;">{{ $slot->section?->course?->title }}</div>
                                            </td>
                                            <td><span class="tc-badge tc-badge-info">Sec {{ $slot->section?->name }}</span></td>
                                            <td style="font-size: 0.8rem;">
                                                {{ $slot->room?->room_number ?? 'TBA' }}
                                                @if($slot->room?->building)
                                                    <div style="font-size: 0.7rem; color: var(--text-muted);">{{ $slot->room->building->name }}</div>
                                                @endif
                                            </td>
                                            <td style="font-size: 0.8rem;">{{ $slot->faculty?->name ?? ($slot->section?->faculty?->name ?? 'TBA') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Running Semester Registered Courses -->
            <div class="tc-card">
                <div class="tc-card-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <div class="tc-card-title">
                        <i data-lucide="book-open" style="width: 18px; height: 18px; color: #0D9488;"></i>
                        <span>Registered Courses ({{ $dossier['registrations']->count() }})</span>
                    </div>
                    <span class="tc-badge tc-badge-neutral">{{ number_format($dossier['running_registered_credits'], 1) }} CH</span>
                </div>
                <div class="tc-card-body" style="padding: 0;">
                    @if($dossier['registrations']->isEmpty())
                        <div style="padding: 2rem; text-align: center; color: var(--text-muted); font-size: 0.86rem;">
                            No courses registered for {{ $dossier['running_semester_name'] }}.
                        </div>
                    @else
                        <div class="tc-table-responsive">
                            <table class="tc-table">
                                <thead>
                                    <tr>
                                        <th>Course</th>
                                        <th>Credits</th>
                                        <th>Section</th>
                                        <th>Instructor</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($dossier['registrations'] as $reg)
                                        <tr>
                                            <td>
                                                <div style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $reg->course?->code }}</div>
                                                <div style="font-size: 0.78rem;">{{ $reg->course?->title }}</div>
                                            </td>
                                            <td>{{ number_format((float) ($reg->course?->credit_hours ?? 0), 1) }}</td>
                                            <td><span class="tc-badge tc-badge-info">Sec {{ $reg->section?->name ?? 'A' }}</span></td>
                                            <td style="font-size: 0.8rem;">{{ $reg->section?->faculty?->name ?? 'TBA' }}</td>
                                            <td><span class="tc-badge tc-badge-success">{{ ucfirst($reg->status) }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @elseif(empty($searchQuery) && empty($requestedStudentId))
        <!-- Empty Helpful Prompt -->
        <div class="tc-card" style="padding: 2.5rem; text-align: center;">
            <i data-lucide="user-search" style="width: 44px; height: 44px; color: var(--primary); opacity: 0.5; margin: 0 auto 0.75rem;"></i>
            <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--text-main);">Enter a Student ID or Name Above</h3>
            <p style="font-size: 0.85rem; color: var(--text-muted); max-width: 520px; margin: 0.35rem auto 0;">
                @if($isDeptLocked)
                    Showing students strictly from <strong>{{ $departments->first()?->name ?? 'your department' }}</strong>. Start typing a Student ID or Name in the searchbar to view complete academic, fee clearance, and schedule information.
                @else
                    Select any Department (or keep All Departments) and search by Student Official ID or Name to view complete academic, fee clearance, and schedule information.
                @endif
            </p>
        </div>
    @endif
</div>
@endsection
