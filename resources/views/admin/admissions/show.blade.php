@extends('layouts.app')

@section('title', 'Admission Details: ' . $admission->application_number . ' - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Breadcrumb & Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <a href="{{ route('admin.admissions.index') }}" style="color: var(--text-muted); text-decoration: none;">Admissions &amp; Intake</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">{{ $admission->application_number }}</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Admission Candidate Inspection &amp; Decision
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Verify submitted photo, academic credentials, merit waiver, and family records before approving enrollment, requesting modifications, or rejecting.
            </p>
        </div>

        <a href="{{ route('admin.admissions.index') }}" class="tc-btn tc-btn-outline" style="gap: 0.45rem; text-decoration: none;">
            <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i>
            <span>Back to Admissions Queue</span>
        </a>
    </div>

    <!-- Account Conflict Helper Banner (if approval collided with existing email) -->
    @if(session('admission_conflict'))
        @php $cf = session('admission_conflict'); @endphp
        <div style="background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.4); border-radius: 12px; padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div style="font-size: 0.84rem;">
                <strong>Email Conflict:</strong> {{ $cf['user_name'] }} (<code>{{ $cf['system_id'] }}</code>) already uses <strong>{{ $cf['email'] }}</strong> ({{ $cf['is_trashed'] ? 'In Recycle Bin' : 'Active Account' }}).
            </div>
            <form action="{{ route('admin.admissions.update-email', $admission) }}" method="POST" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                @csrf
                @method('PATCH')
                <input type="email" name="email" value="{{ $admission->email }}" class="tc-input" style="width: 240px; padding: 0.35rem 0.65rem;" required>
                <button type="submit" class="tc-btn tc-btn-primary tc-btn-sm">Update Email</button>
            </form>
        </div>
    @endif

    <div style="display: grid; grid-template-columns: minmax(0, 1.75fr) minmax(300px, 1fr); gap: 1.5rem; align-items: start;">
        <!-- LEFT COLUMN: Complete Candidate Dossier -->
        <div style="display: flex; flex-direction: column; gap: 1.25rem; min-width: 0;">
            <!-- Identity Hero Card with Photo -->
            <div class="tc-card">
                <div class="tc-card-body" style="padding: 1.5rem; display: flex; align-items: center; gap: 1.35rem; flex-wrap: wrap;">
                    <div style="width: 104px; height: 122px; border-radius: 14px; border: 1px solid var(--border-strong); background: var(--bg-card-hover); overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        @if($admission->photo_url)
                            <img src="{{ $admission->photo_url }}" alt="{{ $admission->applicant_name }}" style="width: 100%; height: 100%; object-fit: cover;">
                        @else
                            <div style="text-align: center; color: var(--text-muted); font-size: 0.72rem; padding: 0.5rem;">
                                <i data-lucide="user" style="width: 28px; height: 28px; display: block; margin: 0 auto 0.25rem;"></i>
                                No Photo
                            </div>
                        @endif
                    </div>

                    <div style="flex: 1; min-width: 220px;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.35rem;">
                            <span style="font-family: monospace; font-weight: 800; color: var(--primary); font-size: 0.92rem;">{{ $admission->application_number }}</span>
                            @if($admission->submission_source === 'online')
                                <span class="tc-badge tc-badge-info">Online Registration</span>
                            @else
                                <span class="tc-badge tc-badge-neutral">Admission Office Intake</span>
                            @endif
                            @if($admission->status === 'approved')
                                <span class="tc-badge tc-badge-success">Approved &amp; Enrolled</span>
                            @elseif($admission->status === 'modification_required')
                                <span class="tc-badge tc-badge-warning">Modification Required</span>
                            @elseif($admission->status === 'rejected')
                                <span class="tc-badge tc-badge-danger">Rejected</span>
                            @else
                                <span class="tc-badge tc-badge-warning">Pending Verification</span>
                            @endif
                        </div>

                        <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--text-main);">{{ $admission->applicant_name }}</h2>
                        <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
                            {{ $admission->email }} &bull; {{ $admission->phone }}
                        </div>
                        <div style="font-size: 0.78rem; color: var(--text-subtle); margin-top: 0.3rem;">
                            Submitted {{ $admission->created_at->format('M d, Y h:i A') }}
                            @if($admission->reviewed_at && $admission->reviewer)
                                &bull; Last reviewed by <strong>{{ $admission->reviewer->name }}</strong> ({{ $admission->reviewed_at->diffForHumans() }})
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @if($admission->review_notes)
                <div style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.35); border-radius: 12px; padding: 1rem 1.25rem;">
                    <div style="font-size: 0.74rem; font-weight: 800; color: #D97706; text-transform: uppercase; margin-bottom: 0.25rem;">
                        Official Review / Modification Feedback
                    </div>
                    <div style="font-size: 0.88rem; color: var(--text-main);">{{ $admission->review_notes }}</div>
                </div>
            @endif

            <!-- Academic Cohort & Program Card -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h3 class="tc-card-title"><i data-lucide="graduation-cap" style="width: 18px; height: 18px; color: var(--primary);"></i> Program &amp; Cohort Assignment</h3>
                </div>
                <div class="tc-card-body" style="padding: 1.25rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 1rem; font-size: 0.86rem;">
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">DEGREE PROGRAM</div>
                        <div style="font-weight: 700;">{{ $admission->program?->code === 'BSCSE' ? 'CSE' : $admission->program?->code }} &mdash; {{ $admission->program?->name }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">INTAKE SEMESTER &amp; SESSION</div>
                        <div style="font-weight: 700;">{{ $admission->semester?->name }} ({{ ucfirst($admission->admission_session ?? 'Spring') }})</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">COHORT BATCH &amp; SECTION</div>
                        <div style="font-weight: 700;">{{ $admission->batch ?? 'N/A' }} &bull; Section {{ $admission->section ?? 'A' }} ({{ ucfirst($admission->shift ?? 'Day') }})</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">CATEGORY &amp; QUOTA</div>
                        <div style="font-weight: 700;">{{ ucwords(str_replace('_', ' ', $admission->student_category ?? 'regular')) }} &bull; {{ ucwords(str_replace('_', ' ', $admission->quota_type ?? 'general')) }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">CAMPUS</div>
                        <div style="font-weight: 600;">{{ $admission->campus?->name ?? 'Main Campus' }}</div>
                    </div>
                </div>
            </div>

            <!-- SSC & HSC Academic Results Card -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h3 class="tc-card-title"><i data-lucide="award" style="width: 18px; height: 18px; color: #10B981;"></i> Secondary Academic Merit &amp; Waiver</h3>
                </div>
                <div class="tc-card-body" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.85rem;">
                        <div style="padding: 0.85rem; border-radius: 10px; background: var(--bg-card-hover); border: 1px solid var(--border-subtle);">
                            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">SSC GPA</div>
                            <div style="font-size: 1.25rem; font-weight: 800;">{{ number_format((float) $admission->ssc_gpa, 2) }}</div>
                        </div>
                        <div style="padding: 0.85rem; border-radius: 10px; background: var(--bg-card-hover); border: 1px solid var(--border-subtle);">
                            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">HSC / DIPLOMA GPA</div>
                            <div style="font-size: 1.25rem; font-weight: 800;">{{ number_format((float) $admission->hsc_gpa, 2) }}</div>
                        </div>
                        <div style="padding: 0.85rem; border-radius: 10px; background: var(--bg-card-hover); border: 1px solid var(--border-subtle);">
                            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">TEST SCORE</div>
                            <div style="font-size: 1.25rem; font-weight: 800;">{{ $admission->test_score ? number_format((float) $admission->test_score, 1) : 'N/A' }}</div>
                        </div>
                        <div style="padding: 0.85rem; border-radius: 10px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3);">
                            <div style="font-size: 0.72rem; color: #10B981; font-weight: 800;">MERIT WAIVER</div>
                            <div style="font-size: 1.25rem; font-weight: 900; color: #10B981;">
                                {{ rtrim(rtrim(number_format((float) $admission->waiver_percentage, 2), '0'), '.') }}%
                                @if($admission->is_waiver_manual) <span style="font-size: 0.7rem;">(Manual)</span> @endif
                            </div>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; font-size: 0.84rem;">
                        <div style="border: 1px solid var(--border-subtle); border-radius: 10px; padding: 0.9rem;">
                            <div style="font-size: 0.72rem; font-weight: 800; color: var(--text-muted); margin-bottom: 0.45rem;">SSC PARTICULARS</div>
                            <div>Board: <strong>{{ $admission->ssc_board ?? 'N/A' }}</strong> &bull; Year: <strong>{{ $admission->ssc_year ?? 'N/A' }}</strong></div>
                            <div>Group: <strong>{{ $admission->ssc_group ?? 'N/A' }}</strong> &bull; Roll: <strong>{{ $admission->ssc_roll ?? 'N/A' }}</strong></div>
                        </div>
                        <div style="border: 1px solid var(--border-subtle); border-radius: 10px; padding: 0.9rem;">
                            <div style="font-size: 0.72rem; font-weight: 800; color: var(--text-muted); margin-bottom: 0.45rem;">HSC / DIPLOMA PARTICULARS</div>
                            <div>Board: <strong>{{ $admission->hsc_board ?? 'N/A' }}</strong> &bull; Year: <strong>{{ $admission->hsc_year ?? 'N/A' }}</strong></div>
                            <div>Stream: <strong>{{ $admission->hsc_group ?? 'N/A' }}</strong> &bull; Roll: <strong>{{ $admission->hsc_roll ?? 'N/A' }}</strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Personal, Family, Address & Checklist -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h3 class="tc-card-title"><i data-lucide="file-text" style="width: 18px; height: 18px; color: var(--primary);"></i> Personal Identity, Family &amp; Residential Details</h3>
                </div>
                <div class="tc-card-body" style="padding: 1.25rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 1rem; font-size: 0.85rem;">
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">DATE OF BIRTH &amp; GENDER</div>
                        <div style="font-weight: 600;">{{ $admission->date_of_birth?->format('M d, Y') ?? 'N/A' }} &bull; {{ $admission->gender ? ucfirst($admission->gender) : 'N/A' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">BLOOD GROUP &amp; RELIGION</div>
                        <div style="font-weight: 600;">{{ $admission->blood_group ?? 'N/A' }} &bull; {{ $admission->religion ?? 'N/A' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">NATIONALITY &amp; NID</div>
                        <div style="font-weight: 600;">{{ $admission->nationality ?? 'Bangladeshi' }} &bull; {{ $admission->national_id ?? 'N/A' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">FATHER &amp; MOTHER</div>
                        <div style="font-weight: 600;">Father: {{ $admission->father_name ?? 'N/A' }}</div>
                        <div style="font-weight: 600;">Mother: {{ $admission->mother_name ?? 'N/A' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">EMERGENCY GUARDIAN</div>
                        <div style="font-weight: 600;">{{ $admission->guardian_name ?? 'N/A' }} ({{ $admission->guardian_relationship ?? 'Guardian' }})</div>
                        <div style="color: var(--text-muted);">{{ $admission->guardian_phone ?? '' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">PRESENT ADDRESS</div>
                        <div style="font-weight: 500;">{{ $admission->present_address ?? 'Not provided' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">PERMANENT ADDRESS</div>
                        <div style="font-weight: 500;">{{ $admission->permanent_address ?? 'Not provided' }}</div>
                    </div>
                    @if($admission->remarks)
                        <div style="grid-column: 1 / -1;">
                            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">OFFICER / APPLICANT REMARKS</div>
                            <div>{{ $admission->remarks }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Review & Decision Controls -->
        <div style="display: flex; flex-direction: column; gap: 1.25rem; position: sticky; top: 1.25rem;">
            @if(in_array($admission->status, ['applied', 'modification_required']))
                <!-- 1. Approve & Enroll -->
                <div class="tc-card" style="border: 1px solid rgba(16, 185, 129, 0.35);">
                    <div class="tc-card-header">
                        <h3 class="tc-card-title" style="color: #10B981;"><i data-lucide="check-circle-2" style="width: 17px; height: 17px;"></i> 1. Approve &amp; Enroll Student</h3>
                    </div>
                    <form action="{{ route('admin.admissions.approve', $admission) }}" method="POST" onsubmit="return confirm('Approve admission and create student account for {{ addslashes($admission->applicant_name) }}?');">
                        @csrf
                        <div class="tc-card-body" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 0.85rem;">
                            <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0;">
                                Approving will create the student account, sync full profile details &amp; photo, and attach their approved tuition waiver.
                            </p>
                            <div class="tc-form-group" style="margin-bottom: 0;">
                                <label class="tc-label">Confirm / Edit Waiver (%)</label>
                                <input type="number" step="0.5" min="0" max="100" name="waiver_percentage" value="{{ old('waiver_percentage', (float) $admission->waiver_percentage) }}" class="tc-input" style="font-weight: 800; color: #10B981;">
                            </div>
                            <button type="submit" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center; gap: 0.45rem;">
                                <i data-lucide="check" style="width: 16px; height: 16px;"></i>
                                <span>Approve &amp; Enroll Student</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 2. Reject with Modify Message -->
                <div class="tc-card" style="border: 1px solid rgba(245, 158, 11, 0.35);">
                    <div class="tc-card-header">
                        <h3 class="tc-card-title" style="color: #F59E0B;"><i data-lucide="edit-3" style="width: 17px; height: 17px;"></i> 2. Request Modification</h3>
                    </div>
                    <form action="{{ route('admin.admissions.modify', $admission) }}" method="POST">
                        @csrf
                        <div class="tc-card-body" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 0.85rem;">
                            <div class="tc-form-group" style="margin-bottom: 0;">
                                <label class="tc-label">Modification Instructions for Student <span class="required">*</span></label>
                                <textarea name="review_notes" rows="3" class="tc-textarea" required placeholder="e.g. Please re-upload a clear passport photo and correct your HSC Roll number."></textarea>
                            </div>
                            <button type="submit" class="tc-btn tc-btn-outline" style="width: 100%; justify-content: center; border-color: rgba(245, 158, 11, 0.5); color: #F59E0B;">
                                Send Modification Message
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 3. Reject Application -->
                <div class="tc-card" style="border: 1px solid rgba(239, 68, 68, 0.35);">
                    <div class="tc-card-header">
                        <h3 class="tc-card-title" style="color: #EF4444;"><i data-lucide="x-circle" style="width: 17px; height: 17px;"></i> 3. Reject Application</h3>
                    </div>
                    <form action="{{ route('admin.admissions.reject', $admission) }}" method="POST" onsubmit="return confirm('Permanently reject this admission application?');">
                        @csrf
                        <div class="tc-card-body" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 0.85rem;">
                            <div class="tc-form-group" style="margin-bottom: 0;">
                                <label class="tc-label">Rejection Reason (Optional)</label>
                                <textarea name="review_notes" rows="2" class="tc-textarea" placeholder="Reason shown if the applicant tracks this application..."></textarea>
                            </div>
                            <button type="submit" class="tc-btn tc-btn-outline" style="width: 100%; justify-content: center; border-color: rgba(239, 68, 68, 0.5); color: #EF4444;">
                                Reject Application
                            </button>
                        </div>
                    </form>
                </div>
            @elseif($admission->status === 'approved' && $admission->enrolledUser)
                <div class="tc-card" style="border: 1px solid rgba(16, 185, 129, 0.4);">
                    <div class="tc-card-header">
                        <h3 class="tc-card-title" style="color: #10B981;"><i data-lucide="user-check" style="width: 17px; height: 17px;"></i> Enrolled Student Account</h3>
                    </div>
                    <div class="tc-card-body" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.85rem;">
                        <div>Login ID (Immutable): <strong style="font-family: monospace; color: var(--primary);">{{ $admission->enrolledUser->official_id ?? $admission->enrolledUser->system_id }}</strong></div>
                        <div>Email: <strong>{{ $admission->enrolledUser->email }}</strong></div>
                        <div>Approved On: <strong>{{ $admission->approved_at?->format('M d, Y h:i A') }}</strong></div>
                        <a href="{{ route('admin.users.show', $admission->enrolledUser) }}" class="tc-btn tc-btn-primary" style="width: 100%; justify-content: center; text-decoration: none;">
                            Inspect Student Account (360&deg;)
                        </a>
                    </div>
                </div>
            @elseif($admission->status === 'rejected')
                <div class="tc-card" style="border: 1px solid rgba(239, 68, 68, 0.35);">
                    <div class="tc-card-header">
                        <h3 class="tc-card-title" style="color: #EF4444;"><i data-lucide="x-circle" style="width: 17px; height: 17px;"></i> Application Rejected</h3>
                    </div>
                    <div class="tc-card-body" style="padding: 1.25rem; font-size: 0.84rem;">
                        This admission application has been marked as rejected.
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
