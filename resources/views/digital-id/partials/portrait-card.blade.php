@php
    $profile = $user->active_profile;
    $verifyUrl = route('digital-id.verify-public', $card->qr_token);
    $bloodGroup = $profile?->blood_group ?? 'O+';
    $studentIdNum = $user->official_id ?? ($user->system_id ?? '41240102036');
    $semesterEnrolled = $user->studentProfile?->admissionSemester?->name ?? 'Spring 2026';
    $validUntil = $card->expiry_date ? $card->expiry_date->format('F Y') : 'Fall 2030';
    $programCode = $user->studentProfile?->program?->code ?? ($user->studentProfile?->department?->code ?? 'CSE');
    $deptName = $user->studentProfile?->department?->name ?? ($user->facultyProfile?->department?->name ?? 'Computer Science & Engineering');
@endphp

<!-- Scoped & Inline-Protected Standalone Styles for Twin Campus Portrait ID Card -->
<style>
.tc-idcard-perspective {
    perspective: 1200px;
    margin: 1.5rem auto;
    width: 350px;
    max-width: 100%;
}

.tc-idcard-wrapper {
    width: 350px;
    height: 560px;
    position: relative;
    transform-style: preserve-3d;
    transition: transform 0.6s cubic-bezier(0.4, 0.2, 0.2, 1);
    border-radius: 16px;
    box-shadow: 0 15px 35px -5px rgba(0, 0, 0, 0.18), 0 0 0 1px rgba(0, 0, 0, 0.08);
    user-select: none;
    margin: 0 auto;
}

.tc-idcard-wrapper.flipped {
    transform: rotateY(180deg);
}

.tc-idcard-face {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    border-radius: 16px;
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
    overflow: hidden;
    box-sizing: border-box;
    background: #FFFFFF;
}

/* Subtle Low-Opacity Central Seal Watermark (Both Front & Back) */
.tc-idcard-watermark {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 230px;
    height: 230px;
    opacity: 0.045;
    pointer-events: none;
    z-index: 1;
}

