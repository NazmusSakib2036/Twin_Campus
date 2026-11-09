@php
    $profile = $user->active_profile;
    $verifyUrl = route('digital-id.verify-public', $card->qr_token);
    $bloodGroup = $profile?->blood_group ?? 'O+';
    $studentIdNum = $user->official_id ?? ($user->system_id ?? '41240102036');
    $semesterEnrolled = $user->studentProfile?->admissionSemester?->name ?? 'Spring 2026';
    $validUntil = $card->expiry_date ? $card->expiry_date->format('F Y') : 'Fall 2030';

    // Resolve Program Short Name:
    // Regular Day Shift -> CSE, EEE, BBA, etc.
    // Diploma Holder / Evening Shift -> ECSE, EEEE, etc.
    $category = strtolower($user->studentProfile?->student_category ?? '');
    $isDiploma = in_array($category, ['diploma', 'evening', 'diploma_holder']) 
        || str_contains($category, 'diploma') 
        || str_contains($category, 'evening');

    $rawCode = strtoupper(trim($user->studentProfile?->program?->code ?? ($user->studentProfile?->department?->code ?? '')));
    $progName = strtoupper(trim($user->studentProfile?->program?->name ?? ''));

    if (str_contains($rawCode, 'CSE') || str_contains($progName, 'COMPUTER SCIENCE')) {
        $programShort = $isDiploma ? 'ECSE' : 'CSE';
    } elseif (str_contains($rawCode, 'EEE') || str_contains($progName, 'ELECTRICAL')) {
        $programShort = $isDiploma ? 'EEEE' : 'EEE';
    } elseif (str_contains($rawCode, 'BBA') || str_contains($progName, 'BUSINESS ADMINISTRATION')) {
        $programShort = 'BBA';
    } elseif (str_contains($rawCode, 'LLB') || str_contains($progName, 'LAW')) {
        $programShort = 'LLB';
    } elseif (str_contains($rawCode, 'ENG') || str_contains($progName, 'ENGLISH')) {
        $programShort = 'BA (ENG)';
    } elseif (!empty($rawCode)) {
        $clean = preg_replace('/^(BSC|MSC|B|M)\s*/', '', $rawCode);
        $programShort = $clean ?: $rawCode;
        if ($isDiploma && !str_starts_with($programShort, 'E')) {
            $programShort = 'E' . $programShort;
        }
    } else {
        $programShort = $isDiploma ? 'ECSE' : 'CSE';
    }

    // Embed authentic signature as Base64 Data URI to guarantee 100% reliable instant rendering
    $sigPath = public_path('images/auth-signature.png');
    $sigDataUri = file_exists($sigPath) 
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($sigPath)) 
        : asset('images/auth-signature.png');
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

/* Top & Bottom Institutional Accent Bands */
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
   FRONT FACE (Generous Top Gap, Clean Rounded Photo, Spacious)
   ========================================================= */
.tc-idcard-face-front {
    color: #0F172A;
    z-index: 2;
    transform: rotateY(0deg);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 36px 20px 22px;
}

/* Front Header: Centered Brand Group with prominent top gap */
.tc-id-front-header {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding-bottom: 10px;
    border-bottom: 1.5px solid #E2E8F0;
    margin-top: 4px;
}

.tc-id-brand-group {
    display: flex;
    align-items: center;
    gap: 12px;
}

.tc-id-logo-emblem {
    width: 44px;
    height: 44px;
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
    text-align: left;
}

.tc-id-title-main {
    font-size: 1.15rem;
    font-weight: 900;
    letter-spacing: -0.3px;
    color: #101C3A;
    text-transform: uppercase;
}

.tc-id-title-sub {
    font-size: 1.02rem;
    font-weight: 800;
    letter-spacing: 0.5px;
    color: #2563EB;
    text-transform: uppercase;
}

.tc-id-motto {
    font-size: 0.6rem;
    font-weight: 600;
    color: #059669;
    letter-spacing: 0.2px;
    margin-top: 2px;
}

/* Photo Section: Clean Rounded Rectangle (as in User's Screenshot media_1794251712219_2c1c0b17) */
.tc-id-photo-area {
    position: relative;
    z-index: 2;
    text-align: center;
    margin: 8px auto 0;
    display: flex;
    justify-content: center;
}

.tc-id-photo-img {
    width: 116px;
    height: 138px;
    border-radius: 14px;
    object-fit: cover;
    object-position: top center;
    border: 3px solid #FFFFFF;
    box-shadow: 0 6px 18px rgba(16, 28, 58, 0.16), 0 0 0 1px rgba(16, 28, 58, 0.08);
    display: block;
    margin: 0 auto;
    background: #F8FAFC;
}

.tc-id-photo-placeholder {
    width: 116px;
    height: 138px;
    border-radius: 14px;
    border: 3px solid #FFFFFF;
    box-shadow: 0 6px 18px rgba(16, 28, 58, 0.16), 0 0 0 1px rgba(16, 28, 58, 0.08);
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
    margin: 2px 0 8px;
}

/* Details Table (No Department row, Clean 4 Rows) */
.tc-id-details-box {
    position: relative;
    z-index: 2;
    width: 94%;
    margin: 0 auto;
}

.tc-id-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.8rem;
    line-height: 1.5;
}

