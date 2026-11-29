@extends('layouts.app')

@section('title', 'Faculty Course Allocation - Twin Campus')

@section('content')
@php
    $totalAllocatedCredits = (float) $assignments->where('is_active', true)->sum(fn ($a) => (float) ($a->course?->credit_hours ?? 0));

    $deptPayload = $departments->map(fn ($d) => [
        'id' => (int) $d->id,
        'name' => $d->name,
        'code' => $d->code,
        'label' => "{$d->code} — {$d->name}",
        'search' => strtolower("{$d->name} {$d->code}"),
    ])->values();

    $coursePayload = $courses->map(fn ($c) => [
        'id' => (int) $c->id,
        'department_id' => (int) $c->department_id,
        'dept_code' => $c->department?->code ?? 'GEN',
        'dept_name' => $c->department?->name ?? 'General',
        'code' => $c->code,
        'title' => $c->title,
        'credits' => number_format((float) $c->credit_hours, 1),
        'label' => "{$c->code} — {$c->title} (" . number_format((float) $c->credit_hours, 1) . ' CH)',
        'search' => strtolower("{$c->code} {$c->title} " . ($c->department?->code ?? '') . ' ' . ($c->department?->name ?? '')),
    ])->values();

    $facultyPayload = $facultyLoads->map(function ($fl) {
        $f = $fl['faculty'];
        $desig = $f->facultyProfile?->designation?->title ?? 'Faculty';
        $ch = number_format((float) $fl['total_credits'], 1);
        $qual = $f->facultyProfile?->academic_qualification ?? '';
        return [
            'id' => (int) $f->id,
            'department_id' => (int) ($f->department_id ?? 0),
            'dept_code' => $f->department?->code ?? 'N/A',
            'name' => $f->name,
            'code_id' => $f->official_id ?? $f->system_id,
            'designation' => $desig,
            'course_count' => (int) $fl['course_count'],
            'total_credits' => $ch,
            'qual' => $qual,
            'label' => "{$f->name} ({$desig}) • {$f->department?->code}",
            'search' => strtolower("{$f->name} {$desig} " . ($f->official_id ?? '') . " {$f->system_id} " . ($f->department?->code ?? '')),
        ];
    })->values();

    $semesterPayload = $semesters->map(fn ($s) => [
        'id' => (int) $s->id,
        'name' => $s->name,
        'is_current' => (bool) $s->is_current,
        'label' => $s->name . ($s->is_current ? ' (Active)' : ''),
        'search' => strtolower($s->name),
    ])->values();

    $roleOptions = [
        ['value' => 'primary', 'label' => 'Primary Course Instructor', 'desc' => 'Lead instructor responsible for delivery & final grading', 'search' => 'primary course instructor lead'],
        ['value' => 'co-instructor', 'label' => 'Co-Instructor', 'desc' => 'Shared theory / joint syllabus delivery', 'search' => 'co instructor joint'],
        ['value' => 'lab-instructor', 'label' => 'Lab / Tutorial Instructor', 'desc' => 'Laboratory sessions & practical assessment', 'search' => 'lab tutorial practical instructor'],
    ];

    $sectionPresets = [
        ['value' => 'A', 'label' => 'Section A', 'desc' => 'Standard Cohort A'],
        ['value' => 'B', 'label' => 'Section B', 'desc' => 'Cohort B'],
        ['value' => 'C', 'label' => 'Section C', 'desc' => 'Cohort C'],
        ['value' => 'D', 'label' => 'Section D', 'desc' => 'Cohort D'],
    ];

    $defaultDeptId = $scopedDeptId ? (string) $scopedDeptId : ((string) ($departmentId ?? ''));
    $defaultBulkDeptId = $scopedDeptId ? (string) $scopedDeptId : ((string) ($departmentId ?? ($departments->first()?->id ?? '')));
    $defaultSemId = (string) ($semester?->id ?? ($semesters->first()?->id ?? ''));
@endphp

<style>
    .tc-combo-wrap {
        position: relative;
        display: flex;
        flex-direction: column;
    }
    .tc-combo-anchor {
        position: relative;
        width: 100%;
    }
    .tc-combo-input-box {
        position: relative;
        display: flex;
        align-items: center;
    }
    .tc-combo-icon {
        position: absolute;
        left: 0.85rem;
        color: var(--text-muted);
        pointer-events: none;
        width: 16px;
        height: 16px;
    }
    .tc-combo-input {
        width: 100%;
        padding: 0.68rem 4.2rem 0.68rem 2.45rem;
        border: 1.5px solid var(--border-subtle);
        border-radius: 10px;
        background: var(--bg-card);
        color: var(--text-main);
        font-size: 0.88rem;
        font-weight: 500;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .tc-combo-input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
    }
    .tc-combo-input:disabled {
        opacity: 0.65;
        cursor: not-allowed;
        background: var(--bg-body);
    }
    .tc-combo-actions {
        position: absolute;
        right: 0.65rem;
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }
    .tc-combo-btn {
        background: none;
        border: none;
        color: var(--text-muted);
        cursor: pointer;
        padding: 0.2rem;
        display: inline-flex;
        align-items: center;
        border-radius: 6px;
    }
    .tc-combo-btn:hover {
        color: var(--text-main);
        background: var(--bg-body);
    }
    .tc-combo-menu {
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
    .tc-alloc-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
        padding-top: 1rem;
        margin-top: 0.15rem;
        border-top: 1px solid var(--border-subtle);
    }
    .tc-combo-item {
        width: 100%;
        text-align: left;
        background: transparent;
        border: none;
        border-bottom: 1px solid var(--border-subtle);
        padding: 0.65rem 0.85rem;
        border-radius: 8px;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        gap: 0.22rem;
        transition: background 0.12s ease;
        color: var(--text-main);
    }
    .tc-combo-item:last-child {
        border-bottom: none;
    }
    .tc-combo-item:hover,
    .tc-combo-item.is-selected {
        background: rgba(37, 99, 235, 0.08);
    }
    .tc-combo-item-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
    }
    .tc-combo-item-title {
        font-weight: 800;
        font-size: 0.9rem;
        color: var(--primary);
    }
    .tc-combo-item-meta {
        font-size: 0.76rem;
        color: var(--text-muted);
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        align-items: center;
    }
</style>

