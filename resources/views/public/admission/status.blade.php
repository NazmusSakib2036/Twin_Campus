<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Application {{ $admission->application_number }} Status — {{ $officeContact['university_name'] }}</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v={{ file_exists(public_path('favicon.png')) ? filemtime(public_path('favicon.png')) : '2' }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : '2' }}">
    <link rel="apple-touch-icon" href="{{ asset('images/tc-logo-sm.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="{{ asset('js/lucide.min.js') }}"></script>
    <style>
        :root {
            --bg: #F8FAFC; --surface: #FFFFFF; --surface-soft: #F1F5F9;
            --border: #E2E8F0; --border-strong: #CBD5E1; --ink: #0F172A;
            --body: #334155; --muted: #64748B; --primary: #1D4ED8;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--ink); line-height: 1.6; }
        .container { max-width: 960px; margin: 0 auto; padding: 0 1.25rem; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; overflow: hidden; box-shadow: 0 2px 10px rgba(15,23,42,0.04); }
        .btn { display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.6rem 1.05rem; border-radius: 10px; font-size: 0.85rem; font-weight: 700; text-decoration: none; cursor: pointer; border: 1px solid transparent; }
        .btn-primary { background: var(--primary); color: #FFF; }
        .btn-outline { background: #FFF; color: var(--ink); border-color: var(--border-strong); }
        .row-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        @media (max-width: 680px) { .row-2 { grid-template-columns: 1fr; } }
        .input, .select, .textarea { width: 100%; padding: 0.6rem 0.85rem; border-radius: 8px; border: 1px solid var(--border-strong); font-size: 0.86rem; font-family: inherit; }
        .label { font-size: 0.78rem; font-weight: 700; display: block; margin-bottom: 0.3rem; }
    </style>
</head>
<body>
    <header style="background: #FFF; border-bottom: 1px solid var(--border);">
        <div class="container" style="display: flex; align-items: center; justify-content: space-between; padding: 0.9rem 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
            <a href="{{ route('home') }}" style="display: flex; align-items: center; gap: 0.7rem; text-decoration: none; color: inherit;">
                <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus University Logo" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; display: block; flex-shrink: 0;">
                <div>
                    <div style="font-weight: 800; font-size: 0.96rem;">{{ $officeContact['university_name'] }}</div>
                    <div style="font-size: 0.74rem; color: var(--muted);">Admission Application Tracking</div>
                </div>
            </a>
            <div style="display: flex; gap: 0.55rem; flex-wrap: wrap;">
                <a href="{{ route('public.admission.track') }}" class="btn btn-outline">Check Another Application</a>
                <a href="{{ route('public.admission.create') }}" class="btn btn-outline">New Application</a>
                <a href="{{ route('login') }}" class="btn btn-primary">Portal Sign In</a>
            </div>
        </div>
    </header>

    <main class="container" style="padding: 2rem 1.25rem 3.5rem; display: flex; flex-direction: column; gap: 1.35rem;">
        @if(session('error'))
            <div style="background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; border-radius: 12px; padding: 0.9rem 1.15rem; font-size: 0.86rem;">
                {{ session('error') }}
            </div>
        @endif

        <!-- STATUS SPECIFIC BANNER -->
        @if($admission->status === 'applied')
            <div style="background: linear-gradient(135deg, #EFF6FF, #F0FDFA); border: 1px solid #BFDBFE; border-radius: 16px; padding: 1.5rem;">
                <div style="display: flex; align-items: flex-start; gap: 1rem; flex-wrap: wrap;">
                    <div style="width: 48px; height: 48px; border-radius: 12px; background: #1D4ED8; color: #FFF; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i data-lucide="clock" style="width: 24px; height: 24px;"></i>
                    </div>
                    <div style="flex: 1; min-width: 240px;">
                        <span style="display: inline-block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; background: #FEF3C7; color: #92400E; padding: 0.18rem 0.65rem; border-radius: 99px; margin-bottom: 0.45rem;">
                            Registration Status: Pending Verification
                        </span>
                        <h1 style="font-size: 1.28rem; font-weight: 800; color: var(--ink); margin-bottom: 0.45rem;">
                            Application #{{ $admission->application_number }} Received Successfully
                        </h1>
                        <p style="font-size: 0.94rem; color: var(--ink); font-weight: 600; line-height: 1.65;">
                            Your registration is currently Pending. Please bring all of your original academic and identity documents and visit our Admission Office as soon as possible for final verification and enrollment.
                        </p>

                        <div style="margin-top: 1rem; padding: 1rem 1.15rem; background: #FFFFFF; border: 1px solid #DBEAFE; border-radius: 12px; display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.75rem; font-size: 0.84rem;">
                            <div>
                                <div style="font-size: 0.72rem; color: var(--muted); font-weight: 700; text-transform: uppercase;">Admission Office Contact Number</div>
                                <div style="font-weight: 800; color: var(--primary); font-size: 0.95rem;">{{ $officeContact['phone'] }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.72rem; color: var(--muted); font-weight: 700; text-transform: uppercase;">Admission Office Email &amp; Hours</div>
                                <div style="font-weight: 600;">{{ $officeContact['email'] }}</div>
                                <div style="font-size: 0.76rem; color: var(--muted);">{{ $officeContact['hours'] }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.72rem; color: var(--muted); font-weight: 700; text-transform: uppercase;">Visit Campus Address</div>
                                <div style="font-weight: 600;">{{ $officeContact['address'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @elseif($admission->status === 'modification_required')
            <div style="background: #FFFBEB; border: 1px solid #FCD34D; border-radius: 16px; padding: 1.45rem;">
                <div style="display: flex; align-items: flex-start; gap: 1rem;">
                    <div style="width: 44px; height: 44px; border-radius: 12px; background: #D97706; color: #FFF; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i data-lucide="edit-3" style="width: 22px; height: 22px;"></i>
                    </div>
                    <div style="flex: 1;">
                        <span style="display: inline-block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; background: #FDE68A; color: #92400E; padding: 0.18rem 0.65rem; border-radius: 99px; margin-bottom: 0.4rem;">
                            Modification Requested by Admission Office
                        </span>
                        <h1 style="font-size: 1.2rem; font-weight: 800;">Action Required: Please Update &amp; Resubmit Your Application</h1>
                        <div style="margin-top: 0.65rem; padding: 0.9rem 1rem; background: #FFF; border: 1px solid #FDE68A; border-radius: 10px;">
                            <div style="font-size: 0.72rem; font-weight: 800; color: #B45309; text-transform: uppercase; margin-bottom: 0.25rem;">Message from Admission Officer:</div>
                            <div style="font-weight: 600; color: var(--ink);">{{ $admission->review_notes }}</div>
                        </div>
                        <div style="margin-top: 0.75rem; font-size: 0.82rem; color: var(--body);">
                            Need assistance? Call the Admission Office: <strong>{{ $officeContact['phone'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        @elseif($admission->status === 'approved')
            <div style="background: #ECFDF5; border: 1px solid #A7F3D0; border-radius: 16px; padding: 1.5rem;">
                <div style="display: flex; align-items: flex-start; gap: 1rem; flex-wrap: wrap;">
                    <div style="width: 46px; height: 46px; border-radius: 12px; background: #059669; color: #FFF; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i data-lucide="check-circle-2" style="width: 24px; height: 24px;"></i>
                    </div>
                    <div style="flex: 1;">
                        <span style="display: inline-block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; background: #D1FAE5; color: #065F46; padding: 0.18rem 0.65rem; border-radius: 99px; margin-bottom: 0.4rem;">
                            Approved &amp; Enrolled
                        </span>
                        <h1 style="font-size: 1.25rem; font-weight: 800;">Congratulations! Your Admission is Approved</h1>
                        <p style="font-size: 0.9rem; color: var(--body); margin-top: 0.3rem;">
                            Your permanent University Login ID has been issued: <strong style="font-family: monospace; color: #047857;">{{ $admission->enrolledUser?->official_id ?? $admission->enrolledUser?->system_id }}</strong> (cannot be changed). Sign in at the Student Portal using your Login ID and the initial password provided by the Admission Office.
                        </p>
                        <div style="margin-top: 0.9rem;">
                            <a href="{{ route('login') }}" class="btn btn-primary">Go to Student Portal Login</a>
                        </div>
                    </div>
                </div>
            </div>
        @elseif($admission->status === 'rejected')
            <div style="background: #FEF2F2; border: 1px solid #FECACA; border-radius: 16px; padding: 1.45rem;">
                <div style="display: flex; align-items: flex-start; gap: 1rem;">
                    <div style="width: 44px; height: 44px; border-radius: 12px; background: #DC2626; color: #FFF; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i data-lucide="x-circle" style="width: 22px; height: 22px;"></i>
                    </div>
                    <div style="flex: 1;">
                        <span style="display: inline-block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; background: #FEE2E2; color: #991B1B; padding: 0.18rem 0.65rem; border-radius: 99px; margin-bottom: 0.4rem;">
                            Application Rejected
                        </span>
                        <h1 style="font-size: 1.2rem; font-weight: 800;">Admission Application Not Approved</h1>
                        <p style="font-size: 0.88rem; margin-top: 0.4rem; color: #7F1D1D;">
                            <strong>Reason:</strong> {{ $admission->review_notes ?? 'Did not meet admission eligibility criteria.' }}
                        </p>
                        <div style="margin-top: 0.65rem; font-size: 0.82rem; color: var(--body);">
                            Admission Office Contact: <strong>{{ $officeContact['phone'] }}</strong> &bull; {{ $officeContact['email'] }}
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- SUMMARY DOSSIER CARD -->
        <div class="card">
            <div style="padding: 1.35rem; display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap; border-bottom: 1px solid var(--border);">
                <div style="width: 82px; height: 96px; border-radius: 12px; border: 1px solid var(--border); overflow: hidden; background: var(--surface-soft); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    @if($admission->photo_url)
                        <img src="{{ $admission->photo_url }}" alt="{{ $admission->applicant_name }}" style="width: 100%; height: 100%; object-fit: cover;">
                    @else
                        <span style="font-size: 1.5rem; font-weight: 800; color: var(--muted);">{{ strtoupper(substr($admission->applicant_name, 0, 2)) }}</span>
                    @endif
                </div>
                <div style="flex: 1; min-width: 220px;">
                    <div style="font-family: monospace; font-weight: 800; color: var(--primary); font-size: 0.9rem;">{{ $admission->application_number }}</div>
                    <h2 style="font-size: 1.3rem; font-weight: 800;">{{ $admission->applicant_name }}</h2>
                    <div style="font-size: 0.85rem; color: var(--muted);">{{ $admission->email }} &bull; {{ $admission->phone }}</div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.74rem; color: var(--muted); font-weight: 700; text-transform: uppercase;">Merit Waiver</div>
                    <div style="font-size: 1.5rem; font-weight: 900; color: #059669;">{{ rtrim(rtrim(number_format((float) $admission->waiver_percentage, 2), '0'), '.') }}%</div>
                </div>
            </div>

            <div style="padding: 1.35rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 1rem; font-size: 0.86rem;">
                <div>
                    <div style="font-size: 0.72rem; color: var(--muted); font-weight: 700;">PROGRAM</div>
                    <div style="font-weight: 700;">{{ $admission->program?->code }} &mdash; {{ $admission->program?->name }}</div>
                </div>
                <div>
                    <div style="font-size: 0.72rem; color: var(--muted); font-weight: 700;">BATCH &amp; SESSION</div>
                    <div style="font-weight: 700;">{{ $admission->batch ?? 'N/A' }} &bull; {{ ucfirst($admission->admission_session ?? 'Spring') }} ({{ $admission->semester?->name }})</div>
                </div>
                <div>
                    <div style="font-size: 0.72rem; color: var(--muted); font-weight: 700;">SSC / HSC GPA</div>
                    <div style="font-weight: 700;">SSC {{ number_format((float) $admission->ssc_gpa, 2) }} &bull; HSC {{ number_format((float) $admission->hsc_gpa, 2) }}</div>
                </div>
                <div>
                    <div style="font-size: 0.72rem; color: var(--muted); font-weight: 700;">SUBMITTED ON</div>
                    <div style="font-weight: 700;">{{ $admission->created_at->format('M d, Y h:i A') }}</div>
                </div>
            </div>
        </div>

        <!-- INLINE MODIFICATION & RESUBMIT FORM (Only visible if modification_required) -->
        @if($admission->status === 'modification_required')
            <div class="card">
                <div style="padding: 1rem 1.35rem; background: var(--surface-soft); border-bottom: 1px solid var(--border); font-weight: 800; font-size: 1rem;">
                    Update &amp; Resubmit Application Details
                </div>
                <form action="{{ route('public.admission.resubmit', $admission->application_number) }}" method="POST" enctype="multipart/form-data" style="padding: 1.35rem; display: flex; flex-direction: column; gap: 1rem;">
                    @csrf
                    @method('PUT')

                    <div class="row-2">
                        <div>
                            <label class="label">Full Legal Name *</label>
                            <input type="text" name="applicant_name" value="{{ old('applicant_name', $admission->applicant_name) }}" class="input" required>
                        </div>
                        <div>
                            <label class="label">Phone Number *</label>
                            <input type="text" name="phone" value="{{ old('phone', $admission->phone) }}" class="input" required>
                        </div>
                    </div>

                    <div class="row-2">
                        <div>
                            <label class="label">Degree Program *</label>
                            <select name="program_id" class="select" required>
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->id }}" {{ old('program_id', $admission->program_id) == $prog->id ? 'selected' : '' }}>
                                        {{ $prog->code }} &mdash; {{ $prog->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Intake Semester *</label>
                            <select name="semester_id" class="select" required>
                                @foreach($semesters as $sem)
                                    <option value="{{ $sem->id }}" {{ old('semester_id', $admission->semester_id) == $sem->id ? 'selected' : '' }}>{{ $sem->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row-2">
                        <div>
                            <label class="label">SSC GPA *</label>
                            <input type="number" step="0.01" min="0" max="5" name="ssc_gpa" value="{{ old('ssc_gpa', $admission->ssc_gpa) }}" class="input" required>
                        </div>
                        <div>
                            <label class="label">HSC GPA *</label>
                            <input type="number" step="0.01" min="0" max="5" name="hsc_gpa" value="{{ old('hsc_gpa', $admission->hsc_gpa) }}" class="input" required>
                        </div>
                    </div>

                    <div class="row-2">
                        <div>
                            <label class="label">Replace Photograph (Optional)</label>
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="input" style="padding: 0.42rem;">
                        </div>
                        <div>
                            <label class="label">NID / Birth Reg. No</label>
                            <input type="text" name="national_id" value="{{ old('national_id', $admission->national_id) }}" class="input">
                        </div>
                    </div>

                    <div class="row-2">
                        <div>
                            <label class="label">Father's Name</label>
                            <input type="text" name="father_name" value="{{ old('father_name', $admission->father_name) }}" class="input">
                        </div>
                        <div>
                            <label class="label">Mother's Name</label>
                            <input type="text" name="mother_name" value="{{ old('mother_name', $admission->mother_name) }}" class="input">
                        </div>
                    </div>

                    <div>
                        <label class="label">Present Address</label>
                        <textarea name="present_address" rows="2" class="textarea">{{ old('present_address', $admission->present_address) }}</textarea>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary" style="padding: 0.75rem 1.4rem;">
                            <i data-lucide="send" style="width: 16px; height: 16px;"></i>
                            <span>Resubmit Updated Application</span>
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
    </script>
</body>
</html>