.tc-id-table td {
    padding: 2px 0;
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

/* Front Footer: Centered Authorised Signature with Generous Bottom Gap */
.tc-id-front-footer-centered {
    position: relative;
    z-index: 2;
    text-align: center;
    margin: 6px auto 0 auto;
    width: 100%;
}

.tc-id-sign-img {
    height: 38px;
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
    margin: 2px auto 4px auto;
}

.tc-id-sign-text {
    font-size: 0.66rem;
    font-weight: 800;
    color: #334155;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}

/* =========================================================
   BACK FACE (Notice above QR, QR above Address - Matched to media_1794252597322_bd3d467d)
   ========================================================= */
.tc-idcard-face-back {
    color: #0F172A;
    transform: rotateY(180deg);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 36px 20px 22px;
}

.tc-id-back-header {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 10px;
    border-bottom: 1.5px solid #E2E8F0;
    margin-top: 4px;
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

/* Short One-Line Notice in Upper Section (Right below Header Divider as marked in media_1794252597322_bd3d467d) */
.tc-id-back-notice {
    position: relative;
    z-index: 2;
    font-size: 0.76rem;
    font-weight: 800;
    color: #101C3A;
    text-align: center;
    letter-spacing: 0.3px;
    margin: 12px 0 6px;
    text-transform: uppercase;
}

/* Verification QR Code in Middle Section (Directly below Notice as marked in media_1794252597322_bd3d467d) */
.tc-id-back-qr-wrap {
    position: relative;
    z-index: 2;
    text-align: center;
    margin: 6px 0 10px;
}

.tc-id-back-qr-card {
    background: #FFFFFF;
    display: inline-block;
    padding: 7px;
    border-radius: 8px;
    border: 1px solid #CBD5E1;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
    line-height: 0;
}

.tc-id-back-qr-caption {
    font-size: 0.64rem;
    font-weight: 600;
    color: #64748B;
    margin-top: 4px;
}

/* Address Box in Lower Section (Directly below QR code) */
.tc-id-back-contacts {
    position: relative;
    z-index: 2;
    font-size: 0.68rem;
    line-height: 1.45;
    color: #475569;
    background: #F8FAFC;
    padding: 9px 12px;
    border-radius: 8px;
    border: 1px solid #E2E8F0;
    margin: 4px 0 8px;
}

.tc-id-back-contacts strong {
    color: #101C3A;
}

.tc-id-back-barcode-box {
    position: relative;
    z-index: 2;
    text-align: center;
    padding-top: 6px;
    border-top: 1px solid #E2E8F0;
}

.tc-id-barcode-lines {
    height: 18px;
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
             FRONT FACE (Generous Top Gap, Clean Rounded Photo, Spacious)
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

            <!-- Front Header: Centered Brand Group with prominent top gap -->
            <div class="tc-id-front-header">
                <div class="tc-id-brand-group">
                    <div class="tc-id-logo-emblem">
                        <svg viewBox="0 0 36 36" width="28" height="28" fill="none" xmlns="http://www.w3.org/2000/svg">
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
            </div>

            <!-- Student Photograph: Clean Rounded Frame as Requested in media_1794251712219_2c1c0b17 -->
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

                <!-- Aligned Details Table (No Department row, Clean Professional Format) -->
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
                                <td class="tc-id-val tc-id-val-code" style="color: #2563EB;">{{ $programShort }}</td>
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
                                <td class="tc-id-lbl">Academic Discipline</td>
                                <td class="tc-id-sep">:</td>
                                <td class="tc-id-val">{{ $user->facultyProfile?->department?->code ?? 'CSE' }}</td>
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

            <!-- Front Footer: Authorised Signature Centered in the Middle at Bottom with Generous Gap -->
            <div class="tc-id-front-footer-centered">
                <img src="{{ $sigDataUri }}" 
                     alt="Authorised Signature" 
                     class="tc-id-sign-img">
                <div class="tc-id-sign-rule"></div>
                <div class="tc-id-sign-text">Authorised Signature</div>
            </div>
        </div>

        <!-- ========================================================
             BACK FACE (Notice first, then QR code, then Address - Matched to media_1794252597322_bd3d467d)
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

            <!-- Back Header: University Identity & Official Credential Badge with prominent top gap -->
            <div class="tc-id-back-header">
                <div class="tc-id-brand-group">
                    <div class="tc-id-logo-emblem" style="width: 38px; height: 38px;">
                        <svg viewBox="0 0 36 36" width="22" height="22" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M18 3L4 9L18 15L32 9L18 3Z" fill="#2563EB"/>
                            <path d="M8 14V22C8 27.5 12.3 32 18 33C23.7 32 28 27.5 28 22V14L18 18.5L8 14Z" fill="#101C3A"/>
                            <circle cx="18" cy="21" r="3" fill="#10B981"/>
                        </svg>
                    </div>
                    <div class="tc-id-titles">
                        <div class="tc-id-title-main" style="font-size: 1rem;">TWIN CAMPUS</div>
                        <div class="tc-id-title-sub" style="font-size: 0.9rem;">UNIVERSITY</div>
                    </div>
                </div>

                <div class="tc-id-back-badge">Official Credential</div>
            </div>

            <!-- Clean One-Line Return Notice (Positioned at the upper red box location right below header) -->
            <div class="tc-id-back-notice">
                If Lost Return to the Address Below
            </div>

            <!-- Central Verification QR Code (Positioned at the middle red box location directly below notice) -->
            <div class="tc-id-back-qr-wrap">
                <div class="tc-id-back-qr-card">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(74)->generate($verifyUrl) !!}
                </div>
                <div class="tc-id-back-qr-caption">
                    Scan with smartphone camera to verify identity online
                </div>
            </div>

            <!-- Campus Emergency Contacts Box (Positioned directly below the QR code) -->
            <div class="tc-id-back-contacts">
                <div><strong>Main Campus:</strong> Plot 12, Academic Avenue, Tech Park, Dhaka - 1230</div>
                <div style="margin-top: 3px;"><strong>Emergency Hotline:</strong> +880 (02) 987-6543 / 16222</div>
                <div style="margin-top: 3px;"><strong>Web Registry:</strong> www.twincampus.edu &bull; verify@twincampus.edu</div>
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
