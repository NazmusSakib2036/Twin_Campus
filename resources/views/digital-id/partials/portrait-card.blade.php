@php
    $profile = $user->active_profile;
    $verifyUrl = route('digital-id.verify-public', $card->qr_token);
@endphp

<div class="tc-portrait-card-container" x-data="{ isFlipped: false }">
    <!-- 3D Card Inner -->
    <div class="tc-portrait-card-inner" :class="{ 'is-flipped': isFlipped }" @click="isFlipped = !isFlipped" style="cursor: pointer;" title="Click card to flip between Front and Back">
        
        <!-- ================= FRONT SIDE ================= -->
        <div class="tc-portrait-side tc-portrait-front">
            <!-- Top-Left Corner Geometric Polygons (Reference Accent) -->
            <svg class="tc-geom-tl" viewBox="0 0 130 130" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Navy Outer Polygon -->
                <polygon points="0,0 130,0 0,90" fill="#101C3A"/>
                <!-- Royal Blue Middle Ribbon -->
                <polygon points="0,75 110,0 80,0 0,55" fill="#2563EB"/>
                <!-- Emerald Accent Ribbon -->
                <polygon points="0,95 70,0 50,0 0,75" fill="#10B981"/>
            </svg>

            <!-- Bottom-Right Corner Geometric Polygons -->
            <svg class="tc-geom-br" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Navy Base Polygon -->
                <polygon points="120,120 0,120 120,35" fill="#101C3A"/>
                <!-- Royal Blue Accent Ribbon -->
                <polygon points="120,50 15,120 40,120 120,70" fill="#2563EB"/>
                <!-- Emerald Accent Ribbon -->
                <polygon points="120,25 0,105 0,115 120,40" fill="#10B981"/>
            </svg>

            <!-- Front Content Overlay -->
            <div class="tc-card-front-content">
                <!-- Header: Emblem & University Titles -->
                <div class="tc-card-uni-header">
                    <div class="tc-card-uni-emblem">TC</div>
                    <div class="tc-card-uni-titles">
                        <div class="tc-card-uni-name-main">TWIN CAMPUS</div>
                        <div class="tc-card-uni-name-sub">UNIVERSITY</div>
                        <div class="tc-card-uni-motto">Knowledge & Innovation for Digital Future</div>
                    </div>
                </div>

                <!-- Center: Passport Photo -->
                <div class="tc-card-photo-wrapper">
                    @if($user->avatar_url)
                        <img src="{{ asset($user->avatar_url) }}" alt="{{ $user->name }}" class="tc-card-avatar">
                    @else
                        <div class="tc-card-avatar">
                            {{ strtoupper(substr($user->name, 0, 2)) }}
                        </div>
                    @endif
                </div>

                <!-- Identity: Name & Blood Group -->
                <div>
                    <div class="tc-card-holder-name">{{ $profile?->full_legal_name ?? $user->name }}</div>
                    
                    <div class="tc-card-blood-badge">
                        Blood Group: <span>{{ $profile?->blood_group ?? 'O+' }}</span>
                    </div>

                    <!-- Clean Aligned Details Table -->
                    <table class="tc-card-info-table">
                        @if($user->isStudent())
                            <tr>
                                <td class="tc-card-info-label">Student ID Number</td>
                                <td class="tc-card-info-colon">:</td>
                                <td class="tc-card-info-val val-code">{{ $user->official_id ?? 'TC-STU-2027-0001' }}</td>
                            </tr>
                            <tr>
                                <td class="tc-card-info-label">Semester Enrolled</td>
                                <td class="tc-card-info-colon">:</td>
                                <td class="tc-card-info-val">{{ $user->studentProfile?->admissionSemester?->name ?? 'Spring ' . date('Y') }}</td>
                            </tr>
                            <tr>
                                <td class="tc-card-info-label">Valid Until</td>
                                <td class="tc-card-info-colon">:</td>
                                <td class="tc-card-info-val">{{ $card->expiry_date?->format('F Y') ?? 'Fall 2031' }}</td>
                            </tr>
                            <tr>
                                <td class="tc-card-info-label">Program</td>
                                <td class="tc-card-info-colon">:</td>
                                <td class="tc-card-info-val">{{ $user->studentProfile?->program?->code ?? 'CSE' }}</td>
                            </tr>
                            <tr>
                                <td class="tc-card-info-label">Department</td>
                                <td class="tc-card-info-colon">:</td>
                                <td class="tc-card-info-val">{{ $user->studentProfile?->department?->name ?? 'Computer Science' }}</td>
                            </tr>
                        @elseif($user->isFaculty())
                            <tr>
                                <td class="tc-card-info-label">Faculty ID Number</td>
                                <td class="tc-card-info-colon">:</td>
                                <td class="tc-card-info-val val-code">{{ $user->official_id ?? 'TC-TCH-2027-0001' }}</td>
                            </tr>
                            <tr>
                                <td class="tc-card-info-label">Designation</td>
                                <td class="tc-card-info-colon">:</td>
                                <td class="tc-card-info-val">{{ $user->facultyProfile?->designation?->title ?? 'Faculty Member' }}</td>
                            </tr>
                            <tr>
                                <td class="tc-card-info-label">Department</td>
                                <td class="tc-card-info-colon">:</td>
                                <td class="tc-card-info-val">{{ $user->facultyProfile?->department?->name ?? 'Computer Science' }}</td>
                            </tr>
                            <tr>
                                <td class="tc-card-info-label">Session / Valid</td>
                                <td class="tc-card-info-colon">:</td>
                                <td class="tc-card-info-val">{{ $card->issue_date->format('Y') }} - {{ $card->expiry_date?->format('Y') ?? 'Indefinite' }}</td>
                            </tr>
                        @else
                            <tr>
                                <td class="tc-card-info-label">Employee ID Number</td>
                                <td class="tc-card-info-colon">:</td>
                                <td class="tc-card-info-val val-code">{{ $user->official_id ?? 'TC-ADM-2027-0001' }}</td>
                            </tr>
                            <tr>
                                <td class="tc-card-info-label">Designation / Role</td>
                                <td class="tc-card-info-colon">:</td>
                                <td class="tc-card-info-val">{{ $user->role_name }}</td>
                            </tr>
                            <tr>
                                <td class="tc-card-info-label">Office / Branch</td>
                                <td class="tc-card-info-colon">:</td>
                                <td class="tc-card-info-val">Central Administration HQ</td>
                            </tr>
                            <tr>
                                <td class="tc-card-info-label">Valid Thru</td>
                                <td class="tc-card-info-colon">:</td>
                                <td class="tc-card-info-val">{{ $card->expiry_date?->format('F Y') ?? 'Indefinite' }}</td>
                            </tr>
                        @endif
                    </table>
                </div>

                <!-- Front Footer: QR Code & Signature -->
                <div class="tc-card-front-footer">
                    <!-- Compact Front QR for Instant Scan -->
                    <div class="tc-card-mini-qr" title="Scan to verify online">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(48)->generate($verifyUrl) !!}
                    </div>

                    <!-- Digital Authorised Signature -->
                    <div class="tc-card-sign-box">
                        <div class="tc-card-sign-img">T. Alam</div>
                        <div class="tc-card-sign-line"></div>
                        <div class="tc-card-sign-label">Authorised Signature</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= BACK SIDE ================= -->
        <div class="tc-portrait-side tc-portrait-back">
            <!-- Simulated Security Magnetic Stripe -->
            <div class="tc-card-back-magstrip"></div>

            <div class="tc-card-back-content">
                <div>
                    <div class="tc-card-back-title">
                        Twin Campus University &bull; Institutional Credential
                    </div>

                    <!-- Terms & Conditions -->
                    <div class="tc-card-back-terms">
                        <p>1. This card is the official property of Twin Campus University. It is strictly non-transferable and must be presented on demand by university authorities.</p>
                        <p>2. The cardholder is granted full campus access, electronic library borrowing, and automated exam hall clearance.</p>
                        <p>3. If found, please return to: <strong>Office of the Registrar, Twin Campus Central HQ</strong> or drop into any institutional post box.</p>
                    </div>

                    <!-- Campus Contacts & Helpline -->
                    <div class="tc-card-back-contacts">
                        <div><strong>Tech Campus:</strong> Plot 12, Academic Avenue, Tech Park, Dhaka - 1230</div>
                        <div style="margin-top: 3px;"><strong>Hotline / Emergency:</strong> +880 (02) 987-6543 / 16222</div>
                        <div style="margin-top: 3px;"><strong>Web Registry:</strong> www.twincampus.edu &bull; info@twincampus.edu</div>
                    </div>
                </div>

                <!-- Centered Public Verification QR Box -->
                <div class="tc-card-back-qr-box">
                    <div style="background: #FFFFFF; display: inline-block; padding: 6px; border-radius: 8px;">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(80)->generate($verifyUrl) !!}
                    </div>
                    <div style="font-size: 0.65rem; color: #94A3B8; margin-top: 4px;">
                        Scan QR with smartphone to verify identity online
                    </div>
                </div>

                <!-- Simulated Barcode Strip -->
                <div class="tc-card-back-barcode">
                    <div class="tc-card-barcode-lines"></div>
                    <div class="tc-card-barcode-text">
                        {{ strtoupper(substr($card->card_uuid ?? $user->system_id, 0, 18)) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Flip Hint & Interactive Button -->
    <div style="text-align: center; margin-top: 1rem;">
        <button type="button" @click="isFlipped = !isFlipped" class="tc-btn tc-btn-outline tc-btn-sm" style="border-radius: 20px; padding: 0.45rem 1.25rem; font-weight: 700; gap: 0.4rem; display: inline-flex; align-items: center; box-shadow: var(--shadow-sm);">
            <i data-lucide="rotate-cw" style="width: 14px; height: 14px;"></i>
            <span x-text="isFlipped ? 'Flip to Front Side (Profile)' : 'Flip to Back Side (University Info & QR)'"></span>
        </button>
    </div>
</div>

