@extends('layouts.app')

@section('title', 'New Student Admission Registration - Twin Campus')

@section('content')
@php
    $semesterMeta = $semesters->mapWithKeys(fn($s) => [
        $s->id => [
            'term' => strtolower((string) $s->term),
            'name' => $s->name,
        ]
    ]);
    $programMeta = $programs->mapWithKeys(fn($p) => [
        $p->id => [
            'code' => $p->code === 'BSCSE' ? 'CSE' : $p->code,
            'raw_code' => $p->code,
            'name' => $p->name,
            'dept' => $p->department?->name ?? 'Academic Department',
            'credits' => $p->total_credits ?? 140,
        ]
    ]);
    $initialSsc = old('ssc_gpa', '');
    $initialHsc = old('hsc_gpa', '');
    $initialAutoWaiver = ($initialSsc !== '' && $initialHsc !== '')
        ? \App\Models\Admission::calculateMeritWaiver((float) $initialSsc, (float) $initialHsc)
        : 0;
    $initialWaiver = old('waiver_percentage', $initialAutoWaiver);
@endphp

<style>
    .adm-layout-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.85fr) minmax(290px, 1fr);
        gap: 1.5rem;
        align-items: start;
    }
    .adm-layout-grid > * {
        min-width: 0;
    }
    .adm-row-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }
    .adm-row-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
    }
    .adm-row-4 {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.85rem;
    }
    .adm-subrow-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.85rem;
    }
    .adm-subcard {
        border: 1px solid var(--border-subtle);
        border-radius: 12px;
        padding: 1.05rem;
        background: var(--bg-card);
        min-width: 0;
    }
    .adm-section-card .tc-form-group {
        margin-bottom: 0;
        min-width: 0;
    }
    @media (max-width: 1120px) {
        .adm-layout-grid {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 820px) {
        .adm-row-3,
        .adm-row-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .adm-row-2 {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 540px) {
        .adm-row-3,
        .adm-row-4,
        .adm-subrow-2 {
            grid-template-columns: 1fr;
        }
    }
    .adm-section-card {
        border: 1px solid var(--border-subtle);
        border-radius: 14px;
        background: var(--bg-card);
        overflow: hidden;
    }
    .adm-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 1rem 1.35rem;
        border-bottom: 1px solid var(--border-subtle);
        background: var(--bg-card-hover);
        gap: 0.75rem;
    }
    .adm-section-title {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        font-size: 0.98rem;
        font-weight: 800;
        color: var(--text-main);
    }
    .adm-badge-req {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.2rem 0.55rem;
        border-radius: 99px;
        background: rgba(239, 68, 68, 0.12);
        color: #EF4444;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    .adm-badge-opt {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.2rem 0.55rem;
        border-radius: 99px;
        background: rgba(148, 163, 184, 0.14);
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    .adm-section-body {
        padding: 1.35rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    .prog-chip {
        border: 1px solid var(--border-subtle);
        background: var(--bg-card-hover);
        color: var(--text-main);
        padding: 0.45rem 0.85rem;
        border-radius: 10px;
        font-size: 0.78rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .prog-chip.active {
        border-color: var(--primary);
        background: rgba(37, 99, 235, 0.14);
        color: var(--primary);
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
    }
    .waiver-tier-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.55rem 0.75rem;
        border-radius: 8px;
        font-size: 0.78rem;
        border: 1px solid transparent;
        transition: all 0.15s ease;
    }
    .waiver-tier-row.active {
        background: rgba(16, 185, 129, 0.14);
        border-color: rgba(16, 185, 129, 0.4);
        color: #10B981;
        font-weight: 800;
    }
</style>

<div style="display: flex; flex-direction: column; gap: 1.5rem;" x-data="admissionIntakeForm()">

    <!-- Breadcrumb & Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <a href="{{ route('admin.admissions.index') }}" style="color: var(--text-muted); text-decoration: none;">Admissions &amp; Intake</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">New Student Admission</span>
            </div>
            <h1 style="font-size: 1.55rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                New Student Admission Registration
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
                Complete comprehensive student intake details. Required fields (<span style="color: #EF4444; font-weight: 700;">*</span>) are mandatory; SSC/HSC merit waiver, batch, and intake session auto-populate and remain fully editable.
            </p>
        </div>

        <a href="{{ route('admin.admissions.index') }}" class="tc-btn tc-btn-outline" style="gap: 0.45rem; text-decoration: none;">
            <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i>
            <span>Back to Admissions Queue</span>
        </a>
    </div>

    @if ($errors->any())
        <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.35); color: #EF4444; border-radius: 12px; padding: 1rem 1.25rem;">
            <div style="font-weight: 800; font-size: 0.9rem; margin-bottom: 0.4rem;">Please review the required admission details:</div>
            <ul style="margin: 0; padding-left: 1.25rem; font-size: 0.82rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.admissions.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="adm-layout-grid">
            <!-- LEFT COLUMN: Structured Multi-Section Student Intake Form -->
            <div style="display: flex; flex-direction: column; gap: 1.35rem;">

                <!-- 1. Essential Candidate Identity (REQUIRED) -->
                <div class="adm-section-card">
                    <div class="adm-section-head">
                        <div class="adm-section-title">
                            <i data-lucide="user-check" style="width: 18px; height: 18px; color: var(--primary);"></i>
                            <span>1. Essential Student Identity &amp; Contact</span>
                        </div>
                        <span class="adm-badge-req">Core Required</span>
                    </div>
                    <div class="adm-section-body">
                        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; padding: 0.8rem 1rem; border: 1px dashed var(--border-strong); border-radius: 10px; background: var(--bg-card-hover);">
                            <div style="width: 68px; height: 80px; border-radius: 10px; border: 1px solid var(--border-strong); background: var(--bg-card); overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <template x-if="photoPreview">
                                    <img :src="photoPreview" alt="Preview" style="width: 100%; height: 100%; object-fit: cover;">
                                </template>
                                <template x-if="!photoPreview">
                                    <i data-lucide="camera" style="width: 24px; height: 24px; color: var(--text-muted);"></i>
                                </template>
                            </div>
                            <div style="flex: 1; min-width: 200px;">
                                <label class="tc-label">Student Photograph (Optional)</label>
                                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" @change="previewPhoto($event)" class="tc-input" style="padding: 0.42rem;">
                            </div>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Applicant Full Legal Name <span class="required">*</span></label>
                            <input type="text" name="applicant_name" value="{{ old('applicant_name') }}" class="tc-input" placeholder="e.g. Md. Farhan Ahmed (as per SSC/HSC certificate)" required>
                        </div>

                        <div class="adm-row-2">
                            <div class="tc-form-group">
                                <label class="tc-label">Official Login Email Address <span class="required">*</span></label>
                                <input type="email" name="email" value="{{ old('email') }}" class="tc-input" placeholder="student.name@example.com" required>
                            </div>
                            <div class="tc-form-group">
                                <label class="tc-label">Personal Mobile Phone <span class="required">*</span></label>
                                <input type="text" name="phone" value="{{ old('phone') }}" class="tc-input" placeholder="+880 1700 000000" required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Program, Auto Batch & Intake Session (REQUIRED / AUTO-SELECTED) -->
                <div class="adm-section-card">
                    <div class="adm-section-head">
                        <div class="adm-section-title">
                            <i data-lucide="graduation-cap" style="width: 18px; height: 18px; color: var(--primary);"></i>
                            <span>2. Program Allocation, Cohort Batch &amp; Intake Session</span>
                        </div>
                        <span class="adm-badge-req">Required &bull; Auto-Selected</span>
                    </div>
                    <div class="adm-section-body">
                        <!-- Quick Program Selector Pills -->
                        <div>
                            <label class="tc-label" style="margin-bottom: 0.45rem;">Quick Select Degree Program</label>
                            <div style="display: flex; flex-wrap: wrap; gap: 0.45rem;">
                                @foreach($programs as $prog)
                                    @php $displayCode = $prog->code === 'BSCSE' ? 'CSE' : $prog->code; @endphp
                                    <button type="button"
                                            @click="selectProgram({{ $prog->id }})"
                                            :class="selectedProgramId == '{{ $prog->id }}' ? 'prog-chip active' : 'prog-chip'">
                                        {{ $displayCode }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="adm-row-2">
                            <div class="tc-form-group">
                                <label class="tc-label">Degree Program <span class="required">*</span></label>
                                <select name="program_id" x-model="selectedProgramId" @change="selectProgram(selectedProgramId)" class="tc-select" required>
                                    @foreach($programs as $prog)
                                        @php $displayCode = $prog->code === 'BSCSE' ? 'CSE' : $prog->code; @endphp
                                        <option value="{{ $prog->id }}">{{ $displayCode }} &mdash; {{ $prog->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="tc-form-group">
                                <label class="tc-label">Intake Term / Semester <span class="required">*</span></label>
                                <select name="semester_id" x-model="selectedSemesterId" @change="syncSessionFromSemester()" class="tc-select" required>
                                    @foreach($semesters as $sem)
                                        <option value="{{ $sem->id }}">
                                            {{ $sem->name }} {{ $sem->is_current ? '(Active Current Term)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="adm-row-3">
                            <div class="tc-form-group">
                                <label class="tc-label">Admission Session (Auto)</label>
                                <select name="admission_session" x-model="admissionSession" @change="syncSemesterFromSession()" class="tc-select">
                                    <option value="spring">Spring Session</option>
                                    <option value="summer">Summer Session</option>
                                    <option value="fall">Fall Session</option>
                                </select>
                            </div>

                            <div class="tc-form-group">
                                <label class="tc-label">Cohort Batch (Auto)</label>
                                <input type="text" name="batch" x-model="batch" class="tc-input" placeholder="e.g. Batch 60">
                            </div>

                            <div class="tc-form-group">
                                <label class="tc-label">Campus Location</label>
                                <select name="campus_id" class="tc-select">
                                    @foreach($campuses as $campus)
                                        <option value="{{ $campus->id }}" {{ old('campus_id', $defaultCampus?->id) == $campus->id ? 'selected' : '' }}>
                                            {{ $campus->code }} &mdash; {{ $campus->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="adm-row-4">
                            <div class="tc-form-group">
                                <label class="tc-label">Intake Category</label>
                                <select name="student_category" x-model="studentCategory" class="tc-select">
                                    <option value="regular">Regular Intake</option>
                                    <option value="diploma_transfer">Diploma Holder (ECSE/Transfer)</option>
                                    <option value="credit_transfer">Credit Transfer</option>
                                    <option value="international">International Student</option>
                                </select>
                            </div>

                            <div class="tc-form-group">
                                <label class="tc-label">Study Shift</label>
                                <select name="shift" x-model="shift" class="tc-select">
                                    <option value="day">Day / Regular</option>
                                    <option value="evening">Evening / Weekend</option>
                                </select>
                            </div>

                            <div class="tc-form-group">
                                <label class="tc-label">Section (Default A)</label>
                                <input type="text" name="section" value="{{ old('section', 'A') }}" class="tc-input" placeholder="e.g. A">
                            </div>

                            <div class="tc-form-group">
                                <label class="tc-label">Special Quota</label>
                                <select name="quota_type" class="tc-select">
                                    <option value="general" {{ old('quota_type') === 'general' ? 'selected' : '' }}>General Merit</option>
                                    <option value="freedom_fighter" {{ old('quota_type') === 'freedom_fighter' ? 'selected' : '' }}>Freedom Fighter Ward</option>
                                    <option value="sibling" {{ old('quota_type') === 'sibling' ? 'selected' : '' }}>Sibling / Family Quota</option>
                                    <option value="ethnic" {{ old('quota_type') === 'ethnic' ? 'selected' : '' }}>Ethnic Minority</option>
                                    <option value="sports" {{ old('quota_type') === 'sports' ? 'selected' : '' }}>Sports / Cultural Merit</option>
                                    <option value="corporate" {{ old('quota_type') === 'corporate' ? 'selected' : '' }}>Corporate / Partner MoU</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Academic Merit Results & Auto Editable Tuition Waiver -->
                <div class="adm-section-card">
                    <div class="adm-section-head">
                        <div class="adm-section-title">
                            <i data-lucide="award" style="width: 18px; height: 18px; color: #10B981;"></i>
                            <span>3. SSC &amp; HSC Academic Results + Editable Tuition Waiver</span>
                        </div>
                        <span class="adm-badge-req">GPA Required &bull; Waiver Editable</span>
                    </div>
                    <div class="adm-section-body">
                        <!-- Core Required GPA & Editable Waiver Row -->
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 1rem; padding: 1rem; border-radius: 12px; background: var(--bg-card-hover); border: 1px solid var(--border-subtle);">
                            <div class="tc-form-group">
                                <label class="tc-label">SSC / Equivalent GPA <span class="required">*</span></label>
                                <input type="number" step="0.01" min="0" max="5.00" name="ssc_gpa" x-model="sscGpa" @input="onGpaChanged()" class="tc-input" placeholder="e.g. 5.00" required>
                            </div>

                            <div class="tc-form-group">
                                <label class="tc-label">HSC / Diploma GPA <span class="required">*</span></label>
                                <input type="number" step="0.01" min="0" max="5.00" name="hsc_gpa" x-model="hscGpa" @input="onGpaChanged()" class="tc-input" placeholder="e.g. 4.85" required>
                            </div>

                            <div class="tc-form-group">
                                <label class="tc-label">Admission Test Score (Optional)</label>
                                <input type="number" step="0.5" min="0" max="100" name="test_score" value="{{ old('test_score') }}" class="tc-input" placeholder="e.g. 84.5">
                            </div>

                            <div class="tc-form-group">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <label class="tc-label">Tuition Waiver (%) <span class="required">*</span></label>
                                    <span x-show="isManualWaiver" class="tc-badge tc-badge-warning" style="font-size: 0.65rem; padding: 0.1rem 0.45rem;">Edited</span>
                                    <span x-show="!isManualWaiver" class="tc-badge tc-badge-success" style="font-size: 0.65rem; padding: 0.1rem 0.45rem;">Auto</span>
                                </div>
                                <input type="number" step="0.5" min="0" max="100" name="waiver_percentage" x-model="waiverPct" @input="onManualWaiverInput()" class="tc-input" style="font-weight: 800; color: #10B981; border-color: rgba(16, 185, 129, 0.4);">
                                <input type="hidden" name="is_waiver_manual" :value="isManualWaiver ? 1 : 0">
                            </div>
                        </div>

                        <!-- Quick Waiver Edit Presets + Reset -->
                        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted);">Manual Override Presets:</span>
                                @foreach([0, 5, 10, 20, 30, 50, 75, 100] as $preset)
                                    <button type="button" @click="setCustomWaiver({{ $preset }})"
                                            class="tc-btn tc-btn-outline tc-btn-sm"
                                            :style="parseFloat(waiverPct) === {{ $preset }} ? 'border-color: #10B981; color: #10B981; font-weight: 800;' : ''"
                                            style="padding: 0.2rem 0.6rem; font-size: 0.72rem;">
                                        {{ $preset }}%
                                    </button>
                                @endforeach
                            </div>
                            <button type="button" @click="resetWaiverToAuto()" class="tc-btn tc-btn-outline tc-btn-sm" style="font-size: 0.72rem; gap: 0.35rem;">
                                <i data-lucide="refresh-cw" style="width: 12px; height: 12px;"></i>
                                <span>Reset to Auto (<span x-text="autoWaiver"></span>%)</span>
                            </button>
                        </div>

                        <!-- Optional Academic Transcript Particulars -->
                        <div class="adm-row-2" style="padding-top: 0.35rem;">
                            <!-- SSC Particulars -->
                            <div class="adm-subcard">
                                <div style="font-size: 0.78rem; font-weight: 800; color: var(--text-muted); margin-bottom: 0.75rem; text-transform: uppercase;">SSC / O-Level Details (Optional)</div>
                                <div class="adm-subrow-2">
                                    <div class="tc-form-group">
                                        <label class="tc-label">Education Board</label>
                                        <select name="ssc_board" class="tc-select">
                                            <option value="">Select Board</option>
                                            @foreach(['Dhaka', 'Chattogram', 'Rajshahi', 'Cumilla', 'Jashore', 'Sylhet', 'Barishal', 'Dinajpur', 'Mymensingh', 'Madrasah', 'Technical (BTEB)', 'Cambridge / Edexcel'] as $board)
                                                <option value="{{ $board }}" {{ old('ssc_board') === $board ? 'selected' : '' }}>{{ $board }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="tc-form-group">
                                        <label class="tc-label">Passing Year</label>
                                        <input type="number" name="ssc_year" value="{{ old('ssc_year') }}" min="1995" max="2030" class="tc-input" placeholder="e.g. 2023">
                                    </div>
                                    <div class="tc-form-group">
                                        <label class="tc-label">Academic Group</label>
                                        <select name="ssc_group" class="tc-select">
                                            <option value="">Select Group</option>
                                            @foreach(['Science', 'Business Studies', 'Humanities', 'Vocational'] as $grp)
                                                <option value="{{ $grp }}" {{ old('ssc_group') === $grp ? 'selected' : '' }}>{{ $grp }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="tc-form-group">
                                        <label class="tc-label">SSC Roll / Reg No</label>
                                        <input type="text" name="ssc_roll" value="{{ old('ssc_roll') }}" class="tc-input" placeholder="Roll number">
                                    </div>
                                </div>
                            </div>

                            <!-- HSC / Diploma Particulars -->
                            <div class="adm-subcard">
                                <div style="font-size: 0.78rem; font-weight: 800; color: var(--text-muted); margin-bottom: 0.75rem; text-transform: uppercase;">HSC / Diploma Details (Optional)</div>
                                <div class="adm-subrow-2">
                                    <div class="tc-form-group">
                                        <label class="tc-label">Education Board</label>
                                        <select name="hsc_board" class="tc-select">
                                            <option value="">Select Board</option>
                                            @foreach(['Dhaka', 'Chattogram', 'Rajshahi', 'Cumilla', 'Jashore', 'Sylhet', 'Barishal', 'Dinajpur', 'Mymensingh', 'Madrasah', 'Technical (BTEB)', 'Cambridge / Edexcel'] as $board)
                                                <option value="{{ $board }}" {{ old('hsc_board') === $board ? 'selected' : '' }}>{{ $board }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="tc-form-group">
                                        <label class="tc-label">Passing Year</label>
                                        <input type="number" name="hsc_year" value="{{ old('hsc_year') }}" min="1995" max="2030" class="tc-input" placeholder="e.g. 2025">
                                    </div>
                                    <div class="tc-form-group">
                                        <label class="tc-label">Academic Stream</label>
                                        <select name="hsc_group" class="tc-select">
                                            <option value="">Select Stream</option>
                                            @foreach(['Science', 'Business Studies', 'Humanities', 'Diploma in Engineering'] as $grp)
                                                <option value="{{ $grp }}" {{ old('hsc_group') === $grp ? 'selected' : '' }}>{{ $grp }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="tc-form-group">
                                        <label class="tc-label">HSC Roll / Reg No</label>
                                        <input type="text" name="hsc_roll" value="{{ old('hsc_roll') }}" class="tc-input" placeholder="Roll number">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Personal Civil & Family Information (REQUIRED) -->
                <div class="adm-section-card">
                    <div class="adm-section-head">
                        <div class="adm-section-title">
                            <i data-lucide="id-card" style="width: 18px; height: 18px; color: var(--primary);"></i>
                            <span>4. Personal Demographics, Family &amp; Guardian Contact</span>
                        </div>
                        <span class="adm-badge-req">Required</span>
                    </div>
                    <div class="adm-section-body">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 0.85rem;">
                            <div class="tc-form-group">
                                <label class="tc-label">Date of Birth <span class="required">*</span></label>
                                <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="tc-input" required>
                                <span class="tc-help-text">Sets initial login password in <code>DDMMYYYY</code> format (e.g. 2 Dec 2005 &rarr; <code>02122005</code>).</span>
                            </div>
                            <div class="tc-form-group">
                                <label class="tc-label">Gender <span class="required">*</span></label>
                                <select name="gender" class="tc-select" required>
                                    <option value="">Select Gender</option>
                                    <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
                                    <option value="other" {{ old('gender') === 'other' ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>
                            <div class="tc-form-group">
                                <label class="tc-label">Blood Group <span class="required">*</span></label>
                                <select name="blood_group" class="tc-select" required>
                                    <option value="">Select Group</option>
                                    @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg)
                                        <option value="{{ $bg }}" {{ old('blood_group') === $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="tc-form-group">
                                <label class="tc-label">Religion <span class="required">*</span></label>
                                <input type="text" name="religion" value="{{ old('religion') }}" class="tc-input" placeholder="e.g. Islam / Hinduism / etc." required>
                            </div>
                            <div class="tc-form-group">
                                <label class="tc-label">Nationality <span class="required">*</span></label>
                                <input type="text" name="nationality" value="{{ old('nationality', 'Bangladeshi') }}" class="tc-input" required>
                            </div>
                            <div class="tc-form-group">
                                <label class="tc-label">NID / Birth Reg. No <span class="required">*</span></label>
                                <input type="text" name="national_id" value="{{ old('national_id') }}" class="tc-input" placeholder="10 / 17-digit number" required>
                            </div>
                        </div>

                        <div style="border-top: 1px dashed var(--border-subtle); padding-top: 1rem; display: flex; flex-direction: column; gap: 1rem;">
                            <div class="adm-row-2">
                                <div class="tc-form-group">
                                    <label class="tc-label">Father's Full Name <span class="required">*</span></label>
                                    <input type="text" name="father_name" value="{{ old('father_name') }}" class="tc-input" placeholder="Father's legal name" required>
                                </div>
                                <div class="tc-form-group">
                                    <label class="tc-label">Mother's Full Name <span class="required">*</span></label>
                                    <input type="text" name="mother_name" value="{{ old('mother_name') }}" class="tc-input" placeholder="Mother's legal name" required>
                                </div>
                            </div>

                            <div class="adm-row-4">
                                <div class="tc-form-group">
                                    <label class="tc-label">Emergency Guardian Name <span class="required">*</span></label>
                                    <input type="text" name="guardian_name" value="{{ old('guardian_name') }}" class="tc-input" placeholder="Local / parent guardian" required>
                                </div>
                                <div class="tc-form-group">
                                    <label class="tc-label">Emergency Guardian Phone <span class="required">*</span></label>
                                    <input type="text" name="guardian_phone" value="{{ old('guardian_phone') }}" class="tc-input" placeholder="+880 1..." required>
                                </div>
                                <div class="tc-form-group">
                                    <label class="tc-label">Relationship <span class="required">*</span></label>
                                    <input type="text" name="guardian_relationship" value="{{ old('guardian_relationship', 'Father') }}" class="tc-input" placeholder="Father / Mother / Uncle" required>
                                </div>
                                <div class="tc-form-group">
                                    <label class="tc-label">Guardian Email (Optional)</label>
                                    <input type="email" name="guardian_email" value="{{ old('guardian_email') }}" class="tc-input" placeholder="Optional email">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 5. Residential Addresses & Documents Checklist -->
                <div class="adm-section-card">
                    <div class="adm-section-head">
                        <div class="adm-section-title">
                            <i data-lucide="map-pin" style="width: 18px; height: 18px; color: var(--primary);"></i>
                            <span>5. Residential Address, Document Verification &amp; Officer Remarks</span>
                        </div>
                        <span class="adm-badge-req">Address Required</span>
                    </div>
                    <div class="adm-section-body">
                        <div class="adm-row-2">
                            <div class="tc-form-group">
                                <label class="tc-label">Present Address <span class="required">*</span></label>
                                <textarea name="present_address" x-model="presentAddress" @input="if(sameAsPresent) permanentAddress = presentAddress" rows="2" class="tc-textarea" placeholder="House, Road, Area, Thana, District" required></textarea>
                            </div>
                            <div class="tc-form-group">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <label class="tc-label">Permanent Address <span class="required">*</span></label>
                                    <label style="font-size: 0.72rem; color: var(--primary); font-weight: 700; display: flex; align-items: center; gap: 0.3rem; cursor: pointer;">
                                        <input type="checkbox" x-model="sameAsPresent" @change="toggleSameAddress()">
                                        Same as Present
                                    </label>
                                </div>
                                <textarea name="permanent_address" x-model="permanentAddress" rows="2" class="tc-textarea" placeholder="Village / Town, Post Office, Upazila, District" required></textarea>
                            </div>
                        </div>

                        <div>
                            <label class="tc-label" style="margin-bottom: 0.5rem;">Physical Document Verification Checklist</label>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.55rem;">
                                @php
                                    $checklistItems = [
                                        'ssc_certificate' => 'SSC Original / Marksheet Verified',
                                        'hsc_certificate' => 'HSC / Diploma Transcript Verified',
                                        'nid_birth_cert' => 'NID / Birth Registration Submitted',
                                        'passport_photos' => 'Passport Size Photographs (2x)',
                                        'transfer_clearance' => 'Migration / Testimonial Submitted',
                                    ];
                                    $oldDocs = old('documents_checklist', []);
                                @endphp
                                @foreach($checklistItems as $val => $label)
                                    <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 0.75rem; border: 1px solid var(--border-subtle); border-radius: 8px; font-size: 0.78rem; cursor: pointer; background: var(--bg-card-hover);">
                                        <input type="checkbox" name="documents_checklist[]" value="{{ $val }}" {{ in_array($val, $oldDocs) ? 'checked' : '' }}>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Admission Officer Remarks</label>
                            <textarea name="remarks" rows="2" class="tc-textarea" placeholder="Scholarship committee notes, manual waiver justification, or transfer credit conditions...">{{ old('remarks') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: Sticky Auto-Calculation & Merit Waiver Rule Panel -->
            <div style="display: flex; flex-direction: column; gap: 1.25rem; position: sticky; top: 1.25rem;">
                <!-- Live Merit Waiver Summary Box -->
                <div class="tc-card" style="border: 1px solid rgba(16, 185, 129, 0.35); background: linear-gradient(145deg, rgba(16, 185, 129, 0.09), rgba(37, 99, 235, 0.05));">
                    <div class="tc-card-body" style="padding: 1.35rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem;">
                            <span style="font-size: 0.72rem; font-weight: 800; color: #10B981; text-transform: uppercase; letter-spacing: 0.5px;">Live Waiver Engine</span>
                            <span class="tc-badge" :class="isManualWaiver ? 'tc-badge-warning' : 'tc-badge-success'" x-text="isManualWaiver ? 'Custom / Edited' : 'Auto Matched'"></span>
                        </div>

                        <div style="display: flex; align-items: baseline; gap: 0.45rem;">
                            <span style="font-size: 2.5rem; font-weight: 900; color: var(--text-main); letter-spacing: -1px;" x-text="(parseFloat(waiverPct) || 0) + '%'"></span>
                            <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: 600;">Tuition Fee Waiver</span>
                        </div>

                        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.35rem; line-height: 1.45;">
                            Calculated from <strong>SSC GPA (<span x-text="sscGpa || '0.00'"></span>)</strong> &amp; <strong>HSC GPA (<span x-text="hscGpa || '0.00'"></span>)</strong>. Can be adjusted manually anytime before enrollment.
                        </div>

                        <div style="margin-top: 1rem; padding-top: 0.9rem; border-top: 1px solid var(--border-subtle); display: flex; flex-direction: column; gap: 0.45rem; font-size: 0.8rem;">
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Selected Program:</span>
                                <strong style="color: var(--primary);" x-text="programMap[selectedProgramId]?.code || 'CSE'"></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Cohort Batch:</span>
                                <strong style="color: var(--text-main);" x-text="batch || 'Batch 60'"></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Intake Session:</span>
                                <strong style="color: var(--text-main); text-transform: capitalize;" x-text="admissionSession + ' Session'"></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Active Term:</span>
                                <strong style="color: var(--text-main);" x-text="semesterMap[selectedSemesterId]?.name || ''"></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SSC & HSC Merit Waiver Policy Matrix -->
                <div class="tc-card">
                    <div class="tc-card-header">
                        <h3 class="tc-card-title" style="font-size: 0.9rem;">
                            <i data-lucide="table" style="width: 16px; height: 16px; color: var(--primary);"></i>
                            SSC &amp; HSC Merit Waiver Policy
                        </h3>
                    </div>
                    <div class="tc-card-body" style="padding: 0.85rem; display: flex; flex-direction: column; gap: 0.25rem;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.72rem; font-weight: 800; color: var(--text-muted); padding: 0.25rem 0.75rem; text-transform: uppercase;">
                            <span>Results of SSC &amp; HSC</span>
                            <span>Waiver</span>
                        </div>
                        <div class="waiver-tier-row" :class="{ active: activeTierKey === '50' }">
                            <span>Only GPA 5.00 (in both)</span>
                            <strong>50%</strong>
                        </div>
                        <div class="waiver-tier-row" :class="{ active: activeTierKey === '30' }">
                            <span>GPA 4.80 &ndash; 4.99 (in both)</span>
                            <strong>30%</strong>
                        </div>
                        <div class="waiver-tier-row" :class="{ active: activeTierKey === '20' }">
                            <span>GPA 4.50 &ndash; 4.79 (in both)</span>
                            <strong>20%</strong>
                        </div>
                        <div class="waiver-tier-row" :class="{ active: activeTierKey === '10' }">
                            <span>GPA 4.00 &ndash; 4.49 (in both)</span>
                            <strong>10%</strong>
                        </div>
                        <div class="waiver-tier-row" :class="{ active: activeTierKey === '5' }">
                            <span>GPA 3.50 &ndash; 3.99 (in both)</span>
                            <strong>05%</strong>
                        </div>
                        <div class="waiver-tier-row" :class="{ active: activeTierKey === '0' }">
                            <span>GPA below 3.50 (in either)</span>
                            <strong>00%</strong>
                        </div>
                    </div>
                </div>

                <!-- Primary Action Submit Card -->
                <div class="tc-card">
                    <div class="tc-card-body" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 0.75rem;">
                        <button type="submit" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center; padding: 0.85rem; font-size: 0.92rem; gap: 0.5rem;">
                            <i data-lucide="user-plus" style="width: 18px; height: 18px;"></i>
                            <span>Submit &amp; Register Admission</span>
                        </button>
                        <a href="{{ route('admin.admissions.index') }}" class="tc-btn tc-btn-outline" style="width: 100%; justify-content: center; text-decoration: none;">
                            Cancel &amp; Return
                        </a>
                        <div style="font-size: 0.72rem; color: var(--text-muted); text-align: center; line-height: 1.4;">
                            Generates a unique <code>ADM-YYYY-XXXX</code> application ID. Upon approval, full student details and approved waiver automatically sync to Student Profile and Finance Billing.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    function admissionIntakeForm() {
        return {
            semesterMap: @json($semesterMeta),
            programMap: @json($programMeta),
            selectedProgramId: @json((string) old('program_id', $programs->first()?->id)),
            selectedSemesterId: @json((string) old('semester_id', $defaultSemester?->id)),
            admissionSession: @json((string) old('admission_session', $defaultSession)),
            batch: @json((string) old('batch', $defaultBatch)),
            shift: @json((string) old('shift', 'day')),
            studentCategory: @json((string) old('student_category', 'regular')),
            sscGpa: @json((string) $initialSsc),
            hscGpa: @json((string) $initialHsc),
            waiverPct: @json((string) $initialWaiver),
            isManualWaiver: @json((bool) old('is_waiver_manual', false)),
            sameAsPresent: false,
            photoPreview: null,
            presentAddress: @json((string) old('present_address', '')),
            permanentAddress: @json((string) old('permanent_address', '')),

            previewPhoto(e) {
                const file = e.target.files?.[0];
                if (file) {
                    this.photoPreview = URL.createObjectURL(file);
                }
            },

            get autoWaiver() {
                const s = parseFloat(this.sscGpa);
                const h = parseFloat(this.hscGpa);
                if (isNaN(s) || isNaN(h) || s < 0 || h < 0) return 0;
                const minGpa = Math.min(s, h);
                if (s >= 5.00 && h >= 5.00) return 50;
                if (minGpa >= 4.80) return 30;
                if (minGpa >= 4.50) return 20;
                if (minGpa >= 4.00) return 10;
                if (minGpa >= 3.50) return 5;
                return 0;
            },

            get activeTierKey() {
                const s = parseFloat(this.sscGpa);
                const h = parseFloat(this.hscGpa);
                if (isNaN(s) || isNaN(h)) return 'none';
                const minGpa = Math.min(s, h);
                if (s >= 5.00 && h >= 5.00) return '50';
                if (minGpa >= 4.80) return '30';
                if (minGpa >= 4.50) return '20';
                if (minGpa >= 4.00) return '10';
                if (minGpa >= 3.50) return '5';
                return '0';
            },

            onGpaChanged() {
                if (!this.isManualWaiver) {
                    this.waiverPct = this.autoWaiver;
                }
            },

            onManualWaiverInput() {
                const current = parseFloat(this.waiverPct);
                this.isManualWaiver = isNaN(current) || Math.abs(current - this.autoWaiver) > 0.01;
            },

            resetWaiverToAuto() {
                this.isManualWaiver = false;
                this.waiverPct = this.autoWaiver;
            },

            setCustomWaiver(val) {
                this.waiverPct = val;
                this.isManualWaiver = Math.abs(val - this.autoWaiver) > 0.01;
            },

            syncSessionFromSemester() {
                const meta = this.semesterMap[this.selectedSemesterId];
                if (meta && meta.term) {
                    this.admissionSession = meta.term;
                }
            },

            syncSemesterFromSession() {
                for (const [id, meta] of Object.entries(this.semesterMap)) {
                    if (meta.term === this.admissionSession) {
                        this.selectedSemesterId = id;
                        break;
                    }
                }
            },

            selectProgram(id) {
                this.selectedProgramId = String(id);
                const p = this.programMap[id];
                if (p && p.raw_code === 'ECSE') {
                    this.shift = 'evening';
                    if (this.studentCategory === 'regular') {
                        this.studentCategory = 'diploma_transfer';
                    }
                } else {
                    this.shift = 'day';
                }
            },

            toggleSameAddress() {
                if (this.sameAsPresent) {
                    this.permanentAddress = this.presentAddress;
                }
            }
        };
    }
</script>
@endsection
