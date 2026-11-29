@extends('layouts.app')

@section('title', 'Faculty Course Allocation - Twin Campus')

@section('content')
@php
    $totalAllocatedCredits = (float) $assignments->where('is_active', true)->sum(fn ($a) => (float) ($a->course?->credit_hours ?? 0));

    $deptPayload = $departments->map(fn ($d) => [
        'id' => (int) $d->id,
        'name' => $d->name,
        'code' => $d->code,
        'label' => "{$d->name} ({$d->code})",
        'search' => strtolower("{$d->name} {$d->code}"),
    ])->values();

    $coursePayload = $courses->map(fn ($c) => [
        'id' => (int) $c->id,
        'department_id' => (int) $c->department_id,
        'dept_code' => $c->department?->code ?? 'GEN',
        'code' => $c->code,
        'title' => $c->title,
        'credits' => number_format((float) $c->credit_hours, 1),
        'label' => "{$c->code} — {$c->title} (" . number_format((float) $c->credit_hours, 1) . ' CH)',
        'search' => strtolower("{$c->code} {$c->title} " . ($c->department?->code ?? '')),
    ])->values();

    $facultyPayload = $facultyLoads->map(function ($fl) {
        $f = $fl['faculty'];
        $desig = $f->facultyProfile?->designation?->title ?? 'Faculty';
        $ch = number_format((float) $fl['total_credits'], 1);
        return [
            'id' => (int) $f->id,
            'department_id' => (int) ($f->department_id ?? 0),
            'dept_code' => $f->department?->code ?? 'N/A',
            'name' => $f->name,
            'code_id' => $f->official_id ?? $f->system_id,
            'designation' => $desig,
            'course_count' => (int) $fl['course_count'],
            'total_credits' => $ch,
            'label' => "{$f->name} ({$desig}) • {$fl['course_count']} courses / {$ch} CH",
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

    $defaultDeptId = $scopedDeptId ? (string) $scopedDeptId : ((string) ($departmentId ?? ''));
    $defaultBulkDeptId = $scopedDeptId ? (string) $scopedDeptId : ((string) ($departmentId ?? ($departments->first()?->id ?? '')));
    $defaultSemId = (string) ($semester?->id ?? ($semesters->first()?->id ?? ''));
@endphp

<div style="display: flex; flex-direction: column; gap: 1.5rem;"
     x-data="{
        assignMode: 'single',
        isDeptScoped: @js((bool) $scopedDeptId),
        depts: @js($deptPayload),
        courses: @js($coursePayload),
        faculties: @js($facultyPayload),
        semesters: @js($semesterPayload),

        // Single assignment filters & values
        singleDeptSearch: '',
        singleDeptId: @js($defaultDeptId),
        singleCourseSearch: '',
        singleCourseId: '',
        singleFacultySearch: '',
        singleFacultyId: '',
        singleSemSearch: '',
        singleSemId: @js($defaultSemId),
        singleRoleSearch: '',
        singleRoleType: 'primary',

        // Bulk assignment filters & values
        bulkDeptSearch: '',
        bulkDeptId: @js($defaultBulkDeptId),
        bulkCourseSearch: '',
        bulkSelectedCourseIds: [],
        bulkFacultySearch: '',
        bulkFacultyId: '',
        bulkSemSearch: '',
        bulkSemId: @js($defaultSemId),

        filteredDepts(search) {
            const q = (search || '').trim().toLowerCase();
            return q ? this.depts.filter(d => d.search.includes(q)) : this.depts;
        },

        deptById(id) {
            return this.depts.find(d => String(d.id) === String(id)) || null;
        },

        courseById(id) {
            return this.courses.find(c => String(c.id) === String(id)) || null;
        },

        activeSingleDeptId() {
            const c = this.courseById(this.singleCourseId);
            if (c) return String(c.department_id);
            return this.singleDeptId ? String(this.singleDeptId) : '';
        },

        filteredSingleCourses() {
            const q = (this.singleCourseSearch || '').trim().toLowerCase();
            return this.courses.filter(c => {
                if (this.singleDeptId && String(c.department_id) !== String(this.singleDeptId)) return false;
                if (q && !c.search.includes(q)) return false;
                return true;
            });
        },

        filteredSingleFaculties() {
            const deptId = this.activeSingleDeptId();
            if (!deptId) return [];
            const q = (this.singleFacultySearch || '').trim().toLowerCase();
            return this.faculties.filter(f => {
                if (String(f.department_id) !== String(deptId)) return false;
                if (q && !f.search.includes(q)) return false;
                return true;
            });
        },

        onSingleDeptChange() {
            const c = this.courseById(this.singleCourseId);
            if (c && this.singleDeptId && String(c.department_id) !== String(this.singleDeptId)) {
                this.singleCourseId = '';
            }
            const f = this.faculties.find(x => String(x.id) === String(this.singleFacultyId));
            if (f && this.singleDeptId && String(f.department_id) !== String(this.singleDeptId)) {
                this.singleFacultyId = '';
            }
        },

        onSingleCourseChange() {
            const c = this.courseById(this.singleCourseId);
            if (c) {
                if (!this.isDeptScoped) {
                    this.singleDeptId = String(c.department_id);
                }
                const f = this.faculties.find(x => String(x.id) === String(this.singleFacultyId));
                if (f && String(f.department_id) !== String(c.department_id)) {
                    this.singleFacultyId = '';
                }
            }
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
            const q = (this.bulkFacultySearch || '').trim().toLowerCase();
            return this.faculties.filter(f => {
                if (String(f.department_id) !== String(this.bulkDeptId)) return false;
                if (q && !f.search.includes(q)) return false;
                return true;
            });
        },

        onBulkDeptChange() {
            this.bulkSelectedCourseIds = [];
            this.bulkFacultyId = '';
        },

        selectAllFilteredBulkCourses() {
            const visibleIds = this.filteredBulkCourses().map(c => String(c.id));
            const merged = new Set([...this.bulkSelectedCourseIds.map(String), ...visibleIds]);
            this.bulkSelectedCourseIds = Array.from(merged);
        },

        clearBulkCourses() {
            this.bulkSelectedCourseIds = [];
        },

        filteredSemesters(search) {
            const q = (search || '').trim().toLowerCase();
            return q ? this.semesters.filter(s => s.search.includes(q)) : this.semesters;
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
    <div class="tc-card">
        <div class="tc-card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div class="tc-card-title">
                <i data-lucide="book-plus" style="width: 18px; height: 18px; color: var(--primary);"></i>
                <span>Department-Scoped Course Allocation</span>
            </div>
            <div style="display: flex; gap: 0.4rem;">
                <button type="button" @click="assignMode = 'single'" :class="assignMode === 'single' ? 'tc-btn tc-btn-primary tc-btn-sm' : 'tc-btn tc-btn-outline tc-btn-sm'">
                    Single Course Assign
                </button>
                <button type="button" @click="assignMode = 'bulk'" :class="assignMode === 'bulk' ? 'tc-btn tc-btn-primary tc-btn-sm' : 'tc-btn tc-btn-outline tc-btn-sm'">
                    Multi-Course Bulk Assign
                </button>
            </div>
        </div>

        <div class="tc-card-body">
            @if($facultyMembers->isEmpty() || $courses->isEmpty())
                <div style="padding: 1.5rem; text-align: center; color: var(--text-muted);">
                    No active faculty members or courses available within the selected scope.
                </div>
            @else
                <!-- SINGLE COURSE ALLOCATION (Step 1: Dept Filter -> Step 2: Course -> Step 3: Matching Dept Faculty) -->
                <form x-show="assignMode === 'single'" action="{{ route('admin.faculty-courses.store') }}" method="POST" style="display: flex; flex-direction: column; gap: 1.15rem;">
                    @csrf

                    <!-- Step 1: Department Filter (Searchbar + Dropdown) -->
                    <div style="border: 1px solid var(--border-subtle); border-left: 4px solid #7C3AED; border-radius: 10px; padding: 0.95rem; background: var(--bg-body);">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.6rem;">
                            <strong style="font-size: 0.85rem; color: var(--text-main);">Step 1: Filter by Department (Optional Pre-Filter)</strong>
                            <span class="tc-badge tc-badge-neutral" style="font-size: 0.72rem;" x-text="singleDeptId ? 'Filtered to ' + (deptById(singleDeptId)?.code || 'Dept') : 'All Departments'"></span>
                        </div>
                        <div class="tc-grid tc-grid-2">
                            <div class="tc-form-group" style="margin-bottom: 0;">
                                <label class="tc-label" style="font-size: 0.75rem;">Search Department</label>
                                <input type="text" x-model="singleDeptSearch" class="tc-input" placeholder="Type department name or code (e.g. CSE, EEE)..." :disabled="isDeptScoped">
                            </div>
                            <div class="tc-form-group" style="margin-bottom: 0;">
                                <label class="tc-label" style="font-size: 0.75rem;">Select Department</label>
                                <select x-model="singleDeptId" @change="onSingleDeptChange()" class="tc-select" :disabled="isDeptScoped">
                                    @if(!$scopedDeptId)
                                        <option value="">-- All Departments --</option>
                                    @endif
                                    <template x-for="d in filteredDepts(singleDeptSearch)" :key="d.id">
                                        <option :value="String(d.id)" x-text="d.label" :selected="String(d.id) === String(singleDeptId)"></option>
                                    </template>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2 & Step 3: 1st Select Course -> Then Select Faculty from that Course's Department -->
                    <div class="tc-grid tc-grid-2">
                        <!-- Step 2 (1st Assignment Field): Course (Searchbar + Dropdown) -->
                        <div style="border: 1px solid var(--border-subtle); border-left: 4px solid var(--primary); border-radius: 10px; padding: 1rem; background: var(--bg-body); display: flex; flex-direction: column; gap: 0.65rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <strong style="font-size: 0.88rem; color: var(--text-main);">1st &bull; Select Course <span class="required">*</span></strong>
                                <span class="tc-badge tc-badge-info" style="font-size: 0.7rem;" x-text="filteredSingleCourses().length + ' course(s)'"></span>
                            </div>

                            <div class="tc-form-group" style="margin-bottom: 0;">
                                <input type="text" x-model="singleCourseSearch" class="tc-input" placeholder="Search course by code or title (e.g. CSE 1101)...">
                            </div>

                            <div class="tc-form-group" style="margin-bottom: 0;">
                                <select name="course_id" x-model="singleCourseId" @change="onSingleCourseChange()" class="tc-select" required>
                                    <option value="">-- Select Course --</option>
                                    <template x-for="c in filteredSingleCourses()" :key="c.id">
                                        <option :value="String(c.id)" x-text="c.label" :selected="String(c.id) === String(singleCourseId)"></option>
                                    </template>
                                </select>
                            </div>

                            <div style="font-size: 0.74rem; color: var(--text-muted);" x-show="singleCourseId">
                                Selected Course Department:
                                <strong style="color: var(--primary);" x-text="courseById(singleCourseId)?.dept_code"></strong>
                                &mdash; only faculty in this department can be assigned.
                            </div>
                        </div>

                        <!-- Step 3: Eligible Faculty under Course's Department (Searchbar + Dropdown) -->
                        <div style="border: 1px solid var(--border-subtle); border-left: 4px solid #0D9488; border-radius: 10px; padding: 1rem; background: var(--bg-body); display: flex; flex-direction: column; gap: 0.65rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <strong style="font-size: 0.88rem; color: var(--text-main);">2nd &bull; Select Department Faculty <span class="required">*</span></strong>
                                <span class="tc-badge tc-badge-success" style="font-size: 0.7rem;" x-text="activeSingleDeptId() ? (filteredSingleFaculties().length + ' in ' + (deptById(activeSingleDeptId())?.code || 'Dept')) : 'Select dept/course'"></span>
                            </div>

                            <div class="tc-form-group" style="margin-bottom: 0;">
                                <input type="text" x-model="singleFacultySearch" class="tc-input" placeholder="Search faculty by name, ID, or designation..." :disabled="!activeSingleDeptId()">
                            </div>

                            <div class="tc-form-group" style="margin-bottom: 0;">
                                <select name="faculty_user_id" x-model="singleFacultyId" class="tc-select" required :disabled="!activeSingleDeptId()">
                                    <option value="" x-text="activeSingleDeptId() ? (filteredSingleFaculties().length ? '-- Select Department Faculty --' : '-- No active faculty in this department --') : '-- Select Department or Course first --'"></option>
                                    <template x-for="f in filteredSingleFaculties()" :key="f.id">
                                        <option :value="String(f.id)" x-text="f.label" :selected="String(f.id) === String(singleFacultyId)"></option>
                                    </template>
                                </select>
                            </div>

                            <div style="font-size: 0.74rem; color: var(--text-muted);" x-show="activeSingleDeptId() && filteredSingleFaculties().length === 0">
                                No active faculty found for this department. <a href="{{ route('admin.users.create', ['type' => 'faculty']) }}" style="color: var(--primary); font-weight: 700;">Add Faculty &rarr;</a>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4: Semester, Section, Role & Action -->
                    <div class="tc-grid tc-grid-4">
                        <div class="tc-form-group">
                            <label class="tc-label">Academic Semester <span class="required">*</span></label>
                            <input type="text" x-model="singleSemSearch" class="tc-input" placeholder="Search semester..." style="margin-bottom: 0.35rem; font-size: 0.8rem; padding: 0.35rem 0.6rem;">
                            <select name="semester_id" x-model="singleSemId" class="tc-select" required>
                                <template x-for="s in filteredSemesters(singleSemSearch)" :key="s.id">
                                    <option :value="String(s.id)" x-text="s.label" :selected="String(s.id) === String(singleSemId)"></option>
                                </template>
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Section Label</label>
                            <input type="text" name="section_label" list="section-presets" class="tc-input" placeholder="Select or type (e.g. A, B)" maxlength="20">
                            <datalist id="section-presets">
                                <option value="A">Section A</option>
                                <option value="B">Section B</option>
                                <option value="C">Section C</option>
                                <option value="D">Section D</option>
                            </datalist>
                            <span class="tc-help-text">Defaults to Section A if empty.</span>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Instruction Role <span class="required">*</span></label>
                            <select name="role_type" x-model="singleRoleType" class="tc-select" required>
                                <option value="primary">Primary Course Instructor</option>
                                <option value="co-instructor">Co-Instructor</option>
                                <option value="lab-instructor">Lab / Tutorial Instructor</option>
                            </select>
                            <input type="text" name="notes" class="tc-input" placeholder="Optional note / room remark" style="margin-top: 0.35rem; font-size: 0.8rem;">
                        </div>

                        <div class="tc-form-group" style="display: flex; flex-direction: column; justify-content: flex-end;">
                            <label style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.78rem; color: var(--text-muted); margin-bottom: 0.55rem; cursor: pointer;">
                                <input type="checkbox" name="sync_section" value="1" checked> Sync offered section for Gradebook &amp; Routine
                            </label>
                            <button type="submit" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center; padding: 0.65rem 1rem;">
                                <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                                <span>Assign Course to Faculty</span>
                            </button>
                        </div>
                    </div>
                </form>

                <!-- MULTI-COURSE BULK ALLOCATION (Same 3-step Filter: Department -> Courses -> Dept Faculty) -->
                <form x-show="assignMode === 'bulk'" x-cloak action="{{ route('admin.faculty-courses.store-bulk') }}" method="POST" style="display: flex; flex-direction: column; gap: 1.15rem;">
                    @csrf

                    <!-- Step 1: Select Department (Searchbar + Dropdown) -->
                    <div style="border: 1px solid var(--border-subtle); border-left: 4px solid #7C3AED; border-radius: 10px; padding: 0.95rem; background: var(--bg-body);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.6rem;">
                            <strong style="font-size: 0.86rem; color: var(--text-main);">Step 1: Select Department <span class="required">*</span></strong>
                            <span class="tc-badge tc-badge-info" style="font-size: 0.72rem;" x-text="bulkDeptId ? ('Active Dept: ' + (deptById(bulkDeptId)?.code || '')) : 'Select Department'"></span>
                        </div>
                        <div class="tc-grid tc-grid-2">
                            <div class="tc-form-group" style="margin-bottom: 0;">
                                <label class="tc-label" style="font-size: 0.75rem;">Search Department</label>
                                <input type="text" x-model="bulkDeptSearch" class="tc-input" placeholder="Search department by name or code..." :disabled="isDeptScoped">
                            </div>
                            <div class="tc-form-group" style="margin-bottom: 0;">
                                <label class="tc-label" style="font-size: 0.75rem;">Department</label>
                                <select x-model="bulkDeptId" @change="onBulkDeptChange()" class="tc-select" :disabled="isDeptScoped" required>
                                    @if(!$scopedDeptId)
                                        <option value="">-- Choose Department --</option>
                                    @endif
                                    <template x-for="d in filteredDepts(bulkDeptSearch)" :key="d.id">
                                        <option :value="String(d.id)" x-text="d.label" :selected="String(d.id) === String(bulkDeptId)"></option>
                                    </template>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Department Courses Multi-Select (Searchbar + Checkboxes) -->
                    <div style="border: 1px solid var(--border-subtle); border-left: 4px solid var(--primary); border-radius: 10px; padding: 1rem; background: var(--bg-body);">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.65rem; margin-bottom: 0.75rem;">
                            <div>
                                <strong style="font-size: 0.88rem; color: var(--text-main);">Step 2: Select Courses in <span x-text="deptById(bulkDeptId)?.code || 'Department'"></span> <span class="required">*</span></strong>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">
                                    Showing <span x-text="filteredBulkCourses().length"></span> course(s) &bull;
                                    <strong style="color: var(--primary);" x-text="bulkSelectedCourseIds.length"></strong> selected
                                </div>
                            </div>

                            <div style="display: flex; gap: 0.45rem; flex-wrap: wrap; align-items: center;">
                                <input type="text" x-model="bulkCourseSearch" class="tc-input" placeholder="Search courses by code or title..." style="width: 240px; padding: 0.38rem 0.65rem; font-size: 0.8rem;" :disabled="!bulkDeptId">
                                <button type="button" @click="selectAllFilteredBulkCourses()" class="tc-btn tc-btn-outline tc-btn-sm" :disabled="!bulkDeptId || filteredBulkCourses().length === 0">Select All</button>
                                <button type="button" @click="clearBulkCourses()" class="tc-btn tc-btn-outline tc-btn-sm" :disabled="bulkSelectedCourseIds.length === 0">Clear</button>
                            </div>
                        </div>

                        <template x-if="!bulkDeptId">
                            <div style="padding: 1.5rem; text-align: center; color: var(--text-muted); font-size: 0.85rem;">
                                Select a department in Step 1 above to view its courses.
                            </div>
                        </template>

                        <template x-if="bulkDeptId && filteredBulkCourses().length === 0">
                            <div style="padding: 1.5rem; text-align: center; color: var(--text-muted); font-size: 0.85rem;">
                                No matching courses found for the selected department/search query.
                            </div>
                        </template>

                        <div x-show="bulkDeptId && filteredBulkCourses().length > 0"
                             style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 0.5rem; max-height: 240px; overflow-y: auto; padding: 0.25rem;">
                            <template x-for="c in filteredBulkCourses()" :key="c.id">
                                <label style="display: flex; align-items: center; gap: 0.55rem; padding: 0.55rem 0.7rem; border: 1px solid var(--border-subtle); border-radius: 8px; background: var(--bg-card); cursor: pointer; font-size: 0.8rem;">
                                    <input type="checkbox" name="course_ids[]" :value="String(c.id)" x-model="bulkSelectedCourseIds">
                                    <span>
                                        <strong style="font-family: monospace; color: var(--primary);" x-text="c.code"></strong>
                                        &bull; <span x-text="c.title"></span>
                                        <span style="color: var(--text-muted);" x-text="'(' + c.credits + ' CH)'"></span>
                                    </span>
                                </label>
                            </template>
                        </div>
                    </div>

                    <!-- Step 3 & Step 4: Eligible Faculty in Same Department (Searchbar + Dropdown) + Semester/Section/Role -->
                    <div class="tc-grid tc-grid-2">
                        <div style="border: 1px solid var(--border-subtle); border-left: 4px solid #0D9488; border-radius: 10px; padding: 1rem; background: var(--bg-body); display: flex; flex-direction: column; gap: 0.65rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <strong style="font-size: 0.88rem; color: var(--text-main);">Step 3: Select Department Faculty <span class="required">*</span></strong>
                                <span class="tc-badge tc-badge-success" style="font-size: 0.7rem;" x-text="bulkDeptId ? (filteredBulkFaculties().length + ' scholar(s) in ' + (deptById(bulkDeptId)?.code || '')) : 'Select dept'"></span>
                            </div>
                            <input type="text" x-model="bulkFacultySearch" class="tc-input" placeholder="Search department faculty by name, ID, or designation..." :disabled="!bulkDeptId">
                            <select name="faculty_user_id" x-model="bulkFacultyId" class="tc-select" required :disabled="!bulkDeptId">
                                <option value="" x-text="bulkDeptId ? (filteredBulkFaculties().length ? '-- Select Department Faculty Scholar --' : '-- No faculty in this department --') : '-- Choose Department first --'"></option>
                                <template x-for="f in filteredBulkFaculties()" :key="f.id">
                                    <option :value="String(f.id)" x-text="f.label" :selected="String(f.id) === String(bulkFacultyId)"></option>
                                </template>
                            </select>
                        </div>

                        <div style="border: 1px solid var(--border-subtle); border-radius: 10px; padding: 1rem; background: var(--bg-body); display: flex; flex-direction: column; gap: 0.65rem;">
                            <div class="tc-grid tc-grid-2">
                                <div class="tc-form-group" style="margin-bottom: 0;">
                                    <label class="tc-label">Semester <span class="required">*</span></label>
                                    <input type="text" x-model="bulkSemSearch" class="tc-input" placeholder="Search semester..." style="margin-bottom: 0.3rem; font-size: 0.78rem; padding: 0.3rem 0.55rem;">
                                    <select name="semester_id" x-model="bulkSemId" class="tc-select" required>
                                        <template x-for="s in filteredSemesters(bulkSemSearch)" :key="s.id">
                                            <option :value="String(s.id)" x-text="s.label" :selected="String(s.id) === String(bulkSemId)"></option>
                                        </template>
                                    </select>
                                </div>
                                <div class="tc-form-group" style="margin-bottom: 0;">
                                    <label class="tc-label">Section &amp; Role</label>
                                    <input type="text" name="section_label" list="section-presets" class="tc-input" placeholder="Section (e.g. A)" style="margin-bottom: 0.3rem;">
                                    <select name="role_type" class="tc-select" required>
                                        <option value="primary">Primary Instructor</option>
                                        <option value="co-instructor">Co-Instructor</option>
                                        <option value="lab-instructor">Lab Instructor</option>
                                    </select>
                                </div>
                            </div>

                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.25rem;">
                                <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.78rem; color: var(--text-muted); cursor: pointer;">
                                    <input type="checkbox" name="sync_section" value="1" checked> Sync offered sections for Gradebook &amp; Routine
                                </label>
                                <button type="submit" class="tc-btn tc-btn-primary">
                                    <i data-lucide="layers" style="width: 15px; height: 15px;"></i>
                                    <span>Bulk Allocate Courses</span>
                                </button>
                            </div>
                        </div>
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
