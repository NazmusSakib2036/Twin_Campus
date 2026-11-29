@extends('layouts.app')

@section('title', 'ERP & Registration Controls - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.82rem; color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <span>/</span>
                <span>Institutional Governance</span>
                <span>/</span>
                <span style="color: var(--primary); font-weight: 600;">ERP &amp; Reg. Controls</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">
                Super Admin ERP &amp; Semester Registration Control Center
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted);">
                Master switchboard for Semester Registration lock, 14-date Semester Schedules, Cost Packages, Student Waivers, and Billing.
            </p>
        </div>
    </div>

    <!-- 1. Master Semester Registration Lock & Current Term Control -->
    <div class="tc-card" style="padding: 1.25rem;">
        <h2 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 1rem; color: var(--text-main);">
            1. Master Semester Registration Switchboard (Student Self-Registration Lock)
        </h2>
        <div class="tc-table-container">
            <table class="tc-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Semester</th>
                        <th>Term Window</th>
                        <th>Active Current Term</th>
                        <th>Student Registration Window</th>
                        <th style="text-align: right;">Admin Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($semesters as $sem)
                        <tr>
                            <td style="font-weight: 700;">{{ $sem->name }}</td>
                            <td style="font-size: 0.84rem; color: var(--text-muted);">
                                {{ $sem->start_date?->format('d M Y') }} &ndash; {{ $sem->end_date?->format('d M Y') }}
                            </td>
                            <td>
                                @if($sem->is_current)
                                    <span class="tc-badge tc-badge-primary">Current Active Term</span>
                                @else
                                    <form method="POST" action="{{ route('admin.erp-controls.set-current', $sem) }}" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="tc-btn" style="padding: 0.3rem 0.65rem; font-size: 0.78rem; border: 1px solid var(--border-color);">
                                            Set as Current
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td>
                                <span class="tc-badge {{ $sem->registration_open ? 'tc-badge-success' : 'tc-badge-danger' }}">
                                    {{ $sem->registration_open ? 'OPEN (Students Can Register)' : 'CLOSED (Locked)' }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 0.5rem;">
                                    <form method="POST" action="{{ route('admin.erp-controls.toggle-registration', $sem) }}">
                                        @csrf
                                        <input type="hidden" name="registration_open" value="{{ $sem->registration_open ? '0' : '1' }}">
                                        <button type="submit" class="tc-btn {{ $sem->registration_open ? '' : 'tc-btn-primary' }}"
                                                style="{{ $sem->registration_open ? 'background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca;' : '' }} padding: 0.38rem 0.8rem; font-size: 0.8rem;">
                                            {{ $sem->registration_open ? 'Turn OFF (Close Registration)' : 'Turn ON (Open Registration)' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.erp-controls.index', ['semester_id' => $sem->id]) }}" class="tc-btn" style="padding: 0.38rem 0.75rem; font-size: 0.8rem; border: 1px solid var(--border-color);">
                                        Edit Schedule
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. 14-Date Semester Schedule Editor -->
    @if($selectedSemester)
    <div class="tc-card" style="padding: 1.25rem;">
        <h2 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 1rem; color: var(--text-main);">
            2. Configure 14-Date Academic Schedule &mdash; <span style="color: var(--primary);">{{ $selectedSemester->name }}</span>
        </h2>
        <form method="POST" action="{{ route('admin.erp-controls.save-schedule', $selectedSemester) }}">
            @csrf
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 0.9rem;">
                @php
                    $fields = [
                        'registration_start_date' => 'Registration Start Date',
                        'registration_end_date' => 'Registration End Date',
                        'class_start_date' => 'Class Start Date',
                        'class_end_date' => 'Class End Date',
                        'first_installment_last_date' => 'First Installment (40%) Last Date',
                        'second_installment_last_date' => 'Second Installment (30%) Last Date',
                        'third_installment_last_date' => 'Third Installment (30%) Last Date',
                        'semester_drop_last_date' => 'Semester Drop Last Date',
                        'add_drop_start_date' => 'Add Drop Start Date',
                        'add_drop_end_date' => 'Add Drop End Date',
                        'midterm_start_date' => 'Mid Term Start Date',
                        'midterm_end_date' => 'Mid Term End Date',
                        'final_exam_start_date' => 'Final Exam Start Date',
                        'final_exam_end_date' => 'Final Exam End Date',
                    ];
                @endphp
                @foreach($fields as $col => $label)
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 600; color: var(--text-muted); margin-bottom: 0.25rem;">{{ $label }}</label>
                        <input type="date" name="{{ $col }}" value="{{ $selectedSemester->$col?->format('Y-m-d') }}" class="tc-input" style="width: 100%;">
                    </div>
                @endforeach
            </div>
            <div style="margin-top: 1.15rem; display: flex; justify-content: flex-end;">
                <button type="submit" class="tc-btn tc-btn-primary">Save Semester Schedule Dates</button>
            </div>
        </form>
    </div>
    @endif

    <!-- 3. Cost Package Manager + Student Package Assignment -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 1.5rem;">
        <div class="tc-card" style="padding: 1.25rem;">
            <h2 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 1rem;">
                3. Create / Update Cost Package
            </h2>
            <form method="POST" action="{{ route('admin.erp-controls.cost-packages.store') }}" style="display: flex; flex-direction: column; gap: 0.8rem;">
                @csrf
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <div>
                        <label style="font-size: 0.78rem; font-weight: 600;">Package Code *</label>
                        <input type="text" name="package_code" placeholder="e.g. 0677" class="tc-input" style="width: 100%;" required>
                    </div>
                    <div>
                        <label style="font-size: 0.78rem; font-weight: 600;">Package Name *</label>
                        <input type="text" name="package_name" placeholder="e.g. 0677" class="tc-input" style="width: 100%;" required>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.75rem;">
                    <div>
                        <label style="font-size: 0.78rem; font-weight: 600;">Serial #</label>
                        <input type="text" name="serial_number" placeholder="677" class="tc-input" style="width: 100%;">
                    </div>
                    <div>
                        <label style="font-size: 0.78rem; font-weight: 600;">Currency *</label>
                        <input type="text" name="currency" value="Taka" class="tc-input" style="width: 100%;" required>
                    </div>
                    <div>
                        <label style="font-size: 0.78rem; font-weight: 600;">Program</label>
                        <select name="program_id" class="tc-input" style="width: 100%;">
                            <option value="">All Programs</option>
                            @foreach($programs as $p)
                                <option value="{{ $p->id }}">{{ $p->code }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <div>
                        <label style="font-size: 0.78rem; font-weight: 600;">Per Credit Fee *</label>
                        <input type="number" step="0.01" name="per_credit_fee" value="3000" class="tc-input" style="width: 100%;" required>
                    </div>
                    <div>
                        <label style="font-size: 0.78rem; font-weight: 600;">Semester Fee *</label>
                        <input type="number" step="0.01" name="semester_fee" value="5500" class="tc-input" style="width: 100%;" required>
                    </div>
                    <div>
                        <label style="font-size: 0.78rem; font-weight: 600;">Admission Fee *</label>
                        <input type="number" step="0.01" name="admission_fee" value="13000" class="tc-input" style="width: 100%;" required>
                    </div>
                    <div>
                        <label style="font-size: 0.78rem; font-weight: 600;">Lab &amp; Library Fee *</label>
                        <input type="number" step="0.01" name="lab_library_fee" value="5000" class="tc-input" style="width: 100%;" required>
                    </div>
                    <div>
                        <label style="font-size: 0.78rem; font-weight: 600;">Foundation Course Fee *</label>
                        <input type="number" step="0.01" name="foundation_course_fee" value="5000" class="tc-input" style="width: 100%;" required>
                    </div>
                </div>
                <button type="submit" class="tc-btn tc-btn-primary">Save Cost Package</button>
            </form>

            @if($costPackages->isNotEmpty())
                <div style="margin-top: 1rem; font-size: 0.82rem; color: var(--text-muted);">
                    Active Packages:
                    @foreach($costPackages as $cp)
                        <span class="tc-badge tc-badge-info" style="margin-right: 0.25rem;">{{ $cp->package_code }} ({{ number_format((float)$cp->per_credit_fee, 0) }}/Cr)</span>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="tc-card" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1.25rem;">
            <div>
                <h2 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 0.85rem;">
                    4. Assign Cost Package to Student
                </h2>
                <form method="POST" action="{{ route('admin.erp-controls.assign-package') }}" style="display: flex; flex-direction: column; gap: 0.75rem;">
                    @csrf
                    <select name="student_user_id" class="tc-input" required>
                        @foreach($students as $st)
                            <option value="{{ $st->id }}">
                                {{ $st->official_id ?? ('USR-' . $st->id) }} &mdash; {{ $st->name }} (Pkg: {{ $st->studentProfile?->costPackage?->package_code ?? 'None' }})
                            </option>
                        @endforeach
                    </select>
                    <select name="cost_package_id" class="tc-input" required>
                        @foreach($costPackages as $cp)
                            <option value="{{ $cp->id }}">{{ $cp->package_code }} &mdash; {{ $cp->package_name }} ({{ number_format((float)$cp->per_credit_fee, 0) }} {{ $cp->currency }}/Cr)</option>
                        @endforeach
                    </select>
                    <button type="submit" class="tc-btn tc-btn-primary">Assign Package</button>
                </form>
            </div>

            <hr style="border: 0; border-top: 1px solid var(--border-color);">

            <div>
                <h2 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 0.85rem;">
                    5. Grant Student Tuition Waiver / Generate Invoice
                </h2>
                <form method="POST" action="{{ route('admin.erp-controls.waivers.store') }}" style="display: flex; flex-direction: column; gap: 0.75rem;">
                    @csrf
                    <select name="student_user_id" class="tc-input" required>
                        @foreach($students as $st)
                            <option value="{{ $st->id }}">{{ $st->official_id ?? ('USR-' . $st->id) }} &mdash; {{ $st->name }}</option>
                        @endforeach
                    </select>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.65rem;">
                        <select name="semester_id" class="tc-input" required>
                            @foreach($semesters as $sem)
                                <option value="{{ $sem->id }}" {{ $sem->is_current ? 'selected' : '' }}>{{ $sem->name }}</option>
                            @endforeach
                        </select>
                        <input type="number" step="0.5" min="0" max="100" name="discount_percentage" placeholder="Waiver % (e.g. 50)" class="tc-input" required>
                    </div>
                    <select name="scholarship_id" class="tc-input">
                        <option value="">Default Institutional Merit Waiver</option>
                        @foreach($scholarships as $sch)
                            <option value="{{ $sch->id }}">{{ $sch->code }} &mdash; {{ $sch->name }} ({{ $sch->waiver_percentage }}%)</option>
                        @endforeach
                    </select>
                    <button type="submit" class="tc-btn tc-btn-primary">Approve Waiver</button>
                </form>

                <form method="POST" action="{{ route('admin.erp-controls.generate-invoice') }}" style="margin-top: 0.85rem; display: flex; gap: 0.5rem;">
                    @csrf
                    <select name="student_user_id" class="tc-input" style="flex: 1;" required>
                        @foreach($students as $st)
                            <option value="{{ $st->id }}">{{ $st->official_id ?? ('USR-' . $st->id) }} &mdash; {{ $st->name }}</option>
                        @endforeach
                    </select>
                    <select name="semester_id" class="tc-input" required>
                        @foreach($semesters as $sem)
                            <option value="{{ $sem->id }}" {{ $sem->is_current ? 'selected' : '' }}>{{ $sem->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="tc-btn" style="border: 1px solid var(--primary); color: var(--primary); font-weight: 600;">
                        Generate Invoice
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Approved Waivers Ledger -->
    <div class="tc-card" style="padding: 0; overflow: hidden;">
        <div style="background: #f8fafc; padding: 0.9rem 1.25rem; font-weight: 700; border-bottom: 1px solid var(--border-color);">
            Recent Approved Student Waivers
        </div>
        <div class="tc-table-container">
            <table class="tc-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Semester</th>
                        <th>Scholarship / Category</th>
                        <th>Waiver %</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($waivers as $w)
                        <tr>
                            <td><strong>{{ $w->student?->name }}</strong> ({{ $w->student?->official_id ?? 'N/A' }})</td>
                            <td>{{ $w->semester?->name }}</td>
                            <td>{{ $w->scholarship?->name ?? 'Merit Waiver' }}</td>
                            <td style="font-weight: 700; color: #059669;">{{ number_format((float) $w->discount_percentage, 1) }}%</td>
                            <td style="text-align: right;">
                                <form method="POST" action="{{ route('admin.erp-controls.waivers.destroy', $w) }}" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="tc-btn" style="padding: 0.3rem 0.65rem; font-size: 0.78rem; color: #DC2626; border: 1px solid #fecaca;">
                                        Revoke
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">No waivers approved yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 5. Course Section Offering Switchboard -->
    @if(isset($courses))
    <div class="tc-card" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <h2 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main);">
                    5. Offered Course Sections Manager ({{ $selectedSemester?->name ?? 'Semester' }})
                </h2>
                <p style="font-size: 0.82rem; color: var(--text-muted);">
                    Active offered sections in {{ $selectedSemester?->name }}: <strong>{{ $offeredSectionsCount ?? 0 }}</strong>. Open individual sections or bulk-offer a program's courses.
                </p>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1rem;">
            <form method="POST" action="{{ route('admin.erp-controls.offer-section') }}" style="display: flex; flex-direction: column; gap: 0.65rem; padding: 1rem; border: 1px solid var(--border-color); border-radius: 8px;">
                @csrf
                <strong style="font-size: 0.88rem;">Open Single Course Section</strong>
                <input type="hidden" name="semester_id" value="{{ $selectedSemester?->id }}">
                <select name="course_id" class="tc-input" required>
                    @foreach($courses as $c)
                        <option value="{{ $c->id }}">{{ $c->code }} &mdash; {{ $c->title }} ({{ number_format((float) $c->credit_hours, 1) }} Cr)</option>
                    @endforeach
                </select>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <input type="text" name="section_name" value="A" placeholder="Section (A, B)" class="tc-input" required>
                    <input type="number" name="capacity" value="45" min="5" max="200" placeholder="Capacity" class="tc-input" required>
                </div>
                <select name="faculty_user_id" class="tc-input">
                    <option value="">Auto-assign Faculty</option>
                    @foreach($facultyMembers ?? [] as $fac)
                        <option value="{{ $fac->id }}">{{ $fac->name }} ({{ $fac->official_id ?? $fac->system_id }})</option>
                    @endforeach
                </select>
                <button type="submit" class="tc-btn tc-btn-primary">Open Course Section</button>
            </form>

            <form method="POST" action="{{ route('admin.erp-controls.offer-section') }}" style="display: flex; flex-direction: column; gap: 0.65rem; padding: 1rem; border: 1px solid var(--border-color); border-radius: 8px;">
                @csrf
                <strong style="font-size: 0.88rem;">Bulk-Open Curriculum Courses</strong>
                <input type="hidden" name="semester_id" value="{{ $selectedSemester?->id }}">
                <select name="program_id" class="tc-input">
                    <option value="">All Programs (All Departments)</option>
                    @foreach($programs as $prog)
                        <option value="{{ $prog->id }}">{{ $prog->code }} &mdash; {{ $prog->name }}</option>
                    @endforeach
                </select>
                <select name="max_semester_level" class="tc-input">
                    <option value="3">Year 1 (Semesters 1 - 3)</option>
                    <option value="6" selected>Year 1 &amp; Year 2 (Levels 1 - 6)</option>
                    <option value="12">Full Degree Curriculum (Levels 1 - 12)</option>
                </select>
                <button type="submit" class="tc-btn" style="background: #cdecf4; color: #166579; border: 1px solid #9bd7e7; font-weight: 700;">
                    Bulk Open Sections in {{ $selectedSemester?->name }}
                </button>
            </form>
        </div>
    </div>
    @endif

    <!-- 6. Result Publishing Window, Dates & Faculty One-Time Edit Approvals (Super Admin / Dept Head Control) -->
    @if($selectedSemester)
    <div class="tc-card" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1.25rem;">
        <div>
            <h2 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main);">
                6. Faculty Result Publishing Window &amp; One-Time Edit Approvals &mdash; <span style="color: var(--primary);">{{ $selectedSemester->name }}</span>
            </h2>
            <p style="font-size: 0.82rem; color: var(--text-muted); margin-top: 0.2rem;">
                Result submission stays closed during the semester until Super Admin / Department Head opens it after examinations. Faculty can publish once; re-editing requires One-Time Admin/Head permission.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.erp-controls.result-window', $selectedSemester) }}" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.85rem; align-items: end; padding: 1rem; border: 1px solid var(--border-color); border-radius: 8px; background: #f8fafc;">
            @csrf
            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 600; color: var(--text-muted); margin-bottom: 0.25rem;">Result Publishing Status</label>
                <select name="result_publish_open" class="tc-input">
                    <option value="0" {{ !$selectedSemester->result_publish_open ? 'selected' : '' }}>CLOSED (Faculty Locked Until Exams End)</option>
                    <option value="1" {{ $selectedSemester->result_publish_open ? 'selected' : '' }}>OPEN (Faculty Can Submit Marks)</option>
                </select>
            </div>
            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 600; color: var(--text-muted); margin-bottom: 0.25rem;">Result Publish Start Date</label>
                <input type="date" name="result_publish_start_date" value="{{ $selectedSemester->result_publish_start_date?->format('Y-m-d') }}" class="tc-input">
            </div>
            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 600; color: var(--text-muted); margin-bottom: 0.25rem;">Result Publish End Date</label>
                <input type="date" name="result_publish_end_date" value="{{ $selectedSemester->result_publish_end_date?->format('Y-m-d') }}" class="tc-input">
            </div>
            <div>
                <button type="submit" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center;">
                    Save Result Window &amp; Dates
                </button>
            </div>
        </form>

        <div class="tc-table-container">
            <table class="tc-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Course &amp; Section</th>
                        <th>Instructor</th>
                        <th>Submission Lock Status</th>
                        <th>Faculty One-Time Edit Request</th>
                        <th style="text-align: right;">Admin / Head Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($resultLockSections ?? [] as $sec)
                        <tr>
                            <td>
                                <div style="font-weight: 700;">{{ $sec->course?->code }} (Sec {{ $sec->name }})</div>
                                <div style="font-size: 0.78rem; color: var(--text-muted);">{{ $sec->course?->title }}</div>
                            </td>
                            <td>{{ $sec->faculty?->name ?? 'TBA' }}</td>
                            <td>
                                @if($sec->reopen_granted)
                                    <span class="tc-badge tc-badge-warning">One-Time Edit Open (By {{ $sec->reopenGranter?->name }})</span>
                                @elseif($sec->result_locked)
                                    <span class="tc-badge tc-badge-danger">Locked ({{ $sec->result_submitted_at?->format('d M Y') ?? 'Submitted' }})</span>
                                @else
                                    <span class="tc-badge tc-badge-success">Open</span>
                                @endif
                            </td>
                            <td>
                                @if($sec->edit_requested_at)
                                    <div style="font-size: 0.82rem; font-weight: 600; color: #b45309;">{{ $sec->edit_request_reason }}</div>
                                    <div style="font-size: 0.72rem; color: var(--text-muted);">Requested {{ $sec->edit_requested_at->diffForHumans() }}</div>
                                @else
                                    <span style="color: var(--text-muted); font-size: 0.8rem;">None</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                @if($sec->result_locked || $sec->edit_requested_at)
                                    <form method="POST" action="{{ route('admin.erp-controls.grant-reopen', $sec) }}" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="tc-btn tc-btn-primary" style="padding: 0.35rem 0.75rem; font-size: 0.78rem;">
                                            Grant One-Time Edit
                                        </button>
                                    </form>
                                @elseif($sec->reopen_granted)
                                    <form method="POST" action="{{ route('admin.erp-controls.lock-section', $sec) }}" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="tc-btn" style="padding: 0.35rem 0.75rem; font-size: 0.78rem; border: 1px solid #fecaca; color: #b91c1c;">
                                            Force Lock
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">
                                No locked gradebooks or pending one-time edit requests in {{ $selectedSemester->name }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Section 7: Completed Student Semester Registrations (One-Time Lock Overrides) --}}
    <div class="card" style="padding: 1.5rem; margin-top: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; gap: 1rem; flex-wrap: wrap;">
            <div>
                <h2 style="font-size: 1rem; font-weight: 700; margin: 0; color: var(--text-main);">
                    7. Completed Student Semester Registrations (One-Time Lock)
                </h2>
                <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
                    Once a student submits semester registration, it automatically locks for the semester. Unlock here to allow one-time changes.
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Semester</th>
                        <th>Submitted At</th>
                        <th>Status</th>
                        <th>Admin Override</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lockedStudentRegs as $regLock)
                        <tr>
                            <td>
                                <strong>{{ $regLock->student?->name ?? 'Unknown' }}</strong>
                                <div class="text-xs text-muted">{{ $regLock->student?->official_id ?? $regLock->student_user_id }}</div>
                            </td>
                            <td>{{ $regLock->semester?->name ?? $selectedSemester->name }}</td>
                            <td class="text-sm">{{ $regLock->submitted_at ? $regLock->submitted_at->format('d M Y, h:i A') : '—' }}</td>
                            <td>
                                <span style="padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.72rem; font-weight: 700; background: #fee2e2; color: #991b1b;">
                                    LOCKED (Submitted)
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.erp-controls.unlock-student-reg', $regLock) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; font-weight: 700;">
                                        Unlock for Re-Registration
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">
                                No locked student semester registrations in {{ $selectedSemester->name }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
