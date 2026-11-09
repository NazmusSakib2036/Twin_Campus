@extends('layouts.auth')

@section('title', 'Face Verification Login')

@section('content')
<div style="max-width: 520px; width: 100%;">
    <div class="tc-card" style="box-shadow: var(--shadow-xl); border-radius: 18px; border: 1px solid var(--border-subtle); background: var(--bg-card);">
        <div class="tc-card-body" style="padding: 2.25rem;">
            <!-- Header Branding -->
            <div style="text-align: center; margin-bottom: 1.5rem;">
                <div style="width: 54px; height: 54px; border-radius: 50%; background: rgba(37, 99, 235, 0.12); color: var(--primary); display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                    <i data-lucide="scan-face" style="width: 30px; height: 30px;"></i>
                </div>
                <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">Biometric Face Login</h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.35rem;">
                    Institutional identity verification using consent-based facial descriptors
                </p>
            </div>

            <!-- Live Status Alert Banner -->
            <div id="face-alert" class="tc-alert tc-alert-info" style="display: none; margin-bottom: 1rem;">
                <i data-lucide="info" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
                <div id="face-alert-text" style="font-size: 0.825rem; font-weight: 600;"></div>
            </div>

            <!-- Optional Account Identifier -->
            <div class="tc-form-group" style="margin-bottom: 1.25rem;">
                <label class="tc-label" style="display: flex; justify-content: space-between; align-items: center;">
                    <span>Account Email or System ID <small style="color: var(--text-muted); font-weight: normal;">(Optional)</small></span>
                    <span style="font-size: 0.72rem; color: var(--primary);">Instant 1:1 Match</span>
                </label>
                <input type="text" id="face-email-hint" class="tc-input" placeholder="e.g. admin@twincampus.edu or leave empty for auto-search">
                <span style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.25rem; display: block;">
                    Leave blank to auto-identify your enrolled face across all university accounts.
                </span>
            </div>

            <!-- Live Camera Viewport Container -->
            <div style="position: relative; width: 100%; height: 320px; background: #0B1220; border-radius: 16px; overflow: hidden; margin-bottom: 1.25rem; border: 2px solid var(--border-subtle); display: flex; align-items: center; justify-content: center; box-shadow: inset 0 0 40px rgba(0, 0, 0, 0.8);">
                <video id="face-camera-video" autoplay playsinline muted style="width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1);"></video>

                <!-- Biometric Positioning Oval & Laser Reticle -->
                <div style="position: absolute; width: 190px; height: 240px; border: 2px dashed rgba(59, 130, 246, 0.8); border-radius: 50%; pointer-events: none; box-shadow: 0 0 0 9999px rgba(11, 18, 32, 0.5); display: flex; align-items: center; justify-content: center;">
                    <div id="scanning-radar" style="width: 100%; height: 2px; background: #3B82F6; box-shadow: 0 0 10px #3B82F6; animation: radarScan 2s infinite ease-in-out;"></div>
                </div>

                <div id="camera-loading-overlay" style="position: absolute; inset: 0; background: rgba(11, 18, 32, 0.92); display: flex; flex-direction: column; align-items: center; justify-content: center; color: white;">
                    <i data-lucide="camera" style="width: 36px; height: 36px; color: var(--primary); margin-bottom: 0.5rem;"></i>
                    <span style="font-size: 0.85rem; font-weight: 700;">Starting Live Camera...</span>
                    <span style="font-size: 0.75rem; color: #94A3B8; margin-top: 0.25rem;">Please allow camera permission when prompted</span>
                </div>
            </div>

            <!-- Actions -->
            <div style="display: flex; gap: 0.75rem;">
                <button type="button" id="btn-scan-face" class="tc-btn tc-btn-primary" style="flex: 1; padding: 0.85rem; justify-content: center; font-size: 0.95rem; font-weight: 800;">
                    <i data-lucide="scan" style="width: 20px; height: 20px;"></i>
                    Verify & Sign In with Face
                </button>
            </div>

            <!-- Password Login Fallback -->
            <div style="margin-top: 1.5rem; text-align: center; padding-top: 1.25rem; border-top: 1px solid var(--border-subtle);">
                <a href="{{ route('login') }}" class="tc-btn tc-btn-outline" style="width: 100%; justify-content: center; font-size: 0.85rem;">
                    <i data-lucide="key" style="width: 16px; height: 16px;"></i>
                    Switch to Standard Password Login
                </a>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes radarScan {
    0% { transform: translateY(-100px); opacity: 0.3; }
    50% { opacity: 1; }
    100% { transform: translateY(100px); opacity: 0.3; }
}
</style>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', async () => {
        const video = document.getElementById('face-camera-video');
        const overlay = document.getElementById('camera-loading-overlay');
        const alertBox = document.getElementById('face-alert');
        const alertText = document.getElementById('face-alert-text');
        const scanBtn = document.getElementById('btn-scan-face');
        const emailHint = document.getElementById('face-email-hint');

        // Start Camera Stream automatically
        const started = await window.TwinCampusFaceAuth.startCamera('face-camera-video');
        if (started) {
            overlay.style.display = 'none';
        } else {
            overlay.innerHTML = `
                <div style="text-align: center; padding: 1.5rem;">
                    <i data-lucide="camera-off" style="width: 36px; height: 36px; color: var(--accent-danger); margin-bottom: 0.5rem;"></i>
                    <div style="font-size: 0.9rem; font-weight: 700; color: #FFFFFF;">Camera Access Unavailable</div>
                    <div style="font-size: 0.75rem; color: #94A3B8; margin-top: 0.35rem; max-width: 260px;">Please enable camera permission in your browser or switch to password sign-in.</div>
                </div>
            `;
            if (window.lucide) window.lucide.createIcons();
            scanBtn.disabled = true;
        }

        scanBtn.addEventListener('click', async () => {
            scanBtn.disabled = true;
            scanBtn.innerHTML = `<i data-lucide="loader-2" style="width: 18px; height: 18px;" class="animate-spin"></i> Analyzing Face & Liveness...`;
            if (window.lucide) window.lucide.createIcons();

            alertBox.style.display = 'none';

            // Capture 2 rapid frames for anti-spoof liveness
            const frame1 = window.TwinCampusFaceAuth.captureFrame('face-camera-video');
            await new Promise(r => setTimeout(r, 120));
            const frame2 = window.TwinCampusFaceAuth.captureFrame('face-camera-video');

            const liveness = window.TwinCampusFaceAuth.measureLiveness(frame1, frame2);
            const descriptor = window.TwinCampusFaceAuth.extractFaceDescriptor(frame2 || frame1);
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            try {
                const response = await fetch('{{ route("face-login") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        embedding: JSON.stringify(descriptor),
                        liveness_score: liveness,
                        email_hint: emailHint.value ? emailHint.value.trim() : null
                    })
                });

                const data = await response.json();

                if (data.success) {
                    alertBox.className = 'tc-alert tc-alert-success';
                    alertText.innerText = '✓ Biometric identity verified! Redirecting to dashboard...';
                    alertBox.style.display = 'flex';
                    window.TwinCampusFaceAuth.stopCamera();
                    setTimeout(() => {
                        window.location.href = data.redirect_url;
                    }, 800);
                } else {
                    alertBox.className = 'tc-alert tc-alert-danger';
                    alertText.innerText = data.message || 'Face verification failed. Please try again.';
                    alertBox.style.display = 'flex';
                    scanBtn.disabled = false;
                    scanBtn.innerHTML = `<i data-lucide="scan" style="width: 18px; height: 18px;"></i> Try Again`;
                }
            } catch (err) {
                alertBox.className = 'tc-alert tc-alert-danger';
                alertText.innerText = 'Network error during biometric verification. Please try again or use password login.';
                alertBox.style.display = 'flex';
                scanBtn.disabled = false;
                scanBtn.innerHTML = `<i data-lucide="scan" style="width: 18px; height: 18px;"></i> Try Again`;
            }
            if (window.lucide) window.lucide.createIcons();
        });
    });
</script>
@endpush
@endsection
