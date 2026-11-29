@extends('layouts.app')

@section('title', 'Faculty Course Allocation - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;" x-data="{ assignMode: 'single', bulkSearch: '' }">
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
                Assign courses to faculty scholars for <strong>{{ $semester?->name ?? 'Running Semester' }}</strong>. Authorized exclusively for <strong>Super Administrator</strong> and <strong>Department Heads</strong>.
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
    @php
        $totalAllocatedCredits = (float) $assignments->where('is_active', true)->sum(fn ($a) => (float) ($a->course?->credit_hours ?? 0));
    @endphp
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
                <div class="tc-stat-sub">Active teaching scholars</div>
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
                <span>Assign Course to Faculty</span>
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
                <!-- Single Assignment Form -->
                <form x-show="assignMode === 'single'" action="{{ route('admin.faculty-courses.store') }}" method="POST" style="display: flex; flex-direction: column; gap: 1rem;">
                    @csrf
                    <div class="tc-grid tc-grid-3">
                        <div class="tc-form-group">
                            <label class="tc-label">Faculty Scholar <span class="required">*</span></label>
                            <select name="faculty_user_id" class="tc-select" required>
                                <option value="">-- Select Faculty Member --</option>
                                @foreach($facultyLoads as $fl)
                                    @php $f = $fl['faculty']; @endphp
                                    <option value="{{ $f->id }}">
                                        {{ $f->name }} ({{ $f->facultyProfile?->designation?->title ?? 'Faculty' }}) &bull; {{ $fl['course_count'] }} courses / {{ number_format($fl['total_credits'], 1) }} CH
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Course <span class="required">*</span></label>
                            <select name="course_id" class="tc-select" required>
                                <option value="">-- Select Course --</option>
                                @foreach($courses as $c)
                                    <option value="{{ $c->id }}">
                                        {{ $c->code }} &mdash; {{ $c->title }} ({{ number_format((float) $c->credit_hours, 1) }} CH)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Academic Semester <span class="required">*</span></label>
                            <select name="semester_id" class="tc-select" required>
                                @foreach($semesters as $sem)
                                    <option value="{{ $sem->id }}" {{ $semester && $sem->id === $semester->id ? 'selected' : '' }}>
                                        {{ $sem->name }} {{ $sem->is_current ? '(Active)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="tc-grid tc-grid-4">
                        <div class="tc-form-group">
                            <label class="tc-label">Section Label</label>
                            <input type="text" name="section_label" class="tc-input" placeholder="e.g. A, B (default A)" maxlength="20">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Instruction Role <span class="required">*</span></label>
                            <select name="role_type" class="tc-select" required>
                                <option value="primary">Primary Course Instructor</option>
                                <option value="co-instructor">Co-Instructor</option>
                                <option value="lab-instructor">Lab / Tutorial Instructor</option>
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Remarks / Room Note</label>
                            <input type="text" name="notes" class="tc-input" placeholder="Optional instruction note">
                        </div>

                        <div class="tc-form-group" style="display: flex; flex-direction: column; justify-content: flex-end;">
                            <label style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.78rem; color: var(--text-muted); margin-bottom: 0.45rem; cursor: pointer;">
                                <input type="checkbox" name="sync_section" value="1" checked> Sync offered section for Gradebook &amp; Routine
                            </label>
                            <button type="submit" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center;">
                                <i data-lucide="check-circle" style="width: 15px; height: 15px;"></i>
                                <span>Assign Course</span>
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Bulk Multi-Course Assignment Form -->
                <form x-show="assignMode === 'bulk'" x-cloak action="{{ route('admin.faculty-courses.store-bulk') }}" method="POST" style="display: flex; flex-direction: column; gap: 1rem;">
                    @csrf
                    <div class="tc-grid tc-grid-4">
                        <div class="tc-form-group" style="grid-column: span 2;">
                            <label class="tc-label">Select Faculty Scholar <span class="required">*</span></label>
                            <select name="faculty_user_id" class="tc-select" required>
                                <option value="">-- Choose Faculty Member --</option>
                                @foreach($facultyLoads as $fl)
                                    @php $f = $fl['faculty']; @endphp
                                    <option value="{{ $f->id }}">
                                        {{ $f->name }} ({{ $f->department?->code ?? 'All' }}) &bull; Load: {{ number_format($fl['total_credits'], 1) }} CH
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Semester <span class="required">*</span></label>
                            <select name="semester_id" class="tc-select" required>
                                @foreach($semesters as $sem)
                                    <option value="{{ $sem->id }}" {{ $semester && $sem->id === $semester->id ? 'selected' : '' }}>
                                        {{ $sem->name }} {{ $sem->is_current ? '(Active)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Section &amp; Role</label>
                            <div style="display: flex; gap: 0.4rem;">
                                <input type="text" name="section_label" class="tc-input" placeholder="Sec (A)" style="max-width: 85px;">
                                <select name="role_type" class="tc-select" required>
                                    <option value="primary">Primary</option>
                                    <option value="co-instructor">Co-Inst</option>
                                    <option value="lab-instructor">Lab</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; gap: 0.75rem; flex-wrap: wrap;">
                            <label class="tc-label" style="margin: 0;">Select Courses to Allocate <span class="required">*</span></label>
                            <input type="text" x-model="bulkSearch" class="tc-input" placeholder="Filter courses by code/title..." style="max-width: 260px; padding: 0.35rem 0.65rem; font-size: 0.8rem;">
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 0.5rem; max-height: 230px; overflow-y: auto; padding: 0.65rem; border: 1px solid var(--border-subtle); border-radius: 10px; background: var(--bg-body);">
                            @foreach($courses as $c)
                                @php $haystack = strtolower($c->code . ' ' . $c->title); @endphp
                                <label x-show="!bulkSearch || @js($haystack).includes(bulkSearch.toLowerCase())"
                                       style="display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 0.65rem; border: 1px solid var(--border-subtle); border-radius: 8px; background: var(--bg-card); cursor: pointer; font-size: 0.8rem;">
                                    <input type="checkbox" name="course_ids[]" value="{{ $c->id }}">
                                    <span>
                                        <strong style="font-family: monospace; color: var(--primary);">{{ $c->code }}</strong>
                                        &bull; {{ \Illuminate\Support\Str::limit($c->title, 28) }}
                                        <span style="color: var(--text-muted);">({{ number_format((float) $c->credit_hours, 1) }} CH)</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                        <label style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem; color: var(--text-muted); cursor: pointer;">
                            <input type="checkbox" name="sync_section" value="1" checked> Automatically link or create course section in Gradebook &amp; Routine
                        </label>
                        <button type="submit" class="tc-btn tc-btn-primary">
                            <i data-lucide="layers" style="width: 15px; height: 15px;"></i>
                            <span>Bulk Allocate Selected Courses</span>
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
