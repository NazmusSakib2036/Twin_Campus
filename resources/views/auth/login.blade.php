@extends('layouts.auth')

@section('title', 'Institutional Sign In')

@php
    $demoIds = [];
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
            $emails = [
                'superadmin@twincampus.edu',
                'admin@twincampus.edu',
                'head.cse@twincampus.edu',
                'dr.kamal@twincampus.edu',
                'student.verified@twincampus.edu',
                'student.pending@twincampus.edu',
                'student.correction@twincampus.edu',
                'staff@twincampus.edu',
            ];
            $demoIds = \App\Models\User::whereIn('email', $emails)
                ->get()
                ->mapWithKeys(fn($u) => [$u->email => ($u->official_id ?: $u->system_id)])
                ->all();
        }
    } catch (\Throwable $e) {
        $demoIds = [];
    }
    $defaultLoginId = old('login_id', $demoIds['superadmin@twincampus.edu'] ?? '102600000001');
@endphp

@section('content')
<div style="max-width: 460px; width: 100%;">
    <div class="tc-card" style="box-shadow: var(--shadow-xl); border-radius: 16px;">
        <div class="tc-card-body" style="padding: 2.25rem;">
            <!-- Header -->
            <div style="text-align: center; margin-bottom: 2rem;">
                <div class="tc-brand-logo" style="width: 64px; height: 64px; margin: 0 auto 1rem;">
                    <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus University Logo" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;">
                </div>
                <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">Institutional Sign In</h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.35rem;">
                    Sign in strictly with your Official University ID and password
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

            <!-- Strict ID + Password Login Form (Email Disabled) -->
            <form action="{{ route('login') }}" method="POST">
                @csrf

                <div class="tc-form-group">
                    <label class="tc-label">University ID <span class="required">*</span></label>
                    <div style="position: relative;">
                        <i data-lucide="hash" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--text-muted);"></i>
                        <input type="text"
                               name="login_id"
                               id="login-id"
                               value="{{ $defaultLoginId }}"
                               required
                               autocomplete="username"
                               inputmode="numeric"
                               class="tc-input"
                               style="padding-left: 2.3rem; font-family: monospace; font-weight: 700; letter-spacing: 0.4px;"
                               placeholder="e.g. 412601600001">
                    </div>
                    <span style="font-size: 0.72rem; color: var(--text-muted); display: block; margin-top: 0.3rem;">
                        Enter your hyphen-free numeric University ID. Email login is not permitted.
                    </span>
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
                    Sign In with University ID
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
                    Quick Role ID Switcher
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                    @if(!empty($demoIds['superadmin@twincampus.edu']))
                        <button type="button" onclick="fillCredentials('{{ $demoIds['superadmin@twincampus.edu'] }}', 'password')" class="tc-badge tc-badge-neutral" style="cursor: pointer; border: 1px solid var(--border-strong);" title="ID: {{ $demoIds['superadmin@twincampus.edu'] }}">Super Admin</button>
                    @endif
                    @if(!empty($demoIds['admin@twincampus.edu']))
                        <button type="button" onclick="fillCredentials('{{ $demoIds['admin@twincampus.edu'] }}', 'password')" class="tc-badge tc-badge-neutral" style="cursor: pointer; border: 1px solid var(--border-strong);" title="ID: {{ $demoIds['admin@twincampus.edu'] }}">Univ Admin</button>
                    @endif
                    @if(!empty($demoIds['head.cse@twincampus.edu']))
                        <button type="button" onclick="fillCredentials('{{ $demoIds['head.cse@twincampus.edu'] }}', 'password')" class="tc-badge tc-badge-neutral" style="cursor: pointer; border: 1px solid var(--border-strong);" title="ID: {{ $demoIds['head.cse@twincampus.edu'] }}">Dept Head</button>
                    @endif
                    @if(!empty($demoIds['dr.kamal@twincampus.edu']))
                        <button type="button" onclick="fillCredentials('{{ $demoIds['dr.kamal@twincampus.edu'] }}', 'password')" class="tc-badge tc-badge-neutral" style="cursor: pointer; border: 1px solid var(--border-strong);" title="ID: {{ $demoIds['dr.kamal@twincampus.edu'] }}">Faculty</button>
                    @endif
                    @if(!empty($demoIds['student.verified@twincampus.edu']))
                        <button type="button" onclick="fillCredentials('{{ $demoIds['student.verified@twincampus.edu'] }}', 'password')" class="tc-badge tc-badge-success" style="cursor: pointer; border: 1px solid var(--accent-success);" title="ID: {{ $demoIds['student.verified@twincampus.edu'] }}">Student (Verified)</button>
                    @endif
                    @if(!empty($demoIds['student.pending@twincampus.edu']))
                        <button type="button" onclick="fillCredentials('{{ $demoIds['student.pending@twincampus.edu'] }}', 'password')" class="tc-badge tc-badge-info" style="cursor: pointer; border: 1px solid var(--accent-info);" title="ID: {{ $demoIds['student.pending@twincampus.edu'] }}">Student (Pending)</button>
                    @endif
                    @if(!empty($demoIds['student.correction@twincampus.edu']))
                        <button type="button" onclick="fillCredentials('{{ $demoIds['student.correction@twincampus.edu'] }}', 'password')" class="tc-badge tc-badge-danger" style="cursor: pointer; border: 1px solid var(--accent-danger);" title="ID: {{ $demoIds['student.correction@twincampus.edu'] }}">Student (Correction)</button>
                    @endif
                    @if(!empty($demoIds['staff@twincampus.edu']))
                        <button type="button" onclick="fillCredentials('{{ $demoIds['staff@twincampus.edu'] }}', 'password')" class="tc-badge tc-badge-neutral" style="cursor: pointer; border: 1px solid var(--border-strong);" title="ID: {{ $demoIds['staff@twincampus.edu'] }}">Staff</button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function fillCredentials(loginId, password) {
        document.getElementById('login-id').value = loginId;
        document.getElementById('login-password').value = password;
    }
</script>
@endsection