/* Subtle Top & Bottom Institutional Accent Bands (Shared on Both Sides) */
.tc-id-accent-top {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: linear-gradient(90deg, #101C3A 0%, #2563EB 60%, #10B981 100%);
    z-index: 5;
}

.tc-id-accent-bottom {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #10B981 0%, #2563EB 40%, #101C3A 100%);
    z-index: 5;
}

/* =========================================================
   FRONT FACE (Simple, Clean, Prestigious Light Institutional Theme)
   ========================================================= */
.tc-idcard-face-front {
    color: #0F172A;
    z-index: 2;
    transform: rotateY(0deg);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 14px 18px 12px;
}

/* Header: Logo + Title + Top-Right Micro QR */
.tc-id-front-header {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-bottom: 8px;
    border-bottom: 1.5px solid #E2E8F0;
    margin-top: 2px;
}

.tc-id-brand-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

.tc-id-logo-emblem {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #FFFFFF;
    border: 2px solid #2563EB;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.tc-id-titles {
    line-height: 1.15;
}

.tc-id-title-main {
    font-size: 1.05rem;
    font-weight: 900;
    letter-spacing: -0.3px;
    color: #101C3A;
    text-transform: uppercase;
}

.tc-id-title-sub {
    font-size: 0.95rem;
    font-weight: 800;
    letter-spacing: 0.5px;
    color: #2563EB;
    text-transform: uppercase;
}

.tc-id-motto {
    font-size: 0.58rem;
    font-weight: 600;
    color: #059669;
    letter-spacing: 0.2px;
    margin-top: 2px;
}

/* Top-Right Micro QR Code */
.tc-id-top-qr-box {
    text-align: center;
    flex-shrink: 0;
}

.tc-id-top-qr-inner {
    background: #FFFFFF;
    padding: 3px;
    border-radius: 6px;
    border: 1px solid #CBD5E1;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
    display: inline-block;
    line-height: 0;
}

.tc-id-top-qr-label {
    font-size: 0.52rem;
    font-weight: 800;
    color: #64748B;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    margin-top: 2px;
}

/* Photo Section */
.tc-id-photo-area {
    position: relative;
    z-index: 2;
    text-align: center;
    margin: 6px auto 0;
}

.tc-id-photo-img {
    width: 112px;
    height: 135px;
    border-radius: 10px;
    object-fit: cover;
    object-position: top center;
    border: 3px solid #FFFFFF;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.14), 0 0 0 1px rgba(0, 0, 0, 0.08);
    display: block;
    margin: 0 auto;
    background: #F8FAFC;
}

.tc-id-photo-placeholder {
    width: 112px;
    height: 135px;
    border-radius: 10px;
    border: 3px solid #FFFFFF;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.14), 0 0 0 1px rgba(0, 0, 0, 0.08);
    background: linear-gradient(135deg, #2563EB, #101C3A);
    color: #FFFFFF;
    font-size: 2rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}

/* Name & Blood Group */
.tc-id-name {
    position: relative;
    z-index: 2;
    text-align: center;
    font-size: 1.18rem;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.2px;
    margin-top: 6px;
    line-height: 1.2;
}

.tc-id-blood {
    position: relative;
    z-index: 2;
    text-align: center;
    font-size: 0.88rem;
    font-weight: 800;
    color: #0F172A;
    margin: 2px 0 6px;
}

/* Details Table */
.tc-id-details-box {
    position: relative;
    z-index: 2;
    width: 94%;
    margin: 0 auto;
}

.tc-id-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.78rem;
    line-height: 1.45;
}

.tc-id-table td {
    padding: 1.5px 0;
    vertical-align: top;
}

.tc-id-lbl {
    font-weight: 800;
    color: #0F172A;
    white-space: nowrap;
    width: 44%;
}

.tc-id-sep {
    font-weight: 800;
    color: #0F172A;
    text-align: center;
    width: 6%;
}

.tc-id-val {
    font-weight: 700;
    color: #0F172A;
    word-break: break-word;
}

.tc-id-val-code {
    font-family: monospace;
    font-weight: 800;
    color: #101C3A;
}

/* Front Footer: Authorised Signature Centered in the Middle at Bottom */
.tc-id-front-footer-centered {
    position: relative;
    z-index: 2;
    text-align: center;
    margin: 4px auto 0 auto;
    width: 100%;
}

.tc-id-sign-img {
    height: 36px;
    width: auto;
    max-width: 140px;
    display: block;
    margin: 0 auto;
    mix-blend-mode: multiply;
}

.tc-id-sign-rule {
    height: 1.5px;
    background: #0F172A;
    width: 140px;
    margin: 2px auto 3px auto;
}

.tc-id-sign-text {
    font-size: 0.68rem;
    font-weight: 800;
    color: #334155;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}

/* =========================================================
   BACK FACE (Matching Clean Light Institutional Theme)
   ========================================================= */
.tc-idcard-face-back {
    color: #0F172A;
    transform: rotateY(180deg);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 14px 18px 12px;
}

.tc-id-back-header {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 8px;
    border-bottom: 1.5px solid #E2E8F0;
    margin-top: 2px;
}

.tc-id-back-badge {
    display: inline-block;
    padding: 3px 8px;
    background: #EFF6FF;
    border: 1px solid #BFDBFE;
    border-radius: 6px;
    font-size: 0.62rem;
    font-weight: 800;
    color: #2563EB;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}

.tc-id-back-rules {
    position: relative;
    z-index: 2;
    font-size: 0.68rem;
    line-height: 1.45;
    color: #334155;
    margin-top: 6px;
}

.tc-id-back-rules p {
    margin-bottom: 4px;
}

.tc-id-back-rules strong {
    color: #0F172A;
}

.tc-id-back-contacts {
    position: relative;
    z-index: 2;
    font-size: 0.65rem;
    line-height: 1.4;
    color: #475569;
    background: #F8FAFC;
    padding: 7px 10px;
    border-radius: 8px;
    border: 1px solid #E2E8F0;
    margin: 6px 0;
}

.tc-id-back-contacts strong {
    color: #101C3A;
}

.tc-id-back-qr-wrap {
    position: relative;
    z-index: 2;
    text-align: center;
    margin: 4px 0;
}

.tc-id-back-qr-card {
    background: #FFFFFF;
    display: inline-block;
    padding: 6px;
    border-radius: 8px;
    border: 1px solid #CBD5E1;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
    line-height: 0;
}

.tc-id-back-qr-caption {
    font-size: 0.62rem;
    font-weight: 600;
    color: #64748B;
    margin-top: 3px;
}

.tc-id-back-barcode-box {
    position: relative;
    z-index: 2;
    text-align: center;
    padding-top: 5px;
    border-top: 1px solid #E2E8F0;
}

.tc-id-barcode-lines {
    height: 20px;
    width: 78%;
    margin: 0 auto;
    background: repeating-linear-gradient(
        90deg,
        #0F172A 0px,
        #0F172A 2px,
        transparent 2px,
        transparent 4px,
        #0F172A 4px,
        #0F172A 7px,
        transparent 7px,
        transparent 9px,
        #0F172A 9px,
        #0F172A 10px,
        transparent 10px,
        transparent 13px
    );
    opacity: 0.85;
}

.tc-id-barcode-code {
    font-family: monospace;
    font-size: 0.65rem;
    font-weight: 700;
    letter-spacing: 2px;
    color: #475569;
    margin-top: 2px;
}
</style>

<div class="tc-idcard-perspective" x-data="{ isFlipped: false }">
    <!-- 3D Card Inner (Click anywhere to flip) -->
    <div class="tc-idcard-wrapper" 
         :class="{ 'flipped': isFlipped }" 
         @click="isFlipped = !isFlipped" 
         style="cursor: pointer;" 
         title="Click card to flip between Front and Back">
        
        <!-- ========================================================
             FRONT FACE (Simple, Clean, Light-Themed Institutional ID)
             ======================================================== -->
        <div class="tc-idcard-face tc-idcard-face-front">
            <!-- Top & Bottom Institutional Accent Lines -->
            <div class="tc-id-accent-top"></div>
            <div class="tc-id-accent-bottom"></div>

            <!-- Low-Opacity University Crest Watermark -->
            <svg class="tc-idcard-watermark" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="50" cy="50" r="46" stroke="#101C3A" stroke-width="2" stroke-dasharray="3 3"/>
                <circle cx="50" cy="50" r="40" stroke="#101C3A" stroke-width="1.5"/>
                <path d="M50 20L25 32L50 44L75 32L50 20Z" fill="#101C3A"/>
                <path d="M32 40V56C32 65 40 73 50 75C60 73 68 65 68 56V40L50 48L32 40Z" fill="#101C3A"/>
                <circle cx="50" cy="58" r="5" fill="#101C3A"/>
            </svg>

            <!-- Front Header: Logo + Title + Top-Right Micro QR -->
            <div class="tc-id-front-header">
                <div class="tc-id-brand-group">
                    <div class="tc-id-logo-emblem">
                        <svg viewBox="0 0 36 36" width="26" height="26" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M18 3L4 9L18 15L32 9L18 3Z" fill="#2563EB"/>
                            <path d="M8 14V22C8 27.5 12.3 32 18 33C23.7 32 28 27.5 28 22V14L18 18.5L8 14Z" fill="#101C3A"/>
                            <circle cx="18" cy="21" r="3" fill="#10B981"/>
                        </svg>
                    </div>
                    <div class="tc-id-titles">
                        <div class="tc-id-title-main">TWIN CAMPUS</div>
                        <div class="tc-id-title-sub">UNIVERSITY</div>
                        <div class="tc-id-motto">Knowledge &bull; Innovation &bull; Integrity</div>
                    </div>
                </div>

                <!-- Small Verification QR Code in Top-Right Position -->
                <div class="tc-id-top-qr-box" title="Scan to verify online">
                    <div class="tc-id-top-qr-inner">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(38)->generate($verifyUrl) !!}
                    </div>
                    <div class="tc-id-top-qr-label">VERIFY</div>
                </div>
            </div>

            <!-- Student Photograph -->
            <div class="tc-id-photo-area">
                @if($user->avatar_url)
                    <img src="{{ asset($user->avatar_url) }}" 
                         alt="{{ $user->name }}" 
                         class="tc-id-photo-img">
                @else
                    <div class="tc-id-photo-placeholder">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                @endif
            </div>

            <!-- Student Name & Blood Group -->
            <div>
                <div class="tc-id-name">{{ $profile?->full_legal_name ?? $user->name }}</div>
                <div class="tc-id-blood">Blood Group: {{ $bloodGroup }}</div>

                <!-- Aligned Details Table -->
                <div class="tc-id-details-box">
                    <table class="tc-id-table">
                        @if($user->isStudent())
                            <tr>
                                <td class="tc-id-lbl">Student Id Number</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val tc-id-val-code">{{ $studentIdNum }}</td>
                            </tr>
                            <tr>
                                <td class="tc-id-lbl">Semester Enrolled</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val">{{ $semesterEnrolled }}</td>
                            </tr>
                            <tr>
                                <td class="tc-id-lbl">Valid Until</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val">{{ $validUntil }}</td>
                            </tr>
                            <tr>
                                <td class="tc-id-lbl">Program</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val">{{ $programCode }}</td>
                            </tr>
                            <tr>
                                <td class="tc-id-lbl">Department</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val">{{ $deptName }}</td>
                            </tr>
                        @elseif($user->isFaculty())
                            <tr>
                                <td class="tc-id-lbl">Faculty Id Number</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val tc-id-val-code">{{ $user->official_id ?? 'TC-TCH-2027-0001' }}</td>
                            </tr>
                            <tr>
                                <td class="tc-id-lbl">Designation</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val">{{ $user->facultyProfile?->designation?->title ?? 'Faculty Member' }}</td>
                            </tr>
                            <tr>
                                <td class="tc-id-lbl">Department</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val">{{ $deptName }}</td>
                            </tr>
                            <tr>
                                <td class="tc-id-lbl">Valid Until</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val">{{ $validUntil }}</td>
                            </tr>
                        @else
                            <tr>
                                <td class="tc-id-lbl">Employee Id Number</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val tc-id-val-code">{{ $user->official_id ?? 'TC-ADM-2027-0001' }}</td>
                            </tr>
                            <tr>
                                <td class="tc-id-lbl">Designation / Role</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val">{{ $user->role_name }}</td>
                            </tr>
                            <tr>
                                <td class="tc-id-lbl">Office Location</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val">Central Administration HQ</td>
                            </tr>
                            <tr>
                                <td class="tc-id-lbl">Valid Thru</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val">{{ $validUntil }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            </div>

            <!-- Front Footer: Authorised Signature Centered in the Middle at Bottom -->
            <div class="tc-id-front-footer-centered">
                <img src="{{ asset('images/auth-signature.png') }}" 
                     alt="Authorised Signature" 
                     class="tc-id-sign-img">
                <div class="tc-id-sign-rule"></div>
                <div class="tc-id-sign-text">Authorised Signature</div>
            </div>
        </div>

        <!-- ========================================================
             BACK FACE (Unified Light Theme - Matching Color Palette)
             ======================================================== -->
        <div class="tc-idcard-face tc-idcard-face-back">
            <!-- Top & Bottom Institutional Accent Lines -->
            <div class="tc-id-accent-top"></div>
            <div class="tc-id-accent-bottom"></div>

            <!-- Matching Low-Opacity University Crest Watermark -->
            <svg class="tc-idcard-watermark" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="50" cy="50" r="46" stroke="#101C3A" stroke-width="2" stroke-dasharray="3 3"/>
                <circle cx="50" cy="50" r="40" stroke="#101C3A" stroke-width="1.5"/>
                <path d="M50 20L25 32L50 44L75 32L50 20Z" fill="#101C3A"/>
                <path d="M32 40V56C32 65 40 73 50 75C60 73 68 65 68 56V40L50 48L32 40Z" fill="#101C3A"/>
                <circle cx="50" cy="58" r="5" fill="#101C3A"/>
            </svg>

            <!-- Back Header: University Identity & Official Credential Badge -->
            <div class="tc-id-back-header">
                <div class="tc-id-brand-group">
                    <div class="tc-id-logo-emblem" style="width: 36px; height: 36px;">
                        <svg viewBox="0 0 36 36" width="22" height="22" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M18 3L4 9L18 15L32 9L18 3Z" fill="#2563EB"/>
                            <path d="M8 14V22C8 27.5 12.3 32 18 33C23.7 32 28 27.5 28 22V14L18 18.5L8 14Z" fill="#101C3A"/>
                            <circle cx="18" cy="21" r="3" fill="#10B981"/>
                        </svg>
                    </div>
                    <div class="tc-id-titles">
                        <div class="tc-id-title-main" style="font-size: 0.95rem;">TWIN CAMPUS</div>
                        <div class="tc-id-title-sub" style="font-size: 0.85rem;">UNIVERSITY</div>
                    </div>
                </div>

                <div class="tc-id-back-badge">Official Credential</div>
            </div>

            <!-- Terms & Conditions in Clean Dark Typography -->
            <div class="tc-id-back-rules">
                <p><strong>1.</strong> This credential remains official property of Twin Campus University. It is strictly non-transferable and must be presented on demand by university authorities.</p>
                <p><strong>2.</strong> Grants authorized cardholder campus facility access, digital library borrowing, and automated semester examination clearance.</p>
                <p><strong>3.</strong> If found, please return to: <strong>Office of the Registrar, Twin Campus Central HQ</strong> or deposit in any postal drop-box.</p>
            </div>

            <!-- Campus Emergency Contacts Box -->
            <div class="tc-id-back-contacts">
                <div><strong>Main Campus:</strong> Plot 12, Academic Avenue, Tech Park, Dhaka - 1230</div>
                <div style="margin-top: 2px;"><strong>Emergency Hotline:</strong> +880 (02) 987-6543 / 16222</div>
                <div style="margin-top: 2px;"><strong>Web Registry:</strong> www.twincampus.edu &bull; verify@twincampus.edu</div>
            </div>

            <!-- Central Verification QR Code Box -->
            <div class="tc-id-back-qr-wrap">
                <div class="tc-id-back-qr-card">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(72)->generate($verifyUrl) !!}
                </div>
                <div class="tc-id-back-qr-caption">
                    Scan with smartphone camera to verify identity online
                </div>
            </div>

            <!-- Barcode with Unique Card UUID -->
            <div class="tc-id-back-barcode-box">
                <div class="tc-id-barcode-lines"></div>
                <div class="tc-id-barcode-code">
                    {{ strtoupper(substr($card->card_uuid ?? $user->system_id, 0, 18)) }}
                </div>
            </div>
        </div>
    </div>

    <!-- Interactive Flip Action Pill -->
    <div style="text-align: center; margin-top: 1rem;">
        <button type="button" 
                @click="isFlipped = !isFlipped" 
                class="tc-btn tc-btn-outline tc-btn-sm" 
                style="border-radius: 20px; padding: 0.45rem 1.25rem; font-weight: 700; gap: 0.4rem; display: inline-flex; align-items: center; box-shadow: var(--shadow-sm); background: var(--bg-card); cursor: pointer;">
            <i data-lucide="rotate-cw" style="width: 14px; height: 14px;"></i>
            <span x-text="isFlipped ? 'Flip to Front Side (Profile)' : 'Flip to Back Side (University Info & QR)'">Flip to Back Side (University Info & QR)</span>
        </button>
    </div>
</div>
