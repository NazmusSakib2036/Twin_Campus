@extends('layouts.app')

@section('title', 'Correction Required - Institutional Profile')

@section('content')
<div style="max-width: 800px; margin: 0 auto;">
    <div class="tc-card">
        <div class="tc-card-header" style="background: var(--accent-danger-bg); border-bottom-color: var(--accent-danger);">
            <h1 class="tc-card-title" style="color: var(--accent-danger);">
                <i data-lucide="alert-octagon" style="width: 22px; height: 22px;"></i>
                Administrative Correction Request (Cycle {{ $latestSubmission->correction_count }} of {{ \App\Models\SystemSetting::get('profile_correction_limit', 1) }})
            </h1>
        </div>
        <div class="tc-card-body" style="padding: 2rem;">
            <!-- Reviewer Instruction Banner -->
            <div style="background: var(--bg-card-hover); border-left: 4px solid var(--accent-danger); padding: 1.25rem; border-radius: 8px; margin-bottom: 2rem;">
                <div style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.35rem;">
                    Official Reviewer Instructions:
                </div>
                <div style="font-size: 0.95rem; font-weight: 600; color: var(--text-main);">
                    "{{ $latestCorrection?->correction_instruction ?? $latestSubmission->review_notes }}"
                </div>
                @if($latestCorrection && !empty($latestCorrection->fields_to_correct))
                    <div style="margin-top: 0.75rem; display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                        <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">Flagged fields:</span>
                        @foreach($latestCorrection->fields_to_correct as $field)
                            <span class="tc-badge tc-badge-danger">{{ str_replace('_', ' ', $field) }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            @php $profile = $user->active_profile; @endphp

            <form action="{{ route('profile.resubmit-correction') }}" method="POST">
                @csrf

                <div class="tc-grid tc-grid-2">
                    <div class="tc-form-group">
                        <label class="tc-label">Full Legal Name <span class="required">*</span></label>
                        <input type="text" name="full_legal_name" value="{{ old('full_legal_name', $profile?->full_legal_name ?? $user->name) }}" required class="tc-input">
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">National ID (NID) / Passport <span class="required">*</span></label>
                        <input type="text" name="national_id" value="{{ old('national_id', $profile?->national_id) }}" class="tc-input" placeholder="e.g. 19951234567890123">
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Date of Birth <span class="required">*</span></label>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $profile?->date_of_birth?->format('Y-m-d')) }}" required class="tc-input">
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
                        <label class="tc-label">Contact Phone <span class="required">*</span></label>
                        <input type="text" name="phone" value="{{ old('phone', $profile?->phone ?? $user->phone) }}" required class="tc-input">
                    </div>

                    <div class="tc-form-group">
                        <label class="tc-label">Emergency Contact</label>
                        <input type="text" name="emergency_contact" value="{{ old('emergency_contact', $profile?->emergency_contact) }}" class="tc-input">
                    </div>

                    @if($user->isStudent())
                        <div class="tc-form-group">
                            <label class="tc-label">Emergency Guardian Name</label>
                            <input type="text" name="guardian_name" value="{{ old('guardian_name', $profile?->guardian_name) }}" class="tc-input">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Guardian Phone Number</label>
                            <input type="text" name="guardian_phone" value="{{ old('guardian_phone', $profile?->guardian_phone) }}" class="tc-input">
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Guardian Relationship</label>
                            <input type="text" name="guardian_relationship" value="{{ old('guardian_relationship', $profile?->guardian_relationship ?? 'Father') }}" class="tc-input">
                        </div>
                    @endif
                </div>

                <div class="tc-form-group">
                    <label class="tc-label">Present Residential Address <span class="required">*</span></label>
                    <textarea name="present_address" required class="tc-textarea" rows="2">{{ old('present_address', $profile?->present_address) }}</textarea>
                </div>

                <div class="tc-form-group">
                    <label class="tc-label">Permanent Address</label>
                    <textarea name="permanent_address" class="tc-textarea" rows="2">{{ old('permanent_address', $profile?->permanent_address) }}</textarea>
                </div>

                <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--border-subtle); display: flex; justify-content: flex-end; gap: 1rem;">
                    <a href="{{ route('profile.index') }}" class="tc-btn tc-btn-outline">Cancel</a>
                    <button type="submit" class="tc-btn tc-btn-danger" style="padding: 0.75rem 1.75rem;">
                        <i data-lucide="check" style="width: 18px; height: 18px;"></i>
                        Resubmit Corrected Profile
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

