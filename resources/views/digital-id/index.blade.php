@extends('layouts.app')

@section('title', 'Official Digital ID Card')

@section('content')
<div style="max-width: 850px; margin: 0 auto; display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Title & Action Buttons -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Official Digital Identity Card
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Official ISO/IEC Vertical Credential &bull; Cryptographically verifiable via QR code &bull; Front & Back
            </p>
        </div>

        @if($card && $user->official_id)
            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <a href="{{ route('digital-id.download') }}" class="tc-btn tc-btn-primary">
                    <i data-lucide="download" style="width: 16px; height: 16px;"></i> Download Official PDF
                </a>
                <a href="{{ route('digital-id.verify-public', $card->qr_token) }}" target="_blank" class="tc-btn tc-btn-outline">
                    <i data-lucide="external-link" style="width: 16px; height: 16px;"></i> Open Public ID Checker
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
        <!-- Professional Vertical Portrait ID Card (Front & Back Interactive 3D Flip) -->
        @include('digital-id.partials.portrait-card', ['user' => $user, 'card' => $card])

        <!-- Verification Guarantee Card -->
        <div class="tc-card">
            <div class="tc-card-body" style="font-size: 0.85rem; color: var(--text-muted); display: flex; align-items: flex-start; gap: 0.75rem;">
                <i data-lucide="shield-check" style="width: 20px; height: 20px; color: var(--accent-success); flex-shrink: 0; margin-top: 2px;"></i>
                <div>
                    <strong>Cryptographic Identity Verification:</strong> This official ID card is registered in the Twin Campus University Master Identity Registry under Token <code style="font-family: monospace; background: var(--bg-card-hover); padding: 2px 6px; border-radius: 4px; color: var(--primary);">{{ substr($card->qr_token, 0, 18) }}...</code>. Scanning either the front or back QR code with any smartphone will instantly display the live verified online public ID card.
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
