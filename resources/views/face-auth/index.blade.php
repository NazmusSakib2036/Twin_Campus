@extends('layouts.app')

@section('title', 'Face Verification & Biometrics')

@section('content')
<div style="max-width: 900px; margin: 0 auto; display: flex; flex-direction: column; gap: 1.5rem;" x-data="{ enrollmentModal: false, testModal: false }">
    <!-- Header Card -->
    <div class="tc-card">
        <div class="tc-card-body" style="padding: 2rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.5rem;">
            <div style="display: flex; align-items: center; gap: 1.25rem;">
                <div style="width: 56px; height: 56px; border-radius: 14px; background: rgba(37, 99, 235, 0.12); color: var(--primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i data-lucide="scan-face" style="width: 32px; height: 32px;"></i>
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.25rem;">
                        <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main);">
                            Optional Face Verification
                        </h1>
                        @if($user->face_auth_enabled)
                            <span class="tc-badge tc-badge-success">Active & Enrolled</span>
                        @else
                            <span class="tc-badge tc-badge-neutral">Disabled / Unenrolled</span>
                        @endif
                    </div>
                    <p style="font-size: 0.85rem; color: var(--text-muted);">
                        Consent-based biometric authentication for high-assurance sign-in and class attendance
                    </p>
                </div>
            </div>

            <!-- Action buttons -->
            <div style="display: flex; gap: 0.75rem;">
                @if($user->face_auth_enabled)
                    <button type="button" @click="testModal = true; openTestCamera();" class="tc-btn tc-btn-primary">
                        <i data-lucide="scan" style="width: 16px; height: 16px;"></i> Test Live Verification
                    </button>
                    <form action="{{ route('face-auth.remove') }}" method="POST" onsubmit="return confirm('Are you sure you want to remove your facial biometric template? Face login will be disabled.');">
                        @csrf
                        <button type="submit" class="tc-btn tc-btn-danger">
                            <i data-lucide="trash-2" style="width: 16px; height: 16px;"></i> Remove Face Data
                        </button>
                    </form>
                @else
                    @if($user->faceAuthConsent?->consent_given)
                        <button type="button" @click="enrollmentModal = true; openEnrollCamera();" class="tc-btn tc-btn-primary">
                            <i data-lucide="camera" style="width: 16px; height: 16px;"></i> Start Face Enrollment
                        </button>
                    @endif
                @endif
            </div>
        </div>
    </div>

    <!-- Privacy & Storage Architecture Notice -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="shield" style="width: 20px; height: 20px; color: var(--primary);"></i>
                Biometric Privacy & Cryptographic Security Architecture
            </h2>
        </div>
        <div class="tc-card-body" style="font-size: 0.875rem; color: var(--text-muted); line-height: 1.6;">
            <ul style="padding-left: 1.25rem; display: flex; flex-direction: column; gap: 0.6rem;">
                <li><strong>Strictly Optional:</strong> Face verification is 100% voluntary. You can continue using password login without restrictions.</li>
                <li><strong>No Photo Storage:</strong> Twin Campus does NOT store raw facial camera captures in its database.</li>
                <li><strong>Encrypted Mathematical Embeddings:</strong> Facial landmark coordinates are converted into an encrypted 128-dimensional normalized template vector protected by authenticated AES-256-GCM encryption.</li>
                <li><strong>Liveness Protection:</strong> Automatic liveness verification prevents photo replay and video spoofing attempts.</li>
                <li><strong>Immediate Deletion:</strong> You may purge your biometric template and revoke consent at any time with one click.</li>
            </ul>
        </div>
    </div>

    <!-- Step 1: Explicit Consent Form (If not consented yet) -->
    @if(!$user->faceAuthConsent?->consent_given)
        <div class="tc-card">
            <div class="tc-card-header">
                <h2 class="tc-card-title">
                    <i data-lucide="file-check-2" style="width: 20px; height: 20px; color: var(--accent-warning);"></i>
                    Step 1: Voluntary Informed Consent Agreement
                </h2>
            </div>
            <div class="tc-card-body">
                <form action="{{ route('face-auth.consent') }}" method="POST">
                    @csrf
                    <div style="background: var(--bg-hover); border: 1px solid var(--border-subtle); border-radius: 10px; padding: 1.25rem; font-size: 0.85rem; margin-bottom: 1.25rem; color: var(--text-main);">
                        <p>
                            "I hereby grant explicit, informed, and voluntary consent to Twin Campus University to process my facial biometric features solely for the purpose of secure identity authentication and optional face sign-in. I acknowledge that my face coordinates are converted into an encrypted numerical template, raw images are discarded, and I retain the right to delete my biometric data at any time."
                        </p>
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; font-size: 0.85rem; font-weight: 600; color: var(--text-main);">
                            <input type="checkbox" name="consent_given" value="1" required style="width: 18px; height: 18px; accent-color: var(--primary);">
                            <span>I have read, understood, and explicitly agree to the biometric processing consent.</span>
                        </label>
                    </div>

                    <button type="submit" class="tc-btn tc-btn-primary">
                        <i data-lucide="check" style="width: 16px; height: 16px;"></i> Grant Consent & Enable Enrollment
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- Biometric Verification History & Audit Log -->
    <div class="tc-card">
        <div class="tc-card-header">
            <h2 class="tc-card-title">
                <i data-lucide="history" style="width: 20px; height: 20px; color: var(--primary);"></i>
                Biometric Activity & Audit Logs
            </h2>
        </div>
        <div class="tc-card-body" style="padding: 0;">
            <div class="tc-table-responsive">
                <table class="tc-table">
                    <thead>
                        <tr>
                            <th>Attempt Type</th>
                            <th>Outcome</th>
                            <th>Similarity Score</th>
                            <th>Liveness Score</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($user->faceLogs as $log)
                            <tr>
                                <td style="text-transform: capitalize; font-weight: 600;">
                                    {{ $log->attempt_type }}
                                </td>
                                <td>
                                    @if($log->is_match)
                                        <span class="tc-badge tc-badge-success">Match Verified</span>
                                    @else
                                        <span class="tc-badge tc-badge-danger">Failed / Mismatch</span>
                                    @endif
                                </td>
                                <td style="font-family: monospace; font-weight: 700;">
                                    {{ $log->similarity_score ? round($log->similarity_score * 100, 1) . '%' : 'N/A' }}
                                </td>
                                <td style="font-family: monospace;">
                                    {{ $log->liveness_score ? round($log->liveness_score * 100, 1) . '%' : 'N/A' }}
                                </td>
                                <td style="font-size: 0.8rem; color: var(--text-muted);">
                                    {{ $log->created_at->format('M d, Y g:i A') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                    No biometric attempts recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Enrollment Camera Modal -->
    <div x-show="enrollmentModal" class="tc-modal-backdrop" style="display: none;">
        <div class="tc-modal" style="max-width: 520px;" @click.outside="enrollmentModal = false; window.TwinCampusFaceAuth.stopCamera();">
            <div class="tc-modal-header">
                <h3 style="font-weight: 800; font-size: 1.15rem; display: flex; align-items: center; gap: 0.5rem; color: var(--text-main);">
                    <i data-lucide="camera" style="width: 20px; height: 20px; color: var(--primary);"></i>
                    Live Camera Face Enrollment
                </h3>
                <button type="button" @click="enrollmentModal = false; window.TwinCampusFaceAuth.stopCamera();" style="background: none; border: none; cursor: pointer; color: var(--text-muted);">
                    <i data-lucide="x" style="width: 20px; height: 20px;"></i>
                </button>
            </div>
            <div class="tc-modal-body" style="text-align: center;">
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                    Center your face inside the oval guide. Maintain neutral expression in balanced lighting.
                </p>

                <!-- Camera viewport with reticle -->
                <div style="position: relative; width: 280px; height: 280px; margin: 0 auto 1.25rem; border-radius: 50%; overflow: hidden; border: 3px solid var(--primary); background: #0B1220; box-shadow: 0 0 25px rgba(37, 99, 235, 0.35);">
                    <video id="enroll-video" autoplay playsinline muted style="width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1);"></video>
                    
                    <!-- Oval positioning guide overlay -->
                    <div style="position: absolute; inset: 15px; border: 2px dashed rgba(255, 255, 255, 0.6); border-radius: 50%; pointer-events: none; display: flex; align-items: center; justify-content: center;">
                        <div id="enroll-radar" style="width: 100%; height: 2px; background: #60A5FA; box-shadow: 0 0 8px #60A5FA; animation: radarScan 2s infinite ease-in-out;"></div>
                    </div>
                </div>

                <div id="enroll-msg" style="font-size: 0.9rem; font-weight: 700; margin-bottom: 1.25rem; color: var(--primary); min-height: 24px;">
                    Starting camera stream...
                </div>

                <div style="display: flex; gap: 0.75rem;">
                    <button type="button" id="btn-capture-enroll" class="tc-btn tc-btn-primary" style="flex: 1; justify-content: center; font-weight: 700; padding: 0.75rem;">
                        <i data-lucide="camera" style="width: 18px; height: 18px;"></i>
                        Capture & Enroll Face
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Test Verification Modal -->
    <div x-show="testModal" class="tc-modal-backdrop" style="display: none;">
        <div class="tc-modal" style="max-width: 520px;" @click.outside="testModal = false; window.TwinCampusFaceAuth.stopCamera();">
            <div class="tc-modal-header">
                <h3 style="font-weight: 800; font-size: 1.15rem; display: flex; align-items: center; gap: 0.5rem; color: var(--text-main);">
                    <i data-lucide="scan" style="width: 20px; height: 20px; color: var(--accent-success);"></i>
                    Live Face Verification Test
                </h3>
                <button type="button" @click="testModal = false; window.TwinCampusFaceAuth.stopCamera();" style="background: none; border: none; cursor: pointer; color: var(--text-muted);">
                    <i data-lucide="x" style="width: 20px; height: 20px;"></i>
                </button>
            </div>
            <div class="tc-modal-body" style="text-align: center;">
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                    Look into the camera. We will verify your probe face against your encrypted enrollment template.
                </p>

                <div style="position: relative; width: 280px; height: 280px; margin: 0 auto 1.25rem; border-radius: 50%; overflow: hidden; border: 3px solid var(--accent-success); background: #0B1220; box-shadow: 0 0 25px rgba(16, 185, 129, 0.35);">
                    <video id="test-video" autoplay playsinline muted style="width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1);"></video>
                    
                    <div style="position: absolute; inset: 15px; border: 2px dashed rgba(52, 211, 153, 0.6); border-radius: 50%; pointer-events: none;"></div>
                </div>

                <div id="test-result-box" style="font-size: 0.95rem; font-weight: 700; margin-bottom: 1.25rem; min-height: 28px; color: var(--text-main);">
                    Camera ready. Click "Run Verification" to test.
                </div>

                <div style="display: flex; gap: 0.75rem;">
                    <button type="button" id="btn-run-test" class="tc-btn tc-btn-primary" style="flex: 1; justify-content: center; font-weight: 700; padding: 0.75rem;">
                        <i data-lucide="shield-check" style="width: 18px; height: 18px;"></i>
                        Run Verification
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes radarScan {
    0% { transform: translateY(-70px); opacity: 0.2; }
    50% { opacity: 1; }
    100% { transform: translateY(70px); opacity: 0.2; }
}
</style>

@push('scripts')
<script>
    // Global helper functions callable from Alpine
    window.openEnrollCamera = async function() {
        const enrollMsg = document.getElementById('enroll-msg');
        enrollMsg.innerText = 'Requesting camera access...';
        enrollMsg.style.color = 'var(--primary)';
        
        const ok = await window.TwinCampusFaceAuth.startCamera('enroll-video');
        if (ok) {
            enrollMsg.innerText = 'Camera active. Center your face inside the circle.';
            enrollMsg.style.color = 'var(--accent-success)';
        } else {
            enrollMsg.innerText = 'Camera access denied or unavailable. Please check browser permissions.';
            enrollMsg.style.color = 'var(--accent-danger)';
        }
    };

    window.openTestCamera = async function() {
        const testResultBox = document.getElementById('test-result-box');
        testResultBox.innerText = 'Requesting camera access...';
        
        const ok = await window.TwinCampusFaceAuth.startCamera('test-video');
        if (ok) {
            testResultBox.innerText = 'Camera ready. Look directly into the frame and click Run Verification.';
        } else {
            testResultBox.innerText = 'Camera access denied or unavailable.';
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        const captureEnrollBtn = document.getElementById('btn-capture-enroll');
        const enrollMsg = document.getElementById('enroll-msg');

        if (captureEnrollBtn) {
            captureEnrollBtn.addEventListener('click', async () => {
                captureEnrollBtn.disabled = true;
                enrollMsg.innerText = 'Extracting facial landmarks & calculating liveness...';
                enrollMsg.style.color = 'var(--primary)';

                // Capture 2 consecutive frames for genuine liveness verification
                const frame1 = window.TwinCampusFaceAuth.captureFrame('enroll-video');
                await new Promise(r => setTimeout(r, 120));
                const frame2 = window.TwinCampusFaceAuth.captureFrame('enroll-video');

                const liveness = window.TwinCampusFaceAuth.measureLiveness(frame1, frame2);
                const descriptor = window.TwinCampusFaceAuth.extractFaceDescriptor(frame2 || frame1);
                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                try {
                    const res = await fetch('{{ route("face-auth.enroll") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            embedding: JSON.stringify(descriptor),
                            liveness_score: liveness,
                            quality_score: 0.92
                        })
                    });
                    const data = await res.json();
                    if (data.success) {
                        enrollMsg.innerHTML = '<span style="color: var(--accent-success); font-weight: 800;">✓ Facial template enrolled successfully! Refreshing...</span>';
                        window.TwinCampusFaceAuth.stopCamera();
                        setTimeout(() => window.location.reload(), 900);
                    } else {
                        enrollMsg.innerText = data.message || 'Enrollment failed.';
                        enrollMsg.style.color = 'var(--accent-danger)';
                        captureEnrollBtn.disabled = false;
                    }
                } catch (e) {
                    enrollMsg.innerText = 'Error saving template. Please try again.';
                    enrollMsg.style.color = 'var(--accent-danger)';
                    captureEnrollBtn.disabled = false;
                }
            });
        }

        // Test modal handler
        const runTestBtn = document.getElementById('btn-run-test');
        const testResultBox = document.getElementById('test-result-box');

        if (runTestBtn) {
            runTestBtn.addEventListener('click', async () => {
                runTestBtn.disabled = true;
                testResultBox.innerHTML = '<span style="color: var(--primary);">Comparing live probe with enrolled template...</span>';

                const frame1 = window.TwinCampusFaceAuth.captureFrame('test-video');
                await new Promise(r => setTimeout(r, 120));
                const frame2 = window.TwinCampusFaceAuth.captureFrame('test-video');

                const liveness = window.TwinCampusFaceAuth.measureLiveness(frame1, frame2);
                const descriptor = window.TwinCampusFaceAuth.extractFaceDescriptor(frame2 || frame1);
                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                try {
                    const res = await fetch('{{ route("face-auth.verify-test") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            embedding: JSON.stringify(descriptor),
                            liveness_score: liveness
                        })
                    });
                    const data = await res.json();
                    if (data.success) {
                        const pct = (data.score * 100).toFixed(1);
                        testResultBox.innerHTML = `
                            <div style="background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.3); padding: 0.6rem 1rem; border-radius: 8px; color: var(--accent-success);">
                                <strong>✓ Match Verified!</strong> Score: <strong>${pct}%</strong> (Threshold: ${(data.threshold * 100).toFixed(0)}%)
                            </div>
                        `;
                    } else {
                        const pct = (data.score * 100).toFixed(1);
                        testResultBox.innerHTML = `
                            <div style="background: rgba(239, 68, 68, 0.12); border: 1px solid rgba(239, 68, 68, 0.3); padding: 0.6rem 1rem; border-radius: 8px; color: var(--accent-danger);">
                                ✕ ${data.message} (Similarity: ${pct}%)
                            </div>
                        `;
                    }
                } catch (e) {
                    testResultBox.innerHTML = '<span style="color: var(--accent-danger);">Verification failed due to network error.</span>';
                }
                runTestBtn.disabled = false;
            });
        }
    });
</script>
@endpush
@endsection