<div style="display: flex; flex-direction: column; gap: 1.5rem;"
     x-data="{
        assignMode: 'single',
        isDeptScoped: @js((bool) $scopedDeptId),
        depts: @js($deptPayload),
        courses: @js($coursePayload),
        faculties: @js($facultyPayload),
        semesters: @js($semesterPayload),
        rolesList: @js($roleOptions),
        sectionPresets: @js($sectionPresets),
        formNotice: '',

        // Single assignment unified combobox states
        singleDeptId: @js($defaultDeptId),
        singleDeptQuery: '',
        openSingleDept: false,

        singleCourseId: '',
        singleCourseQuery: '',
        openSingleCourse: false,

        singleFacultyId: '',
        singleFacultyQuery: '',
        openSingleFaculty: false,

        singleSemId: @js($defaultSemId),
        singleSemQuery: '',
        openSingleSem: false,

        singleSectionLabel: '',
        openSingleSection: false,

        singleRoleType: 'primary',
        singleRoleQuery: '',
        openSingleRole: false,

        // Bulk assignment unified combobox states
        bulkDeptId: @js($defaultBulkDeptId),
        bulkDeptQuery: '',
        openBulkDept: false,

        bulkCourseSearch: '',
        bulkSelectedCourseIds: [],

        bulkFacultyId: '',
        bulkFacultyQuery: '',
        openBulkFaculty: false,

        bulkSemId: @js($defaultSemId),
        bulkSemQuery: '',
        openBulkSem: false,

        bulkSectionLabel: '',
        openBulkSection: false,

        bulkRoleType: 'primary',
        bulkRoleQuery: '',
        openBulkRole: false,

        init() {
            if (this.singleDeptId) {
                const d = this.deptById(this.singleDeptId);
                if (d) this.singleDeptQuery = d.label;
            }
            if (this.bulkDeptId) {
                const d = this.deptById(this.bulkDeptId);
                if (d) this.bulkDeptQuery = d.label;
            }
            const ss = this.semById(this.singleSemId);
            if (ss) this.singleSemQuery = ss.label;
            const bs = this.semById(this.bulkSemId);
            if (bs) this.bulkSemQuery = bs.label;
            const sr = this.roleByValue(this.singleRoleType);
            if (sr) this.singleRoleQuery = sr.label;
            const br = this.roleByValue(this.bulkRoleType);
            if (br) this.bulkRoleQuery = br.label;
        },

        deptById(id) { return this.depts.find(d => String(d.id) === String(id)) || null; },
        courseById(id) { return this.courses.find(c => String(c.id) === String(id)) || null; },
        facultyById(id) { return this.faculties.find(f => String(f.id) === String(id)) || null; },
        semById(id) { return this.semesters.find(s => String(s.id) === String(id)) || null; },
        roleByValue(v) { return this.rolesList.find(r => r.value === v) || null; },

        filteredDepts(query, selectedId) {
            const q = (query || '').trim().toLowerCase();
            const sel = this.deptById(selectedId);
            if (!q || (sel && q === sel.label.toLowerCase())) return this.depts;
            return this.depts.filter(d => d.search.includes(q));
        },

        activeSingleDeptId() {
            const c = this.courseById(this.singleCourseId);
            if (c) return String(c.department_id);
            return this.singleDeptId ? String(this.singleDeptId) : '';
        },

        filteredSingleCourses() {
            const q = (this.singleCourseQuery || '').trim().toLowerCase();
            const sel = this.courseById(this.singleCourseId);
            const activeFilter = q && !(sel && q === sel.label.toLowerCase()) ? q : '';
            return this.courses.filter(c => {
                if (this.singleDeptId && String(c.department_id) !== String(this.singleDeptId)) return false;
                if (activeFilter && !c.search.includes(activeFilter)) return false;
                return true;
            });
        },

        filteredSingleFaculties() {
            const deptId = this.activeSingleDeptId();
            if (!deptId) return [];
            const q = (this.singleFacultyQuery || '').trim().toLowerCase();
            const sel = this.facultyById(this.singleFacultyId);
            const activeFilter = q && !(sel && q === sel.label.toLowerCase()) ? q : '';
            return this.faculties.filter(f => {
                if (String(f.department_id) !== String(deptId)) return false;
                if (activeFilter && !f.search.includes(activeFilter)) return false;
                return true;
            });
        },

        selectSingleDept(d) {
            this.singleDeptId = d ? String(d.id) : '';
            this.singleDeptQuery = d ? d.label : '';
            this.openSingleDept = false;
            const c = this.courseById(this.singleCourseId);
            if (c && this.singleDeptId && String(c.department_id) !== String(this.singleDeptId)) {
                this.clearSingleCourse();
            }
            const f = this.facultyById(this.singleFacultyId);
            if (f && this.singleDeptId && String(f.department_id) !== String(this.singleDeptId)) {
                this.clearSingleFaculty();
            }
        },

        clearSingleDept() {
            if (this.isDeptScoped) return;
            this.singleDeptId = '';
            this.singleDeptQuery = '';
            this.openSingleDept = true;
        },

        selectSingleCourse(c) {
            this.singleCourseId = String(c.id);
            this.singleCourseQuery = c.label;
            this.openSingleCourse = false;
            if (!this.isDeptScoped) {
                this.singleDeptId = String(c.department_id);
                const d = this.deptById(c.department_id);
                if (d) this.singleDeptQuery = d.label;
            }
            const f = this.facultyById(this.singleFacultyId);
            if (f && String(f.department_id) !== String(c.department_id)) {
                this.clearSingleFaculty();
            }
        },

        clearSingleCourse() {
            this.singleCourseId = '';
            this.singleCourseQuery = '';
            this.openSingleCourse = true;
        },

        selectSingleFaculty(f) {
            this.singleFacultyId = String(f.id);
            this.singleFacultyQuery = f.label;
            this.openSingleFaculty = false;
        },

        clearSingleFaculty() {
            this.singleFacultyId = '';
            this.singleFacultyQuery = '';
        },

        filteredBulkCourses() {
            if (!this.bulkDeptId) return [];
            const q = (this.bulkCourseSearch || '').trim().toLowerCase();
            return this.courses.filter(c => {
                if (String(c.department_id) !== String(this.bulkDeptId)) return false;
                if (q && !c.search.includes(q)) return false;
                return true;
            });
        },

        filteredBulkFaculties() {
            if (!this.bulkDeptId) return [];
            const q = (this.bulkFacultyQuery || '').trim().toLowerCase();
            const sel = this.facultyById(this.bulkFacultyId);
            const activeFilter = q && !(sel && q === sel.label.toLowerCase()) ? q : '';
            return this.faculties.filter(f => {
                if (String(f.department_id) !== String(this.bulkDeptId)) return false;
                if (activeFilter && !f.search.includes(activeFilter)) return false;
                return true;
            });
        },

        selectBulkDept(d) {
            this.bulkDeptId = d ? String(d.id) : '';
            this.bulkDeptQuery = d ? d.label : '';
            this.openBulkDept = false;
            this.bulkSelectedCourseIds = [];
            this.bulkFacultyId = '';
            this.bulkFacultyQuery = '';
        },

        clearBulkDept() {
            if (this.isDeptScoped) return;
            this.bulkDeptId = '';
            this.bulkDeptQuery = '';
            this.bulkSelectedCourseIds = [];
            this.bulkFacultyId = '';
            this.bulkFacultyQuery = '';
            this.openBulkDept = true;
        },

        selectBulkFaculty(f) {
            this.bulkFacultyId = String(f.id);
            this.bulkFacultyQuery = f.label;
            this.openBulkFaculty = false;
        },

        clearBulkFaculty() {
            this.bulkFacultyId = '';
            this.bulkFacultyQuery = '';
        },

        selectAllFilteredBulkCourses() {
            const visibleIds = this.filteredBulkCourses().map(c => String(c.id));
            const merged = new Set([...this.bulkSelectedCourseIds.map(String), ...visibleIds]);
            this.bulkSelectedCourseIds = Array.from(merged);
        },

        clearBulkCourses() {
            this.bulkSelectedCourseIds = [];
        },

        filteredSemesters(query, selectedId) {
            const q = (query || '').trim().toLowerCase();
            const sel = this.semById(selectedId);
            if (!q || (sel && q === sel.label.toLowerCase())) return this.semesters;
            return this.semesters.filter(s => s.search.includes(q));
        },

        filteredRoles(query, selectedVal) {
            const q = (query || '').trim().toLowerCase();
            const sel = this.roleByValue(selectedVal);
            if (!q || (sel && q === sel.label.toLowerCase())) return this.rolesList;
            return this.rolesList.filter(r => r.search.includes(q));
        },

        validateSingleSubmit(e) {
            this.formNotice = '';
            if (!this.singleCourseId) {
                e.preventDefault();
                this.formNotice = 'Please select a Course from the searchable dropdown first.';
                this.openSingleCourse = true;
                return;
            }
            if (!this.singleFacultyId) {
                e.preventDefault();
                this.formNotice = 'Please select a Department Faculty Scholar for the selected course.';
                this.openSingleFaculty = true;
            }
        },

        validateBulkSubmit(e) {
            this.formNotice = '';
            if (!this.bulkDeptId) {
                e.preventDefault();
                this.formNotice = 'Please select a Department first.';
                this.openBulkDept = true;
                return;
            }
            if (this.bulkSelectedCourseIds.length === 0) {
                e.preventDefault();
                this.formNotice = 'Please select at least one course to allocate.';
                return;
            }
            if (!this.bulkFacultyId) {
                e.preventDefault();
                this.formNotice = 'Please select a Faculty Scholar from the department dropdown.';
                this.openBulkFaculty = true;
            }
        }
     }">

    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Institutional Governance</span>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">Faculty Course Allocation</span>
            </div>
            <h1 style="font-size: 1.55rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Faculty Course Allocation &amp; Teaching Load Center
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Strict same-department policy active: faculty members can only be allocated courses belonging to their own academic department for <strong>{{ $semester?->name ?? 'Running Semester' }}</strong>.
            </p>
        </div>

        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
            @if($scopedDeptId)
                <span class="tc-badge tc-badge-info" style="align-self: center; padding: 0.45rem 0.85rem; font-weight: 700;">
                    Department Head Scope Active
                </span>
            @endif
            <a href="{{ route('admin.users.create', ['type' => 'faculty']) }}" class="tc-btn tc-btn-primary" style="display: flex; align-items: center; gap: 0.45rem;">
                <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i>
                <span>Add New Faculty</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="tc-alert tc-alert-success" style="padding: 0.9rem 1.2rem; border-radius: 10px;">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="tc-alert tc-alert-danger" style="padding: 0.9rem 1.2rem; border-radius: 10px;">
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="tc-alert tc-alert-danger" style="padding: 0.9rem 1.2rem; border-radius: 10px;">
            <ul style="margin: 0; padding-left: 1.2rem; font-size: 0.85rem;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div x-show="formNotice" x-cloak class="tc-alert tc-alert-warning" style="padding: 0.85rem 1.15rem; border-radius: 10px;" x-text="formNotice"></div>

    <!-- Stats Strip -->
    <div class="tc-grid tc-grid-4">
        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(37, 99, 235, 0.12); color: var(--primary);">
                <i data-lucide="book-open-check" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Active Allocations</div>
                <div class="tc-stat-value">{{ $assignments->where('is_active', true)->count() }}</div>
                <div class="tc-stat-sub">{{ $semester?->name ?? 'Current Term' }}</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(13, 148, 136, 0.12); color: #0D9488;">
                <i data-lucide="clock" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Allocated Credit Hours</div>
                <div class="tc-stat-value">{{ number_format($totalAllocatedCredits, 1) }}</div>
                <div class="tc-stat-sub">Total teaching CH</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(124, 58, 237, 0.12); color: #7C3AED;">
                <i data-lucide="users" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Eligible Faculty</div>
                <div class="tc-stat-value">{{ $facultyMembers->count() }}</div>
                <div class="tc-stat-sub">Same-dept matched scholars</div>
            </div>
        </div>

        <div class="tc-card tc-stat-card">
            <div class="tc-stat-icon-wrapper" style="background: rgba(245, 158, 11, 0.12); color: #F59E0B;">
                <i data-lucide="library" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div class="tc-stat-label">Catalog Courses</div>
                <div class="tc-stat-value">{{ $courses->count() }}</div>
                <div class="tc-stat-sub">Available for allocation</div>
            </div>
        </div>
    </div>

    <!-- Course Allocation Form Card -->
    <div class="tc-card" style="overflow: visible;">
        <div class="tc-card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div class="tc-card-title">
                <i data-lucide="book-plus" style="width: 18px; height: 18px; color: var(--primary);"></i>
                <span>Department-Scoped Course Allocation</span>
            </div>
            <div style="display: flex; gap: 0.4rem;">
                <button type="button" @click="assignMode = 'single'; formNotice = '';" :class="assignMode === 'single' ? 'tc-btn tc-btn-primary tc-btn-sm' : 'tc-btn tc-btn-outline tc-btn-sm'">
                    Single Course Assign
                </button>
                <button type="button" @click="assignMode = 'bulk'; formNotice = '';" :class="assignMode === 'bulk' ? 'tc-btn tc-btn-primary tc-btn-sm' : 'tc-btn tc-btn-outline tc-btn-sm'">
                    Multi-Course Bulk Assign
                </button>
            </div>
        </div>

        <div class="tc-card-body" style="overflow: visible;">
            @if($facultyMembers->isEmpty() || $courses->isEmpty())
                <div style="padding: 1.5rem; text-align: center; color: var(--text-muted);">
                    No active faculty members or courses available within the selected scope.
                </div>
            @else
                <!-- SINGLE COURSE ALLOCATION (Unified Single-Field Searchable Dropdowns) -->
                <form x-show="assignMode === 'single'"
                      @submit="validateSingleSubmit($event)"
                      action="{{ route('admin.faculty-courses.store') }}"
                      method="POST"
                      style="display: flex; flex-direction: column; gap: 1.15rem;">
                    @csrf
                    <input type="hidden" name="course_id" :value="singleCourseId">
                    <input type="hidden" name="faculty_user_id" :value="singleFacultyId">
                    <input type="hidden" name="semester_id" :value="singleSemId">
                    <input type="hidden" name="role_type" :value="singleRoleType">

                    <!-- Step 1: Filter by Department (Single Unified Searchbar + Dropdown) -->
                    <div class="tc-combo-wrap" @click.outside="openSingleDept = false" @keydown.escape="openSingleDept = false">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                            <label class="tc-label" style="margin: 0;">Step 1: Filter by Department (Search &amp; Select)</label>
                            <span class="tc-badge tc-badge-neutral" style="font-size: 0.72rem;" x-text="singleDeptId ? 'Filtered to ' + (deptById(singleDeptId)?.code || '') : 'Showing All Departments'"></span>
                        </div>

                        <div class="tc-combo-anchor">
                            <div class="tc-combo-input-box">
                                <i data-lucide="search" class="tc-combo-icon"></i>
                                <input type="text"
                                       x-model="singleDeptQuery"
                                       @focus="if(!isDeptScoped) openSingleDept = true"
                                       @input="if(!isDeptScoped){ openSingleDept = true; if(!singleDeptQuery) singleDeptId = ''; }"
                                       class="tc-combo-input"
                                       placeholder="Search & select department (e.g. CSE, EEE, BBA)..."
                                       :disabled="isDeptScoped">
                                <div class="tc-combo-actions">
                                    <button type="button" x-show="singleDeptId && !isDeptScoped" @click="clearSingleDept()" class="tc-combo-btn" title="Clear department filter">
                                        <i data-lucide="x" style="width: 14px; height: 14px;"></i>
                                    </button>
                                    <button type="button" x-show="!isDeptScoped" @click="openSingleDept = !openSingleDept" class="tc-combo-btn" title="Toggle list">
                                        <i data-lucide="chevron-down" style="width: 15px; height: 15px;"></i>
                                    </button>
                                </div>
                            </div>

                            <div x-show="openSingleDept" x-cloak class="tc-combo-menu">
                                <button type="button" @click="selectSingleDept(null)" class="tc-combo-item" :class="!singleDeptId ? 'is-selected' : ''">
                                    <div class="tc-combo-item-top">
                                        <span class="tc-combo-item-title">All Academic Departments</span>
                                        <span class="tc-badge tc-badge-neutral" style="font-size: 0.68rem;">Unfiltered</span>
                                    </div>
                                    <div class="tc-combo-item-meta">View courses across all departments</div>
                                </button>
                                <template x-for="d in filteredDepts(singleDeptQuery, singleDeptId)" :key="d.id">
                                    <button type="button" @click="selectSingleDept(d)" class="tc-combo-item" :class="String(singleDeptId) === String(d.id) ? 'is-selected' : ''">
                                        <div class="tc-combo-item-top">
                                            <span class="tc-combo-item-title" x-text="d.code"></span>
                                            <span class="tc-badge tc-badge-info" style="font-size: 0.68rem;">Department</span>
                                        </div>
                                        <div class="tc-combo-item-meta" x-text="d.name"></div>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2 (1st Main Field: Select Course) & Step 3 (2nd Main Field: Select Dept Faculty) -->
                    <div class="tc-grid tc-grid-2" style="gap: 1.15rem; align-items: start;">
                        <!-- 1st: Select Course (Unified Search + Dropdown) -->
                        <div class="tc-combo-wrap" @click.outside="openSingleCourse = false" @keydown.escape="openSingleCourse = false">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                                <label class="tc-label" style="margin: 0;">1st &bull; Select Course <span class="required">*</span></label>
                                <span class="tc-badge tc-badge-info" style="font-size: 0.7rem;" x-text="filteredSingleCourses().length + ' course(s)'"></span>
                            </div>

                            <div class="tc-combo-anchor">
                                <div class="tc-combo-input-box">
                                    <i data-lucide="search" class="tc-combo-icon"></i>
                                    <input type="text"
                                           x-model="singleCourseQuery"
                                           @focus="openSingleCourse = true"
                                           @input="openSingleCourse = true; singleCourseId = '';"
                                           class="tc-combo-input"
                                           placeholder="Search by course code or title (e.g. CSE 1101)...">
                                    <div class="tc-combo-actions">
                                        <button type="button" x-show="singleCourseQuery" @click="clearSingleCourse()" class="tc-combo-btn" title="Clear course">
                                            <i data-lucide="x" style="width: 14px; height: 14px;"></i>
                                        </button>
                                        <button type="button" @click="openSingleCourse = !openSingleCourse" class="tc-combo-btn" title="Toggle courses">
                                            <i data-lucide="chevron-down" style="width: 15px; height: 15px;"></i>
                                        </button>
                                    </div>
                                </div>

                                <div x-show="openSingleCourse" x-cloak class="tc-combo-menu">
                                    <template x-if="filteredSingleCourses().length === 0">
                                        <div style="padding: 1rem; text-align: center; font-size: 0.82rem; color: var(--text-muted);">
                                            No courses match your filter.
                                        </div>
                                    </template>
                                    <template x-for="c in filteredSingleCourses()" :key="c.id">
                                        <button type="button" @click="selectSingleCourse(c)" class="tc-combo-item" :class="String(singleCourseId) === String(c.id) ? 'is-selected' : ''">
                                            <div class="tc-combo-item-top">
                                                <span class="tc-combo-item-title" x-text="c.code"></span>
                                                <span class="tc-badge tc-badge-neutral" style="font-size: 0.7rem; font-family: monospace;" x-text="c.credits + ' CH'"></span>
                                            </div>
                                            <div class="tc-combo-item-meta">
                                                <span x-text="c.title"></span>
                                                <span>&bull;</span>
                                                <strong x-text="c.dept_code"></strong>
                                            </div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- 2nd: Select Faculty Under Course's Department (Unified Search + Dropdown) -->
                        <div class="tc-combo-wrap" @click.outside="openSingleFaculty = false" @keydown.escape="openSingleFaculty = false">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                                <label class="tc-label" style="margin: 0;">2nd &bull; Select Department Faculty <span class="required">*</span></label>
                                <span class="tc-badge tc-badge-success" style="font-size: 0.7rem;" x-text="activeSingleDeptId() ? (filteredSingleFaculties().length + ' scholar(s) in ' + (deptById(activeSingleDeptId())?.code || '')) : 'Select course/dept first'"></span>
                            </div>

                            <div class="tc-combo-anchor">
                                <div class="tc-combo-input-box">
                                    <i data-lucide="search" class="tc-combo-icon"></i>
                                    <input type="text"
                                           x-model="singleFacultyQuery"
                                           @focus="if(activeSingleDeptId()) openSingleFaculty = true"
                                           @input="if(activeSingleDeptId()){ openSingleFaculty = true; singleFacultyId = ''; }"
                                           class="tc-combo-input"
                                           :disabled="!activeSingleDeptId()"
                                           :placeholder="activeSingleDeptId() ? 'Search faculty by name, ID, or designation...' : 'Select a department or course first...'">
                                    <div class="tc-combo-actions">
                                        <button type="button" x-show="singleFacultyQuery && activeSingleDeptId()" @click="clearSingleFaculty(); openSingleFaculty = true;" class="tc-combo-btn" title="Clear faculty">
                                            <i data-lucide="x" style="width: 14px; height: 14px;"></i>
                                        </button>
                                        <button type="button" x-show="activeSingleDeptId()" @click="openSingleFaculty = !openSingleFaculty" class="tc-combo-btn" title="Toggle faculty list">
                                            <i data-lucide="chevron-down" style="width: 15px; height: 15px;"></i>
                                        </button>
                                    </div>
                                </div>

                                <div x-show="openSingleFaculty && activeSingleDeptId()" x-cloak class="tc-combo-menu">
                                    <template x-if="filteredSingleFaculties().length === 0">
                                        <div style="padding: 1rem; text-align: center; font-size: 0.82rem; color: var(--text-muted);">
                                            No active faculty found in this department.
                                            <a href="{{ route('admin.users.create', ['type' => 'faculty']) }}" style="color: var(--primary); font-weight: 700;">Add Faculty &rarr;</a>
                                        </div>
                                    </template>
                                    <template x-for="f in filteredSingleFaculties()" :key="f.id">
                                        <button type="button" @click="selectSingleFaculty(f)" class="tc-combo-item" :class="String(singleFacultyId) === String(f.id) ? 'is-selected' : ''">
                                            <div class="tc-combo-item-top">
                                                <span class="tc-combo-item-title" x-text="f.name"></span>
                                                <span class="tc-badge tc-badge-info" style="font-size: 0.7rem; font-family: monospace;" x-text="f.course_count + ' courses • ' + f.total_credits + ' CH'"></span>
                                            </div>
                                            <div class="tc-combo-item-meta">
                                                <span x-text="f.designation"></span>
                                                <span>&bull;</span>
                                                <span style="font-family: monospace;" x-text="f.code_id"></span>
                                                <span>&bull;</span>
                                                <strong x-text="f.dept_code"></strong>
                                            </div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4: Symmetrical Semester, Section & Instruction Role Row -->
                    <div class="tc-grid tc-grid-3" style="gap: 1.15rem; align-items: start;">
                        <!-- Semester Combobox -->
                        <div class="tc-combo-wrap" @click.outside="openSingleSem = false" @keydown.escape="openSingleSem = false">
                            <label class="tc-label">Academic Semester <span class="required">*</span></label>
                            <div class="tc-combo-anchor">
                                <div class="tc-combo-input-box">
                                    <i data-lucide="calendar" class="tc-combo-icon"></i>
                                    <input type="text"
                                           x-model="singleSemQuery"
                                           @focus="openSingleSem = true"
                                           @input="openSingleSem = true"
                                           class="tc-combo-input"
                                           placeholder="Search semester...">
                                    <div class="tc-combo-actions">
                                        <button type="button" @click="openSingleSem = !openSingleSem" class="tc-combo-btn">
                                            <i data-lucide="chevron-down" style="width: 15px; height: 15px;"></i>
                                        </button>
                                    </div>
                                </div>
                                <div x-show="openSingleSem" x-cloak class="tc-combo-menu">
                                    <template x-for="s in filteredSemesters(singleSemQuery, singleSemId)" :key="s.id">
                                        <button type="button" @click="singleSemId = String(s.id); singleSemQuery = s.label; openSingleSem = false;" class="tc-combo-item" :class="String(singleSemId) === String(s.id) ? 'is-selected' : ''">
                                            <div class="tc-combo-item-top">
                                                <span class="tc-combo-item-title" x-text="s.name"></span>
                                                <span x-show="s.is_current" class="tc-badge tc-badge-success" style="font-size: 0.68rem;">Active</span>
                                            </div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Section Unified Search/Input + Dropdown -->
                        <div class="tc-combo-wrap" @click.outside="openSingleSection = false" @keydown.escape="openSingleSection = false">
                            <label class="tc-label">Section Label</label>
                            <div class="tc-combo-anchor">
                                <div class="tc-combo-input-box">
                                    <i data-lucide="grid" class="tc-combo-icon"></i>
                                    <input type="text"
                                           name="section_label"
                                           x-model="singleSectionLabel"
                                           @focus="openSingleSection = true"
                                           @input="openSingleSection = true"
                                           class="tc-combo-input"
                                           maxlength="20"
                                           placeholder="Search or type (A, B...)">
                                    <div class="tc-combo-actions">
                                        <button type="button" x-show="singleSectionLabel" @click="singleSectionLabel = ''; openSingleSection = true;" class="tc-combo-btn">
                                            <i data-lucide="x" style="width: 14px; height: 14px;"></i>
                                        </button>
                                        <button type="button" @click="openSingleSection = !openSingleSection" class="tc-combo-btn">
                                            <i data-lucide="chevron-down" style="width: 15px; height: 15px;"></i>
                                        </button>
                                    </div>
                                </div>
                                <div x-show="openSingleSection" x-cloak class="tc-combo-menu">
                                    <template x-for="sec in sectionPresets.filter(p => !singleSectionLabel || p.label.toLowerCase().includes(singleSectionLabel.toLowerCase()))" :key="sec.value">
                                        <button type="button" @click="singleSectionLabel = sec.value; openSingleSection = false;" class="tc-combo-item" :class="singleSectionLabel.toUpperCase() === sec.value ? 'is-selected' : ''">
                                            <div class="tc-combo-item-top">
                                                <span class="tc-combo-item-title" x-text="sec.label"></span>
                                                <span class="tc-combo-item-meta" x-text="sec.desc"></span>
                                            </div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Instruction Role Combobox -->
                        <div class="tc-combo-wrap" @click.outside="openSingleRole = false" @keydown.escape="openSingleRole = false">
                            <label class="tc-label">Instruction Role <span class="required">*</span></label>
                            <div class="tc-combo-anchor">
                                <div class="tc-combo-input-box">
                                    <i data-lucide="user-check" class="tc-combo-icon"></i>
                                    <input type="text"
                                           x-model="singleRoleQuery"
                                           @focus="openSingleRole = true"
                                           @input="openSingleRole = true"
                                           class="tc-combo-input"
                                           placeholder="Search role...">
                                    <div class="tc-combo-actions">
                                        <button type="button" @click="openSingleRole = !openSingleRole" class="tc-combo-btn">
                                            <i data-lucide="chevron-down" style="width: 15px; height: 15px;"></i>
                                        </button>
                                    </div>
                                </div>
                                <div x-show="openSingleRole" x-cloak class="tc-combo-menu">
                                    <template x-for="r in filteredRoles(singleRoleQuery, singleRoleType)" :key="r.value">
                                        <button type="button" @click="singleRoleType = r.value; singleRoleQuery = r.label; openSingleRole = false;" class="tc-combo-item" :class="singleRoleType === r.value ? 'is-selected' : ''">
                                            <div class="tc-combo-item-title" x-text="r.label"></div>
                                            <div class="tc-combo-item-meta" x-text="r.desc"></div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Clean Single-Line Footer Bar -->
                    <div class="tc-alloc-footer">
                        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; flex: 1; min-width: 280px;">
                            <input type="text" name="notes" class="tc-input" placeholder="Optional remark / room note..." style="max-width: 340px; font-size: 0.84rem;">
                            <label style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem; color: var(--text-muted); cursor: pointer;">
                                <input type="checkbox" name="sync_section" value="1" checked> Sync offered section for Gradebook &amp; Routine
                            </label>
                        </div>

                        <button type="submit" class="tc-btn tc-btn-primary" style="padding: 0.68rem 1.45rem; font-weight: 700;">
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span>Assign Course to Faculty</span>
                        </button>
                    </div>
                </form>

                <!-- MULTI-COURSE BULK ALLOCATION (Unified Single-Field Searchable Dropdowns) -->
                <form x-show="assignMode === 'bulk'"
                      x-cloak
                      @submit="validateBulkSubmit($event)"
                      action="{{ route('admin.faculty-courses.store-bulk') }}"
                      method="POST"
                      style="display: flex; flex-direction: column; gap: 1.15rem;">
                    @csrf
                    <input type="hidden" name="faculty_user_id" :value="bulkFacultyId">
                    <input type="hidden" name="semester_id" :value="bulkSemId">
                    <input type="hidden" name="role_type" :value="bulkRoleType">

                    <!-- Step 1: Select Department (Unified Single-Field Search + Dropdown) -->
                    <div class="tc-combo-wrap" @click.outside="openBulkDept = false" @keydown.escape="openBulkDept = false">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                            <label class="tc-label" style="margin: 0;">Step 1: Select Department <span class="required">*</span></label>
                            <span class="tc-badge tc-badge-info" style="font-size: 0.72rem;" x-text="bulkDeptId ? ('Active Dept: ' + (deptById(bulkDeptId)?.code || '')) : 'Choose Department'"></span>
                        </div>

                        <div class="tc-combo-anchor">
                            <div class="tc-combo-input-box">
                                <i data-lucide="search" class="tc-combo-icon"></i>
                                <input type="text"
                                       x-model="bulkDeptQuery"
                                       @focus="if(!isDeptScoped) openBulkDept = true"
                                       @input="if(!isDeptScoped){ openBulkDept = true; if(!bulkDeptQuery) clearBulkDept(); }"
                                       class="tc-combo-input"
                                       placeholder="Search & select department (e.g. CSE, EEE)..."
                                       :disabled="isDeptScoped">
                                <div class="tc-combo-actions">
                                    <button type="button" x-show="bulkDeptId && !isDeptScoped" @click="clearBulkDept()" class="tc-combo-btn" title="Clear department">
                                        <i data-lucide="x" style="width: 14px; height: 14px;"></i>
                                    </button>
                                    <button type="button" x-show="!isDeptScoped" @click="openBulkDept = !openBulkDept" class="tc-combo-btn">
                                        <i data-lucide="chevron-down" style="width: 15px; height: 15px;"></i>
                                    </button>
                                </div>
                            </div>

                            <div x-show="openBulkDept" x-cloak class="tc-combo-menu">
                                <template x-for="d in filteredDepts(bulkDeptQuery, bulkDeptId)" :key="d.id">
                                    <button type="button" @click="selectBulkDept(d)" class="tc-combo-item" :class="String(bulkDeptId) === String(d.id) ? 'is-selected' : ''">
                                        <div class="tc-combo-item-top">
                                            <span class="tc-combo-item-title" x-text="d.code"></span>
                                            <span class="tc-badge tc-badge-info" style="font-size: 0.68rem;">Department</span>
                                        </div>
                                        <div class="tc-combo-item-meta" x-text="d.name"></div>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Department Courses Multi-Select Unified Search & Checklist -->
                    <div style="border: 1.5px solid var(--border-subtle); border-radius: 12px; background: var(--bg-card); overflow: hidden;">
                        <div style="padding: 0.75rem 0.9rem; border-bottom: 1px solid var(--border-subtle); background: var(--bg-body); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.65rem;">
                            <div>
                                <strong style="font-size: 0.88rem; color: var(--text-main);">Step 2: Select Courses in <span x-text="deptById(bulkDeptId)?.code || 'Department'"></span> <span class="required">*</span></strong>
                                <div style="font-size: 0.74rem; color: var(--text-muted);">
                                    Showing <span x-text="filteredBulkCourses().length"></span> course(s) &bull;
                                    <strong style="color: var(--primary);" x-text="bulkSelectedCourseIds.length"></strong> selected
                                </div>
                            </div>

                            <div style="display: flex; gap: 0.45rem; flex-wrap: wrap; align-items: center; flex: 1; justify-content: flex-end; min-width: 240px;">
                                <div class="tc-combo-input-box" style="flex: 1; max-width: 280px;">
                                    <i data-lucide="search" class="tc-combo-icon" style="left: 0.7rem;"></i>
                                    <input type="text" x-model="bulkCourseSearch" class="tc-combo-input" style="padding: 0.42rem 0.75rem 0.42rem 2.1rem; font-size: 0.82rem;" placeholder="Search courses by code or title..." :disabled="!bulkDeptId">
                                </div>
                                <button type="button" @click="selectAllFilteredBulkCourses()" class="tc-btn tc-btn-outline tc-btn-sm" :disabled="!bulkDeptId || filteredBulkCourses().length === 0">Select All</button>
                                <button type="button" @click="clearBulkCourses()" class="tc-btn tc-btn-outline tc-btn-sm" :disabled="bulkSelectedCourseIds.length === 0">Clear</button>
                            </div>
                        </div>

                        <template x-if="!bulkDeptId">
                            <div style="padding: 1.5rem; text-align: center; color: var(--text-muted); font-size: 0.85rem;">
                                Choose a department in Step 1 above to browse its courses.
                            </div>
                        </template>

                        <template x-if="bulkDeptId && filteredBulkCourses().length === 0">
                            <div style="padding: 1.5rem; text-align: center; color: var(--text-muted); font-size: 0.85rem;">
                                No matching courses found in this department.
                            </div>
                        </template>

                        <div x-show="bulkDeptId && filteredBulkCourses().length > 0"
                             style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 0.55rem; max-height: 240px; overflow-y: auto; padding: 0.75rem;">
                            <template x-for="c in filteredBulkCourses()" :key="c.id">
                                <label style="display: flex; align-items: flex-start; gap: 0.55rem; padding: 0.6rem 0.75rem; border: 1px solid var(--border-subtle); border-radius: 9px; background: var(--bg-body); cursor: pointer;"
                                       :style="bulkSelectedCourseIds.includes(String(c.id)) ? 'border-color: var(--primary); background: rgba(37, 99, 235, 0.06);' : ''">
                                    <input type="checkbox" name="course_ids[]" :value="String(c.id)" x-model="bulkSelectedCourseIds" style="margin-top: 0.2rem;">
                                    <span style="display: flex; flex-direction: column; gap: 0.12rem;">
                                        <span style="font-weight: 800; font-size: 0.86rem; color: var(--primary); font-family: monospace;" x-text="c.code + ' • ' + c.credits + ' CH'"></span>
                                        <span style="font-size: 0.78rem; color: var(--text-main);" x-text="c.title"></span>
                                    </span>
                                </label>
                            </template>
                        </div>
                    </div>

                    <!-- Step 3 & Step 4: Symmetrical 4-Column Row (Faculty, Semester, Section, Role) -->
                    <div class="tc-grid tc-grid-2" style="gap: 1.15rem; align-items: start;">
                        <!-- Step 3: Department Faculty Unified Combobox -->
                        <div class="tc-combo-wrap" @click.outside="openBulkFaculty = false" @keydown.escape="openBulkFaculty = false">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                                <label class="tc-label" style="margin: 0;">Step 3: Select Department Faculty <span class="required">*</span></label>
                                <span class="tc-badge tc-badge-success" style="font-size: 0.7rem;" x-text="bulkDeptId ? (filteredBulkFaculties().length + ' scholar(s) in ' + (deptById(bulkDeptId)?.code || '')) : 'Select dept'"></span>
                            </div>

                            <div class="tc-combo-anchor">
                                <div class="tc-combo-input-box">
                                    <i data-lucide="search" class="tc-combo-icon"></i>
                                    <input type="text"
                                           x-model="bulkFacultyQuery"
                                           @focus="if(bulkDeptId) openBulkFaculty = true"
                                           @input="if(bulkDeptId){ openBulkFaculty = true; bulkFacultyId = ''; }"
                                           class="tc-combo-input"
                                           :disabled="!bulkDeptId"
                                           :placeholder="bulkDeptId ? 'Search faculty by name, ID, or designation...' : 'Choose department first...'">
                                    <div class="tc-combo-actions">
                                        <button type="button" x-show="bulkFacultyQuery && bulkDeptId" @click="clearBulkFaculty(); openBulkFaculty = true;" class="tc-combo-btn">
                                            <i data-lucide="x" style="width: 14px; height: 14px;"></i>
                                        </button>
                                        <button type="button" x-show="bulkDeptId" @click="openBulkFaculty = !openBulkFaculty" class="tc-combo-btn">
                                            <i data-lucide="chevron-down" style="width: 15px; height: 15px;"></i>
                                        </button>
                                    </div>
                                </div>

                                <div x-show="openBulkFaculty && bulkDeptId" x-cloak class="tc-combo-menu">
                                    <template x-if="filteredBulkFaculties().length === 0">
                                        <div style="padding: 1rem; text-align: center; font-size: 0.82rem; color: var(--text-muted);">
                                            No active faculty in this department.
                                        </div>
                                    </template>
                                    <template x-for="f in filteredBulkFaculties()" :key="f.id">
                                        <button type="button" @click="selectBulkFaculty(f)" class="tc-combo-item" :class="String(bulkFacultyId) === String(f.id) ? 'is-selected' : ''">
                                            <div class="tc-combo-item-top">
                                                <span class="tc-combo-item-title" x-text="f.name"></span>
                                                <span class="tc-badge tc-badge-info" style="font-size: 0.7rem; font-family: monospace;" x-text="f.course_count + ' courses • ' + f.total_credits + ' CH'"></span>
                                            </div>
                                            <div class="tc-combo-item-meta">
                                                <span x-text="f.designation"></span>
                                                <span>&bull;</span>
                                                <span style="font-family: monospace;" x-text="f.code_id"></span>
                                                <span>&bull;</span>
                                                <strong x-text="f.dept_code"></strong>
                                            </div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Step 4: Semester, Section, Role (Aligned Row) -->
                        <div class="tc-grid tc-grid-3" style="gap: 0.85rem; align-items: start;">
                            <div class="tc-combo-wrap" @click.outside="openBulkSem = false" @keydown.escape="openBulkSem = false">
                                <label class="tc-label" style="margin-bottom: 0.4rem;">Semester <span class="required">*</span></label>
                                <div class="tc-combo-anchor">
                                    <div class="tc-combo-input-box">
                                        <i data-lucide="calendar" class="tc-combo-icon"></i>
                                        <input type="text" x-model="bulkSemQuery" @focus="openBulkSem = true" @input="openBulkSem = true" class="tc-combo-input" placeholder="Search semester...">
                                        <div class="tc-combo-actions">
                                            <button type="button" @click="openBulkSem = !openBulkSem" class="tc-combo-btn">
                                                <i data-lucide="chevron-down" style="width: 15px; height: 15px;"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div x-show="openBulkSem" x-cloak class="tc-combo-menu">
                                        <template x-for="s in filteredSemesters(bulkSemQuery, bulkSemId)" :key="s.id">
                                            <button type="button" @click="bulkSemId = String(s.id); bulkSemQuery = s.label; openBulkSem = false;" class="tc-combo-item" :class="String(bulkSemId) === String(s.id) ? 'is-selected' : ''">
                                                <div class="tc-combo-item-top">
                                                    <span class="tc-combo-item-title" x-text="s.name"></span>
                                                    <span x-show="s.is_current" class="tc-badge tc-badge-success" style="font-size: 0.68rem;">Active</span>
                                                </div>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div class="tc-combo-wrap" @click.outside="openBulkSection = false" @keydown.escape="openBulkSection = false">
                                <label class="tc-label" style="margin-bottom: 0.4rem;">Section</label>
                                <div class="tc-combo-anchor">
                                    <div class="tc-combo-input-box">
                                        <i data-lucide="grid" class="tc-combo-icon"></i>
                                        <input type="text" name="section_label" x-model="bulkSectionLabel" @focus="openBulkSection = true" @input="openBulkSection = true" class="tc-combo-input" placeholder="Section (A, B...)">
                                        <div class="tc-combo-actions">
                                            <button type="button" x-show="bulkSectionLabel" @click="bulkSectionLabel = ''; openBulkSection = true;" class="tc-combo-btn">
                                                <i data-lucide="x" style="width: 14px; height: 14px;"></i>
                                            </button>
                                            <button type="button" @click="openBulkSection = !openBulkSection" class="tc-combo-btn">
                                                <i data-lucide="chevron-down" style="width: 15px; height: 15px;"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div x-show="openBulkSection" x-cloak class="tc-combo-menu">
                                        <template x-for="sec in sectionPresets" :key="sec.value">
                                            <button type="button" @click="bulkSectionLabel = sec.value; openBulkSection = false;" class="tc-combo-item">
                                                <div class="tc-combo-item-title" x-text="sec.label"></div>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div class="tc-combo-wrap" @click.outside="openBulkRole = false" @keydown.escape="openBulkRole = false">
                                <label class="tc-label" style="margin-bottom: 0.4rem;">Role <span class="required">*</span></label>
                                <div class="tc-combo-anchor">
                                    <div class="tc-combo-input-box">
                                        <i data-lucide="user-check" class="tc-combo-icon"></i>
                                        <input type="text" x-model="bulkRoleQuery" @focus="openBulkRole = true" @input="openBulkRole = true" class="tc-combo-input" placeholder="Role...">
                                        <div class="tc-combo-actions">
                                            <button type="button" @click="openBulkRole = !openBulkRole" class="tc-combo-btn">
                                                <i data-lucide="chevron-down" style="width: 15px; height: 15px;"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div x-show="openBulkRole" x-cloak class="tc-combo-menu">
                                        <template x-for="r in filteredRoles(bulkRoleQuery, bulkRoleType)" :key="r.value">
                                            <button type="button" @click="bulkRoleType = r.value; bulkRoleQuery = r.label; openBulkRole = false;" class="tc-combo-item" :class="bulkRoleType === r.value ? 'is-selected' : ''">
                                                <div class="tc-combo-item-title" x-text="r.label"></div>
                                                <div class="tc-combo-item-meta" x-text="r.desc"></div>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Clean Bulk Footer Bar -->
                    <div class="tc-alloc-footer">
                        <label style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem; color: var(--text-muted); cursor: pointer;">
                            <input type="checkbox" name="sync_section" value="1" checked> Sync offered sections for Gradebook &amp; Routine
                        </label>
                        <button type="submit" class="tc-btn tc-btn-primary" style="padding: 0.68rem 1.45rem; font-weight: 700;">
                            <i data-lucide="layers" style="width: 15px; height: 15px;"></i>
                            <span>Bulk Allocate Courses</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <!-- Faculty Teaching Load Overview -->
    <div class="tc-card">
        <div class="tc-card-header">
            <div class="tc-card-title">
                <i data-lucide="bar-chart-2" style="width: 18px; height: 18px; color: #0D9488;"></i>
                <span>Faculty Credit Load Matrix ({{ $semester?->name ?? 'Running Semester' }})</span>
            </div>
        </div>
        <div class="tc-card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 0.85rem;">
                @forelse($facultyLoads as $load)
                    @php $fac = $load['faculty']; @endphp
                    <div style="border: 1px solid var(--border-subtle); border-radius: 10px; padding: 0.9rem; background: var(--bg-body); display: flex; flex-direction: column; gap: 0.4rem;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem;">
                            <div>
                                <a href="{{ route('admin.users.show', $fac) }}" style="font-weight: 800; color: var(--text-main); text-decoration: none; font-size: 0.9rem;">
                                    {{ $fac->name }}
                                </a>
                                <div style="font-size: 0.74rem; color: var(--text-muted);">
                                    {{ $fac->facultyProfile?->designation?->title ?? 'Faculty' }} &bull; {{ $fac->department?->code ?? 'N/A' }}
                                </div>
                            </div>
                            <span class="tc-badge tc-badge-{{ $load['total_credits'] >= 12 ? 'warning' : ($load['total_credits'] > 0 ? 'success' : 'neutral') }}" style="font-family: monospace; font-weight: 700;">
                                {{ number_format($load['total_credits'], 1) }} CH
                            </span>
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.25rem; margin-top: 0.25rem;">
                            @forelse($load['codes'] as $code)
                                <span class="tc-badge tc-badge-info" style="font-family: monospace; font-size: 0.68rem;">{{ $code }}</span>
                            @empty
                                <span style="font-size: 0.74rem; color: var(--text-muted);">No active courses assigned</span>
                            @endforelse
                        </div>
                    </div>
                @empty
                    <div style="color: var(--text-muted); font-size: 0.85rem;">No faculty members found.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Filter & Allocated Courses Table -->
    <div class="tc-card">
        <div class="tc-card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div class="tc-card-title">
                <i data-lucide="list-checks" style="width: 18px; height: 18px; color: var(--primary);"></i>
                <span>Allocated Course Ledger ({{ $assignments->count() }})</span>
            </div>

            <form method="GET" action="{{ route('admin.faculty-courses.index') }}" style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
                <select name="semester_id" class="tc-select" style="width: auto; font-size: 0.8rem;" onchange="this.form.submit()">
                    @foreach($semesters as $sem)
                        <option value="{{ $sem->id }}" {{ $semester && $sem->id === $semester->id ? 'selected' : '' }}>{{ $sem->name }}</option>
                    @endforeach
                </select>

                @if(!$scopedDeptId)
                    <select name="department_id" class="tc-select" style="width: auto; font-size: 0.8rem;" onchange="this.form.submit()">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ (string) $departmentId === (string) $dept->id ? 'selected' : '' }}>{{ $dept->code }}</option>
                        @endforeach
                    </select>
                @endif

                <select name="faculty_id" class="tc-select" style="width: auto; font-size: 0.8rem;" onchange="this.form.submit()">
                    <option value="">All Faculty</option>
                    @foreach($facultyMembers as $fac)
                        <option value="{{ $fac->id }}" {{ (string) $facultyFilterId === (string) $fac->id ? 'selected' : '' }}>{{ $fac->name }}</option>
                    @endforeach
                </select>

                <input type="text" name="search" value="{{ $search }}" class="tc-input" placeholder="Search course or faculty..." style="width: 190px; font-size: 0.8rem;">
                <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm">Filter</button>
            </form>
        </div>

        <div class="tc-card-body" style="padding: 0;">
            @if($assignments->isEmpty())
                <div style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                    No faculty course allocations recorded for this filter. Use the form above to assign courses to faculty scholars.
                </div>
            @else
                <div class="tc-table-responsive">
                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Department</th>
                                <th>Assigned Faculty Scholar</th>
                                <th>Qualification / Rank</th>
                                <th>Section &amp; Role</th>
                                <th>Assigned By</th>
                                <th>Status</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assignments as $asgn)
                                <tr>
                                    <td>
                                        <div style="font-family: monospace; font-weight: 800; color: var(--primary);">{{ $asgn->course?->code }}</div>
                                        <div style="font-size: 0.8rem; font-weight: 600;">{{ $asgn->course?->title }}</div>
                                        <div style="font-size: 0.72rem; color: var(--text-muted);">{{ number_format((float) ($asgn->course?->credit_hours ?? 0), 1) }} CH</div>
                                    </td>
                                    <td><span class="tc-badge tc-badge-neutral">{{ $asgn->course?->department?->code ?? 'GEN' }}</span></td>
                                    <td>
                                        <a href="{{ route('admin.users.show', $asgn->faculty) }}" style="font-weight: 700; color: var(--text-main); text-decoration: none;">
                                            {{ $asgn->faculty?->name }}
                                        </a>
                                        <div style="font-size: 0.72rem; color: var(--text-muted); font-family: monospace;">{{ $asgn->faculty?->official_id ?? $asgn->faculty?->system_id }}</div>
                                    </td>
                                    <td style="font-size: 0.78rem;">
                                        <div style="font-weight: 600;">{{ $asgn->faculty?->facultyProfile?->designation?->title ?? 'Faculty' }}</div>
                                        <div style="color: var(--text-muted);">{{ \Illuminate\Support\Str::limit($asgn->faculty?->facultyProfile?->academic_qualification ?? 'Verified Faculty', 48) }}</div>
                                    </td>
                                    <td>
                                        <span class="tc-badge tc-badge-info">Sec {{ $asgn->section_label ?? $asgn->section?->name ?? 'A' }}</span>
                                        <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.2rem;">{{ ucfirst(str_replace('-', ' ', $asgn->role_type)) }}</div>
                                    </td>
                                    <td style="font-size: 0.78rem;">
                                        <div>{{ $asgn->assigner?->name ?? 'System' }}</div>
                                        <div style="font-size: 0.7rem; color: var(--text-muted);">{{ $asgn->updated_at?->format('d M Y') }}</div>
                                    </td>
                                    <td>
                                        <span class="tc-badge tc-badge-{{ $asgn->is_active ? 'success' : 'warning' }}">
                                            {{ $asgn->is_active ? 'Active' : 'Paused' }}
                                        </span>
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: inline-flex; gap: 0.35rem;">
                                            <form action="{{ route('admin.faculty-courses.toggle', $asgn) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm">
                                                    {{ $asgn->is_active ? 'Pause' : 'Resume' }}
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.faculty-courses.destroy', $asgn) }}" method="POST" onsubmit="return confirm('Remove this course allocation?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm" style="color: var(--accent-danger);">
                                                    Remove
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
