<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Online Student Admission Registration — {{ $officeContact['university_name'] }}</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v={{ file_exists(public_path('favicon.png')) ? filemtime(public_path('favicon.png')) : '2' }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : '2' }}">
    <link rel="apple-touch-icon" href="{{ asset('images/tc-logo-sm.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="{{ asset('js/lucide.min.js') }}"></script>
    <script src="{{ asset('js/alpine.min.js') }}" defer></script>
    <style>
        :root {
            --bg: #F8FAFC;
            --surface: #FFFFFF;
            --surface-soft: #F1F5F9;
            --border: #E2E8F0;
            --border-strong: #CBD5E1;
            --ink: #0F172A;
            --body: #334155;
            --muted: #64748B;
            --primary: #1D4ED8;
            --primary-soft: #EFF6FF;
            --emerald: #059669;
            --emerald-soft: #ECFDF5;
            --danger: #DC2626;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--ink); line-height: 1.55; }
        [x-cloak] { display: none !important; }
        .container { max-width: 1180px; margin: 0 auto; padding: 0 1.25rem; }
        .top-nav {
            background: #FFFFFF;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 40;
        }
        .top-nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.9rem 0;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .brand { display: flex; align-items: center; gap: 0.75rem; text-decoration: none; color: inherit; }
        .crest {
            width: 42px; height: 42px; border-radius: 50%;
            background: transparent;
            display: flex; align-items: center; justify-content: center;
            overflow: hidden; flex-shrink: 0;
        }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.45rem;
            padding: 0.6rem 1.05rem; border-radius: 10px; font-size: 0.85rem; font-weight: 700;
            border: 1px solid transparent; cursor: pointer; text-decoration: none; transition: all 0.15s ease;
        }
        .btn-primary { background: var(--primary); color: #FFF; }
        .btn-primary:hover { background: #1E40AF; }
        .btn-outline { background: #FFF; color: var(--ink); border-color: var(--border-strong); }
        .btn-outline:hover { background: var(--surface-soft); }
        .grid-main {
            display: grid;
            grid-template-columns: minmax(0, 1.85fr) minmax(290px, 1fr);
            gap: 1.5rem;
            align-items: start;
        }
        .grid-main > * { min-width: 0; }
        .row-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        .row-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; }
        .subrow-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.85rem; }
        @media (max-width: 980px) { .grid-main { grid-template-columns: 1fr; } }
        @media (max-width: 720px) { .row-2, .row-3 { grid-template-columns: 1fr; } }
        @media (max-width: 520px) { .subrow-2 { grid-template-columns: 1fr; } }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .card-head {
            padding: 0.95rem 1.25rem;
            background: var(--surface-soft);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;
        }
        .card-title { font-size: 0.96rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem; }
        .card-body { padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem; }
        .badge-req { font-size: 0.68rem; font-weight: 700; padding: 0.2rem 0.55rem; border-radius: 99px; background: #FEE2E2; color: #B91C1C; text-transform: uppercase; }
        .badge-opt { font-size: 0.68rem; font-weight: 700; padding: 0.2rem 0.55rem; border-radius: 99px; background: #E2E8F0; color: var(--muted); text-transform: uppercase; }
        .field { display: flex; flex-direction: column; gap: 0.35rem; min-width: 0; }
        .label { font-size: 0.8rem; font-weight: 600; color: var(--ink); }
        .req { color: var(--danger); }
        .input, .select, .textarea {
            width: 100%; max-width: 100%; min-width: 0;
            padding: 0.62rem 0.85rem; border-radius: 8px; border: 1px solid var(--border-strong);
            font-size: 0.875rem; font-family: inherit; background: #FFF; color: var(--ink);
        }
        .input:focus, .select:focus, .textarea:focus {
            outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.12);
        }
        .prog-chip {
            border: 1px solid var(--border-strong); background: #FFF; color: var(--ink);
            padding: 0.4rem 0.8rem; border-radius: 8px; font-size: 0.78rem; font-weight: 700; cursor: pointer;
        }
        .prog-chip.active { background: var(--primary-soft); border-color: var(--primary); color: var(--primary); }
        .tier-row { display: flex; justify-content: space-between; padding: 0.48rem 0.7rem; border-radius: 8px; font-size: 0.78rem; }
        .tier-row.active { background: var(--emerald-soft); color: var(--emerald); font-weight: 800; border: 1px solid #A7F3D0; }
    </style>
</head>
<body x-data="publicAdmissionForm()">
    @php
        $semesterMeta = $semesters->mapWithKeys(fn($s) => [$s->id => ['term' => strtolower((string) $s->term), 'name' => $s->name]]);
        $programMeta = $programs->mapWithKeys(fn($p) => [$p->id => ['code' => $p->code, 'raw_code' => $p->code, 'name' => $p->name]]);
    @endphp

    <header class="top-nav">
        <div class="container top-nav-inner">
            <a href="{{ route('home') }}" class="brand">
                <div class="crest">
                    <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus University Logo" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;">
                </div>
                <div>
                    <div style="font-weight: 800; font-size: 1rem;">{{ $officeContact['university_name'] }}</div>
                    <div style="font-size: 0.74rem; color: var(--muted);">Online Admission &amp; Student Intake Portal</div>
                </div>
            </a>
            <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
                <a href="{{ route('public.admission.track') }}" class="btn btn-outline">
                    <i data-lucide="search" style="width: 15px; height: 15px;"></i>
                    <span>Track Application</span>
                </a>
                <a href="{{ route('home') }}" class="btn btn-outline">University Home</a>
                <a href="{{ route('login') }}" class="btn btn-primary">Portal Sign In</a>
            </div>
        </div>
    </header>

    <main class="container" style="padding: 2rem 1.25rem 3.5rem;">
        <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem;">
            <div>
                <span style="display: inline-block; font-size: 0.74rem; font-weight: 800; padding: 0.25rem 0.75rem; border-radius: 99px; background: var(--primary-soft); color: var(--primary); margin-bottom: 0.5rem;">
                    ADMISSIONS OPEN &bull; {{ ucfirst($defaultSession) }} INTAKE
                </span>
                <h1 style="font-size: 1.8rem; font-weight: 800; letter-spacing: -0.5px;">Online Student Admission Registration</h1>
                <p style="color: var(--muted); font-size: 0.9rem; margin-top: 0.25rem;">
                    Submit your admission application online along with your photograph and SSC/HSC results. Fields marked with <span class="req">*</span> are required.
                </p>
            </div>
            <a href="{{ route('public.admission.track') }}" class="btn btn-primary" style="background: #0F766E; border-color: #0F766E; white-space: nowrap;">
                <i data-lucide="search" style="width: 16px; height: 16px;"></i>
                <span>Track Submitted Application</span>
            </a>
        </div>

        @if($errors->any())
            <div style="background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; border-radius: 12px; padding: 1rem 1.25rem; margin-bottom: 1.25rem;">
                <div style="font-weight: 800; font-size: 0.9rem; margin-bottom: 0.35rem;">Please review the following errors:</div>
                <ul style="padding-left: 1.25rem; font-size: 0.84rem;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('public.admission.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="grid-main">
                <!-- Left: Intake Form Sections -->
                <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                    <!-- 1. Identity & Photo -->
                    <div class="card">
                        <div class="card-head">
                            <div class="card-title"><i data-lucide="user" style="width: 17px; height: 17px; color: var(--primary);"></i> 1. Applicant Identity, Contact &amp; Photograph</div>
                            <span class="badge-req">Core Required</span>
                        </div>
                        <div class="card-body">
                            <div style="display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap; padding: 0.85rem; background: var(--surface-soft); border-radius: 10px; border: 1px dashed var(--border-strong);">
                                <div style="width: 78px; height: 90px; border-radius: 10px; border: 1px solid var(--border-strong); background: #FFF; overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <template x-if="photoPreview">
                                        <img :src="photoPreview" alt="Applicant Photo Preview" style="width: 100%; height: 100%; object-fit: cover;">
                                    </template>
                                    <template x-if="!photoPreview">
                                        <i data-lucide="camera" style="width: 26px; height: 26px; color: var(--muted);"></i>
                                    </template>
                                </div>
                                <div style="flex: 1; min-width: 200px;">
                                    <label class="label" style="display: block; margin-bottom: 0.3rem;">Passport-Size Student Photograph</label>
                                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" @change="previewPhoto($event)" class="input" style="padding: 0.42rem;">
                                    <div style="font-size: 0.74rem; color: var(--muted); margin-top: 0.3rem;">JPG, PNG, or WebP (max 4 MB). Will appear on your student ID card upon approval.</div>
                                </div>
                            </div>

                            <div class="field">
                                <label class="label">Full Legal Name <span class="req">*</span></label>
                                <input type="text" name="applicant_name" value="{{ old('applicant_name') }}" class="input" placeholder="As written on SSC / HSC certificate" required>
                            </div>

                            <div class="row-2">
                                <div class="field">
                                    <label class="label">Email Address <span class="req">*</span></label>
                                    <input type="email" name="email" value="{{ old('email') }}" class="input" placeholder="you@example.com" required>
                                </div>
                                <div class="field">
                                    <label class="label">Mobile Phone Number <span class="req">*</span></label>
                                    <input type="text" name="phone" value="{{ old('phone') }}" class="input" placeholder="+880 1700 000000" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Program, Batch & Session -->
                    <div class="card">
                        <div class="card-head">
                            <div class="card-title"><i data-lucide="graduation-cap" style="width: 17px; height: 17px; color: var(--primary);"></i> 2. Program, Batch &amp; Intake Session</div>
                            <span class="badge-req">Required &bull; Auto-Selected</span>
                        </div>
                        <div class="card-body">
                            <div>
                                <div class="label" style="margin-bottom: 0.4rem;">Quick Program Selection</div>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.45rem;">
                                    @foreach($programs as $prog)
                                        @php $short = $prog->code; @endphp
                                        <button type="button" @click="selectProgram({{ $prog->id }})" :class="selectedProgramId == '{{ $prog->id }}' ? 'prog-chip active' : 'prog-chip'">{{ $short }}</button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="row-2">
                                <div class="field">
                                    <label class="label">Degree Program <span class="req">*</span></label>
                                    <select name="program_id" x-model="selectedProgramId" @change="selectProgram(selectedProgramId)" class="select" required>
                                        @foreach($programs as $prog)
                                            @php $short = $prog->code; @endphp
                                            <option value="{{ $prog->id }}">{{ $short }} &mdash; {{ $prog->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field">
                                    <label class="label">Intake Term / Semester <span class="req">*</span></label>
                                    <select name="semester_id" x-model="selectedSemesterId" @change="syncSessionFromSemester()" class="select" required>
                                        @foreach($semesters as $sem)
                                            <option value="{{ $sem->id }}">{{ $sem->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row-3">
                                <div class="field">
                                    <label class="label">Intake Session (Auto)</label>
                                    <select name="admission_session" x-model="admissionSession" @change="syncSemesterFromSession()" class="select">
                                        <option value="spring">Spring Session</option>
                                        <option value="summer">Summer Session</option>
                                        <option value="fall">Fall Session</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label class="label">Assigned Cohort Batch (Auto)</label>
                                    <input type="text" name="batch" value="{{ old('batch', $defaultBatch) }}" readonly class="input" style="background: var(--surface-soft); font-weight: 700;">
                                </div>
                                <div class="field">
                                    <label class="label">Campus</label>
                                    <select name="campus_id" class="select">
                                        @foreach($campuses as $campus)
                                            <option value="{{ $campus->id }}" {{ old('campus_id', $defaultCampus?->id) == $campus->id ? 'selected' : '' }}>{{ $campus->code }} &mdash; {{ $campus->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. SSC & HSC Results -->
                    <div class="card">
                        <div class="card-head">
                            <div class="card-title"><i data-lucide="award" style="width: 17px; height: 17px; color: var(--emerald);"></i> 3. SSC &amp; HSC / Diploma Academic Results</div>
                            <span class="badge-req">GPA Required</span>
                        </div>
                        <div class="card-body">
                            <div class="row-2">
                                <div class="field">
                                    <label class="label">SSC / O-Level GPA (out of 5.00) <span class="req">*</span></label>
                                    <input type="number" step="0.01" min="0" max="5.00" name="ssc_gpa" x-model="sscGpa" class="input" placeholder="e.g. 5.00" required>
                                </div>
                                <div class="field">
                                    <label class="label">HSC / Diploma GPA (out of 5.00) <span class="req">*</span></label>
                                    <input type="number" step="0.01" min="0" max="5.00" name="hsc_gpa" x-model="hscGpa" class="input" placeholder="e.g. 4.85" required>
                                </div>
                            </div>

                            <div class="row-2">
                                <div style="border: 1px solid var(--border); border-radius: 10px; padding: 0.9rem;">
                                    <div style="font-size: 0.74rem; font-weight: 800; color: var(--muted); margin-bottom: 0.6rem; text-transform: uppercase;">SSC Transcript Info (Optional)</div>
                                    <div class="subrow-2">
                                        <div class="field">
                                            <label class="label">Board</label>
                                            <select name="ssc_board" class="select">
                                                <option value="">Select Board</option>
                                                @foreach(['Dhaka', 'Chattogram', 'Rajshahi', 'Cumilla', 'Jashore', 'Sylhet', 'Barishal', 'Dinajpur', 'Mymensingh', 'Madrasah', 'Technical (BTEB)'] as $b)
                                                    <option value="{{ $b }}" {{ old('ssc_board') === $b ? 'selected' : '' }}>{{ $b }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label class="label">Passing Year</label>
                                            <input type="number" name="ssc_year" value="{{ old('ssc_year') }}" class="input" placeholder="2023">
                                        </div>
                                        <div class="field">
                                            <label class="label">Group</label>
                                            <select name="ssc_group" class="select">
                                                <option value="">Select Group</option>
                                                @foreach(['Science', 'Business Studies', 'Humanities', 'Vocational'] as $g)
                                                    <option value="{{ $g }}" {{ old('ssc_group') === $g ? 'selected' : '' }}>{{ $g }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label class="label">Roll No</label>
                                            <input type="text" name="ssc_roll" value="{{ old('ssc_roll') }}" class="input" placeholder="Roll number">
                                        </div>
                                    </div>
                                </div>

                                <div style="border: 1px solid var(--border); border-radius: 10px; padding: 0.9rem;">
                                    <div style="font-size: 0.74rem; font-weight: 800; color: var(--muted); margin-bottom: 0.6rem; text-transform: uppercase;">HSC / Diploma Info (Optional)</div>
                                    <div class="subrow-2">
                                        <div class="field">
                                            <label class="label">Board</label>
                                            <select name="hsc_board" class="select">
                                                <option value="">Select Board</option>
                                                @foreach(['Dhaka', 'Chattogram', 'Rajshahi', 'Cumilla', 'Jashore', 'Sylhet', 'Barishal', 'Dinajpur', 'Mymensingh', 'Madrasah', 'Technical (BTEB)'] as $b)
                                                    <option value="{{ $b }}" {{ old('hsc_board') === $b ? 'selected' : '' }}>{{ $b }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label class="label">Passing Year</label>
                                            <input type="number" name="hsc_year" value="{{ old('hsc_year') }}" class="input" placeholder="2025">
                                        </div>
                                        <div class="field">
                                            <label class="label">Stream</label>
                                            <select name="hsc_group" class="select">
                                                <option value="">Select Stream</option>
                                                @foreach(['Science', 'Business Studies', 'Humanities', 'Diploma in Engineering'] as $g)
                                                    <option value="{{ $g }}" {{ old('hsc_group') === $g ? 'selected' : '' }}>{{ $g }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label class="label">Roll No</label>
                                            <input type="text" name="hsc_roll" value="{{ old('hsc_roll') }}" class="input" placeholder="Roll number">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Personal, Family & Address (Required) -->
                    <div class="card">
                        <div class="card-head">
                            <div class="card-title"><i data-lucide="file-text" style="width: 17px; height: 17px; color: var(--primary);"></i> 4. Personal, Family &amp; Address Details</div>
                            <span class="badge-req">Required</span>
                        </div>
                        <div class="card-body">
                            <div class="row-3">
                                <div class="field">
                                    <label class="label">Date of Birth <span class="req">*</span></label>
                                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="input" required>
                                    <span style="font-size: 0.7rem; color: var(--muted);">Sets initial portal password (<code>DDMMYYYY</code>, e.g. 02122005).</span>
                                </div>
                                <div class="field">
                                    <label class="label">Gender <span class="req">*</span></label>
                                    <select name="gender" class="select" required>
                                        <option value="">Select Gender</option>
                                        <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                                        <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
                                        <option value="other" {{ old('gender') === 'other' ? 'selected' : '' }}>Other</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label class="label">Blood Group <span class="req">*</span></label>
                                    <select name="blood_group" class="select" required>
                                        <option value="">Select Group</option>
                                        @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg)
                                            <option value="{{ $bg }}" {{ old('blood_group') === $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row-3">
                                <div class="field">
                                    <label class="label">Religion <span class="req">*</span></label>
                                    <input type="text" name="religion" value="{{ old('religion') }}" class="input" placeholder="e.g. Islam / Hinduism / etc." required>
                                </div>
                                <div class="field">
                                    <label class="label">Nationality <span class="req">*</span></label>
                                    <input type="text" name="nationality" value="{{ old('nationality', 'Bangladeshi') }}" class="input" required>
                                </div>
                                <div class="field">
                                    <label class="label">NID / Birth Reg. No <span class="req">*</span></label>
                                    <input type="text" name="national_id" value="{{ old('national_id') }}" class="input" placeholder="10 or 17 digits" required>
                                </div>
                            </div>
                            <div class="row-2">
                                <div class="field">
                                    <label class="label">Father's Name <span class="req">*</span></label>
                                    <input type="text" name="father_name" value="{{ old('father_name') }}" class="input" placeholder="Father's legal name" required>
                                </div>
                                <div class="field">
                                    <label class="label">Mother's Name <span class="req">*</span></label>
                                    <input type="text" name="mother_name" value="{{ old('mother_name') }}" class="input" placeholder="Mother's legal name" required>
                                </div>
                            </div>
                            <div class="row-3">
                                <div class="field">
                                    <label class="label">Guardian Name <span class="req">*</span></label>
                                    <input type="text" name="guardian_name" value="{{ old('guardian_name') }}" class="input" placeholder="Parent or local guardian" required>
                                </div>
                                <div class="field">
                                    <label class="label">Guardian Phone <span class="req">*</span></label>
                                    <input type="text" name="guardian_phone" value="{{ old('guardian_phone') }}" class="input" placeholder="+880 1..." required>
                                </div>
                                <div class="field">
                                    <label class="label">Relationship <span class="req">*</span></label>
                                    <input type="text" name="guardian_relationship" value="{{ old('guardian_relationship', 'Father') }}" class="input" required>
                                </div>
                            </div>
                            <div class="row-2">
                                <div class="field">
                                    <label class="label">Present Address <span class="req">*</span></label>
                                    <textarea name="present_address" rows="2" class="textarea" placeholder="House, Road, Area, City" required>{{ old('present_address') }}</textarea>
                                </div>
                                <div class="field">
                                    <label class="label">Permanent Address <span class="req">*</span></label>
                                    <textarea name="permanent_address" rows="2" class="textarea" placeholder="Village/Town, Post, District" required>{{ old('permanent_address') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Live Merit Waiver Calculator & Admission Office Helpline -->
                <div style="display: flex; flex-direction: column; gap: 1.25rem; position: sticky; top: 5.5rem;">
                    <div class="card" style="border-color: #A7F3D0; background: linear-gradient(160deg, #ECFDF5 0%, #EFF6FF 100%);">
                        <div class="card-body">
                            <div style="font-size: 0.72rem; font-weight: 800; color: var(--emerald); text-transform: uppercase;">Estimated Merit Waiver</div>
                            <div style="font-size: 2.35rem; font-weight: 900; color: var(--ink); letter-spacing: -1px;" x-text="autoWaiver + '%'">0%</div>
                            <p style="font-size: 0.78rem; color: var(--body);">
                                Calculated automatically from your SSC &amp; HSC GPA. Final scholarship approval is verified at the Admission Office.
                            </p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-head">
                            <div class="card-title" style="font-size: 0.88rem;"><i data-lucide="table" style="width: 15px; height: 15px; color: var(--primary);"></i> Merit Waiver Scale</div>
                        </div>
                        <div class="card-body" style="gap: 0.3rem; padding: 0.85rem;">
                            <div class="tier-row" :class="{ active: autoWaiver === 50 }"><span>Only GPA 5.00 (in both)</span><strong>50%</strong></div>
                            <div class="tier-row" :class="{ active: autoWaiver === 30 }"><span>GPA 4.80 &ndash; 4.99 (in both)</span><strong>30%</strong></div>
                            <div class="tier-row" :class="{ active: autoWaiver === 20 }"><span>GPA 4.50 &ndash; 4.79 (in both)</span><strong>20%</strong></div>
                            <div class="tier-row" :class="{ active: autoWaiver === 10 }"><span>GPA 4.00 &ndash; 4.49 (in both)</span><strong>10%</strong></div>
                            <div class="tier-row" :class="{ active: autoWaiver === 5 }"><span>GPA 3.50 &ndash; 3.99 (in both)</span><strong>05%</strong></div>
                            <div class="tier-row" :class="{ active: autoWaiver === 0 && (sscGpa !== '' && hscGpa !== '') }"><span>GPA below 3.50 (in either)</span><strong>00%</strong></div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-head">
                            <div class="card-title" style="font-size: 0.88rem;"><i data-lucide="phone-call" style="width: 15px; height: 15px; color: var(--primary);"></i> Admission Office Desk</div>
                        </div>
                        <div class="card-body" style="font-size: 0.8rem; color: var(--body); gap: 0.55rem;">
                            <div><strong>Helpline:</strong> {{ $officeContact['phone'] }}</div>
                            <div><strong>Email:</strong> {{ $officeContact['email'] }}</div>
                            <div><strong>Office Hours:</strong> {{ $officeContact['hours'] }}</div>
                            <div><strong>Address:</strong> {{ $officeContact['address'] }}</div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.9rem; font-size: 0.95rem;">
                        <i data-lucide="send" style="width: 17px; height: 17px;"></i>
                        <span>Submit Online Registration</span>
                    </button>
                </div>
            </div>
        </form>
    </main>

    <script>
        function publicAdmissionForm() {
            return {
                semesterMap: @json($semesterMeta),
                programMap: @json($programMeta),
                selectedProgramId: @json((string) old('program_id', $programs->first()?->id)),
                selectedSemesterId: @json((string) old('semester_id', $defaultSemester?->id)),
                admissionSession: @json((string) old('admission_session', $defaultSession)),
                sscGpa: @json((string) old('ssc_gpa', '')),
                hscGpa: @json((string) old('hsc_gpa', '')),
                photoPreview: null,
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
                previewPhoto(e) {
                    const file = e.target.files?.[0];
                    if (file) {
                        this.photoPreview = URL.createObjectURL(file);
                    }
                },
                selectProgram(id) {
                    this.selectedProgramId = String(id);
                },
                syncSessionFromSemester() {
                    const m = this.semesterMap[this.selectedSemesterId];
                    if (m && m.term) this.admissionSession = m.term;
                },
                syncSemesterFromSession() {
                    for (const [id, m] of Object.entries(this.semesterMap)) {
                        if (m.term === this.admissionSession) {
                            this.selectedSemesterId = id;
                            break;
                        }
                    }
                }
            };
        }
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
    </script>
</body>
</html>
