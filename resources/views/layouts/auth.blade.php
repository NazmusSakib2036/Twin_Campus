<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-url" content="{{ url('/') }}">

    <title>{{ config('app.name', 'Twin Campus') }} - @yield('title', 'Authentication')</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v={{ file_exists(public_path('favicon.png')) ? filemtime(public_path('favicon.png')) : '2' }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : '2' }}">
    <link rel="apple-touch-icon" href="{{ asset('images/tc-logo-sm.png') }}">

    <script>
        (function() {
            const savedTheme = localStorage.getItem('tc_theme') || 'system';
            let active = savedTheme;
            if (savedTheme === 'system') {
                active = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-theme', active);
        })();
    </script>

    <!-- Typography: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet" media="print" onload="this.media='all'">

    <!-- Twin Campus Custom Design System (Auto Cache-Busting) -->
    <link rel="stylesheet" href="{{ asset('css/twin-campus.css') }}?v={{ file_exists(public_path('css/twin-campus.css')) ? filemtime(public_path('css/twin-campus.css')) : time() }}">

    <!-- Lucide Icons -->
    <script src="{{ asset('js/lucide.min.js') }}"></script>

    @stack('styles')
</head>
<body style="min-height: 100vh; display: flex; flex-direction: column; background: var(--bg-main);">
    <!-- Header with logo, home link and theme toggle -->
    <header style="padding: 1.25rem 2rem; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); background: var(--bg-card);">
        <a href="{{ route('home') }}" style="display: flex; align-items: center; gap: 0.75rem; text-decoration: none;">
            <div class="tc-brand-logo" style="width: 42px; height: 42px;">
                <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus Crest" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;">
            </div>
            <div>
                <div style="font-size: 1.15rem; font-weight: 800; color: var(--text-main);">TWIN CAMPUS</div>
                <div style="font-size: 0.65rem; color: var(--primary); font-weight: 600; text-transform: uppercase; letter-spacing: 1px;">University Operating Platform</div>
            </div>
        </a>

        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <a href="{{ route('home') }}" class="tc-btn tc-btn-outline tc-btn-sm" style="font-size: 0.78rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i>
                University Website
            </a>

            <div style="display: inline-flex; background: var(--bg-card-hover); border: 1px solid var(--border-subtle); border-radius: 20px; padding: 2px;">
            <button type="button" onclick="window.TwinCampusTheme.applyTheme('light', false)" title="Light Theme" style="background: transparent; border: none; padding: 4px 8px; border-radius: 14px; cursor: pointer; color: var(--text-muted); display: flex; align-items: center;">
                <i data-lucide="sun" style="width: 15px; height: 15px;"></i>
            </button>
            <button type="button" onclick="window.TwinCampusTheme.applyTheme('dark', false)" title="Dark Theme" style="background: transparent; border: none; padding: 4px 8px; border-radius: 14px; cursor: pointer; color: var(--text-muted); display: flex; align-items: center;">
                <i data-lucide="moon" style="width: 15px; height: 15px;"></i>
            </button>
            <button type="button" onclick="window.TwinCampusTheme.applyTheme('system', false)" title="System Match" style="background: transparent; border: none; padding: 4px 8px; border-radius: 14px; cursor: pointer; color: var(--text-muted); display: flex; align-items: center;">
                <i data-lucide="laptop" style="width: 15px; height: 15px;"></i>
            </button>
            </div>
        </div>
    </header>

    <!-- Main Auth Content Area -->
    <main style="flex: 1; display: flex; align-items: center; justify-content: center; padding: 2rem 1.5rem;">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer style="padding: 1.25rem 2rem; border-top: 1px solid var(--border-subtle); background: var(--bg-card); display: flex; align-items: center; justify-content: space-between; font-size: 0.75rem; color: var(--text-muted);">
        <div>
            Twin Campus Enterprise University Management Platform &bull; Authorized University Access Only
        </div>
        <div>
            Public registration is disabled. Accounts are provisioned by University Registrar.
        </div>
    </footer>

    <!-- Scripts (Auto Cache-Busting) -->
    <script src="{{ asset('js/twin-campus.js') }}?v={{ file_exists(public_path('js/twin-campus.js')) ? filemtime(public_path('js/twin-campus.js')) : time() }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>

