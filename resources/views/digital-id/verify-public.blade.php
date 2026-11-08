<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Twin Campus - Public Digital Identity Verification</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/twin-campus.css') }}">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body style="background: var(--bg-main); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem;">
    <div style="max-width: 480px; width: 100%;">
        <div class="tc-card" style="box-shadow: var(--shadow-xl); border-radius: 20px; overflow: hidden;">
            <!-- Header Seal -->
            <div style="background: linear-gradient(135deg, #101C3A 0%, #1E3A8A 100%); color: white; padding: 2rem; text-align: center;">
                <div class="tc-brand-logo" style="width: 50px; height: 50px; margin: 0 auto 1rem; font-size: 1.4rem;">TC</div>
                <div style="font-weight: 800; font-size: 1.25rem; letter-spacing: -0.3px;">TWIN CAMPUS UNIVERSITY</div>
                <div style="font-size: 0.75rem; color: #93C5FD; text-transform: uppercase; letter-spacing: 1px; margin-top: 0.25rem;">
                    Institutional Identity Verification Portal
                </div>
            </div>

            <!-- Verification Outcome -->
            <div class="tc-card-body" style="padding: 2rem; text-align: center;">
                @if($isValid)
                    <!-- Verified Seal -->
                    <div style="width: 64px; height: 64px; border-radius: 50%; background: var(--accent-success-bg); color: var(--accent-success); display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem;">
                        <i data-lucide="shield-check" style="width: 36px; height: 36px;"></i>
                    </div>

                    <span class="tc-badge tc-badge-success" style="font-size: 0.85rem; padding: 0.4rem 1rem; margin-bottom: 1rem;">
                        OFFICIALLY VERIFIED & ACTIVE
                    </span>

                    <h2 style="font-size: 1.35rem; font-weight: 800; margin-bottom: 0.25rem; color: var(--text-main);">
                        {{ $user->name }}
                    </h2>

                    <div style="font-family: 'JetBrains Mono', monospace; font-size: 1.05rem; font-weight: 700; color: var(--primary); margin-bottom: 1.5rem;">
                        {{ $officialId }}
                    </div>

                    <!-- Verified Attributes -->
                    <div style="background: var(--bg-card-hover); border: 1px solid var(--border-subtle); border-radius: 12px; padding: 1.25rem; text-align: left; font-size: 0.85rem; margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.6rem;">
                            <span style="color: var(--text-muted);">Role / Category:</span>
                            <strong style="text-transform: capitalize;">{{ $user->account_type }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.6rem;">
                            <span style="color: var(--text-muted);">Department:</span>
                            <strong>{{ $department }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.6rem;">
                            <span style="color: var(--text-muted);">Issue Date:</span>
                            <strong>{{ $issueDate->format('F d, Y') }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Validity Status:</span>
                            <span style="color: var(--accent-success); font-weight: 700;">Valid through {{ $expiryDate?->format('F Y') ?? 'Indefinite' }}</span>
                        </div>
                    </div>

                    <p style="font-size: 0.75rem; color: var(--text-muted); line-height: 1.4;">
                        This digital record was verified directly against the Twin Campus University Master Identity Registry. No sensitive personal data or biometric photographs are exposed on public validation channels.
                    </p>
                @else
                    <!-- Invalid Token -->
                    <div style="width: 64px; height: 64px; border-radius: 50%; background: var(--accent-danger-bg); color: var(--accent-danger); display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem;">
                        <i data-lucide="shield-alert" style="width: 36px; height: 36px;"></i>
                    </div>

                    <span class="tc-badge tc-badge-danger" style="font-size: 0.85rem; padding: 0.4rem 1rem; margin-bottom: 1rem;">
                        INVALID / EXPIRED TOKEN
                    </span>

                    <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.5rem;">
                        Identity Could Not Be Verified
                    </h2>

                    <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: 1.5rem;">
                        {{ $message }}
                    </p>
                @endif
            </div>

            <!-- Footer -->
            <div style="padding: 1rem; background: var(--bg-card-hover); border-top: 1px solid var(--border-subtle); text-align: center; font-size: 0.75rem; color: var(--text-subtle);">
                Twin Campus Enterprise Digital Identity System &bull; Timestamp: {{ now()->toFormattedDateString() }}
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) window.lucide.createIcons();
        });
    </script>
</body>
</html>

