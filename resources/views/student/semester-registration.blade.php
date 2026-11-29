@extends('layouts.app')

@section('title', 'Show Semester Registration - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Page Header & Breadcrumb (Matching Image 1-3) -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--text-main);">
                Show Semester Registration
            </h1>
        </div>
        <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem; color: var(--text-muted);">
            <a href="{{ route('dashboard') }}" style="color: var(--primary); text-decoration: none;"><i data-lucide="home" style="width: 14px; height: 14px;"></i></a>
            <span>/</span>
            <span style="color: var(--primary); font-weight: 600;">SEMESTER REGISTRATION</span>
            <span>/</span>
            <span>SHOW</span>
        </div>
    </div>

    @include('student._student_selector')

    <!-- 3-Tab Registration Card Container -->
    <div class="tc-card" style="padding: 1.5rem;">
        <!-- Navigation Tabs matching Uploaded Images 1, 2, 3 -->
        <div style="display: flex; align-items: flex-end; gap: 0.25rem; border-bottom: 1px solid var(--border-color); margin-bottom: 1.5rem; flex-wrap: wrap;">
            @php
                $baseParams = array_filter(['student_id' => request('student_id')]);
                $tabStyle = fn ($isActive) => $isActive
                    ? 'padding: 0.7rem 1.25rem; font-size: 0.9rem; font-weight: 600; color: var(--text-main); background: var(--bg-card); border: 1px solid var(--border-color); border-bottom-color: var(--bg-card); border-radius: 6px 6px 0 0; margin-bottom: -1px; text-decoration: none;'
                    : 'padding: 0.7rem 1.25rem; font-size: 0.9rem; font-weight: 500; color: var(--text-muted); background: transparent; border: 1px solid transparent; border-radius: 6px 6px 0 0; text-decoration: none;';
            @endphp

            <a href="{{ route('student.semester-registration', array_merge($baseParams, ['tab' => 'last'])) }}" style="{{ $tabStyle($activeTab === 'last') }}">
                Last Registration
            </a>
            <a href="{{ route('student.semester-registration', array_merge($baseParams, ['tab' => 'new'])) }}" style="{{ $tabStyle($activeTab === 'new') }}">
                New Registration
            </a>
            <a href="{{ route('student.semester-registration', array_merge($baseParams, ['tab' => 'all'])) }}" style="{{ $tabStyle($activeTab === 'all') }}">
                All Registration
            </a>

            <div style="margin-left: auto; padding-bottom: 0.45rem;">
                @if($registrationOpen)
                    <span class="tc-badge tc-badge-success" style="font-size: 0.78rem;">
                        Registration Open ({{ $semester?->name }})
                    </span>
                @else
                    <span class="tc-badge tc-badge-warning" style="font-size: 0.78rem;">
                        Registration Closed
                    </span>
                @endif
            </div>
        </div>

        <!-- TAB 1: LAST REGISTRATION (Matching Image 1) -->
        @if($activeTab === 'last')
            @if($lastRegistrationData)
                <table style="width: 100%; border-collapse: collapse; font-size: 0.92rem; margin-bottom: 1.25rem;">
                    <tbody>
                        <tr style="border-top: 1px solid var(--border-color); border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 0.75rem 0.5rem; font-weight: 700; width: 22%;">Semester</td>
                            <td style="padding: 0.75rem 0.5rem; width: 28%; color: var(--text-muted);">{{ $lastRegistrationData['semester']?->name }}</td>
                            <td style="padding: 0.75rem 0.5rem; font-weight: 700; width: 25%;">Semester No</td>
                            <td style="padding: 0.75rem 0.5rem; width: 25%; color: var(--text-muted);">{{ $lastRegistrationData['semester_no'] }}</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 0.75rem 0.5rem; font-weight: 700;">Registration Type</td>
                            <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ $lastRegistrationData['registration_type'] }}</td>
                            <td style="padding: 0.75rem 0.5rem; font-weight: 700;">Is Approved By Advisor</td>
                            <td style="padding: 0.75rem 0.5rem; color: var(--text-muted);">{{ $lastRegistrationData['advisor_approved'] ? 'Yes' : 'Pending' }}</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 0.75rem 0.5rem; font-weight: 700;">Total Credit Taken</td>
                            <td colspan="3" style="padding: 0.75rem 0.5rem; color: var(--text-muted); font-weight: 600;">{{ number_format($lastRegistrationData['total_credits'], 1) }}</td>
                        </tr>
                    </tbody>
                </table>

                <div style="background: #cdecf4; color: #1f6d82; padding: 0.85rem 1.25rem; border-radius: 6px; font-size: 1.1rem; font-weight: 600; margin-bottom: 1rem;">
                    Registered Courses
                </div>

                <div class="tc-table-container">
                    <table class="tc-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th style="width: 80px;">Serial</th>
                                <th style="width: 140px;">Course Code</th>
                                <th>Course Title</th>
                                <th style="width: 100px;">Section</th>
                                <th style="width: 120px;">Credit Hour</th>
                                @if($dropAllowed && !$isLockedForStudent || $isAdminPreview)
                                    <th style="width: 100px; text-align: right;">Action</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lastRegistrationData['courses'] as $idx => $reg)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td style="font-weight: 600;">{{ $reg->course?->code }}</td>
                                    <td>{{ $reg->course?->title }}</td>
                                    <td>{{ $reg->section?->name ?? 'A' }}</td>
                                    <td>{{ number_format((float) ($reg->course?->credit_hours ?? 0), 1) }}</td>
                                    @if($dropAllowed && !$isLockedForStudent || $isAdminPreview)
                                        <td style="text-align: right;">
                                            @if($semester && $reg->semester_id === $semester->id)
                                                <form method="POST" action="{{ route('student.semester-registration.drop', $reg) }}" onsubmit="return confirm('Drop {{ $reg->course?->code }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="tc-btn" style="padding: 0.3rem 0.65rem; font-size: 0.76rem; background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca;">
                                                        Drop
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                    <p style="margin-bottom: 1rem;">No semester registration record found yet.</p>
                    <a href="{{ route('student.semester-registration', array_merge($baseParams, ['tab' => 'new'])) }}" class="tc-btn tc-btn-primary">
                        Go to New Registration
                    </a>
                </div>
            @endif

        <!-- TAB 2: NEW REGISTRATION (Top Semester Level Filter + Multi-Select One-Time Lock + View-Only Mode After Lock) -->
        @elseif($activeTab === 'new')
            @if($isLockedForStudent && !$isAdminPreview)
                <div style="background: #fef3c7; border: 1px solid #fde68a; color: #92400e; padding: 1rem 1.25rem; border-radius: 6px; margin-bottom: 1.25rem; font-size: 0.96rem; font-weight: 600;">
                    Semester registration is closed for your account (One-Time registration submitted on {{ $studentRegLock?->submitted_at?->format('d/m/Y h:i A') ?? 'record' }}). You can browse offered courses below in view-only mode, but further registration or changes are disabled.
                </div>
            @elseif(!$registrationOpen && !$isAdminPreview)
                <div style="background: #fef3c7; border: 1px solid #fde68a; color: #92400e; padding: 1.15rem 1.35rem; border-radius: 6px; margin-bottom: 1.25rem; font-size: 1.05rem; font-weight: 500;">
                    {{ $semester?->getRegistrationClosedReason() ?? 'Semester registration is closed.' }}
                </div>
            @elseif(!$registrationOpen && $isAdminPreview)
                <div style="background: #fef3c7; border: 1px solid #fde68a; color: #92400e; padding: 0.9rem 1.25rem; border-radius: 6px; margin-bottom: 1.25rem; font-size: 0.9rem;">
                    <strong>Note:</strong> {{ $semester?->getRegistrationClosedReason() ?? 'Semester registration is closed.' }} (Admin Preview mode active).
                </div>
            @endif

            @if($registeredCourses->isNotEmpty())
            <div style="margin-bottom: 1.5rem;">
                <div style="background: #cdecf4; color: #1f6d82; padding: 0.85rem 1.25rem; border-radius: 6px; font-weight: 700; display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem;">
                    <span>Registered Courses &mdash; {{ $semester?->name ?? 'Current Semester' }}</span>
                    <span>{{ $registeredCourses->count() }} Course(s) &bull; {{ number_format($totalRegisteredCredits, 1) }} Credits</span>
                </div>

                <div class="tc-table-container">
                    <table class="tc-table" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Course Code</th>
                                <th>Course Title</th>
                                <th>Section</th>
                                <th>Instructor</th>
                                <th>Credit Hour</th>
                                @if(($dropAllowed && !$isLockedForStudent) || $isAdminPreview)
                                    <th style="text-align: right;">Action</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($registeredCourses as $idx => $reg)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td style="font-weight: 700; color: var(--primary);">{{ $reg->course?->code }}</td>
                                    <td>{{ $reg->course?->title }}</td>
                                    <td>Sec {{ $reg->section?->name }}</td>
                                    <td>{{ $reg->section?->faculty?->name ?? 'TBA' }}</td>
                                    <td>{{ number_format((float) ($reg->course?->credit_hours ?? 0), 1) }}</td>
                                    @if(($dropAllowed && !$isLockedForStudent) || $isAdminPreview)
                                        <td style="text-align: right;">
                                            <form method="POST" action="{{ route('student.semester-registration.drop', $reg) }}" onsubmit="return confirm('Drop {{ $reg->course?->code }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="tc-btn" style="padding: 0.3rem 0.65rem; font-size: 0.78rem; background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca;">
                                                    Drop
                                                </button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            @if($isLockedForStudent || $registrationOpen || $isAdminPreview)
            <!-- Top Filter Option to Help Students Find Courses by Semester / Year -->
            <div style="background: #f8fafc; border: 1px solid var(--border-color); border-radius: 8px; padding: 1rem 1.15rem; margin-bottom: 1rem;">
                <form method="GET" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    <input type="hidden" name="tab" value="new">
                    @if(request('student_id'))
                        <input type="hidden" name="student_id" value="{{ request('student_id') }}">
                    @endif
                    <label style="font-size: 0.84rem; font-weight: 700; color: var(--text-main);">Filter Semester:</label>
                    <select name="semester_level" onchange="this.form.submit()" class="tc-input" style="min-width: 220px; font-weight: 600;">
                        <option value="">All Curriculum Semesters</option>
                        @foreach($availableLevelOptions as $lvl => $lvlLabel)
                            <option value="{{ $lvl }}" {{ (int) ($filterLevel ?? 0) === (int) $lvl ? 'selected' : '' }}>
                                {{ $lvlLabel }}
                            </option>
                        @endforeach
                    </select>
                    <input type="text" name="search" value="{{ $searchQuery ?? '' }}" placeholder="Search code or course title..." class="tc-input" style="min-width: 210px; flex: 1;">
                    <button type="submit" class="tc-btn tc-btn-primary" style="padding: 0.45rem 1rem;">Filter</button>
                    @if($filterLevel || ($searchQuery ?? '') !== '')
                        <a href="{{ route('student.semester-registration', array_merge($baseParams, ['tab' => 'new'])) }}" class="tc-btn tc-btn-outline" style="padding: 0.45rem 0.85rem;">Reset</a>
                    @endif
                </form>
            </div>

            <div style="background: #f1f5f9; padding: 0.85rem 1.25rem; border-radius: 6px; font-weight: 700; color: var(--text-main); margin-bottom: 0.85rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <span>Offered Course Sections ({{ $semester?->name ?? 'Active Term' }}) &mdash; {{ $availableSections->count() }} Course(s)</span>
                @if($isLockedForStudent && !$isAdminPreview)
                    <span class="tc-badge tc-badge-warning">View Only (Registration Completed)</span>
                @endif
            </div>

            <form method="POST" action="{{ route('student.semester-registration.register') }}" id="batchRegForm">
                @csrf
                @if($isAdminPreview && $student)
                    <input type="hidden" name="student_user_id" value="{{ $student->id }}">
                @endif

                <div class="tc-table-container">
                    <table class="tc-table" style="width: 100%;">
                        <thead>
                            <tr>
                                @if($canStudentRegister)
                                    <th style="width: 50px; text-align: center;">Select</th>
                                @endif
                                <th>Course Code</th>
                                <th>Course Title</th>
                                <th>Credits</th>
                                <th>Section</th>
                                <th>Instructor</th>
                                <th>Seats</th>
                                <th>Prerequisites</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($availableSections as $sec)
                                @php
                                    $isFull = $sec->enrolled_count >= $sec->capacity;
                                    $lvl = $curriculumLevelMap[$sec->course_id] ?? null;
                                    $yrLabel = $lvl ? ('Yr ' . (intdiv($lvl - 1, 3) + 1) . ' • Sem ' . ((($lvl - 1) % 3) + 1)) : null;
                                    $crHours = (float) ($sec->course?->credit_hours ?? 0);
                                @endphp
                                <tr>
                                    @if($canStudentRegister)
                                        <td style="text-align: center;">
                                            <input type="checkbox"
                                                   name="section_ids[]"
                                                   value="{{ $sec->id }}"
                                                   data-credits="{{ $crHours }}"
                                                   class="reg-course-check"
                                                   {{ $isFull ? 'disabled' : '' }}
                                                   style="width: 17px; height: 17px; cursor: pointer;">
                                        </td>
                                    @endif
                                    <td style="font-weight: 700;">
                                        {{ $sec->course?->code }}
                                        @if($yrLabel)
                                            <div style="font-size: 0.7rem; color: var(--primary); font-weight: 600;">{{ $yrLabel }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $sec->course?->title }}</td>
                                    <td>{{ number_format($crHours, 1) }}</td>
                                    <td>Sec {{ $sec->name }}</td>
                                    <td>{{ $sec->faculty?->name ?? 'TBA' }}</td>
                                    <td>
                                        <span class="tc-badge {{ $isFull ? 'tc-badge-danger' : 'tc-badge-info' }}">
                                            {{ $sec->enrolled_count }}/{{ $sec->capacity }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($sec->course?->prerequisites->isNotEmpty())
                                            {{ $sec->course->prerequisites->pluck('code')->implode(', ') }}
                                        @else
                                            <span style="color: var(--text-muted);">None</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canStudentRegister ? 8 : 7 }}" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                        No matching offered course sections are available.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($canStudentRegister && $availableSections->isNotEmpty())
                    <div style="margin-top: 1.15rem; padding: 1rem 1.25rem; background: #e1f3f8; border: 1px solid #9bd7e7; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                        <div style="color: #166579; font-size: 0.92rem;">
                            Selected Courses: <strong id="selectedCoursesCount">0</strong> &bull;
                            Selected Credits: <strong id="selectedCreditsTotal">0.0</strong>
                            @if(!$isAdminPreview)
                                <div style="font-size: 0.78rem; margin-top: 0.15rem;">
                                    Note: Submitting completes your <strong>one-time</strong> registration for {{ $semester?->name }} and locks changes afterward.
                                </div>
                            @endif
                        </div>
                        <button type="submit" id="btnSubmitRegistration" class="tc-btn tc-btn-primary" onclick="if(document.querySelectorAll('.reg-course-check:checked').length === 0){ alert('Please select at least one course to register.'); return false; } return confirm('Submit and lock your semester registration for {{ $semester?->name }}? You will only be able to view courses afterward.');">
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span>Submit &amp; Complete Semester Registration</span>
                        </button>
                    </div>
                @endif
            </form>

            <script>
            document.addEventListener('DOMContentLoaded', function () {
                const checks = document.querySelectorAll('.reg-course-check');
                const countEl = document.getElementById('selectedCoursesCount');
                const crEl = document.getElementById('selectedCreditsTotal');
                function updateSummary() {
                    let count = 0;
                    let cr = 0;
                    checks.forEach(cb => {
                        if (cb.checked) {
                            count++;
                            cr += parseFloat(cb.getAttribute('data-credits') || '0');
                        }
                    });
                    if (countEl) countEl.textContent = String(count);
                    if (crEl) crEl.textContent = cr.toFixed(1);
                }
                checks.forEach(cb => cb.addEventListener('change', updateSummary));
                updateSummary();
            });
            </script>
            @endif

        <!-- TAB 3: ALL REGISTRATION (Matching Image 3 with Accounts Clearance, TER Fill Up, TER Fill At & Result Status) -->
        @else
            @forelse($allRegistrationsBySemester as $semReg)
                <div style="margin-bottom: 2rem;">
                    <!-- Per-Semester Blue Metadata Header -->
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.92rem; margin-bottom: 0.75rem;">
                        <tbody>
                            <tr style="background: #cce3ff; color: #1d4e89;">
                                <td style="padding: 0.7rem 0.75rem; font-weight: 700; width: 22%;">Semester</td>
                                <td style="padding: 0.7rem 0.75rem; width: 28%;">{{ $semReg['semester']?->name }}</td>
                                <td style="padding: 0.7rem 0.75rem; font-weight: 700; width: 25%;">Semester No</td>
                                <td style="padding: 0.7rem 0.75rem; width: 25%;">{{ $semReg['semester_no'] }}</td>
                            </tr>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 0.75rem 0.75rem; font-weight: 700;">Registration Type</td>
                                <td style="padding: 0.75rem 0.75rem; color: var(--text-muted);">{{ $semReg['registration_type'] }}</td>
                                <td style="padding: 0.75rem 0.75rem; font-weight: 700;">Has Accounts Clearance</td>
                                <td style="padding: 0.75rem 0.75rem; font-weight: 600; color: {{ $semReg['has_accounts_clearance'] ? '#059669' : '#DC2626' }};">
                                    {{ $semReg['has_accounts_clearance'] ? 'Yes' : 'No' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <div style="background: #cdecf4; color: #1f6d82; padding: 0.85rem 1.25rem; border-radius: 6px; font-size: 1.08rem; font-weight: 600; margin-bottom: 0.75rem;">
                        Registered Courses
                    </div>

                    <div class="tc-table-container">
                        <table class="tc-table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th>Serial</th>
                                    <th>Course Code</th>
                                    <th>Course Title</th>
                                    <th>Section</th>
                                    <th>Credit Hour</th>
                                    <th>TER Fill Up</th>
                                    <th>TER Fill At</th>
                                    <th>Result Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($semReg['courses'] as $idx => $reg)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td style="font-weight: 600;">{{ $reg->course?->code }}</td>
                                        <td>{{ $reg->course?->title }}</td>
                                        <td>{{ $reg->section?->name ?? 'A' }}</td>
                                        <td>{{ number_format((float) ($reg->course?->credit_hours ?? 0), 1) }}</td>
                                        <td>
                                            @if($reg->ter_filled_at)
                                                Done
                                            @else
                                                <form method="POST" action="{{ route('student.semester-registration.ter', $reg) }}" style="display: inline-flex; gap: 0.35rem; align-items: center;">
                                                    @csrf
                                                    <select name="ter_rating" class="tc-input" style="padding: 0.2rem 0.35rem; font-size: 0.75rem; width: auto;">
                                                        <option value="5">5/5</option>
                                                        <option value="4">4/5</option>
                                                        <option value="3">3/5</option>
                                                        <option value="2">2/5</option>
                                                        <option value="1">1/5</option>
                                                    </select>
                                                    <button type="submit" class="tc-btn tc-btn-primary" style="padding: 0.25rem 0.55rem; font-size: 0.74rem;">
                                                        Fill TER
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                        <td style="color: var(--text-muted); font-size: 0.85rem;">
                                            {{ $reg->ter_filled_at ? $reg->ter_filled_at->format('d/m/Y h:i A') : '' }}
                                        </td>
                                        <td>
                                            @if($reg->published_result_label)
                                                <span class="tc-badge tc-badge-success">{{ $reg->published_result_label }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                    No registration history recorded yet.
                </div>
            @endforelse
        @endif
    </div>
</div>
@endsection
