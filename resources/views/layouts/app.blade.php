<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-url" content="{{ url('/') }}">
    <meta name="user-theme" content="{{ auth()->user()?->theme_preference ?? 'system' }}">

    <title>{{ config('app.name', 'Twin Campus') }} - @yield('title', 'Operating Platform')</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v={{ file_exists(public_path('favicon.png')) ? filemtime(public_path('favicon.png')) : '2' }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : '2' }}">
    <link rel="apple-touch-icon" href="{{ asset('images/tc-logo-sm.png') }}">

    <!-- Immediate Theme Restoration to prevent FOUC -->
    <script>
        (function() {
            const valid = ['light', 'dark', 'system'];
            const stored = localStorage.getItem('tc_theme');
            const fallback = '{{ auth()->user()?->theme_preference ?? "system" }}';
            const savedTheme = valid.includes(stored) ? stored : (valid.includes(fallback) ? fallback : 'system');
            let active = savedTheme;
            if (savedTheme === 'system') {
                active = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-theme', active);
            document.documentElement.style.colorScheme = active;
        })();
    </script>

    <!-- Typography: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet" media="print" onload="this.media='all'">

    <!-- Twin Campus Custom Design System (Auto Cache-Busting) -->
    <link rel="stylesheet" href="{{ asset('css/twin-campus.css') }}?v={{ file_exists(public_path('css/twin-campus.css')) ? filemtime(public_path('css/twin-campus.css')) : time() }}">

    <!-- Local Core Libraries (Instantaneous Zero-Latency Loading) -->
    <script src="{{ asset('js/lucide.min.js') }}"></script>
    <script src="{{ asset('js/chart.min.js') }}"></script>
    <script src="{{ asset('js/alpine.min.js') }}" defer></script>

    @livewireStyles
    @stack('styles')
</head>
<body>
    <div class="tc-app-layout">
        <!-- Collapsible Sidebar -->
        @include('layouts.sidebar')

        <!-- Mobile Sidebar Backdrop Overlay -->
        <div id="sidebar-backdrop" class="tc-sidebar-backdrop"></div>

        <!-- Main Wrapper -->
        <div class="tc-main-wrapper">
            <!-- Topbar -->
            @include('layouts.topbar')

            <!-- Main Page Content -->
            <main class="tc-content-container">
                @if(session('success'))
                    <div class="tc-alert tc-alert-success" style="margin-bottom: 1.25rem;">
                        <i data-lucide="check-circle" style="width: 20px; height: 20px; flex-shrink: 0;"></i>
                        <div style="flex: 1;">{{ session('success') }}</div>
                    </div>
                @endif

                @if(session('error'))
                    <div class="tc-alert tc-alert-danger" style="margin-bottom: 1.25rem;">
                        <i data-lucide="alert-octagon" style="width: 20px; height: 20px; flex-shrink: 0;"></i>
                        <div style="flex: 1;">{{ session('error') }}</div>
                    </div>
                @endif

                @if(session('warning'))
                    <div class="tc-alert tc-alert-warning" style="margin-bottom: 1.25rem;">
                        <i data-lucide="alert-triangle" style="width: 20px; height: 20px; flex-shrink: 0;"></i>
                        <div style="flex: 1;">{{ session('warning') }}</div>
                    </div>
                @endif

                @if(session('info'))
                    <div class="tc-alert tc-alert-info" style="margin-bottom: 1.25rem;">
                        <i data-lucide="info" style="width: 20px; height: 20px; flex-shrink: 0;"></i>
                        <div style="flex: 1;">{{ session('info') }}</div>
                    </div>
                @endif

                @yield('content')
            </main>

            <!-- Footer -->
            <footer style="padding: 1.5rem 2rem; border-top: 1px solid var(--border-subtle); background: var(--bg-card); display: flex; align-items: center; justify-content: space-between; font-size: 0.8rem; color: var(--text-muted); margin-top: auto;">
                <div>
                    <strong>Twin Campus</strong> &copy; {{ date('Y') }} Central Operating Platform. Enterprise Edition.
                </div>
                <div style="display: flex; gap: 1rem;">
                    <span>Institution: {{ \App\Models\SystemSetting::get('university_code', 'TCIU') }}</span>
                    <span>Session: {{ \App\Models\SystemSetting::get('academic_semester', 'Spring 2027') }}</span>
                </div>
            </footer>
        </div>
    </div>

    <!-- Core Twin Campus Scripts (Auto Cache-Busting) -->
    <script src="{{ asset('js/twin-campus.js') }}?v={{ file_exists(public_path('js/twin-campus.js')) ? filemtime(public_path('js/twin-campus.js')) : time() }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
        document.addEventListener('livewire:navigated', () => {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>

    @livewireScripts
    @stack('scripts')
</body>
</html>

