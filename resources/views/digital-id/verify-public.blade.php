<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Public ID Card Checker - Twin Campus University</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v={{ file_exists(public_path('favicon.png')) ? filemtime(public_path('favicon.png')) : '2' }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : '2' }}">
    <link rel="apple-touch-icon" href="{{ asset('images/tc-logo-sm.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    
    <!-- Twin Campus Custom Design System (Auto Cache-Busting) -->
    <link rel="stylesheet" href="{{ asset('css/twin-campus.css') }}?v={{ file_exists(public_path('css/twin-campus.css')) ? filemtime(public_path('css/twin-campus.css')) : time() }}">
    
    <!-- Local Fast Core Libraries -->
    <script src="{{ asset('js/lucide.min.js') }}"></script>
    <script src="{{ asset('js/alpine.min.js') }}" defer></script>
</head>
<body style="background: #0B1220; color: #F8FAFC; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 2.5rem 1rem;">

    <div style="max-width: 650px; width: 100%;">
        <!-- Header Branding -->
        <div style="text-align: center; margin-bottom: 2rem;">
            <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus University Crest" style="width: 66px; height: 66px; border-radius: 50%; object-fit: cover; display: inline-block; margin-bottom: 0.75rem; box-shadow: 0 10px 25px -5px rgba(37, 99, 235, 0.4);">
            <h1 style="font-size: 1.4rem; font-weight: 900; letter-spacing: -0.3px; color: #FFFFFF; text-transform: uppercase;">
                TWIN CAMPUS UNIVERSITY
            </h1>
            <p style="font-size: 0.8rem; color: #94A3B8; letter-spacing: 0.5px; text-transform: uppercase; margin-top: 2px;">
                Online Public Identity Card Verification Registry
            </p>
        </div>

        @if($isValid)
            <!-- Verified Status Badge Banner -->
            <div style="background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.4); border-radius: 16px; padding: 1.25rem 1.5rem; display: flex; align-items: center; gap: 1rem; margin-bottom: 1.75rem; box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.15);">
                <div style="width: 46px; height: 46px; border-radius: 50%; background: #10B981; color: white; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);">
                    <i data-lucide="shield-check" style="width: 26px; height: 26px;"></i>
                </div>
                <div style="flex: 1;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span style="font-size: 0.7rem; font-weight: 800; letter-spacing: 1px; color: #34D399; text-transform: uppercase;">
                            INSTITUTIONAL IDENTITY VERIFIED &bull; ACTIVE
                        </span>
                    </div>
                    <div style="font-size: 1.05rem; font-weight: 800; color: #FFFFFF; margin-top: 1px;">
                        Authentic Digital Credential Confirmed
                    </div>
                    <div style="font-size: 0.75rem; color: #CBD5E1; margin-top: 2px;">
                        This digital ID card is active in the University Registry and verified by the Office of the Registrar.
                    </div>
                </div>
            </div>

            <!-- Authentic Live Digital ID Card (Vertical Portrait with 3D Flip) -->
            <div style="margin-bottom: 1.75rem;">
                @include('digital-id.partials.portrait-card', ['user' => $user, 'card' => $card])
            </div>

            <!-- Detailed Verification Attributes Card -->
            <div class="tc-card" style="background: #111A2E; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 18px; overflow: hidden; margin-bottom: 1.5rem;">
                <div class="tc-card-header" style="background: rgba(255, 255, 255, 0.02); border-bottom: 1px solid rgba(255, 255, 255, 0.08); padding: 1rem 1.25rem;">
                    <h3 style="font-size: 0.95rem; font-weight: 700; color: #FFFFFF; display: flex; align-items: center; gap: 0.5rem;">
                        <i data-lucide="check-circle" style="width: 18px; height: 18px; color: #10B981;"></i>
                        Registry Authentication Summary
                    </h3>
                </div>
                <div class="tc-card-body" style="padding: 1.25rem;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; font-size: 0.85rem;">
                        <div>
                            <div style="font-size: 0.7rem; color: #94A3B8; font-weight: 600; text-transform: uppercase;">Full Legal Name</div>
                            <div style="font-weight: 700; color: #FFFFFF; font-size: 0.95rem; margin-top: 2px;">{{ $user->name }}</div>
                        </div>

                        <div>
                            <div style="font-size: 0.7rem; color: #94A3B8; font-weight: 600; text-transform: uppercase;">Official University ID</div>
                            <div style="font-weight: 800; font-family: monospace; color: #60A5FA; font-size: 1rem; margin-top: 2px;">{{ $officialId }}</div>
                        </div>

                        <div>
                            <div style="font-size: 0.7rem; color: #94A3B8; font-weight: 600; text-transform: uppercase;">Academic Category / Role</div>
                            <div style="font-weight: 700; color: #E2E8F0; text-transform: capitalize; margin-top: 2px;">{{ $user->role_name }}</div>
                        </div>

                        <div>
                            <div style="font-size: 0.7rem; color: #94A3B8; font-weight: 600; text-transform: uppercase;">Department / Faculty</div>
                            <div style="font-weight: 700; color: #E2E8F0; margin-top: 2px;">{{ $department }}</div>
                        </div>

                        <div>
                            <div style="font-size: 0.7rem; color: #94A3B8; font-weight: 600; text-transform: uppercase;">Card Issue Date</div>
                            <div style="font-weight: 600; color: #CBD5E1; margin-top: 2px;">{{ $issueDate->format('F d, Y') }}</div>
                        </div>

                        <div>
                            <div style="font-size: 0.7rem; color: #94A3B8; font-weight: 600; text-transform: uppercase;">Credential Validity</div>
                            <div style="font-weight: 700; color: #34D399; margin-top: 2px;">
                                Valid through {{ $expiryDate?->format('F Y') ?? 'Indefinite' }}
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 1.25rem; padding-top: 0.75rem; border-top: 1px solid rgba(255, 255, 255, 0.08); font-size: 0.75rem; color: #94A3B8; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                        <span>Issuing Body: <strong>Office of the University Registrar</strong></span>
                        <span style="font-family: monospace; color: #64748B;">SHA-256 Token Verified</span>
                    </div>
                </div>
            </div>

            <!-- Action buttons -->
            <div style="text-align: center; margin-bottom: 2rem;">
                <button onclick="window.print()" class="tc-btn tc-btn-outline" style="border-radius: 20px; padding: 0.5rem 1.5rem; font-size: 0.85rem; color: #93C5FD; border-color: rgba(96, 165, 250, 0.4); display: inline-flex; align-items: center; gap: 0.5rem;">
                    <i data-lucide="printer" style="width: 16px; height: 16px;"></i> Print Verification Record
                </button>
            </div>
        @else
            <!-- Invalid / Not Found Token -->
            <div style="background: rgba(239, 68, 68, 0.12); border: 1px solid rgba(239, 68, 68, 0.4); border-radius: 16px; padding: 2rem; text-align: center; margin-bottom: 2rem;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: #EF4444; color: white; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem;">
                    <i data-lucide="shield-alert" style="width: 32px; height: 32px;"></i>
                </div>

                <span class="tc-badge tc-badge-danger" style="font-size: 0.85rem; padding: 0.4rem 1rem; margin-bottom: 0.75rem;">
                    INVALID OR EXPIRED CREDENTIAL
                </span>

                <h2 style="font-size: 1.35rem; font-weight: 800; color: #FFFFFF; margin-top: 0.5rem; margin-bottom: 0.5rem;">
                    Identity Could Not Be Verified
                </h2>

                <p style="color: #CBD5E1; font-size: 0.875rem; max-width: 460px; margin: 0 auto 1.5rem; line-height: 1.5;">
                    {{ $message }}
                </p>

                <a href="{{ url('/') }}" class="tc-btn tc-btn-primary" style="display: inline-flex; align-items: center; gap: 0.5rem;">
                    <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Return to Twin Campus Portal
                </a>
            </div>
        @endif

        <!-- Footer Notice -->
        <div style="text-align: center; font-size: 0.75rem; color: #64748B; padding-top: 1rem; border-top: 1px solid rgba(255, 255, 255, 0.08);">
            Twin Campus Digital Operating Platform &bull; ISO/IEC 7810 Certified Digital Identity Framework &bull; {{ date('Y') }}
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) window.lucide.createIcons();
        });
    </script>
</body>
</html>
