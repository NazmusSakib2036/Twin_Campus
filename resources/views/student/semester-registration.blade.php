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
                                @if($registrationOpen || $isAdminPreview)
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
                                    @if($registrationOpen || $isAdminPreview)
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

        <!-- TAB 2: NEW REGISTRATION (Matching Image 2 when Closed; Active Course Registration when Open) -->
        @elseif($activeTab === 'new')
            @if(!$registrationOpen && !$isAdminPreview)
                <div style="background: #fef3c7; border: 1px solid #fde68a; color: #92400e; padding: 1.15rem 1.35rem; border-radius: 6px; font-size: 1.05rem; font-weight: 500;">
                    Semester registration is closed.
                </div>
            @else
                @if(!$registrationOpen && $isAdminPreview)
                    <div style="background: #fef3c7; border: 1px solid #fde68a; color: #92400e; padding: 0.9rem 1.25rem; border-radius: 6px; margin-bottom: 1.25rem; font-size: 0.9rem;">
                        <strong>Note:</strong> Semester registration is currently <strong>CLOSED</strong> for students (Admin Preview mode is enabled).
                    </div>
                @endif

                <div style="margin-bottom: 1.5rem;">
                    <div style="background: #cdecf4; color: #1f6d82; padding: 0.85rem 1.25rem; border-radius: 6px; font-weight: 700; display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem;">
                        <span>Active Registered Courses &mdash; {{ $semester?->name ?? 'Current Semester' }}</span>
                        <span>{{ $registeredCourses->count() }} Course(s) &bull; {{ number_format($totalRegisteredCredits, 1) }} Credits</span>
                    </div>

                    @if($registeredCourses->isNotEmpty())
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
                                    <th style="text-align: right;">Action</th>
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
                                        <td style="text-align: right;">
                                            <form method="POST" action="{{ route('student.semester-registration.drop', $reg) }}" onsubmit="return confirm('Drop {{ $reg->course?->code }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="tc-btn" style="padding: 0.3rem 0.65rem; font-size: 0.78rem; background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca;">
                                                    Drop
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>

                <div>
                    <div style="background: #f1f5f9; padding: 0.85rem 1.25rem; border-radius: 6px; font-weight: 700; color: var(--text-main); margin-bottom: 0.85rem;">
                        Available Offered Course Sections ({{ $semester?->name ?? 'Active Term' }})
                    </div>
                    <div class="tc-table-container">
                        <table class="tc-table" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>Course Code</th>
                                    <th>Course Title</th>
                                    <th>Credits</th>
                                    <th>Section</th>
                                    <th>Instructor</th>
                                    <th>Seats</th>
                                    <th>Prerequisites</th>
                                    <th style="text-align: right;">Enroll</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($availableSections as $sec)
                                    @php
                                        $isFull = $sec->enrolled_count >= $sec->capacity;
                                        $lvl = $curriculumLevelMap[$sec->course_id] ?? null;
                                        $yrLabel = $lvl ? ('Yr ' . (intdiv($lvl - 1, 3) + 1) . ' • Sem ' . ((($lvl - 1) % 3) + 1)) : null;
                                    @endphp
                                    <tr>
                                        <td style="font-weight: 700;">
                                            {{ $sec->course?->code }}
                                            @if($yrLabel)
                                                <div style="font-size: 0.7rem; color: var(--primary); font-weight: 600;">{{ $yrLabel }}</div>
                                            @endif
                                        </td>
                                        <td>{{ $sec->course?->title }}</td>
                                        <td>{{ number_format((float) ($sec->course?->credit_hours ?? 0), 1) }}</td>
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
                                        <td style="text-align: right;">
                                            <form method="POST" action="{{ route('student.semester-registration.register') }}">
                                                @csrf
                                                <input type="hidden" name="course_id" value="{{ $sec->course_id }}">
                                                <input type="hidden" name="section_id" value="{{ $sec->id }}">
                                                @if($isAdminPreview && $student)
                                                    <input type="hidden" name="student_user_id" value="{{ $student->id }}">
                                                @endif
                                                <button type="submit" class="tc-btn tc-btn-primary" style="padding: 0.38rem 0.85rem; font-size: 0.8rem;" {{ $isFull ? 'disabled' : '' }}>
                                                    {{ $isFull ? 'Section Full' : '+ Add Course' }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                            No additional open course sections are available right now.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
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
