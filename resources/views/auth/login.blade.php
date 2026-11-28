@extends('layouts.auth')

@section('title', 'Institutional Sign In')

@section('content')
<div style="max-width: 460px; width: 100%;">
    <div class="tc-card" style="box-shadow: var(--shadow-xl); border-radius: 16px;">
        <div class="tc-card-body" style="padding: 2.25rem;">
            <!-- Header -->
            <div style="text-align: center; margin-bottom: 2rem;">
                <div class="tc-brand-logo" style="width: 50px; height: 50px; font-size: 1.4rem; margin: 0 auto 1rem;">TC</div>
                <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">Institutional Sign In</h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.35rem;">
                    Sign in to your university operating account
                </p>
            </div>

            <!-- Error Alerts -->
            @if($errors->any())
                <div class="tc-alert tc-alert-danger">
                    <i data-lucide="alert-circle" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
                    <div style="font-size: 0.825rem;">
                        {{ $errors->first() }}
                    </div>
                </div>
            @endif

            <!-- Standard Password Login Form -->
            <form action="{{ route('login') }}" method="POST">
                @csrf

                <div class="tc-form-group">
                    <label class="tc-label">Institutional Email / User ID <span class="required">*</span></label>
                    <div style="position: relative;">
                        <i data-lucide="mail" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--text-muted);"></i>
                        <input type="email" name="email" id="login-email" value="{{ old('email', 'superadmin@twincampus.edu') }}" required class="tc-input" style="padding-left: 2.3rem;" placeholder="name@twincampus.edu">
                    </div>
                </div>

                <div class="tc-form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                        <label class="tc-label" style="margin-bottom: 0;">Password <span class="required">*</span></label>
                    </div>
                    <div style="position: relative;">
                        <i data-lucide="lock" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--text-muted);"></i>
                        <input type="password" name="password" id="login-password" value="password" required class="tc-input" style="padding-left: 2.3rem;" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;">
                    </div>
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; font-size: 0.825rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; color: var(--text-muted);">
                        <input type="checkbox" name="remember" value="1" checked style="accent-color: var(--primary);">
                        <span>Keep me signed in</span>
                    </label>
                </div>

                <button type="submit" class="tc-btn tc-btn-primary" style="width: 100%; padding: 0.75rem; font-size: 0.95rem; justify-content: center;">
                    <i data-lucide="log-in" style="width: 18px; height: 18px;"></i>
                    Sign In to Twin Campus
                </button>
            </form>

            <!-- Face Login & Online Admission Link -->
            <div style="margin-top: 1.5rem; text-align: center; padding-top: 1.25rem; border-top: 1px solid var(--border-subtle); display: flex; flex-direction: column; gap: 0.6rem;">
                <a href="{{ route('face-login') }}" class="tc-btn tc-btn-outline" style="width: 100%; justify-content: center; font-size: 0.85rem;">
                    <i data-lucide="scan-face" style="width: 18px; height: 18px; color: var(--primary);"></i>
                    Sign In with Face Verification (Biometric)
                </a>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <a href="{{ route('public.admission.create') }}" class="tc-btn tc-btn-outline" style="justify-content: center; font-size: 0.78rem; color: #10B981; border-color: rgba(16, 185, 129, 0.35);">
                        <i data-lucide="user-plus" style="width: 14px; height: 14px;"></i>
                        Online Admission
                    </a>
                    <a href="{{ route('public.admission.track') }}" class="tc-btn tc-btn-outline" style="justify-content: center; font-size: 0.78rem;">
                        <i data-lucide="search" style="width: 14px; height: 14px;"></i>
                        Track Application
                    </a>
                </div>
            </div>

            <!-- Quick Demo Persona Switcher (For rapid testing across all roles) -->
            <div style="margin-top: 1.75rem; background: var(--bg-card-hover); border: 1px solid var(--border-subtle); border-radius: 10px; padding: 1rem;">
                <div style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.6rem; display: flex; align-items: center; gap: 0.4rem;">
                    <i data-lucide="key-round" style="width: 14px; height: 14px; color: var(--primary);"></i>
                    Quick Role Test Switcher
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                    <button type="button" onclick="fillCredentials('superadmin@twincampus.edu', 'password')" class="tc-badge tc-badge-neutral" style="cursor: pointer; border: 1px solid var(--border-strong);">Super Admin</button>
                    <button type="button" onclick="fillCredentials('admin@twincampus.edu', 'password')" class="tc-badge tc-badge-neutral" style="cursor: pointer; border: 1px solid var(--border-strong);">Univ Admin</button>
                    <button type="button" onclick="fillCredentials('head.cse@twincampus.edu', 'password')" class="tc-badge tc-badge-neutral" style="cursor: pointer; border: 1px solid var(--border-strong);">Dept Head</button>
                    <button type="button" onclick="fillCredentials('dr.kamal@twincampus.edu', 'password')" class="tc-badge tc-badge-neutral" style="cursor: pointer; border: 1px solid var(--border-strong);">Faculty</button>
                    <button type="button" onclick="fillCredentials('student.verified@twincampus.edu', 'password')" class="tc-badge tc-badge-success" style="cursor: pointer; border: 1px solid var(--accent-success);">Student (Verified)</button>
                    <button type="button" onclick="fillCredentials('student.pending@twincampus.edu', 'password')" class="tc-badge tc-badge-info" style="cursor: pointer; border: 1px solid var(--accent-info);">Student (Pending)</button>
                    <button type="button" onclick="fillCredentials('student.correction@twincampus.edu', 'password')" class="tc-badge tc-badge-danger" style="cursor: pointer; border: 1px solid var(--accent-danger);">Student (Correction)</button>
                    <button type="button" onclick="fillCredentials('staff@twincampus.edu', 'password')" class="tc-badge tc-badge-neutral" style="cursor: pointer; border: 1px solid var(--border-strong);">Staff</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function fillCredentials(email, password) {
        document.getElementById('login-email').value = email;
        document.getElementById('login-password').value = password;
    }
</script>
@endsection

