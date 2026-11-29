@extends('layouts.app')

@section('title', 'Provision University Account - Twin Campus')

@section('content')
@php
    $rolesData = $roles->map(fn ($r) => [
        'id' => $r->id,
        'name' => $r->name,
        'slug' => $r->slug,
    ])->values();
@endphp

<div style="display: flex; flex-direction: column; gap: 1.5rem; max-width: 1120px; margin: 0 auto;"
     x-data="{
        accountType: @js(old('account_type', $defaultType ?? 'faculty')),
        dobInput: @js(old('date_of_birth', '')),
        passwordInput: @js(old('password', '')),
        overridePassword: false,
        roles: @js($rolesData),
        selectedRoleId: @js(old('role_id', '')),
        init() {
            this.onDobChange();
            if (!this.selectedRoleId) {
                this.syncDefaultRoleForType(this.accountType);
            }
        },
        selectType(type) {
            this.accountType = type;
            this.syncDefaultRoleForType(type);
        },
        syncDefaultRoleForType(type) {
            const preferredMap = {
                faculty: ['teacher-faculty', 'department-head', 'dean'],
                staff: ['staff', 'accounts-officer', 'admission-officer', 'academic-officer'],
                admin: ['registrar', 'super-admin', 'examination-controller', 'vice-chancellor'],
                student: ['student'],
            };
            const prefs = preferredMap[type] || [];
            for (const slug of prefs) {
                const found = this.roles.find(r => r.slug === slug);
                if (found) {
                    this.selectedRoleId = String(found.id);
                    return;
                }
            }
            if (this.roles.length > 0) {
                this.selectedRoleId = String(this.roles[0].id);
            }
        },
        onDobChange() {
            if (!this.overridePassword && this.dobInput && /^\d{4}-\d{2}-\d{2}$/.test(this.dobInput)) {
                const p = this.dobInput.split('-');
                this.passwordInput = p[2] + p[1] + p[0];
            }
        }
     }">

    <!-- Header & Breadcrumb -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.35rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <a href="{{ route('admin.users.index') }}" style="color: var(--text-muted); text-decoration: none;">User Directory</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">Provision New Account</span>
            </div>
            <h1 style="font-size: 1.55rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Provision New Institutional Account
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Create verified Faculty, Staff, Administrative, or Student accounts with automated DOB credentials and structured qualifications.
            </p>
        </div>

        <a href="{{ route('admin.users.index') }}" class="tc-btn tc-btn-outline" style="display: flex; align-items: center; gap: 0.45rem;">
            <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i>
            <span>Back to User Directory</span>
        </a>
    </div>

    @if($errors->any())
        <div class="tc-alert tc-alert-danger" style="padding: 1rem 1.25rem; border-radius: 10px;">
            <div style="font-weight: 800; margin-bottom: 0.35rem;">Please fix the following validation errors before provisioning:</div>
            <ul style="margin: 0; padding-left: 1.25rem; font-size: 0.85rem;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.users.store') }}" method="POST" style="display: flex; flex-direction: column; gap: 1.5rem;">
        @csrf
        <input type="hidden" name="provisioning_form" value="1">
        <input type="hidden" name="account_type" :value="accountType">
        <input type="hidden" name="auto_dob_password" :value="overridePassword ? 0 : 1">

        <!-- Role Category Selector Cards -->
        <div class="tc-card">
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="layers" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    1. Select Institutional Account Type
                </h2>
                <span class="tc-badge tc-badge-info" x-text="'Selected: ' + accountType.toUpperCase()"></span>
            </div>
            <div class="tc-card-body">
                <div class="tc-grid tc-grid-4" style="gap: 0.85rem;">
                    @php
                        $accountCards = [
                            ['key' => 'faculty', 'label' => 'Faculty Member', 'desc' => 'Required B.Sc., optional M.Sc./Ph.D. & courses', 'icon' => 'book-open-check', 'color' => '#0D9488'],
                            ['key' => 'staff', 'label' => 'Operational Staff', 'desc' => 'Duty shift & optional SSC/HSC/Bachelor', 'icon' => 'briefcase', 'color' => '#7C3AED'],
                            ['key' => 'admin', 'label' => 'Administrator', 'desc' => 'Executive wing, mandate & credentials', 'icon' => 'shield-check', 'color' => '#F59E0B'],
                            ['key' => 'student', 'label' => 'Student Account', 'desc' => 'Program, batch, guardian & SSC/HSC info', 'icon' => 'graduation-cap', 'color' => '#2563EB'],
                        ];
                    @endphp

                    @foreach($accountCards as $card)
                        <button type="button"
                                @click="selectType('{{ $card['key'] }}')"
                                :style="accountType === '{{ $card['key'] }}'
                                    ? 'border: 2px solid {{ $card['color'] }}; background: rgba(37, 99, 235, 0.06); box-shadow: 0 4px 12px rgba(0,0,0,0.06);'
                                    : 'border: 1px solid var(--border-subtle); background: var(--bg-body);'"
                                style="text-align: left; padding: 1rem; border-radius: 12px; cursor: pointer; transition: all 0.15s ease;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.45rem;">
                                <span style="width: 34px; height: 34px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; background: {{ $card['color'] }}18; color: {{ $card['color'] }};">
                                    <i data-lucide="{{ $card['icon'] }}" style="width: 18px; height: 18px;"></i>
                                </span>
                                <span x-show="accountType === '{{ $card['key'] }}'" class="tc-badge tc-badge-primary" style="font-size: 0.65rem;">Active</span>
                            </div>
                            <div style="font-weight: 800; font-size: 0.92rem; color: var(--text-main);">{{ $card['label'] }}</div>
                            <div style="font-size: 0.74rem; color: var(--text-muted); margin-top: 0.2rem; line-height: 1.35;">{{ $card['desc'] }}</div>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Section 2: Core Identity & Automated DOB Authentication -->
        <div class="tc-card">
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="user-check" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    2. Core Identity &amp; Automated Login Credentials
                </h2>
            </div>
            <div class="tc-card-body" style="display: flex; flex-direction: column; gap: 1rem;">
                <div class="tc-grid tc-grid-3">
                    <div class="tc-form-group">
                        <label class="tc-label">Full Legal Name <span class="required">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" class="tc-input" placeholder="e.g. Dr. Ayesha Siddiqua" required>
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Institutional / Primary Email <span class="required">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" class="tc-input" placeholder="name@twincampus.edu" required>
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Mobile Number <span class="required">*</span></label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="tc-input" placeholder="+880 1700 000000" required>
                    </div>
                </div>

                <div class="tc-grid tc-grid-3">
                    <div class="tc-form-group">
                        <label class="tc-label">Date of Birth <span class="required">*</span></label>
                        <input type="date" name="date_of_birth" x-model="dobInput" @change="onDobChange()" @input="onDobChange()" class="tc-input" required>
                        <span class="tc-help-text">Auto-generates login password in <code>DDMMYYYY</code> format.</span>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label" style="display: flex; justify-content: space-between; align-items: center;">
                            <span>Initial Password (Auto DOB) <span class="required">*</span></span>
                            <label style="font-size: 0.72rem; font-weight: 600; color: var(--text-muted); display: flex; align-items: center; gap: 0.3rem; cursor: pointer;">
                                <input type="checkbox" x-model="overridePassword" @change="onDobChange()"> Custom override
                            </label>
                        </label>
                        <input type="text"
                               name="password"
                               x-model="passwordInput"
                               :readonly="!overridePassword"
                               class="tc-input"
                               minlength="6"
                               required
                               placeholder="Auto-computed DDMMYYYY"
                               style="font-family: monospace; font-weight: 800; color: var(--primary);"
                               :style="!overridePassword ? 'background: var(--bg-body);' : ''">
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Primary RBAC Role <span class="required">*</span></label>
                        <select name="role_id" x-model="selectedRoleId" class="tc-select" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="tc-grid tc-grid-4">
                    <div class="tc-form-group" style="grid-column: span 2;">
                        <label class="tc-label">
                            Department / Academic Unit
                            <span x-show="accountType === 'faculty'" class="required">*</span>
                        </label>
                        <select name="department_id" class="tc-select" :required="accountType === 'faculty'">
                            <option value="">-- Central University / Institutional Wide --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ (string) old('department_id') === (string) $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }} ({{ $dept->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Gender</label>
                        <select name="gender" class="tc-select">
                            <option value="">Select</option>
                            @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $gKey => $gLabel)
                                <option value="{{ $gKey }}" {{ old('gender') === $gKey ? 'selected' : '' }}>{{ $gLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Blood Group</label>
                        <select name="blood_group" class="tc-select">
                            <option value="">Select</option>
                            @foreach(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bg)
                                <option value="{{ $bg }}" {{ old('blood_group') === $bg ? 'selected' : '' }}>{{ $bg }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="tc-grid tc-grid-2">
                    <div class="tc-form-group">
                        <label class="tc-label">National ID / Passport (Optional)</label>
                        <input type="text" name="national_id" value="{{ old('national_id') }}" class="tc-input" placeholder="e.g. 1992269123456">
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Present Address (Optional)</label>
                        <input type="text" name="present_address" value="{{ old('present_address') }}" class="tc-input" placeholder="Residential street / area">
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 3A: FACULTY PROFILE & STRUCTURED QUALIFICATIONS -->
        <div class="tc-card" x-show="accountType === 'faculty'" x-cloak>
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="award" style="width: 18px; height: 18px; color: #0D9488;"></i>
                    3. Faculty Appointment &amp; Academic Qualifications
                </h2>
                <span class="tc-badge tc-badge-success">B.Sc. Degree Mandatory</span>
            </div>
            <div class="tc-card-body" style="display: flex; flex-direction: column; gap: 1.25rem;">
                <div class="tc-grid tc-grid-4">
                    <div class="tc-form-group">
                        <label class="tc-label">Academic Designation <span class="required">*</span></label>
                        <select name="designation_id" class="tc-select" :disabled="accountType !== 'faculty'" :required="accountType === 'faculty'">
                            <option value="">-- Select Rank --</option>
                            @foreach($designations->where('type', 'faculty') as $desig)
                                <option value="{{ $desig->id }}" {{ (string) old('designation_id') === (string) $desig->id ? 'selected' : '' }}>
                                    {{ $desig->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Employment Type</label>
                        <select name="employment_type" class="tc-select" :disabled="accountType !== 'faculty'">
                            <option value="full_time" {{ old('employment_type', 'full_time') === 'full_time' ? 'selected' : '' }}>Full-Time Faculty</option>
                            <option value="part_time" {{ old('employment_type') === 'part_time' ? 'selected' : '' }}>Part-Time Faculty</option>
                            <option value="visiting" {{ old('employment_type') === 'visiting' ? 'selected' : '' }}>Visiting / Guest Scholar</option>
                            <option value="adjunct" {{ old('employment_type') === 'adjunct' ? 'selected' : '' }}>Adjunct Faculty</option>
                        </select>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Joining Date</label>
                        <input type="date" name="joining_date" value="{{ old('joining_date', date('Y-m-d')) }}" class="tc-input" :disabled="accountType !== 'faculty'">
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Experience (Years)</label>
                        <input type="number" min="0" max="60" name="experience_years" value="{{ old('experience_years', 0) }}" class="tc-input" :disabled="accountType !== 'faculty'">
                    </div>
                </div>

                <div class="tc-grid tc-grid-4">
                    <div class="tc-form-group" style="grid-column: span 2;">
                        <label class="tc-label">Research Specialization / Core Expertise</label>
                        <input type="text" name="specialization" value="{{ old('specialization') }}" class="tc-input" placeholder="e.g. Machine Learning, Distributed Systems, Cybersecurity" :disabled="accountType !== 'faculty'">
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Office Room No.</label>
                        <input type="text" name="room_number" value="{{ old('room_number') }}" class="tc-input" placeholder="e.g. ENG-402" :disabled="accountType !== 'faculty'">
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Peer-Reviewed Publications</label>
                        <input type="number" min="0" name="publications_count" value="{{ old('publications_count') }}" class="tc-input" placeholder="e.g. 12" :disabled="accountType !== 'faculty'">
                    </div>
                </div>

                <div class="tc-form-group">
                    <label class="tc-label">Weekly Student Consultation / Office Hours</label>
                    <input type="text" name="office_hours" value="{{ old('office_hours') }}" class="tc-input" placeholder="e.g. Sunday & Tuesday 11:00 AM - 01:30 PM" :disabled="accountType !== 'faculty'">
                </div>

                <!-- B.Sc. Qualification (REQUIRED) -->
                <div style="border: 1px solid var(--border-subtle); border-left: 4px solid var(--primary); border-radius: 10px; padding: 1rem; background: var(--bg-body);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                        <strong style="font-size: 0.92rem; color: var(--text-main);">1. B.Sc. / Undergraduate Degree <span class="required">*</span></strong>
                        <span class="tc-badge tc-badge-danger" style="font-size: 0.68rem;">Required</span>
                    </div>
                    <div class="tc-grid tc-grid-4">
                        <div class="tc-form-group">
                            <label class="tc-label">Degree Title</label>
                            <input type="text" name="bsc_degree" value="{{ old('bsc_degree', 'B.Sc. in CSE') }}" class="tc-input" placeholder="e.g. B.Sc. in CSE" :disabled="accountType !== 'faculty'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Name of University <span class="required">*</span></label>
                            <input type="text" name="bsc_university" value="{{ old('bsc_university') }}" class="tc-input" placeholder="e.g. BUET / University of Dhaka" :disabled="accountType !== 'faculty'" :required="accountType === 'faculty'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Passing Year <span class="required">*</span></label>
                            <input type="text" name="bsc_passing_year" value="{{ old('bsc_passing_year') }}" class="tc-input" placeholder="e.g. 2016" :disabled="accountType !== 'faculty'" :required="accountType === 'faculty'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">CGPA / Class <span class="required">*</span></label>
                            <input type="text" name="bsc_cgpa" value="{{ old('bsc_cgpa') }}" class="tc-input" placeholder="e.g. 3.88 / 4.00" :disabled="accountType !== 'faculty'" :required="accountType === 'faculty'">
                        </div>
                    </div>
                </div>

                <!-- M.Sc. Qualification (OPTIONAL) -->
                <div style="border: 1px solid var(--border-subtle); border-left: 4px solid #0D9488; border-radius: 10px; padding: 1rem; background: var(--bg-body);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                        <strong style="font-size: 0.92rem; color: var(--text-main);">2. M.Sc. / Masters Degree</strong>
                        <span class="tc-badge tc-badge-neutral" style="font-size: 0.68rem;">Optional</span>
                    </div>
                    <div class="tc-grid tc-grid-4">
                        <div class="tc-form-group">
                            <label class="tc-label">Masters Degree Title</label>
                            <input type="text" name="msc_degree" value="{{ old('msc_degree') }}" class="tc-input" placeholder="e.g. M.Sc. in Computer Science" :disabled="accountType !== 'faculty'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Name of University</label>
                            <input type="text" name="msc_university" value="{{ old('msc_university') }}" class="tc-input" placeholder="University name" :disabled="accountType !== 'faculty'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Passing Year</label>
                            <input type="text" name="msc_passing_year" value="{{ old('msc_passing_year') }}" class="tc-input" placeholder="e.g. 2019" :disabled="accountType !== 'faculty'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">CGPA / Result</label>
                            <input type="text" name="msc_cgpa" value="{{ old('msc_cgpa') }}" class="tc-input" placeholder="e.g. 3.92 / 4.00" :disabled="accountType !== 'faculty'">
                        </div>
                    </div>
                </div>

                <!-- Ph.D. Qualification (OPTIONAL) -->
                <div style="border: 1px solid var(--border-subtle); border-left: 4px solid #7C3AED; border-radius: 10px; padding: 1rem; background: var(--bg-body);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                        <strong style="font-size: 0.92rem; color: var(--text-main);">3. Ph.D. / Doctorate Qualification</strong>
                        <span class="tc-badge tc-badge-neutral" style="font-size: 0.68rem;">Optional</span>
                    </div>
                    <div class="tc-grid tc-grid-4">
                        <div class="tc-form-group">
                            <label class="tc-label">Ph.D. Area / Title</label>
                            <input type="text" name="phd_degree" value="{{ old('phd_degree') }}" class="tc-input" placeholder="e.g. Ph.D. in Data Engineering" :disabled="accountType !== 'faculty'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Awarding University</label>
                            <input type="text" name="phd_university" value="{{ old('phd_university') }}" class="tc-input" placeholder="University name" :disabled="accountType !== 'faculty'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Year</label>
                            <input type="text" name="phd_passing_year" value="{{ old('phd_passing_year') }}" class="tc-input" placeholder="e.g. 2023" :disabled="accountType !== 'faculty'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Completion Status</label>
                            <select name="phd_status" class="tc-select" :disabled="accountType !== 'faculty'">
                                <option value="">-- Optional --</option>
                                @foreach(['Awarded', 'Pursuing / ABD', 'Post-Doctoral Fellow'] as $ps)
                                    <option value="{{ $ps }}" {{ old('phd_status') === $ps ? 'selected' : '' }}>{{ $ps }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Optional Immediate Course Allocation for Faculty -->
                @if($courses->isNotEmpty())
                    <div style="border: 1px solid var(--border-subtle); border-radius: 10px; padding: 1rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem;">
                            <strong style="font-size: 0.9rem; color: var(--text-main);">Initial Course Allocation ({{ $runningSemester?->name ?? 'Running Semester' }}) &mdash; Optional</strong>
                            <span style="font-size: 0.75rem; color: var(--text-muted);">Can also be managed later in Faculty Course Allocation</span>
                        </div>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 0.5rem; max-height: 190px; overflow-y: auto; padding: 0.25rem;">
                            @foreach($courses as $c)
                                <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.45rem 0.6rem; border: 1px solid var(--border-subtle); border-radius: 8px; cursor: pointer; font-size: 0.8rem;">
                                    <input type="checkbox"
                                           name="initial_course_ids[]"
                                           value="{{ $c->id }}"
                                           :disabled="accountType !== 'faculty'"
                                           {{ in_array($c->id, old('initial_course_ids', [])) ? 'checked' : '' }}>
                                    <span><strong>{{ $c->code }}</strong> &bull; {{ \Illuminate\Support\Str::limit($c->title, 26) }} ({{ number_format($c->credit_hours, 1) }} CH)</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Section 3B: STAFF PROFILE & OPTIONAL SSC/HSC/BACHELOR -->
        <div class="tc-card" x-show="accountType === 'staff'" x-cloak>
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="briefcase" style="width: 18px; height: 18px; color: #7C3AED;"></i>
                    3. Operational Staff Assignment &amp; Optional Credentials
                </h2>
                <span class="tc-badge tc-badge-neutral">SSC / HSC Optional</span>
            </div>
            <div class="tc-card-body" style="display: flex; flex-direction: column; gap: 1rem;">
                <div class="tc-grid tc-grid-4">
                    <div class="tc-form-group">
                        <label class="tc-label">Staff Designation</label>
                        <select name="designation_id" class="tc-select" :disabled="accountType !== 'staff'">
                            <option value="">-- Select Designation --</option>
                            @foreach($designations->whereIn('type', ['staff', 'admin']) as $desig)
                                <option value="{{ $desig->id }}" {{ (string) old('designation_id') === (string) $desig->id ? 'selected' : '' }}>{{ $desig->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Duty Shift</label>
                        <select name="shift" class="tc-select" :disabled="accountType !== 'staff'">
                            <option value="Day (08:30 AM - 05:00 PM)">Day (08:30 AM - 05:00 PM)</option>
                            <option value="Morning (07:30 AM - 03:30 PM)">Morning (07:30 AM - 03:30 PM)</option>
                            <option value="Evening (01:00 PM - 09:00 PM)">Evening (01:00 PM - 09:00 PM)</option>
                            <option value="Rotational Shift">Rotational Shift</option>
                        </select>
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Workstation / Lab / Desk</label>
                        <input type="text" name="office_desk" value="{{ old('office_desk') }}" class="tc-input" placeholder="e.g. Accounts Booth #2 / CSE Lab-1" :disabled="accountType !== 'staff'">
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Joining Date</label>
                        <input type="date" name="joining_date" value="{{ old('joining_date', date('Y-m-d')) }}" class="tc-input" :disabled="accountType !== 'staff'">
                    </div>
                </div>

                <div class="tc-form-group">
                    <label class="tc-label">Operational Duties &amp; Scope (Optional)</label>
                    <textarea name="duties_description" rows="2" class="tc-textarea" placeholder="Key campus operational duties, lab support, or accounts counter scope" :disabled="accountType !== 'staff'">{{ old('duties_description') }}</textarea>
                </div>

                <!-- Optional SSC / HSC / Bachelor for Staff -->
                <div style="border: 1px solid var(--border-subtle); border-radius: 10px; padding: 1rem; background: var(--bg-body); display: flex; flex-direction: column; gap: 0.85rem;">
                    <strong style="font-size: 0.88rem; color: var(--text-main);">Academic &amp; Technical Qualifications (All Optional)</strong>
                    <div class="tc-grid tc-grid-3">
                        <div class="tc-form-group">
                            <label class="tc-label">SSC Board / School (Optional)</label>
                            <input type="text" name="staff_ssc_board" value="{{ old('staff_ssc_board') }}" class="tc-input" placeholder="e.g. Dhaka Board" :disabled="accountType !== 'staff'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">SSC Passing Year</label>
                            <input type="text" name="staff_ssc_year" value="{{ old('staff_ssc_year') }}" class="tc-input" placeholder="e.g. 2014" :disabled="accountType !== 'staff'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">SSC GPA</label>
                            <input type="text" name="staff_ssc_gpa" value="{{ old('staff_ssc_gpa') }}" class="tc-input" placeholder="e.g. 4.80" :disabled="accountType !== 'staff'">
                        </div>
                    </div>

                    <div class="tc-grid tc-grid-3">
                        <div class="tc-form-group">
                            <label class="tc-label">HSC / Diploma Institute (Optional)</label>
                            <input type="text" name="staff_hsc_board" value="{{ old('staff_hsc_board') }}" class="tc-input" placeholder="e.g. BTEB / Dhaka Board" :disabled="accountType !== 'staff'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">HSC Passing Year</label>
                            <input type="text" name="staff_hsc_year" value="{{ old('staff_hsc_year') }}" class="tc-input" placeholder="e.g. 2018" :disabled="accountType !== 'staff'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">HSC GPA / CGPA</label>
                            <input type="text" name="staff_hsc_gpa" value="{{ old('staff_hsc_gpa') }}" class="tc-input" placeholder="e.g. 4.50" :disabled="accountType !== 'staff'">
                        </div>
                    </div>

                    <div class="tc-grid tc-grid-4">
                        <div class="tc-form-group">
                            <label class="tc-label">Bachelor Degree (Optional)</label>
                            <input type="text" name="staff_bachelor_degree" value="{{ old('staff_bachelor_degree') }}" class="tc-input" placeholder="e.g. B.Com / B.Sc." :disabled="accountType !== 'staff'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">University / National Univ.</label>
                            <input type="text" name="staff_bachelor_uni" value="{{ old('staff_bachelor_uni') }}" class="tc-input" placeholder="Institution" :disabled="accountType !== 'staff'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Passing Year</label>
                            <input type="text" name="staff_bachelor_year" value="{{ old('staff_bachelor_year') }}" class="tc-input" placeholder="e.g. 2022" :disabled="accountType !== 'staff'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Trade / Technical Skills</label>
                            <input type="text" name="staff_skills" value="{{ old('staff_skills') }}" class="tc-input" placeholder="e.g. Networking, Tally ERP" :disabled="accountType !== 'staff'">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 3C: ADMINISTRATOR GOVERNANCE PROFILE -->
        <div class="tc-card" x-show="accountType === 'admin'" x-cloak>
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="shield" style="width: 18px; height: 18px; color: #F59E0B;"></i>
                    3. Executive Administration &amp; Signatory Mandate
                </h2>
            </div>
            <div class="tc-card-body" style="display: flex; flex-direction: column; gap: 1rem;">
                <div class="tc-grid tc-grid-3">
                    <div class="tc-form-group">
                        <label class="tc-label">Administrative Designation</label>
                        <select name="designation_id" class="tc-select" :disabled="accountType !== 'admin'">
                            <option value="">-- Select Executive Title --</option>
                            @foreach($designations->whereIn('type', ['admin', 'staff']) as $desig)
                                <option value="{{ $desig->id }}" {{ (string) old('designation_id') === (string) $desig->id ? 'selected' : '' }}>{{ $desig->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Executive Wing / Suite</label>
                        <input type="text" name="office_desk" value="{{ old('office_desk') }}" class="tc-input" placeholder="e.g. Registrar Wing, Admin Building 2F" :disabled="accountType !== 'admin'">
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Appointment Date</label>
                        <input type="date" name="joining_date" value="{{ old('joining_date', date('Y-m-d')) }}" class="tc-input" :disabled="accountType !== 'admin'">
                    </div>
                </div>

                <div class="tc-form-group">
                    <label class="tc-label">Governance Mandate &amp; Signatory Portfolio</label>
                    <textarea name="duties_description" rows="2" class="tc-textarea" placeholder="Official oversight portfolio, exam committee, or statutory authority" :disabled="accountType !== 'admin'">{{ old('duties_description') }}</textarea>
                </div>

                <div style="border: 1px solid var(--border-subtle); border-radius: 10px; padding: 1rem; background: var(--bg-body); display: flex; flex-direction: column; gap: 0.75rem;">
                    <strong style="font-size: 0.88rem; color: var(--text-main);">Executive Academic Qualifications (Optional)</strong>
                    <div class="tc-grid tc-grid-3">
                        <div class="tc-form-group">
                            <label class="tc-label">Bachelor Degree</label>
                            <input type="text" name="admin_bachelor_degree" value="{{ old('admin_bachelor_degree') }}" class="tc-input" placeholder="e.g. BBA / B.Sc." :disabled="accountType !== 'admin'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">University</label>
                            <input type="text" name="admin_bachelor_uni" value="{{ old('admin_bachelor_uni') }}" class="tc-input" placeholder="University name" :disabled="accountType !== 'admin'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Passing Year</label>
                            <input type="text" name="admin_bachelor_year" value="{{ old('admin_bachelor_year') }}" class="tc-input" placeholder="e.g. 2008" :disabled="accountType !== 'admin'">
                        </div>
                    </div>
                    <div class="tc-grid tc-grid-3">
                        <div class="tc-form-group">
                            <label class="tc-label">Masters / MBA / MPA</label>
                            <input type="text" name="admin_masters_degree" value="{{ old('admin_masters_degree') }}" class="tc-input" placeholder="e.g. MBA / MPA" :disabled="accountType !== 'admin'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">University</label>
                            <input type="text" name="admin_masters_uni" value="{{ old('admin_masters_uni') }}" class="tc-input" placeholder="University name" :disabled="accountType !== 'admin'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Ph.D. / Governance Certification</label>
                            <input type="text" name="admin_phd_note" value="{{ old('admin_phd_note') }}" class="tc-input" placeholder="Optional Doctorate / Fellow" :disabled="accountType !== 'admin'">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 3D: STUDENT ACADEMIC & GUARDIAN RECORD -->
        <div class="tc-card" x-show="accountType === 'student'" x-cloak>
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="graduation-cap" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    3. Student Academic Program &amp; Background (Direct Provisioning)
                </h2>
                <a href="{{ route('admin.admissions.create') }}" class="tc-btn tc-btn-outline tc-btn-sm">Use Formal Admission Intake &rarr;</a>
            </div>
            <div class="tc-card-body" style="display: flex; flex-direction: column; gap: 1rem;">
                <div class="tc-grid tc-grid-4">
                    <div class="tc-form-group">
                        <label class="tc-label">Degree Program</label>
                        <select name="program_id" class="tc-select" :disabled="accountType !== 'student'">
                            <option value="">-- Select Program --</option>
                            @foreach($programs as $prog)
                                <option value="{{ $prog->id }}" {{ (string) old('program_id') === (string) $prog->id ? 'selected' : '' }}>
                                    {{ $prog->code }} &mdash; {{ $prog->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Cost / Tuition Package</label>
                        <select name="cost_package_id" class="tc-select" :disabled="accountType !== 'student'">
                            <option value="">-- Optional --</option>
                            @foreach($costPackages as $pkg)
                                <option value="{{ $pkg->id }}" {{ (string) old('cost_package_id') === (string) $pkg->id ? 'selected' : '' }}>
                                    {{ $pkg->name }} ({{ $pkg->program?->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Batch / Cohort</label>
                        <input type="text" name="batch" value="{{ old('batch', 'Spring-2027') }}" class="tc-input" :disabled="accountType !== 'student'">
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Admission Category</label>
                        <select name="student_category" class="tc-select" :disabled="accountType !== 'student'">
                            <option value="regular">Regular (HSC)</option>
                            <option value="diploma">Diploma / ECSE Track</option>
                            <option value="transfer">Credit Transfer</option>
                        </select>
                    </div>
                </div>

                <div class="tc-grid tc-grid-3">
                    <div class="tc-form-group">
                        <label class="tc-label">Legal Guardian Name</label>
                        <input type="text" name="guardian_name" value="{{ old('guardian_name') }}" class="tc-input" placeholder="Parent / Guardian full name" :disabled="accountType !== 'student'">
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Guardian Phone</label>
                        <input type="text" name="guardian_phone" value="{{ old('guardian_phone') }}" class="tc-input" placeholder="+880 1700 000000" :disabled="accountType !== 'student'">
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Relationship</label>
                        <input type="text" name="guardian_relationship" value="{{ old('guardian_relationship') }}" class="tc-input" placeholder="e.g. Father / Mother" :disabled="accountType !== 'student'">
                    </div>
                </div>

                <div style="border: 1px solid var(--border-subtle); border-radius: 10px; padding: 1rem; background: var(--bg-body); display: flex; flex-direction: column; gap: 0.75rem;">
                    <strong style="font-size: 0.88rem; color: var(--text-main);">Prior Academic Records (SSC &amp; HSC / Diploma &mdash; Optional)</strong>
                    <div class="tc-grid tc-grid-3">
                        <div class="tc-form-group">
                            <label class="tc-label">SSC Board / School</label>
                            <input type="text" name="student_ssc_board" value="{{ old('student_ssc_board') }}" class="tc-input" placeholder="e.g. Dhaka Board" :disabled="accountType !== 'student'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">SSC Year</label>
                            <input type="text" name="student_ssc_year" value="{{ old('student_ssc_year') }}" class="tc-input" placeholder="e.g. 2022" :disabled="accountType !== 'student'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">SSC GPA</label>
                            <input type="text" name="student_ssc_gpa" value="{{ old('student_ssc_gpa') }}" class="tc-input" placeholder="e.g. 5.00" :disabled="accountType !== 'student'">
                        </div>
                    </div>
                    <div class="tc-grid tc-grid-3">
                        <div class="tc-form-group">
                            <label class="tc-label">HSC / Diploma Board</label>
                            <input type="text" name="student_hsc_board" value="{{ old('student_hsc_board') }}" class="tc-input" placeholder="e.g. Dhaka / BTEB" :disabled="accountType !== 'student'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">HSC / Diploma Year</label>
                            <input type="text" name="student_hsc_year" value="{{ old('student_hsc_year') }}" class="tc-input" placeholder="e.g. 2024" :disabled="accountType !== 'student'">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">HSC / Diploma GPA</label>
                            <input type="text" name="student_hsc_gpa" value="{{ old('student_hsc_gpa') }}" class="tc-input" placeholder="e.g. 4.92" :disabled="accountType !== 'student'">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit Footer -->
        <div class="tc-card" style="padding: 1.15rem 1.35rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div style="font-size: 0.82rem; color: var(--text-muted);">
                Initial Login Password auto-syncs from DOB (<code style="font-weight: 700;">DDMMYYYY</code>). Login credentials popup opens upon creation.
            </div>
            <div style="display: flex; gap: 0.75rem;">
                <a href="{{ route('admin.users.index') }}" class="tc-btn tc-btn-outline">Cancel</a>
                <button type="submit" class="tc-btn tc-btn-primary" style="padding-left: 1.5rem; padding-right: 1.5rem; font-weight: 700;">
                    <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i>
                    <span>Provision Institutional Account</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
