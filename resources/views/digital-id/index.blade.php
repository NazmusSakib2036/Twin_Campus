@extends('layouts.app')

@section('title', 'Official Digital ID Card')

@section('content')
<div style="max-width: 800px; margin: 0 auto; display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Title & Download Buttons -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Official Digital Identity Card
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Issued by University Registrar &bull; Cryptographically verifiable via QR code
            </p>
        </div>

        @if($card && $user->official_id)
            <div style="display: flex; gap: 0.75rem;">
                <a href="{{ route('digital-id.download') }}" class="tc-btn tc-btn-primary">
                    <i data-lucide="download" style="width: 16px; height: 16px;"></i> Download Official PDF
                </a>
                <a href="{{ route('digital-id.verify-public', $card->qr_token) }}" target="_blank" class="tc-btn tc-btn-outline">
                    <i data-lucide="external-link" style="width: 16px; height: 16px;"></i> Test Public QR Link
                </a>
            </div>
        @endif
    </div>

    @if(!$card || !$user->official_id)
        <!-- Warning when not verified yet -->
        <div class="tc-card">
            <div class="tc-card-body" style="text-align: center; padding: 3.5rem 2rem;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: var(--accent-warning-bg); color: var(--accent-warning); display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem;">
                    <i data-lucide="credit-card" style="width: 32px; height: 32px;"></i>
                </div>
                <h2 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 0.5rem;">Digital ID Card Not Issued Yet</h2>
                <p style="color: var(--text-muted); font-size: 0.875rem; max-width: 520px; margin: 0 auto 1.5rem; line-height: 1.5;">
                    Under the institutional policy, Official IDs and Digital Identity Cards are generated automatically <strong>after your profile information and documents are reviewed and approved</strong> by the University Administrator.
                </p>
                @if($user->profile_completion_status !== 'submitted')
                    <a href="{{ route('profile.edit') }}" class="tc-btn tc-btn-primary">
                        <i data-lucide="file-edit" style="width: 16px; height: 16px;"></i> Complete Profile for Approval &rarr;
                    </a>
                @else
                    <span class="tc-badge tc-badge-info" style="font-size: 0.85rem; padding: 0.5rem 1rem;">
                        <i data-lucide="clock" style="width: 16px; height: 16px;"></i> Profile Queued for Administrator Review
                    </span>
                @endif
            </div>
        </div>
    @else
        <!-- ID Card Presentation Widget -->
        <div class="tc-id-card-wrapper" x-data="{ isFlipped: false }">
            <div class="tc-id-card tc-id-card-{{ $user->account_type }}">
                <!-- Card Header -->
                <div class="tc-id-card-header">
                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                        <div class="tc-brand-logo" style="width: 32px; height: 32px; font-size: 0.9rem;">TC</div>
                        <div>
                            <div style="font-weight: 800; font-size: 0.85rem; letter-spacing: -0.2px;">TWIN CAMPUS UNIVERSITY</div>
                            <div style="font-size: 0.65rem; color: #93C5FD; text-transform: uppercase; letter-spacing: 0.8px;">
                                {{ ucfirst($user->account_type) }} Identity Credential
                            </div>
                        </div>
                    </div>
                    <div style="text-align: right;">
                        <span class="tc-badge" style="background: rgba(16, 185, 129, 0.2); color: #34D399; border: 1px solid rgba(52, 211, 153, 0.4); font-size: 0.65rem;">
                            ACTIVE
                        </span>
                    </div>
                </div>

                <!-- Card Body -->
                <div class="tc-id-card-content">
                    <!-- Photo -->
                    <div>
                        <div class="tc-id-photo" style="display: flex; align-items: center; justify-content: center; font-size: 2.2rem; font-weight: 800; color: #93C5FD; background: #0E1626; overflow: hidden;">
                            @if($user->avatar_url)
                                <img src="{{ asset($user->avatar_url) }}" alt="{{ $user->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                            @else
                                {{ strtoupper(substr($user->name, 0, 2)) }}
                            @endif
                        </div>
                    </div>

                    <!-- Details -->
                    <div class="tc-id-details">
                        <div class="tc-id-name">{{ $user->name }}</div>
                        <div class="tc-id-code">{{ $user->official_id }}</div>

                        <div style="margin-top: 0.75rem; font-size: 0.75rem; color: #CBD5E1; line-height: 1.4;">
                            @if($user->isStudent())
                                <div><strong>Program:</strong> {{ $user->studentProfile?->program->code ?? 'BSCSE' }}</div>
                                <div><strong>Dept:</strong> {{ $user->studentProfile?->department->name ?? 'Computer Science' }}</div>
                                <div><strong>Session:</strong> {{ \App\Models\SystemSetting::get('academic_year', '2027') }}</div>
                            @elseif($user->isFaculty())
                                <div><strong>Designation:</strong> {{ $user->facultyProfile?->designation->title ?? 'Faculty Member' }}</div>
                                <div><strong>Dept:</strong> {{ $user->facultyProfile?->department->name ?? 'Computer Science' }}</div>
                            @elseif($user->account_type === 'admin')
                                <div><strong>Designation:</strong> {{ $user->roles->first()?->name ?? 'University Administrator' }}</div>
                                <div><strong>Office:</strong> Central University Administration</div>
                            @else
                                <div><strong>Designation:</strong> {{ $user->staffProfile?->designation->title ?? 'Staff Member' }}</div>
                                <div><strong>Dept:</strong> {{ $user->staffProfile?->department->name ?? 'Administration' }}</div>
                            @endif
                        </div>

                        <!-- Verification QR Code -->
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 1rem;">
                            <div class="tc-id-qr-box">
                                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(64)->generate(route('digital-id.verify-public', $card->qr_token)) !!}
                            </div>
                            <div style="text-align: right; font-size: 0.65rem; color: #94A3B8;">
                                <div>Issued: <strong>{{ $card->issue_date->format('M Y') }}</strong></div>
                                <div>Valid Thru: <strong>{{ $card->expiry_date?->format('M Y') ?? 'Indefinite' }}</strong></div>
                                <div style="font-family: monospace; font-size: 0.55rem; color: #64748B; margin-top: 2px;">{{ substr($card->card_uuid, 0, 8) }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hologram Security Bar Strip -->
                <div style="height: 6px; width: 100%; margin-top: 1.25rem; border-radius: 3px; background: linear-gradient(90deg, #F59E0B, #EC4899, #3B82F6, #10B981, #F59E0B); opacity: 0.85;"></div>
            </div>
        </div>

        <!-- Verification Guarantee Card -->
        <div class="tc-card">
            <div class="tc-card-body" style="font-size: 0.85rem; color: var(--text-muted); display: flex; align-items: flex-start; gap: 0.75rem;">
                <i data-lucide="shield-check" style="width: 20px; height: 20px; color: var(--accent-success); flex-shrink: 0;"></i>
                <div>
                    <strong>Institutional Verification Guarantee:</strong> This card is backed by digital certificate token <code style="font-family: monospace; background: var(--bg-card-hover); padding: 2px 6px; border-radius: 4px;">{{ substr($card->qr_token, 0, 16) }}...</code>. Security officers and academic staff can scan the QR code using any camera to verify current registration standing and authenticity without storing sensitive biometric records.
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

