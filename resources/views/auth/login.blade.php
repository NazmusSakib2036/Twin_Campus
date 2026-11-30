@extends('layouts.auth')

@section('title', 'Institutional Sign In')

@push('styles')
<style>
    .tc-login-shell {
        width: 100%;
        max-width: 960px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 1.05fr 1fr;
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: 20px;
        overflow: hidden;
        box-shadow: var(--shadow-xl);
    }

    .tc-login-aside {
        padding: 2.75rem 2.5rem;
        background: linear-gradient(145deg, #eff6ff 0%, #e0e7ff 55%, #dbeafe 100%);
        border-right: 1px solid var(--border-subtle);
        color: #0f172a;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 2rem;
        position: relative;
        overflow: hidden;
    }

    .tc-login-aside::after {
        content: '';
        position: absolute;
        width: 320px;
        height: 320px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(37, 99, 235, 0.14) 0%, rgba(37, 99, 235, 0) 70%);
        bottom: -110px;
        right: -90px;
        pointer-events: none;
    }

    .tc-login-aside-logo-ring {
        width: 54px;
        height: 54px;
        border-radius: 50%;
        padding: 2px;
        background: rgba(37, 99, 235, 0.12);
        border: 1px solid rgba(37, 99, 235, 0.2);
        flex-shrink: 0;
    }

    .tc-login-aside-brand { font-size: 1.05rem; font-weight: 800; letter-spacing: 0.03em; color: #0f172a; }
    .tc-login-aside-sub { font-size: 0.72rem; color: #2563eb; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; }
    .tc-login-aside-title { font-size: 1.55rem; font-weight: 800; line-height: 1.25; margin: 0 0 0.65rem 0; color: #0f172a; }
    .tc-login-aside-desc { font-size: 0.84rem; line-height: 1.55; color: #475569; margin: 0 0 1.6rem 0; }

    .tc-login-feature {
        display: flex;
        align-items: flex-start;
        gap: 0.85rem;
        padding: 0.85rem 1rem;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.82);
        border: 1px solid rgba(37, 99, 235, 0.14);
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }

    .tc-login-feature-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: rgba(37, 99, 235, 0.12);
        color: #1d4ed8;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .tc-login-feature-title { font-size: 0.83rem; font-weight: 700; color: #0f172a; }
    .tc-login-feature-text { font-size: 0.74rem; color: #475569; margin-top: 0.12rem; line-height: 1.4; }

    .tc-login-aside-footer {
        position: relative;
        z-index: 1;
        padding-top: 1.25rem;
        border-top: 1px solid rgba(37, 99, 235, 0.14);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .tc-login-aside-prompt { font-size: 0.76rem; color: #475569; font-weight: 600; }
    .tc-login-aside-apply {
        padding: 0.42rem 0.8rem;
        border-radius: 8px;
        background: rgba(16, 185, 129, 0.12);
        border: 1px solid rgba(16, 185, 129, 0.35);
        color: #047857;
        font-size: 0.75rem;
        font-weight: 700;
        text-decoration: none;
    }
    .tc-login-aside-track {
        padding: 0.42rem 0.8rem;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid var(--border-strong);
        color: #1e293b;
        font-size: 0.75rem;
        font-weight: 600;
        text-decoration: none;
    }

    /* Dark Mode Overrides for Showcase Panel */
    [data-theme="dark"] .tc-login-aside {
        background: linear-gradient(145deg, #0f172a 0%, #172554 60%, #1e3a8a 140%);
        border-right-color: var(--border-subtle);
        color: #f8fafc;
    }
    [data-theme="dark"] .tc-login-aside::after {
        background: radial-gradient(circle, rgba(59, 130, 246, 0.28) 0%, rgba(59, 130, 246, 0) 70%);
    }
    [data-theme="dark"] .tc-login-aside-logo-ring {
        background: rgba(255, 255, 255, 0.12);
        border-color: rgba(255, 255, 255, 0.18);
    }
    [data-theme="dark"] .tc-login-aside-brand,
    [data-theme="dark"] .tc-login-aside-title,
    [data-theme="dark"] .tc-login-feature-title { color: #ffffff; }
    [data-theme="dark"] .tc-login-aside-sub { color: #93c5fd; }
    [data-theme="dark"] .tc-login-aside-desc,
    [data-theme="dark"] .tc-login-feature-text,
    [data-theme="dark"] .tc-login-aside-prompt { color: #cbd5e1; }
    [data-theme="dark"] .tc-login-feature {
        background: rgba(255, 255, 255, 0.06);
        border-color: rgba(255, 255, 255, 0.12);
        box-shadow: none;
    }
    [data-theme="dark"] .tc-login-feature-icon {
        background: rgba(59, 130, 246, 0.25);
        color: #93c5fd;
    }
    [data-theme="dark"] .tc-login-aside-footer {
        border-top-color: rgba(255, 255, 255, 0.14);
    }
    [data-theme="dark"] .tc-login-aside-apply {
        background: rgba(16, 185, 129, 0.18);
        border-color: rgba(52, 211, 153, 0.35);
        color: #6ee7b7;
    }
    [data-theme="dark"] .tc-login-aside-track {
        background: rgba(255, 255, 255, 0.08);
        border-color: rgba(255, 255, 255, 0.16);
        color: #f8fafc;
    }

    .tc-login-form-panel {
        padding: 2.75rem 2.5rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
        background: var(--bg-card);
    }

    .tc-input-icon-wrap {
        position: relative;
    }

    .tc-input-icon-left {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        width: 17px;
        height: 17px;
        color: var(--text-muted);
        pointer-events: none;
    }

    .tc-password-toggle {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: transparent;
        border: none;
        padding: 4px 6px;
        border-radius: 6px;
        cursor: pointer;
        color: var(--text-muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .tc-password-toggle:hover {
        color: var(--text-main);
        background: var(--bg-card-hover);
    }

    .tc-login-divider {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin: 1.25rem 0;
        color: var(--text-muted);
        font-size: 0.74rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.06em;
    }

    .tc-login-divider::before,
    .tc-login-divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: var(--border-subtle);
    }

    .tc-login-mobile-admission {
        display: none;
        grid-template-columns: 1fr 1fr;
        gap: 0.55rem;
        margin-top: 0.25rem;
    }

    @media (max-width: 860px) {
        .tc-login-shell {
            grid-template-columns: 1fr;
            max-width: 470px;
        }
        .tc-login-aside {
            display: none;
        }
        .tc-login-form-panel {
            padding: 2.15rem 1.75rem;
        }
        .tc-login-mobile-admission {
            display: grid;
        }
    }
</style>
@endpush

@section('content')
<div class="tc-login-shell">
    <!-- Left Institutional Showcase Panel -->
    <div class="tc-login-aside">
        <div style="position: relative; z-index: 1;">
            <div style="display: flex; align-items: center; gap: 0.9rem; margin-bottom: 1.75rem;">
                <div class="tc-login-aside-logo-ring">
                    <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus University Crest" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;">
                </div>
                <div>
                    <div class="tc-login-aside-brand">TWIN CAMPUS</div>
                    <div class="tc-login-aside-sub">University Operating Platform</div>
                </div>
            </div>

            <h2 class="tc-login-aside-title">
                Unified Academic, Finance &amp; Identity Portal
            </h2>
            <p class="tc-login-aside-desc">
                Authorized gateway for students, faculty members, department heads, and university administration.
            </p>

            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <div class="tc-login-feature">
                    <div class="tc-login-feature-icon">
                        <i data-lucide="shield-check" style="width: 17px; height: 17px;"></i>
                    </div>
                    <div>
                        <div class="tc-login-feature-title">Strict Numeric University ID</div>
                        <div class="tc-login-feature-text">Verified hyphen-free official ID authentication with session audit protection.</div>
                    </div>
                </div>

                <div class="tc-login-feature">
                    <div class="tc-login-feature-icon">
                        <i data-lucide="scan-face" style="width: 17px; height: 17px;"></i>
                    </div>
                    <div>
                        <div class="tc-login-feature-title">Biometric &amp; Digital ID Ecosystem</div>
                        <div class="tc-login-feature-text">Optional face verification sign-in linked with QR-verified institutional cards.</div>
                    </div>
                </div>

                <div class="tc-login-feature">
                    <div class="tc-login-feature-icon">
                        <i data-lucide="graduation-cap" style="width: 17px; height: 17px;"></i>
                    </div>
                    <div>
                        <div class="tc-login-feature-title">Real-Time Academic &amp; Treasury ERP</div>
                        <div class="tc-login-feature-text">Course registration, routine schedules, exam clearance, and live fee ledgers.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tc-login-aside-footer">
            <span class="tc-login-aside-prompt">Prospective Applicant?</span>
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <a href="{{ route('public.admission.create') }}" class="tc-login-aside-apply">
                    Apply Online
                </a>
                <a href="{{ route('public.admission.track') }}" class="tc-login-aside-track">
                    Track Status
                </a>
            </div>
        </div>
    </div>

    <!-- Right Sign In Form Panel -->
    <div class="tc-login-form-panel">
        <div style="margin-bottom: 1.75rem;">
            <div style="display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.3rem 0.7rem; border-radius: 999px; background: rgba(37, 99, 235, 0.1); color: var(--primary); font-size: 0.72rem; font-weight: 700; letter-spacing: 0.03em; margin-bottom: 0.85rem;">
                <i data-lucide="lock" style="width: 13px; height: 13px;"></i>
                AUTHORIZED PORTAL ACCESS
            </div>
            <h1 style="font-size: 1.55rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; margin: 0;">
                Institutional Sign In
            </h1>
            <p style="font-size: 0.84rem; color: var(--text-muted); margin: 0.35rem 0 0 0; line-height: 1.45;">
                Sign in with your hyphen-free Official University ID and account password.
            </p>
        </div>

        @if($errors->any())
            <div class="tc-alert tc-alert-danger" style="margin-bottom: 1.25rem; border-radius: 10px;">
                <i data-lucide="alert-circle" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
                <div style="font-size: 0.825rem; font-weight: 500;">
                    {{ $errors->first() }}
                </div>
            </div>
        @endif

        <form action="{{ route('login') }}" method="POST" autocomplete="on">
            @csrf

            <div class="tc-form-group" style="margin-bottom: 1.15rem;">
                <label for="login-id" class="tc-label" style="font-weight: 700;">
                    University ID <span class="required">*</span>
                </label>
                <div class="tc-input-icon-wrap">
                    <i data-lucide="hash" class="tc-input-icon-left"></i>
                    <input type="text"
                           name="login_id"
                           id="login-id"
                           value="{{ old('login_id') }}"
                           required
                           autofocus
                           autocomplete="username"
                           inputmode="numeric"
                           class="tc-input"
                           style="padding-left: 2.5rem; height: 44px; font-family: 'JetBrains Mono', monospace; font-weight: 600; letter-spacing: 0.35px;"
                           placeholder="e.g. 412601600001">
                </div>
                <span style="font-size: 0.72rem; color: var(--text-muted); display: block; margin-top: 0.32rem;">
                    Enter your numeric University Official or System ID without hyphens.
                </span>
            </div>

            <div class="tc-form-group" style="margin-bottom: 1.15rem;">
                <label for="login-password" class="tc-label" style="font-weight: 700;">
                    Password <span class="required">*</span>
                </label>
                <div class="tc-input-icon-wrap">
                    <i data-lucide="key-round" class="tc-input-icon-left"></i>
                    <input type="password"
                           name="password"
                           id="login-password"
                           required
                           autocomplete="current-password"
                           class="tc-input"
                           style="padding-left: 2.5rem; padding-right: 2.7rem; height: 44px;"
                           placeholder="Enter your password">
                    <button type="button"
                            id="toggle-login-password"
                            class="tc-password-toggle"
                            aria-label="Toggle password visibility"
                            title="Show or hide password">
                        <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                    </button>
                </div>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.35rem; font-size: 0.82rem;">
                <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; color: var(--text-muted); user-select: none;">
                    <input type="checkbox" name="remember" value="1" {{ old('remember', true) ? 'checked' : '' }} style="accent-color: var(--primary); width: 15px; height: 15px;">
                    <span>Keep me signed in</span>
                </label>
                <span style="font-size: 0.75rem; color: var(--text-muted);">Account issues? Contact Registrar</span>
            </div>

            <button type="submit" class="tc-btn tc-btn-primary" style="width: 100%; height: 44px; font-size: 0.92rem; font-weight: 700; justify-content: center; border-radius: 10px;">
                <i data-lucide="log-in" style="width: 17px; height: 17px;"></i>
                <span>Sign In to Portal</span>
            </button>
        </form>

        <div class="tc-login-divider">or continue with biometrics</div>

        <div style="display: flex; flex-direction: column; gap: 0.65rem;">
            <a href="{{ route('face-login') }}" class="tc-btn tc-btn-outline" style="width: 100%; height: 42px; justify-content: center; font-size: 0.84rem; font-weight: 600; border-radius: 10px;">
                <i data-lucide="scan-face" style="width: 18px; height: 18px; color: var(--primary);"></i>
                <span>Sign In with Face Verification</span>
            </a>

            <div class="tc-login-mobile-admission">
                <a href="{{ route('public.admission.create') }}" class="tc-btn tc-btn-outline" style="justify-content: center; font-size: 0.78rem; height: 38px; border-radius: 9px; color: #059669; border-color: rgba(16, 185, 129, 0.35);">
                    <i data-lucide="user-plus" style="width: 14px; height: 14px;"></i>
                    <span>Online Admission</span>
                </a>
                <a href="{{ route('public.admission.track') }}" class="tc-btn tc-btn-outline" style="justify-content: center; font-size: 0.78rem; height: 38px; border-radius: 9px;">
                    <i data-lucide="search" style="width: 14px; height: 14px;"></i>
                    <span>Track Application</span>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const pwInput = document.getElementById('login-password');
        const toggleBtn = document.getElementById('toggle-login-password');
        if (!pwInput || !toggleBtn) return;

        toggleBtn.addEventListener('click', () => {
            const isHidden = pwInput.getAttribute('type') === 'password';
            pwInput.setAttribute('type', isHidden ? 'text' : 'password');
            toggleBtn.innerHTML = isHidden
                ? '<i data-lucide="eye-off" style="width: 16px; height: 16px;"></i>'
                : '<i data-lucide="eye" style="width: 16px; height: 16px;"></i>';
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    });
</script>
@endpush
