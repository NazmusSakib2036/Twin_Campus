@extends('layouts.app')

@section('title', 'Complete Institutional Profile')

@section('content')
<div style="max-width: 900px; margin: 0 auto;">
    <div class="tc-card">
        <div class="tc-card-header">
            <h1 class="tc-card-title">
                <i data-lucide="file-edit" style="width: 22px; height: 22px; color: var(--primary);"></i>
                Official Profile {{ $user->isAdmin() ? 'Management & Credentials' : 'Completion & Verification Form' }}
            </h1>
        </div>
        <div class="tc-card-body" style="padding: 2rem;">
            <!-- Submission Policy Notice -->
            @if($user->isAdmin())
                <div class="tc-alert tc-alert-info" style="margin-bottom: 2rem;">
                    <i data-lucide="shield-check" style="width: 20px; height: 20px; flex-shrink: 0;"></i>
                    <div style="font-size: 0.85rem; line-height: 1.4;">
                        <strong>Administrator Profile Management:</strong> You have system administrator authority to manage and update your institutional profile, National ID, contact information, and verified credentials at any time.
                    </div>
                </div>
            @else
                <div class="tc-alert tc-alert-warning" style="margin-bottom: 2rem;">
                    <i data-lucide="alert-triangle" style="width: 20px; height: 20px; flex-shrink: 0;"></i>
                    <div style="font-size: 0.85rem; line-height: 1.4;">
                        <strong>Strict One-Time Submission Policy:</strong> Ensure all legal names, identification numbers, and contact records match your official government certificates. Once approved by the administrator, verified profile data is permanently locked.
                    </div>
                </div>
            @endif

            @php $profile = $user->active_profile; @endphp

            <form action="{{ route('profile.submit') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <!-- 1. Personal Identity -->
                <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main); margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                    <i data-lucide="user" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    1. Personal Information & Identification
                </h3>

                <div class="tc-grid tc-grid-2">
                    <div class="tc-form-group">
                        <label class="tc-label">Full Legal Name (as on Certificate/NID) <span class="required">*</span></label>
                        <input type="text" name="full_legal_name" value="{{ old('full_legal_name', $profile?->full_legal_name ?? $user->name) }}" required class="tc-input">
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">National ID (NID) / Passport Number <span class="required">*</span></label>
                        <input type="text" name="national_id" value="{{ old('national_id', $profile?->national_id) }}" required class="tc-input" placeholder="e.g. 19951234567890123">
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Date of Birth <span class="required">*</span></label>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $profile?->date_of_birth?->format('Y-m-d')) }}" required class="tc-input">
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Gender <span class="required">*</span></label>
                        <select name="gender" required class="tc-select">
                            <option value="male" {{ (old('gender', $profile?->gender) === 'male') ? 'selected' : '' }}>Male</option>
                            <option value="female" {{ (old('gender', $profile?->gender) === 'female') ? 'selected' : '' }}>Female</option>
                            <option value="other" {{ (old('gender', $profile?->gender) === 'other') ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Blood Group</label>
                        <select name="blood_group" class="tc-select">
                            <option value="">Select Blood Group</option>
                            @foreach(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bg)
                                <option value="{{ $bg }}" {{ (old('blood_group', $profile?->blood_group) === $bg) ? 'selected' : '' }}>{{ $bg }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Contact Phone Number <span class="required">*</span></label>
                        <input type="text" name="phone" value="{{ old('phone', $profile?->phone ?? $user->phone) }}" required class="tc-input" placeholder="+880-1...">
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Emergency Contact Number</label>
                        <input type="text" name="emergency_contact" value="{{ old('emergency_contact', $profile?->emergency_contact) }}" class="tc-input" placeholder="+880-1...">
                    </div>
                </div>

                <div class="tc-form-group">
                    <label class="tc-label">Present Residential Address <span class="required">*</span></label>
                    <textarea name="present_address" required class="tc-textarea" rows="2">{{ old('present_address', $profile?->present_address) }}</textarea>
                </div>

                <div class="tc-form-group">
                    <label class="tc-label">Permanent Address</label>
                    <textarea name="permanent_address" class="tc-textarea" rows="2">{{ old('permanent_address', $profile?->permanent_address) }}</textarea>
                </div>

                <!-- 2. Academic / Department / Role Details -->
                <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main); margin: 2rem 0 1.25rem; display: flex; align-items: center; gap: 0.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                    <i data-lucide="graduation-cap" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    2. Institutional Details & Mapping
                </h3>

                @if($user->isStudent())
                    <div class="tc-grid tc-grid-2">
                        <div class="tc-form-group">
                            <label class="tc-label">Department <span class="required">*</span></label>
                            <select name="department_id" required class="tc-select">
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ (old('department_id', $profile?->department_id ?? $user->department_id) == $dept->id) ? 'selected' : '' }}>
                                        {{ $dept->name }} ({{ $dept->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Degree Program <span class="required">*</span></label>
                            <select name="program_id" required class="tc-select">
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->id }}" {{ (old('program_id', $profile?->program_id) == $prog->id) ? 'selected' : '' }}>
                                        {{ $prog->name }} ({{ $prog->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Student Category</label>
                            <select name="student_category" class="tc-select">
                                <option value="regular" {{ (old('student_category', $profile?->student_category) === 'regular') ? 'selected' : '' }}>Regular</option>
                                <option value="transfer" {{ (old('student_category', $profile?->student_category) === 'transfer') ? 'selected' : '' }}>Credit Transfer</option>
                                <option value="international" {{ (old('student_category', $profile?->student_category) === 'international') ? 'selected' : '' }}>International</option>
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Father's Legal Name</label>
                            <input type="text" name="father_name" value="{{ old('father_name', $profile?->father_name) }}" class="tc-input" placeholder="Father's full name">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Mother's Legal Name</label>
                            <input type="text" name="mother_name" value="{{ old('mother_name', $profile?->mother_name) }}" class="tc-input" placeholder="Mother's full name">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Legal Guardian Name <span class="required">*</span></label>
                            <input type="text" name="guardian_name" value="{{ old('guardian_name', $profile?->guardian_name) }}" required class="tc-input" placeholder="Guardian's name">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Guardian Contact Phone <span class="required">*</span></label>
                            <input type="text" name="guardian_phone" value="{{ old('guardian_phone', $profile?->guardian_phone) }}" required class="tc-input" placeholder="+880-1...">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Relationship with Guardian <span class="required">*</span></label>
                            <input type="text" name="guardian_relationship" value="{{ old('guardian_relationship', $profile?->guardian_relationship ?? 'Father') }}" required class="tc-input" placeholder="Father / Mother / Uncle">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Guardian Email (Optional)</label>
                            <input type="email" name="guardian_email" value="{{ old('guardian_email', $profile?->guardian_email) }}" class="tc-input" placeholder="guardian@example.com">
                        </div>
                    </div>
                @elseif($user->isFaculty())
                    <div class="tc-grid tc-grid-2">
                        <div class="tc-form-group">
                            <label class="tc-label">Department <span class="required">*</span></label>
                            <select name="department_id" required class="tc-select">
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ (old('department_id', $profile?->department_id ?? $user->department_id) == $dept->id) ? 'selected' : '' }}>
                                        {{ $dept->name }} ({{ $dept->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Academic Qualification <span class="required">*</span></label>
                            <input type="text" name="academic_qualification" value="{{ old('academic_qualification', $profile?->academic_qualification) }}" required class="tc-input" placeholder="e.g. Ph.D. in Computer Science">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Research Specialization <span class="required">*</span></label>
                            <input type="text" name="specialization" value="{{ old('specialization', $profile?->specialization) }}" required class="tc-input" placeholder="e.g. Distributed Systems, Machine Learning">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Years of Experience</label>
                            <input type="number" name="experience_years" value="{{ old('experience_years', $profile?->experience_years ?? 5) }}" class="tc-input" min="0">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Office Room Number</label>
                            <input type="text" name="room_number" value="{{ old('room_number', $profile?->room_number) }}" class="tc-input" placeholder="e.g. ENG-304">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Office Consultation Hours</label>
                            <input type="text" name="office_hours" value="{{ old('office_hours', $profile?->office_hours) }}" class="tc-input" placeholder="e.g. Sun & Tue 10:00 AM - 1:00 PM">
                        </div>
                    </div>
                @elseif($user->isAdmin() || $user->isStaff())
                    <div class="tc-grid tc-grid-2">
                        <div class="tc-form-group">
                            <label class="tc-label">Department / Administrative Office</label>
                            <select name="department_id" class="tc-select">
                                <option value="">Central University Administration HQ</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ (old('department_id', $profile?->department_id ?? $user->department_id) == $dept->id) ? 'selected' : '' }}>
                                        {{ $dept->name }} ({{ $dept->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Assigned Institutional Role</label>
                            <input type="text" value="{{ $user->role_name }}" readonly class="tc-input" style="opacity: 0.85; background: var(--bg-card-hover);">
                        </div>

                        <div class="tc-form-group" style="grid-column: 1 / -1;">
                            <label class="tc-label">Administrative Duties & Responsibilities Description</label>
                            <textarea name="duties_description" class="tc-textarea" rows="2" placeholder="Primary executive, operational, or departmental administrative duties">{{ old('duties_description', $profile?->duties_description) }}</textarea>
                        </div>
                    </div>
                @elseif($user->account_type === 'guardian')
                    <div class="tc-grid tc-grid-2">
                        <div class="tc-form-group">
                            <label class="tc-label">Occupation</label>
                            <input type="text" name="occupation" value="{{ old('occupation', $profile?->occupation) }}" class="tc-input" placeholder="e.g. Engineer / Business Owner">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Organization / Employer</label>
                            <input type="text" name="organization" value="{{ old('organization', $profile?->organization) }}" class="tc-input" placeholder="Company or Organization Name">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Relationship with Student</label>
                            <input type="text" name="student_relationship" value="{{ old('student_relationship', $profile?->student_relationship ?? 'Father') }}" class="tc-input" placeholder="Father / Mother / Legal Guardian">
                        </div>
                    </div>
                @elseif($user->account_type === 'alumni')
                    <div class="tc-grid tc-grid-2">
                        <div class="tc-form-group">
                            <label class="tc-label">Graduation Year</label>
                            <input type="number" name="graduation_year" value="{{ old('graduation_year', $profile?->graduation_year) }}" class="tc-input" min="1970" max="2050">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Degree Obtained</label>
                            <input type="text" name="degree_obtained" value="{{ old('degree_obtained', $profile?->degree_obtained) }}" class="tc-input" placeholder="e.g. B.Sc in CSE">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Current Organization</label>
                            <input type="text" name="current_organization" value="{{ old('current_organization', $profile?->current_organization) }}" class="tc-input">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Current Designation</label>
                            <input type="text" name="current_designation" value="{{ old('current_designation', $profile?->current_designation) }}" class="tc-input">
                        </div>
                    </div>
                @endif

                <!-- 3. Document Verification Uploads -->
                <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main); margin: 2rem 0 1.25rem; display: flex; align-items: center; gap: 0.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                    <i data-lucide="file-up" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    3. Identity Verification Documents
                </h3>

                <div class="tc-grid tc-grid-3">
                    <div class="tc-form-group">
                        <label class="tc-label">Formal Passport Photo <span class="required">*</span></label>
                        @if($user->avatar_url)
                            <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.5rem;">
                                <img src="{{ asset($user->avatar_url) }}" style="width: 44px; height: 44px; border-radius: 8px; object-fit: cover; border: 1px solid var(--border-subtle);">
                                <span style="font-size: 0.75rem; color: var(--accent-success); font-weight: 600;">Current photo recorded</span>
                            </div>
                        @endif
                        <input type="file" name="photo_document" accept="image/*" class="tc-input" style="padding: 0.4rem;">
                        <span class="tc-help-text">Recent color passport photo (White background)</span>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">National ID / Passport Scan</label>
                        <input type="file" name="nid_document" accept=".pdf,image/*" class="tc-input" style="padding: 0.4rem;">
                        <span class="tc-help-text">Scanned NID front/back or Passport</span>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Academic Certificate / Transcript</label>
                        <input type="file" name="certificate_document" accept=".pdf,image/*" class="tc-input" style="padding: 0.4rem;">
                        <span class="tc-help-text">HSC / Previous degree transcript (PDF)</span>
                    </div>
                </div>

                <!-- Submit Button -->
                <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--border-subtle); display: flex; justify-content: flex-end; gap: 1rem;">
                    <a href="{{ route('profile.index') }}" class="tc-btn tc-btn-outline">Cancel</a>
                    <button type="submit" class="tc-btn tc-btn-primary" style="padding: 0.75rem 1.75rem;">
                        <i data-lucide="check-circle" style="width: 18px; height: 18px;"></i>
                        {{ $user->isAdmin() ? 'Save & Update Profile' : 'Submit Profile for Verification' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
