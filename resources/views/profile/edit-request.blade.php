@extends('layouts.app')

@section('title', 'Request Profile Edit / Modification - Twin Campus')

@section('content')
<div style="max-width: 900px; margin: 0 auto;">
    <div class="tc-card">
        <div class="tc-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h1 class="tc-card-title">
                <i data-lucide="file-edit" style="width: 22px; height: 22px; color: var(--primary);"></i>
                Request Verified Profile Modification ({{ ucfirst($user->role_name) }})
            </h1>
            <a href="{{ route('profile.index') }}" class="tc-btn tc-btn-outline tc-btn-sm">
                <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i> Back to Profile
            </a>
        </div>

        <div class="tc-card-body" style="padding: 2rem;">
            @if($pendingEdit)
                <div class="tc-alert tc-alert-info" style="margin-bottom: 1.5rem;">
                    <i data-lucide="clock" style="width: 20px; height: 20px; flex-shrink: 0;"></i>
                    <div style="font-size: 0.85rem;">
                        <strong>Edit Request Currently Pending Approval:</strong> You already have a modification request (#{{ $pendingEdit->submission_number }}) waiting in the Profile Verification & Approval Center. Your current official profile remains active until reviewed.
                    </div>
                </div>
            @else
                <div class="tc-alert tc-alert-warning" style="margin-bottom: 1.75rem;">
                    <i data-lucide="shield-alert" style="width: 20px; height: 20px; flex-shrink: 0;"></i>
                    <div style="font-size: 0.85rem; line-height: 1.45;">
                        <strong>Administrative Approval Required:</strong> Update the fields you wish to change and provide a brief justification. Your existing verified profile remains untouched until an authorized administrator approves your edit request in the Profile Approvals Center.
                    </div>
                </div>

                @php $profile = $user->active_profile; @endphp

                <form action="{{ route('profile.edit-request.submit') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <!-- Reason for Edit -->
                    <div class="tc-form-group" style="margin-bottom: 1.75rem; padding: 1.25rem; border-radius: 10px; background: var(--bg-card-hover); border: 1px solid var(--border-subtle);">
                        <label class="tc-label">Reason / Justification for Profile Edit <span class="required">*</span></label>
                        <textarea name="edit_reason" required class="tc-textarea" rows="2" placeholder="Explain clearly what information needs updating (e.g. phone change, legal name spelling correction, new address, updated photo)...">{{ old('edit_reason') }}</textarea>
                    </div>

                    <div class="tc-grid tc-grid-2">
                        <div class="tc-form-group">
                            <label class="tc-label">Full Legal Name <span class="required">*</span></label>
                            <input type="text" name="full_legal_name" value="{{ old('full_legal_name', $profile?->full_legal_name ?? $user->name) }}" required class="tc-input">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">National ID (NID) / Passport</label>
                            <input type="text" name="national_id" value="{{ old('national_id', $profile?->national_id) }}" class="tc-input">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $profile?->date_of_birth?->format('Y-m-d')) }}" class="tc-input">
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
                            <input type="text" name="phone" value="{{ old('phone', $profile?->phone ?? $user->phone) }}" required class="tc-input">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Emergency Contact Number</label>
                            <input type="text" name="emergency_contact" value="{{ old('emergency_contact', $profile?->emergency_contact) }}" class="tc-input">
                        </div>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Present Residential Address <span class="required">*</span></label>
                        <textarea name="present_address" required class="tc-textarea" rows="2">{{ old('present_address', $profile?->present_address) }}</textarea>
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Permanent Address</label>
                        <textarea name="permanent_address" class="tc-textarea" rows="2">{{ old('permanent_address', $profile?->permanent_address ?? '') }}</textarea>
                    </div>

                    @if($user->isStudent())
                        <div class="tc-grid tc-grid-2" style="margin-top: 1rem;">
                            <div class="tc-form-group">
                                <label class="tc-label">Guardian Name</label>
                                <input type="text" name="guardian_name" value="{{ old('guardian_name', $profile?->guardian_name) }}" class="tc-input">
                            </div>
                            <div class="tc-form-group">
                                <label class="tc-label">Guardian Phone</label>
                                <input type="text" name="guardian_phone" value="{{ old('guardian_phone', $profile?->guardian_phone) }}" class="tc-input">
                            </div>
                            <div class="tc-form-group">
                                <label class="tc-label">Father's Name</label>
                                <input type="text" name="father_name" value="{{ old('father_name', $profile?->father_name) }}" class="tc-input">
                            </div>
                            <div class="tc-form-group">
                                <label class="tc-label">Mother's Name</label>
                                <input type="text" name="mother_name" value="{{ old('mother_name', $profile?->mother_name) }}" class="tc-input">
                            </div>
                        </div>
                    @elseif($user->isFaculty())
                        <div class="tc-grid tc-grid-2" style="margin-top: 1rem;">
                            <div class="tc-form-group">
                                <label class="tc-label">Academic Qualification</label>
                                <input type="text" name="academic_qualification" value="{{ old('academic_qualification', $profile?->academic_qualification) }}" class="tc-input">
                            </div>
                            <div class="tc-form-group">
                                <label class="tc-label">Research Specialization</label>
                                <input type="text" name="specialization" value="{{ old('specialization', $profile?->specialization) }}" class="tc-input">
                            </div>
                            <div class="tc-form-group">
                                <label class="tc-label">Office Room</label>
                                <input type="text" name="room_number" value="{{ old('room_number', $profile?->room_number) }}" class="tc-input">
                            </div>
                            <div class="tc-form-group">
                                <label class="tc-label">Office Hours</label>
                                <input type="text" name="office_hours" value="{{ old('office_hours', $profile?->office_hours) }}" class="tc-input">
                            </div>
                        </div>
                    @elseif($user->isStaff() || $user->isAdmin())
                        <div class="tc-form-group" style="margin-top: 1rem;">
                            <label class="tc-label">Duties Description</label>
                            <textarea name="duties_description" class="tc-textarea" rows="2">{{ old('duties_description', $profile?->duties_description) }}</textarea>
                        </div>
                    @endif

                    <div class="tc-grid tc-grid-2" style="margin-top: 1.5rem;">
                        <div class="tc-form-group">
                            <label class="tc-label">Updated Photo (Optional)</label>
                            <input type="file" name="photo_document" accept="image/*" class="tc-input" style="padding: 0.4rem;">
                        </div>
                        <div class="tc-form-group">
                            <label class="tc-label">Supporting Verification Document (Optional)</label>
                            <input type="file" name="supporting_document" accept=".pdf,image/*" class="tc-input" style="padding: 0.4rem;">
                        </div>
                    </div>

                    <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--border-subtle); display: flex; justify-content: flex-end; gap: 1rem;">
                        <a href="{{ route('profile.index') }}" class="tc-btn tc-btn-outline">Cancel</a>
                        <button type="submit" class="tc-btn tc-btn-primary">
                            <i data-lucide="send" style="width: 16px; height: 16px;"></i> Submit Edit Request for Approval
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

