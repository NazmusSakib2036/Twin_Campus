<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $university['name'] }} — Chartered Higher Education Institution featuring multidisciplinary faculties, academic scholars, degree programs, and modern campus facilities.">
    <title>{{ $university['name'] }} ({{ $university['code'] }}) — Official University Portfolio</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v={{ file_exists(public_path('favicon.png')) ? filemtime(public_path('favicon.png')) : '2' }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : '2' }}">
    <link rel="apple-touch-icon" href="{{ asset('images/tc-logo-sm.png') }}">

    <!-- Immediate Theme Restoration (White default unless user selected Dark/System-Dark) -->
    <script>
        (function () {
            const valid = ['light', 'dark', 'system'];
            const stored = localStorage.getItem('tc_theme');
            const pref = valid.includes(stored) ? stored : 'light';
            let active = pref;
            if (pref === 'system') {
                active = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-theme', active);
            document.documentElement.style.colorScheme = active;
        })();
    </script>

    <!-- Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Local Interactive Icons & Alpine Engine -->
    <script src="{{ asset('js/lucide.min.js') }}"></script>
    <script src="{{ asset('js/alpine.min.js') }}" defer></script>

    <style>
        :root, [data-theme="light"] {
            color-scheme: light;
            --uni-bg: #FFFFFF;
            --uni-surface: #F8FAFC;
            --uni-surface-alt: #F1F5F9;
            --uni-header-bg: rgba(255, 255, 255, 0.94);
            --uni-border: #E2E8F0;
            --uni-border-strong: #CBD5E1;
            --uni-ink: #0F172A;
            --uni-body: #334155;
            --uni-muted: #64748B;
            --uni-primary: #2563EB;
            --uni-primary-dark: #1D4ED8;
            --uni-primary-soft: #EFF6FF;
            --uni-primary-border: #BFDBFE;
            --uni-teal: #0F766E;
            --uni-teal-soft: #F0FDFA;
            --uni-teal-border: #99F6E4;
            --uni-amber: #B45309;
            --uni-amber-soft: #FFFBEB;
            --uni-amber-border: #FDE68A;
            --uni-danger: #B91C1C;
            --uni-danger-soft: #FEF2F2;
            --uni-hero-bg: radial-gradient(circle at 12% 18%, rgba(37, 99, 235, 0.08), transparent 44%), radial-gradient(circle at 88% 12%, rgba(15, 118, 110, 0.07), transparent 40%), #FFFFFF;
            --uni-shadow-sm: 0 1px 3px rgba(15, 23, 42, 0.05), 0 1px 2px rgba(15, 23, 42, 0.03);
            --uni-shadow-md: 0 10px 26px rgba(15, 23, 42, 0.06);
            --uni-shadow-lg: 0 20px 48px rgba(15, 23, 42, 0.09);
            --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --font-display: 'Plus Jakarta Sans', 'Inter', sans-serif;
            --font-mono: 'JetBrains Mono', monospace;
        }

        [data-theme="dark"] {
            color-scheme: dark;
            --uni-bg: #0B1220;
            --uni-surface: #111A2E;
            --uni-surface-alt: #17233D;
            --uni-header-bg: rgba(11, 18, 32, 0.92);
            --uni-border: #1E2D4A;
            --uni-border-strong: #2B3F66;
            --uni-ink: #F8FAFC;
            --uni-body: #CBD5E1;
            --uni-muted: #94A3B8;
            --uni-primary: #3B82F6;
            --uni-primary-dark: #60A5FA;
            --uni-primary-soft: rgba(59, 130, 246, 0.14);
            --uni-primary-border: rgba(59, 130, 246, 0.34);
            --uni-teal: #2DD4BF;
            --uni-teal-soft: rgba(45, 212, 191, 0.12);
            --uni-teal-border: rgba(45, 212, 191, 0.32);
            --uni-amber: #FBBF24;
            --uni-amber-soft: rgba(251, 191, 36, 0.14);
            --uni-amber-border: rgba(251, 191, 36, 0.34);
            --uni-danger: #F87171;
            --uni-danger-soft: rgba(248, 113, 113, 0.14);
            --uni-hero-bg: radial-gradient(circle at 15% 15%, rgba(59, 130, 246, 0.16), transparent 46%), radial-gradient(circle at 88% 12%, rgba(45, 212, 191, 0.10), transparent 42%), #0B1220;
            --uni-shadow-sm: 0 2px 6px rgba(0, 0, 0, 0.32);
            --uni-shadow-md: 0 12px 28px rgba(0, 0, 0, 0.38);
            --uni-shadow-lg: 0 24px 52px rgba(0, 0, 0, 0.5);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; background-color: var(--uni-bg); color: var(--uni-ink); }
        body {
            font-family: var(--font-sans);
            background-color: var(--uni-bg);
            color: var(--uni-ink);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
            transition: background-color 0.2s ease, color 0.2s ease;
        }
        [x-cloak] { display: none !important; }
        a { color: inherit; text-decoration: none; }

        .container { width: 100%; max-width: 1280px; margin: 0 auto; padding: 0 1.35rem; }

        /* Top Utility Strip */
        .uni-top-strip {
            background: var(--uni-surface);
            border-bottom: 1px solid var(--uni-border);
            font-size: 0.76rem;
            color: var(--uni-body);
            padding: 0.45rem 0;
        }
        .uni-top-strip-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.65rem;
        }
        .uni-status-dot {
            display: inline-block;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10B981;
            margin-right: 0.4rem;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
        }

        /* Compact Theme Pill */
        .uni-theme-pill {
            display: inline-flex;
            align-items: center;
            gap: 2px;
            padding: 2px;
            border-radius: 999px;
            background: var(--uni-surface-alt);
            border: 1px solid var(--uni-border);
        }
        .uni-theme-btn {
            border: none;
            background: transparent;
            color: var(--uni-muted);
            padding: 4px 7px;
            border-radius: 999px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
        }
        .uni-theme-btn.active {
            background: var(--uni-primary);
            color: #FFFFFF;
        }

        /* Sticky Header */
        .uni-header {
            position: sticky;
            top: 0;
            z-index: 50;
            background: var(--uni-header-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--uni-border);
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
        }
        .uni-header-inner {
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.15rem;
        }
        .uni-brand {
            display: flex;
            align-items: center;
            gap: 0.78rem;
            min-width: 0;
            flex-shrink: 0;
        }
        .uni-crest {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            overflow: hidden;
            flex-shrink: 0;
            box-shadow: var(--uni-shadow-sm);
            border: 1.5px solid var(--uni-primary-border);
        }
        .uni-brand-text { min-width: 0; }
        .uni-brand-name {
            font-family: var(--font-display);
            font-weight: 800;
            font-size: 0.98rem;
            color: var(--uni-ink);
            line-height: 1.2;
            letter-spacing: -0.015em;
            white-space: nowrap;
        }
        .uni-brand-sub {
            font-size: 0.67rem;
            font-weight: 700;
            color: var(--uni-primary);
            letter-spacing: 0.55px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .uni-nav {
            display: flex;
            align-items: center;
            gap: 0.22rem;
            padding: 0.25rem;
            border-radius: 12px;
            background: var(--uni-surface);
            border: 1px solid var(--uni-border);
        }
        .uni-nav-link {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--uni-body);
            padding: 0.42rem 0.72rem;
            border-radius: 8px;
            transition: background-color 0.15s ease, color 0.15s ease;
            white-space: nowrap;
        }
        .uni-nav-link:hover,
        .uni-nav-link.is-active {
            background: var(--uni-primary-soft);
            color: var(--uni-primary);
        }

        /* Top Scroll Progress Indicator & Back-To-Top */
        .uni-scroll-bar {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            z-index: 95;
            background: linear-gradient(90deg, var(--uni-primary), #0F766E);
            transition: width 0.08s linear;
            pointer-events: none;
        }
        .uni-back-top {
            position: fixed;
            right: 1.25rem;
            bottom: 1.25rem;
            z-index: 65;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--uni-primary);
            color: #FFFFFF;
            border: none;
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.35);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.18s ease, background-color 0.18s ease;
        }
        .uni-back-top:hover { background: var(--uni-primary-dark); transform: translateY(-2px); }

        /* Right Slide-Over Mobile Drawer */
        .uni-drawer-backdrop {
            position: fixed;
            inset: 0;
            z-index: 85;
            background: rgba(15, 23, 42, 0.52);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
        }
        .uni-drawer-panel {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            width: min(330px, 86vw);
            z-index: 90;
            background: var(--uni-bg);
            border-left: 1px solid var(--uni-border);
            box-shadow: -14px 0 42px rgba(15, 23, 42, 0.24);
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }
        .uni-drawer-link {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.72rem 0.9rem;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--uni-body);
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .uni-drawer-link:hover {
            background: var(--uni-primary-soft);
            color: var(--uni-primary);
        }

        .uni-header-actions {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            flex-shrink: 0;
        }
        .uni-btn-sm {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.52rem 0.95rem;
            border-radius: 10px;
            font-size: 0.82rem;
            font-weight: 700;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.18s ease;
            white-space: nowrap;
        }
        .uni-btn-primary {
            background: var(--uni-primary);
            color: #FFFFFF;
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.22);
        }
        .uni-btn-primary:hover { background: var(--uni-primary-dark); transform: translateY(-1px); }
        .uni-btn-teal {
            background: #0F766E;
            color: #FFFFFF;
        }
        .uni-btn-teal:hover { background: #115E59; transform: translateY(-1px); }
        .uni-btn-outline {
            background: var(--uni-bg);
            color: var(--uni-ink);
            border-color: var(--uni-border-strong);
        }
        .uni-btn-outline:hover { border-color: var(--uni-primary); color: var(--uni-primary); }

        .uni-mobile-toggle {
            display: none;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 1px solid var(--uni-border-strong);
            background: var(--uni-bg);
            color: var(--uni-ink);
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }

        /* Hero Section */
        .uni-hero {
            background: var(--uni-hero-bg);
            border-bottom: 1px solid var(--uni-border);
            padding: 2.5rem 0 3.25rem;
        }
        .uni-hero-grid {
            display: grid;
            grid-template-columns: 1.08fr 0.92fr;
            gap: 2.5rem;
            align-items: start;
        }
        .uni-hero-left {
            padding-top: 0.25rem;
        }
        .uni-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.35rem 0.85rem;
            border-radius: 999px;
            background: var(--uni-primary-soft);
            border: 1px solid var(--uni-primary-border);
            color: var(--uni-primary);
            font-size: 0.74rem;
            font-weight: 700;
            margin-bottom: 1.15rem;
        }
        .uni-hero-title {
            font-family: var(--font-display);
            font-size: clamp(1.95rem, 3.8vw, 3.05rem);
            font-weight: 800;
            line-height: 1.12;
            letter-spacing: -0.025em;
            color: var(--uni-ink);
            margin-bottom: 1rem;
        }
        .uni-hero-subtitle {
            font-size: 1.02rem;
            color: var(--uni-body);
            line-height: 1.65;
            margin-bottom: 1.75rem;
            max-width: 600px;
        }
        .uni-hero-ctas {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-bottom: 1.75rem;
        }
        .uni-btn-lg {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.78rem 1.35rem;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 700;
            border: 1px solid transparent;
            transition: all 0.18s ease;
        }
        .uni-trust-row {
            display: flex;
            flex-wrap: wrap;
            gap: 1.25rem;
            font-size: 0.8rem;
            color: var(--uni-muted);
            font-weight: 600;
        }
        .uni-trust-item {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }

        /* Hero Factbook Card */
        .uni-hero-card {
            background: var(--uni-surface);
            border: 1px solid var(--uni-border);
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: var(--uni-shadow-lg);
            display: flex;
            flex-direction: column;
            gap: 1.15rem;
        }
        .uni-snapshot-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.85rem;
        }
        .uni-snapshot-item {
            background: var(--uni-bg);
            border: 1px solid var(--uni-border);
            border-radius: 14px;
            padding: 0.95rem 1rem;
        }
        .uni-snapshot-num {
            font-family: var(--font-display);
            font-size: 1.55rem;
            font-weight: 800;
            color: var(--uni-primary);
            line-height: 1.1;
        }
        .uni-snapshot-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--uni-muted);
            margin-top: 0.25rem;
        }

        /* Quick Access Launcher Strip */
        .uni-quick-strip {
            padding: 1.75rem 0;
            background: var(--uni-surface);
            border-bottom: 1px solid var(--uni-border);
        }
        .uni-quick-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }
        .uni-quick-tile {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding: 1rem 1.1rem;
            background: var(--uni-bg);
            border: 1px solid var(--uni-border);
            border-radius: 14px;
            transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .uni-quick-tile:hover {
            transform: translateY(-2px);
            border-color: var(--uni-primary-border);
            box-shadow: var(--uni-shadow-md);
        }
        .uni-quick-icon {
            width: 42px;
            height: 42px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Sections & Cards */
        .uni-section { padding: 4.25rem 0; }
        .uni-section-tinted {
            background: var(--uni-surface);
            border-top: 1px solid var(--uni-border);
            border-bottom: 1px solid var(--uni-border);
        }
        .uni-section-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.25rem;
            margin-bottom: 2.15rem;
        }
        .uni-section-kicker {
            font-size: 0.74rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.85px;
            color: var(--uni-primary);
            margin-bottom: 0.35rem;
        }
        .uni-section-title {
            font-family: var(--font-display);
            font-size: clamp(1.5rem, 2.5vw, 2.05rem);
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--uni-ink);
            line-height: 1.2;
        }
        .uni-section-desc {
            font-size: 0.94rem;
            color: var(--uni-muted);
            max-width: 630px;
            margin-top: 0.45rem;
        }

        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.35rem; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.35rem; }

        .uni-card {
            background: var(--uni-bg);
            border: 1px solid var(--uni-border);
            border-radius: 16px;
            padding: 1.4rem;
            box-shadow: var(--uni-shadow-sm);
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .uni-card-hover:hover {
            transform: translateY(-2px);
            box-shadow: var(--uni-shadow-md);
            border-color: var(--uni-primary-border);
        }

        /* Badges */
        .uni-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.22rem 0.62rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .badge-blue { background: var(--uni-primary-soft); color: var(--uni-primary); border: 1px solid var(--uni-primary-border); }
        .badge-teal { background: var(--uni-teal-soft); color: var(--uni-teal); border: 1px solid var(--uni-teal-border); }
        .badge-amber { background: var(--uni-amber-soft); color: var(--uni-amber); border: 1px solid var(--uni-amber-border); }
        .badge-slate { background: var(--uni-surface-alt); color: var(--uni-body); border: 1px solid var(--uni-border); }
        .badge-red { background: var(--uni-danger-soft); color: var(--uni-danger); border: 1px solid rgba(239, 68, 68, 0.35); }

        /* Scrollable Filter Tabs */
        .uni-tab-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            max-width: 100%;
        }
        .uni-tab-btn {
            padding: 0.44rem 0.92rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            border: 1px solid var(--uni-border);
            background: var(--uni-bg);
            color: var(--uni-body);
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .uni-tab-btn.active {
            background: var(--uni-primary);
            border-color: var(--uni-primary);
            color: #FFFFFF;
        }

        /* Search Inputs */
        .uni-search-wrap { position: relative; min-width: 240px; flex: 1; }
        .uni-search-input {
            width: 100%;
            height: 42px;
            padding: 0 0.95rem 0 2.55rem;
            border-radius: 10px;
            border: 1px solid var(--uni-border-strong);
            background: var(--uni-bg);
            color: var(--uni-ink);
            font-size: 0.875rem;
            outline: none;
        }
        .uni-search-input:focus { border-color: var(--uni-primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14); }
        .uni-search-input option { background: var(--uni-bg); color: var(--uni-ink); }

        /* Table */
        .uni-table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
        .uni-table th {
            text-align: left;
            padding: 0.72rem 0.9rem;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--uni-muted);
            background: var(--uni-surface);
            border-bottom: 1px solid var(--uni-border);
            white-space: nowrap;
        }
        .uni-table td {
            padding: 0.65rem 0.9rem;
            border-bottom: 1px solid var(--uni-border);
            color: var(--uni-body);
        }

        /* Modals */
        .uni-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 100;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .uni-modal {
            background: var(--uni-bg);
            border: 1px solid var(--uni-border);
            border-radius: 20px;
            width: 100%;
            max-width: 640px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--uni-shadow-lg);
        }

        /* Footer */
        .uni-footer {
            background: var(--uni-surface);
            border-top: 1px solid var(--uni-border);
            padding: 3.75rem 0 2rem;
            color: var(--uni-body);
        }
        .uni-footer-grid {
            display: grid;
            grid-template-columns: 1.35fr 0.95fr 1.15fr 1fr;
            gap: 2.25rem;
            padding-bottom: 2.25rem;
            border-bottom: 1px solid var(--uni-border);
        }

        /* Tablet & Narrow Laptop Breakpoint */
        @media (max-width: 1160px) {
            .uni-nav,
            .uni-header-desktop-only { display: none !important; }
            .uni-mobile-toggle { display: inline-flex; }
            .uni-hero-grid { grid-template-columns: 1fr; gap: 1.85rem; }
            .uni-hero-card { order: -1; }
            .grid-3,
            .uni-footer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .uni-quick-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        /* Mobile Breakpoint */
        @media (max-width: 767px) {
            .container { padding: 0 1rem; }
            .uni-top-contacts { display: none !important; }
            .uni-header-inner { height: 64px; gap: 0.6rem; }
            .uni-brand { flex-shrink: 1; }
            .uni-brand-name { font-size: 0.88rem; max-width: 185px; overflow: hidden; text-overflow: ellipsis; }
            .uni-brand-sub { font-size: 0.62rem; }
            .uni-hero { padding: 1.65rem 0 2.35rem; }
            .uni-hero-grid,
            .grid-2,
            .grid-3,
            .uni-quick-grid,
            .uni-footer-grid { grid-template-columns: 1fr; }
            .uni-hero-card { order: -1; }
            .uni-hero-ctas .uni-btn-lg { width: 100%; }
            .uni-section { padding: 2.85rem 0; }
            .uni-tab-bar {
                flex-wrap: nowrap;
                overflow-x: auto;
                padding-bottom: 0.35rem;
                -webkit-overflow-scrolling: touch;
            }
            .uni-directory-filters { width: 100%; flex-direction: column; align-items: stretch !important; }
            .uni-directory-filters .uni-search-wrap,
            .uni-directory-filters select { width: 100% !important; max-width: none !important; }
        }
    </style>
</head>
<body x-data="universityPortfolio()" x-init="initPortfolio()" @keydown.escape.window="mobileNavOpen = false">
    @php $mainCampus = $campuses->first(); @endphp

    <!-- Top Reading Progress Bar -->
    <div class="uni-scroll-bar" :style="'width: ' + scrollProgress + '%'" aria-hidden="true"></div>

    <!-- 1. Top Utility Bar -->
    <div class="uni-top-strip">
        <div class="container uni-top-strip-inner">
            <div style="display: flex; align-items: center; gap: 0.9rem; flex-wrap: wrap;">
                <span style="display: inline-flex; align-items: center; font-weight: 600;">
                    <span class="uni-status-dot"></span>
                    <span>Term: {{ $currentSemester?->name ?? $university['academic_semester'] }} &bull; {{ $currentSemester?->academicSession?->name ?? $university['academic_year'] }}</span>
                </span>
                @if($currentSemester?->registration_open)
                    <span class="uni-badge badge-teal" style="padding: 0.1rem 0.55rem;">Registration Open</span>
                @endif
            </div>

            <div style="display: flex; align-items: center; gap: 1rem;">
                <div class="uni-top-contacts" style="display: flex; align-items: center; gap: 1rem; color: var(--uni-muted);">
                    <span style="display: inline-flex; align-items: center; gap: 0.32rem;">
                        <i data-lucide="mail" style="width: 13px; height: 13px; color: var(--uni-primary);"></i>
                        {{ $university['contact_email'] }}
                    </span>
                    @if($mainCampus?->contact_phone)
                        <span style="display: inline-flex; align-items: center; gap: 0.32rem;">
                            <i data-lucide="phone" style="width: 13px; height: 13px; color: var(--uni-primary);"></i>
                            {{ $mainCampus->contact_phone }}
                        </span>
                    @endif
                </div>

                <!-- Theme Toggle -->
                <div class="uni-theme-pill" role="group" aria-label="Theme Switcher">
                    <button type="button" class="uni-theme-btn" :class="themeMode === 'light' ? 'active' : ''" @click="setTheme('light')" title="Light Theme">
                        <i data-lucide="sun" style="width: 13px; height: 13px;"></i>
                    </button>
                    <button type="button" class="uni-theme-btn" :class="themeMode === 'dark' ? 'active' : ''" @click="setTheme('dark')" title="Dark Theme">
                        <i data-lucide="moon" style="width: 13px; height: 13px;"></i>
                    </button>
                    <button type="button" class="uni-theme-btn" :class="themeMode === 'system' ? 'active' : ''" @click="setTheme('system')" title="System Theme">
                        <i data-lucide="laptop" style="width: 13px; height: 13px;"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Responsive Sticky Header -->
    <header class="uni-header">
        <div class="container uni-header-inner">
            <a href="{{ route('home') }}" class="uni-brand">
                <div class="uni-crest">
                    <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus University Logo" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                </div>
                <div class="uni-brand-text">
                    <div class="uni-brand-name">{{ $university['name'] }}</div>
                    <div class="uni-brand-sub">{{ $university['code'] }} &bull; Academic Registry</div>
                </div>
            </a>

            <nav class="uni-nav" aria-label="Main University Navigation">
                <a href="#about" class="uni-nav-link" :class="activeSection === 'about' ? 'is-active' : ''">About</a>
                <a href="#faculties" class="uni-nav-link" :class="activeSection === 'faculties' ? 'is-active' : ''">Faculties</a>
                <a href="#faculty-directory" class="uni-nav-link" :class="activeSection === 'faculty-directory' ? 'is-active' : ''">Faculty</a>
                <a href="#programs" class="uni-nav-link" :class="activeSection === 'programs' ? 'is-active' : ''">Programs</a>
                <a href="#campuses" class="uni-nav-link" :class="activeSection === 'campuses' ? 'is-active' : ''">Campuses</a>
                <a href="#notices" class="uni-nav-link" :class="activeSection === 'notices' ? 'is-active' : ''">Notices</a>
                <a href="#contact" class="uni-nav-link" :class="activeSection === 'contact' ? 'is-active' : ''">Contact</a>
            </nav>

            <div class="uni-header-actions">
                <a href="{{ route('public.admission.create') }}" class="uni-btn-sm uni-btn-teal uni-header-desktop-only">
                    <i data-lucide="user-plus" style="width: 15px; height: 15px;"></i>
                    <span>Apply Online</span>
                </a>
                <a href="{{ route('login') }}" class="uni-btn-sm uni-btn-primary" title="Sign in to Twin Campus Portal">
                    <i data-lucide="log-in" style="width: 15px; height: 15px;"></i>
                    <span>Portal</span>
                </a>
                <button type="button" class="uni-mobile-toggle" @click="mobileNavOpen = true" :aria-expanded="mobileNavOpen" aria-label="Open Menu">
                    <i data-lucide="menu" style="width: 20px; height: 20px;"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Right-Side Slide-Over Mobile Navigation Drawer -->
    <div x-show="mobileNavOpen"
         x-cloak
         x-transition.opacity.duration.200ms
         class="uni-drawer-backdrop"
         @click="mobileNavOpen = false"
         aria-hidden="true"></div>

    <aside x-show="mobileNavOpen"
           x-cloak
           x-transition:enter="transition transform ease-out duration-250"
           x-transition:enter-start="translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transition transform ease-in duration-200"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="translate-x-full"
           class="uni-drawer-panel"
           style="transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1);"
           aria-label="Mobile Navigation Drawer">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 1rem 1.15rem; border-bottom: 1px solid var(--uni-border);">
            <div style="display: flex; align-items: center; gap: 0.65rem; min-width: 0;">
                <div class="uni-crest" style="width: 36px; height: 36px;">
                    <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                </div>
                <div style="min-width: 0;">
                    <div style="font-family: var(--font-display); font-weight: 800; font-size: 0.88rem; color: var(--uni-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $university['short_name'] }}</div>
                    <div style="font-size: 0.65rem; font-weight: 700; color: var(--uni-primary); letter-spacing: 0.4px; text-transform: uppercase;">Navigation</div>
                </div>
            </div>
            <button type="button" @click="mobileNavOpen = false" aria-label="Close Menu" style="width: 34px; height: 34px; border-radius: 9px; border: 1px solid var(--uni-border-strong); background: var(--uni-surface); color: var(--uni-ink); display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                <i data-lucide="x" style="width: 17px; height: 17px;"></i>
            </button>
        </div>

        <nav style="padding: 1rem; display: flex; flex-direction: column; gap: 0.25rem; flex: 1;">
            <a href="#about" @click="mobileNavOpen = false" class="uni-drawer-link">
                <i data-lucide="landmark" style="width: 16px; height: 16px; color: var(--uni-primary);"></i> About University
            </a>
            <a href="#faculties" @click="mobileNavOpen = false" class="uni-drawer-link">
                <i data-lucide="layers" style="width: 16px; height: 16px; color: var(--uni-primary);"></i> Faculties &amp; Departments
            </a>
            <a href="#faculty-directory" @click="mobileNavOpen = false" class="uni-drawer-link">
                <i data-lucide="users" style="width: 16px; height: 16px; color: var(--uni-primary);"></i> Faculty Directory
            </a>
            <a href="#programs" @click="mobileNavOpen = false" class="uni-drawer-link">
                <i data-lucide="graduation-cap" style="width: 16px; height: 16px; color: var(--uni-primary);"></i> Programs &amp; Waivers
            </a>
            <a href="#campuses" @click="mobileNavOpen = false" class="uni-drawer-link">
                <i data-lucide="building-2" style="width: 16px; height: 16px; color: var(--uni-primary);"></i> Campuses &amp; Facilities
            </a>
            <a href="#notices" @click="mobileNavOpen = false" class="uni-drawer-link">
                <i data-lucide="megaphone" style="width: 16px; height: 16px; color: var(--uni-primary);"></i> Official Notices
            </a>
            <a href="#faq" @click="mobileNavOpen = false" class="uni-drawer-link">
                <i data-lucide="help-circle" style="width: 16px; height: 16px; color: var(--uni-primary);"></i> Admission FAQ
            </a>
            <a href="#contact" @click="mobileNavOpen = false" class="uni-drawer-link">
                <i data-lucide="phone-call" style="width: 16px; height: 16px; color: var(--uni-primary);"></i> Contact Directory
            </a>
        </nav>

        <div style="padding: 1rem; border-top: 1px solid var(--uni-border); background: var(--uni-surface); display: grid; gap: 0.55rem;">
            <a href="{{ route('public.admission.create') }}" class="uni-btn-sm uni-btn-teal" style="width: 100%; height: 42px;">
                <i data-lucide="user-plus" style="width: 15px; height: 15px;"></i>
                <span>Apply Online</span>
            </a>
            <a href="{{ route('login') }}" class="uni-btn-sm uni-btn-primary" style="width: 100%; height: 42px;">
                <i data-lucide="log-in" style="width: 15px; height: 15px;"></i>
                <span>Enter University Portal</span>
            </a>
        </div>
    </aside>

    <!-- 3. Modern Editorial Hero Section -->
    <section class="uni-hero" id="top">
        <div class="container uni-hero-grid">
            <div class="uni-hero-left">
                <div class="uni-eyebrow">
                    <i data-lucide="graduation-cap" style="width: 15px; height: 15px;"></i>
                    <span>Chartered Research &amp; Academic Excellence &bull; {{ $university['code'] }}</span>
                </div>

                <h1 class="uni-hero-title">{{ $university['name'] }}</h1>

                <p class="uni-hero-subtitle">
                    Advancing higher education through multidisciplinary faculties, outcome-based curricula, and distinguished academic mentorship across Science &amp; Engineering, Business Administration, Humanities, and Law.
                </p>

                <div class="uni-hero-ctas">
                    <a href="{{ route('public.admission.create') }}" class="uni-btn-lg uni-btn-teal">
                        <i data-lucide="user-plus" style="width: 18px; height: 18px;"></i>
                        <span>Apply for Admission</span>
                    </a>
                    <a href="{{ route('login') }}" class="uni-btn-lg uni-btn-primary">
                        <i data-lucide="shield-check" style="width: 18px; height: 18px;"></i>
                        <span>Enter University Portal</span>
                    </a>
                </div>

                <div class="uni-trust-row">
                    <span class="uni-trust-item">
                        <i data-lucide="check-circle-2" style="width: 15px; height: 15px; color: #10B981;"></i>
                        UGC 4.00 Standard
                    </span>
                    <span class="uni-trust-item">
                        <i data-lucide="award" style="width: 15px; height: 15px; color: var(--uni-primary);"></i>
                        Up to 100% Merit Waivers
                    </span>
                    <span class="uni-trust-item">
                        <i data-lucide="qr-code" style="width: 15px; height: 15px; color: var(--uni-teal);"></i>
                        QR-Verified Digital Identity
                    </span>
                </div>
            </div>

            <!-- Right: Campus Visual & Institutional Factbook Card -->
            <div class="uni-hero-card" style="padding: 1rem; gap: 1rem;">
                <!-- Campus Showcase Photograph -->
                <div style="position: relative; border-radius: 15px; overflow: hidden; aspect-ratio: 16 / 9; border: 1px solid var(--uni-border); background: #0f172a;">
                    <img src="{{ asset('images/campus-hero.jpg') }}?v={{ file_exists(public_path('images/campus-hero.jpg')) ? filemtime(public_path('images/campus-hero.jpg')) : '2' }}"
                         alt="{{ $university['name'] }} Campus"
                         style="width: 100%; height: 100%; object-fit: cover; display: block;">
                    <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(15, 23, 42, 0) 58%, rgba(15, 23, 42, 0.65) 100%);"></div>

                    <div style="position: absolute; top: 0.75rem; right: 0.75rem;">
                        <span style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.28rem 0.7rem; border-radius: 999px; background: rgba(15, 23, 42, 0.72); backdrop-filter: blur(8px); color: #f8fafc; font-size: 0.72rem; font-weight: 700; border: 1px solid rgba(255, 255, 255, 0.18);">
                            {{ $university['code'] }} &bull; {{ $university['academic_year'] }}
                        </span>
                    </div>

                    <div style="position: absolute; bottom: 0.85rem; left: 0.95rem; right: 0.95rem; color: #ffffff;">
                        <div style="font-family: var(--font-display); font-weight: 800; font-size: 1.02rem; line-height: 1.25;">
                            {{ $university['name'] }}
                        </div>
                        <div style="font-size: 0.76rem; color: #e2e8f0; margin-top: 3px;">
                            {{ $mainCampus?->address ?? 'Plot 14, Knowledge City Avenue, Dhaka 1229' }}
                        </div>
                    </div>
                </div>

                <!-- University at a Glance Stats -->
                <div style="padding: 0.15rem 0.35rem 0.25rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.7rem;">
                        <span style="font-size: 0.72rem; font-weight: 800; color: var(--uni-primary); text-transform: uppercase; letter-spacing: 0.7px;">
                            Institutional Factbook
                        </span>
                        <span style="font-size: 0.76rem; font-weight: 700; color: var(--uni-muted);">
                            University at a Glance
                        </span>
                    </div>

                    <div class="uni-snapshot-grid">
                        <div class="uni-snapshot-item" style="padding: 0.8rem 0.9rem;">
                            <div class="uni-snapshot-num" style="font-size: 1.38rem;">{{ $stats['faculties_count'] }}</div>
                            <div class="uni-snapshot-label">Academic Faculties</div>
                        </div>
                        <div class="uni-snapshot-item" style="padding: 0.8rem 0.9rem;">
                            <div class="uni-snapshot-num" style="font-size: 1.38rem;">{{ $stats['departments_count'] }}</div>
                            <div class="uni-snapshot-label">Departments</div>
                        </div>
                        <div class="uni-snapshot-item" style="padding: 0.8rem 0.9rem;">
                            <div class="uni-snapshot-num" style="font-size: 1.38rem;">{{ $stats['faculty_members_count'] }}</div>
                            <div class="uni-snapshot-label">Faculty &amp; Scholars</div>
                        </div>
                        <div class="uni-snapshot-item" style="padding: 0.8rem 0.9rem;">
                            <div class="uni-snapshot-num" style="font-size: 1.38rem;">{{ $stats['programs_count'] }} / {{ $stats['courses_count'] }}</div>
                            <div class="uni-snapshot-label">Programs &amp; Courses</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3B. Quick Services Launcher -->
    <section class="uni-quick-strip" aria-label="Quick University Services">
        <div class="container">
            <div class="uni-quick-grid">
                <a href="{{ route('public.admission.create') }}" class="uni-quick-tile">
                    <div class="uni-quick-icon" style="background: var(--uni-teal-soft); color: var(--uni-teal);">
                        <i data-lucide="file-plus-2" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 0.88rem; color: var(--uni-ink);">Online Admission</div>
                        <div style="font-size: 0.75rem; color: var(--uni-muted);">Apply &amp; track application</div>
                    </div>
                </a>

                <a href="#programs" class="uni-quick-tile">
                    <div class="uni-quick-icon" style="background: var(--uni-amber-soft); color: var(--uni-amber);">
                        <i data-lucide="graduation-cap" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 0.88rem; color: var(--uni-ink);">Programs &amp; Aid</div>
                        <div style="font-size: 0.75rem; color: var(--uni-muted);">Degrees, credits &amp; waivers</div>
                    </div>
                </a>

                <a href="{{ route('face-login') }}" class="uni-quick-tile">
                    <div class="uni-quick-icon" style="background: var(--uni-primary-soft); color: var(--uni-primary);">
                        <i data-lucide="scan-face" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 0.88rem; color: var(--uni-ink);">Biometric Sign In</div>
                        <div style="font-size: 0.75rem; color: var(--uni-muted);">Verify face to access portal</div>
                    </div>
                </a>

                <a href="{{ route('login') }}" class="uni-quick-tile">
                    <div class="uni-quick-icon" style="background: var(--uni-surface-alt); color: var(--uni-ink);">
                        <i data-lucide="layout-dashboard" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 0.88rem; color: var(--uni-ink);">Campus ERP Portal</div>
                        <div style="font-size: 0.75rem; color: var(--uni-muted);">Students, Faculty &amp; Staff</div>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- 4. University Profile, Mission & Governance Leadership (#about) -->
    <section class="uni-section uni-section-tinted" id="about">
        <div class="container">
            <div class="uni-section-head">
                <div>
                    <div class="uni-section-kicker">University Profile &amp; Governance</div>
                    <h2 class="uni-section-title">Academic Mission &amp; Institutional Pillars</h2>
                    <p class="uni-section-desc">
                        Designed to cultivate analytical leadership, ethical scholarship, and technical mastery under transparent institutional governance.
                    </p>
                </div>
                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <span class="uni-badge badge-slate">UGC 4.00 Grading Scale</span>
                    <span class="uni-badge badge-teal">Outcome-Based Curricula</span>
                </div>
            </div>

            <div class="grid-3" style="margin-bottom: 2.75rem;">
                <div class="uni-card uni-card-hover">
                    <div style="width: 44px; height: 44px; border-radius: 12px; background: var(--uni-primary-soft); color: var(--uni-primary); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                        <i data-lucide="award" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h3 style="font-family: var(--font-display); font-size: 1.05rem; font-weight: 800; margin-bottom: 0.45rem;">Outcome-Based Education</h3>
                    <p style="font-size: 0.88rem; color: var(--uni-muted); line-height: 1.65;">
                        Every undergraduate and graduate curriculum maps Course Learning Outcomes (CLOs) directly to Program Learning Outcomes (PLOs) with strict academic prerequisites.
                    </p>
                </div>

                <div class="uni-card uni-card-hover">
                    <div style="width: 44px; height: 44px; border-radius: 12px; background: var(--uni-teal-soft); color: var(--uni-teal); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                        <i data-lucide="cpu" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h3 style="font-family: var(--font-display); font-size: 1.05rem; font-weight: 800; margin-bottom: 0.45rem;">Research &amp; Smart Laboratories</h3>
                    <p style="font-size: 0.88rem; color: var(--uni-muted); line-height: 1.65;">
                        Dedicated GPU-powered AI &amp; Neural Systems laboratories, Cloud clusters, electronics instrumentation suites, and a multi-tier digital thesis archive.
                    </p>
                </div>

                <div class="uni-card uni-card-hover">
                    <div style="width: 44px; height: 44px; border-radius: 12px; background: var(--uni-amber-soft); color: var(--uni-amber); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                        <i data-lucide="landmark" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h3 style="font-family: var(--font-display); font-size: 1.05rem; font-weight: 800; margin-bottom: 0.45rem;">Merit Scholarships &amp; Access</h3>
                    <p style="font-size: 0.88rem; color: var(--uni-muted); line-height: 1.65;">
                        Up to 100% Chancellor's Merit waivers, Dean's Honor List awards, and need-based financial aid empowering deserving students across all programs.
                    </p>
                </div>
            </div>

            @if($leadership->isNotEmpty())
                <div>
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.15rem;">
                        <h3 style="font-family: var(--font-display); font-size: 1.12rem; font-weight: 800; color: var(--uni-ink); display: flex; align-items: center; gap: 0.5rem;">
                            <i data-lucide="users" style="width: 18px; height: 18px; color: var(--uni-primary);"></i>
                            Institutional Administration &amp; Academic Council
                        </h3>
                    </div>

                    <div class="grid-3">
                        @foreach($leadership as $leader)
                            @php
                                $lPhoto = $leader->avatar_url && file_exists(public_path($leader->avatar_url)) ? asset($leader->avatar_url) : null;
                                $lWords = preg_split('/\s+/', trim($leader->name));
                                $lInitials = count($lWords) >= 2
                                    ? strtoupper(substr($lWords[0], 0, 1) . substr(end($lWords), 0, 1))
                                    : strtoupper(substr($leader->name, 0, 2));
                                $lRole = $leader->roles->first()?->name ?? ucfirst($leader->account_type);
                            @endphp
                            <div class="uni-card" style="padding: 1.1rem; display: flex; align-items: center; gap: 0.9rem;">
                                @if($lPhoto)
                                    <img src="{{ $lPhoto }}" alt="{{ $leader->name }}" style="width: 50px; height: 50px; border-radius: 12px; object-fit: cover; border: 1px solid var(--uni-border); flex-shrink: 0;">
                                @else
                                    <div style="width: 50px; height: 50px; border-radius: 12px; background: var(--uni-primary-soft); color: var(--uni-primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.95rem; border: 1px solid var(--uni-primary-border); flex-shrink: 0;">
                                        {{ $lInitials }}
                                    </div>
                                @endif
                                <div style="min-width: 0;">
                                    <div style="font-weight: 700; font-size: 0.92rem; color: var(--uni-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $leader->name }}</div>
                                    <div style="font-size: 0.76rem; font-weight: 600; color: var(--uni-primary);">{{ $lRole }}</div>
                                    <div style="font-size: 0.74rem; color: var(--uni-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        {{ $leader->department?->name ?? 'Central Administration' }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    <!-- 5. All Academic Faculties & Departments (#faculties) -->
    <section class="uni-section" id="faculties">
        <div class="container">
            <div class="uni-section-head">
                <div>
                    <div class="uni-section-kicker">Academic Schools &amp; Structure</div>
                    <h2 class="uni-section-title">All Faculties &amp; Academic Departments</h2>
                    <p class="uni-section-desc">
                        Browse all chartered academic faculties, specialized departments, leadership contacts, and accredited degree pathways.
                    </p>
                </div>

                @if($faculties->isNotEmpty())
                    <div class="uni-tab-bar" role="tablist" aria-label="Filter Faculties">
                        <button type="button" class="uni-tab-btn" :class="selectedFaculty === 'all' ? 'active' : ''" @click="selectedFaculty = 'all'">
                            All Faculties ({{ $faculties->count() }})
                        </button>
                        @foreach($faculties as $fac)
                            <button type="button" class="uni-tab-btn" :class="selectedFaculty === '{{ $fac->code }}' ? 'active' : ''" @click="selectedFaculty = '{{ $fac->code }}'">
                                {{ $fac->code }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            @if($faculties->isEmpty())
                <div class="uni-card" style="text-align: center; padding: 3rem; color: var(--uni-muted);">
                    Academic faculty structures are currently being updated by the Office of the Registrar.
                </div>
            @else
                <div style="display: flex; flex-direction: column; gap: 1.75rem;">
                    @foreach($faculties as $faculty)
                        <div class="uni-card" x-show="selectedFaculty === 'all' || selectedFaculty === '{{ $faculty->code }}'" style="padding: 1.5rem;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; padding-bottom: 1.15rem; border-bottom: 1px solid var(--uni-border);">
                                <div>
                                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.45rem;">
                                        <span class="uni-badge badge-blue" style="font-family: var(--font-mono);">{{ $faculty->code }}</span>
                                        <span class="uni-badge badge-teal">{{ $faculty->departments->count() }} {{ Str::plural('Department', $faculty->departments->count()) }}</span>
                                    </div>
                                    <h3 style="font-family: var(--font-display); font-size: 1.3rem; font-weight: 800; color: var(--uni-ink);">
                                        {{ $faculty->name }}
                                    </h3>
                                    @if($faculty->description)
                                        <p style="font-size: 0.88rem; color: var(--uni-muted); margin-top: 0.35rem;">{{ $faculty->description }}</p>
                                    @endif
                                </div>

                                <div style="padding: 0.6rem 0.95rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border);">
                                    <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--uni-muted);">Faculty Dean</div>
                                    <div style="font-size: 0.86rem; font-weight: 700; color: var(--uni-ink); margin-top: 2px;">
                                        {{ $faculty->dean?->name ?? 'Office of the Dean (' . $faculty->code . ')' }}
                                    </div>
                                </div>
                            </div>

                            <div class="grid-2" style="margin-top: 1.25rem;">
                                @forelse($faculty->departments as $dept)
                                    <div style="padding: 1.15rem; border-radius: 14px; background: var(--uni-surface); border: 1px solid var(--uni-border); display: flex; flex-direction: column; justify-content: space-between; gap: 0.9rem;">
                                        <div>
                                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.45rem;">
                                                <span class="uni-badge badge-slate" style="font-family: var(--font-mono);">{{ $dept->code }}</span>
                                                <span style="font-size: 0.74rem; font-weight: 700; color: var(--uni-primary);">
                                                    {{ $dept->courses->count() }} Active {{ Str::plural('Course', $dept->courses->count()) }}
                                                </span>
                                            </div>

                                            <h4 style="font-family: var(--font-display); font-size: 1rem; font-weight: 800; color: var(--uni-ink);">
                                                {{ $dept->name }}
                                            </h4>

                                            <div style="margin-top: 0.55rem; font-size: 0.81rem; color: var(--uni-body); display: flex; flex-direction: column; gap: 0.25rem;">
                                                <div>
                                                    <strong>Department Head:</strong>
                                                    {{ $dept->head?->name ?? 'Academic Council Oversight' }}
                                                </div>
                                                @if($dept->contact_email)
                                                    <div><strong>Email:</strong> {{ $dept->contact_email }}</div>
                                                @endif
                                                @if($dept->contact_phone)
                                                    <div><strong>Phone:</strong> {{ $dept->contact_phone }}</div>
                                                @endif
                                            </div>
                                        </div>

                                        @if($dept->programs->isNotEmpty())
                                            <div style="padding-top: 0.7rem; border-top: 1px solid var(--uni-border);">
                                                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted); margin-bottom: 0.35rem;">Offered Degree Programs</div>
                                                <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                                                    @foreach($dept->programs as $prog)
                                                        <span class="uni-badge badge-blue">
                                                            {{ $prog->code }} &bull; {{ number_format($prog->total_credits, 0) }} Cr
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <div style="grid-column: 1 / -1; color: var(--uni-muted); font-size: 0.88rem;">
                                        Departments are currently organized under the Faculty Office.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- 6. Faculty Directory & Complete Academic Profiles (#faculty-directory) -->
    <section class="uni-section uni-section-tinted" id="faculty-directory">
        <div class="container">
            <div class="uni-section-head">
                <div>
                    <div class="uni-section-kicker">Academic Faculty &amp; Scholars</div>
                    <h2 class="uni-section-title">Faculty Members &amp; Research Profiles</h2>
                    <p class="uni-section-desc">
                        Explore professors, associate professors, and academic researchers driving instruction and innovation across departments.
                    </p>
                </div>

                <div class="uni-directory-filters" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    <div class="uni-search-wrap">
                        <i data-lucide="search" style="position: absolute; left: 13px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--uni-muted); pointer-events: none;"></i>
                        <input type="text" x-model="facultySearch" placeholder="Search faculty by name or expertise..." class="uni-search-input">
                    </div>

                    <select x-model="selectedDepartment" class="uni-search-input" style="min-width: 190px; max-width: 240px; padding-left: 0.9rem; cursor: pointer;">
                        <option value="all">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->code }}">{{ $dept->code }} &mdash; {{ Str::limit($dept->name, 26) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid-3">
                <template x-for="member in filteredFaculty" :key="member.id">
                    <article class="uni-card uni-card-hover" style="display: flex; flex-direction: column; justify-content: space-between; gap: 1rem;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 0.95rem; margin-bottom: 0.95rem;">
                                <template x-if="member.avatar_url">
                                    <img :src="member.avatar_url" :alt="member.name" style="width: 60px; height: 60px; border-radius: 14px; object-fit: cover; border: 1px solid var(--uni-border); flex-shrink: 0;">
                                </template>
                                <template x-if="!member.avatar_url">
                                    <div style="width: 60px; height: 60px; border-radius: 14px; background: var(--uni-primary-soft); color: var(--uni-primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.2rem; border: 1px solid var(--uni-primary-border); flex-shrink: 0;" x-text="member.initials"></div>
                                </template>

                                <div style="min-width: 0;">
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.3rem; margin-bottom: 0.3rem;">
                                        <span class="uni-badge badge-blue" x-text="member.designation"></span>
                                        <template x-if="member.role_badge">
                                            <span class="uni-badge badge-teal" x-text="member.role_badge"></span>
                                        </template>
                                    </div>
                                    <h3 style="font-family: var(--font-display); font-size: 1.04rem; font-weight: 800; color: var(--uni-ink); line-height: 1.25;" x-text="member.name"></h3>
                                    <div style="font-size: 0.76rem; font-weight: 600; color: var(--uni-muted); margin-top: 2px;" x-text="member.department_name"></div>
                                </div>
                            </div>

                            <div style="display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.82rem; color: var(--uni-body); padding: 0.8rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border);">
                                <div>
                                    <div style="font-size: 0.67rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted);">Academic Qualification</div>
                                    <div style="font-weight: 600; color: var(--uni-ink);" x-text="member.qualification"></div>
                                </div>
                                <div style="display: flex; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap; font-size: 0.76rem; color: var(--uni-muted); padding-top: 0.35rem; border-top: 1px solid var(--uni-border);">
                                    <span>Experience: <strong style="color: var(--uni-ink);" x-text="(member.experience_years || 0) + '+ Years'"></strong></span>
                                    <span x-show="member.room_number">Office: <strong style="color: var(--uni-ink);" x-text="member.room_number"></strong></span>
                                </div>
                            </div>

                            <div x-show="member.specializations.length > 0" style="margin-top: 0.8rem; display: flex; flex-wrap: wrap; gap: 0.32rem;">
                                <template x-for="(spec, idx) in member.specializations" :key="idx">
                                    <span class="uni-badge badge-slate" x-text="spec"></span>
                                </template>
                            </div>
                        </div>

                        <div style="padding-top: 0.8rem; border-top: 1px solid var(--uni-border); display: flex; align-items: center; justify-content: space-between; gap: 0.65rem;">
                            <a :href="'mailto:' + member.email" style="font-size: 0.76rem; color: var(--uni-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" x-text="member.email"></a>
                            <button type="button" @click="selectedFacultyMember = member" class="uni-tab-btn" style="padding: 0.36rem 0.8rem; font-size: 0.76rem; font-weight: 700; color: var(--uni-primary); border-color: var(--uni-primary-border); background: var(--uni-primary-soft);">
                                View Profile &rarr;
                            </button>
                        </div>
                    </article>
                </template>
            </div>

            <div x-show="filteredFaculty.length === 0" x-cloak class="uni-card" style="text-align: center; padding: 2.5rem; margin-top: 1rem; color: var(--uni-muted);">
                No faculty profiles match your current search criteria. Try clearing filters to view all academic faculty.
            </div>
        </div>
    </section>

    <!-- 7. Degree Programs, Scholarships & UGC Grading Scale (#programs) -->
    <section class="uni-section" id="programs">
        <div class="container">
            <div class="uni-section-head">
                <div>
                    <div class="uni-section-kicker">Degrees, Aid &amp; Academic Standards</div>
                    <h2 class="uni-section-title">Academic Programs, Scholarships &amp; Grading Policy</h2>
                    <p class="uni-section-desc">
                        Credit hours, semester architecture, core courses, and merit-based financial assistance governed under UGC guidelines.
                    </p>
                </div>
            </div>

            @if($programs->isNotEmpty())
                <div class="grid-2" style="margin-bottom: 2.25rem;">
                    @foreach($programs as $program)
                        <div class="uni-card uni-card-hover">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 0.7rem;">
                                <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                                    <span class="uni-badge badge-blue" style="font-family: var(--font-mono);">{{ $program->code }}</span>
                                    <span class="uni-badge badge-slate" style="text-transform: capitalize;">{{ $program->degree_level }}</span>
                                </div>
                                <span style="font-size: 0.77rem; font-weight: 700; color: var(--uni-teal);">
                                    {{ number_format($program->total_credits, 1) }} Credits &bull; {{ $program->duration_semesters }} Semesters
                                </span>
                            </div>

                            <h3 style="font-family: var(--font-display); font-size: 1.12rem; font-weight: 800; color: var(--uni-ink); margin-bottom: 0.35rem;">
                                {{ $program->name }}
                            </h3>
                            <div style="font-size: 0.83rem; color: var(--uni-muted); margin-bottom: 0.95rem;">
                                {{ $program->department?->name }} ({{ $program->department?->faculty?->name }})
                            </div>

                            @if($program->curricula->isNotEmpty())
                                <div style="padding-top: 0.8rem; border-top: 1px solid var(--uni-border);">
                                    <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted); margin-bottom: 0.42rem;">Core Curriculum Highlights</div>
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                                        @foreach($program->curricula->take(6) as $curr)
                                            @if($curr->course)
                                                <span class="uni-badge badge-slate" style="font-size: 0.72rem; white-space: normal;">
                                                    <strong style="font-family: var(--font-mono); color: var(--uni-primary);">{{ $curr->course->code }}</strong>
                                                    <span>{{ Str::limit($curr->course->title, 26) }}</span>
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="grid-2">
                <div class="uni-card">
                    <h3 style="font-family: var(--font-display); font-size: 1.08rem; font-weight: 800; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i data-lucide="sparkles" style="width: 18px; height: 18px; color: var(--uni-amber);"></i>
                        Merit Scholarships &amp; Tuition Waivers
                    </h3>
                    @if($scholarships->isEmpty())
                        <p style="font-size: 0.88rem; color: var(--uni-muted);">Scholarship schedules are published prior to each semester intake.</p>
                    @else
                        <div style="display: flex; flex-direction: column; gap: 0.8rem;">
                            @foreach($scholarships as $sch)
                                <div style="padding: 0.95rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border); display: flex; justify-content: space-between; align-items: center; gap: 0.9rem;">
                                    <div>
                                        <div style="font-weight: 700; font-size: 0.92rem; color: var(--uni-ink);">{{ $sch->name }}</div>
                                        <div style="font-size: 0.79rem; color: var(--uni-muted); margin-top: 2px;">{{ $sch->description }}</div>
                                    </div>
                                    <span class="uni-badge badge-amber" style="font-size: 0.82rem; padding: 0.32rem 0.72rem; flex-shrink: 0;">
                                        {{ number_format($sch->waiver_percentage, 0) }}% Waiver
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="uni-card">
                    <h3 style="font-family: var(--font-display); font-size: 1.08rem; font-weight: 800; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i data-lucide="bar-chart-3" style="width: 18px; height: 18px; color: var(--uni-primary);"></i>
                        Official UGC Standard Grading Policy
                    </h3>
                    @if($gradingScales->isEmpty())
                        <p style="font-size: 0.88rem; color: var(--uni-muted);">Evaluated on a unified 4.00 Grade Point Average (GPA) standard.</p>
                    @else
                        <div style="overflow-x: auto; border: 1px solid var(--uni-border); border-radius: 12px;">
                            <table class="uni-table">
                                <thead>
                                    <tr>
                                        <th>Letter Grade</th>
                                        <th>Marks Range</th>
                                        <th>Grade Point</th>
                                        <th>Standing</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($gradingScales as $gs)
                                        <tr>
                                            <td><strong style="font-family: var(--font-mono); color: var(--uni-primary);">{{ $gs->letter_grade }}</strong></td>
                                            <td>{{ number_format($gs->min_percentage, 0) }}% &ndash; {{ number_format($gs->max_percentage, 0) }}%</td>
                                            <td style="font-family: var(--font-mono); font-weight: 700;">{{ number_format($gs->grade_point, 2) }}</td>
                                            <td>{{ $gs->remarks }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Interactive Merit Waiver Calculator -->
            <div class="uni-card" style="margin-top: 1.5rem; background: linear-gradient(135deg, var(--uni-primary-soft) 0%, var(--uni-surface) 100%); border-color: var(--uni-primary-border);">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.25rem;">
                    <div style="flex: 1; min-width: 240px;">
                        <div class="uni-section-kicker" style="margin-bottom: 0.25rem;">Instant Eligibility Estimator</div>
                        <h3 style="font-family: var(--font-display); font-size: 1.15rem; font-weight: 800; color: var(--uni-ink); margin-bottom: 0.25rem;">
                            Merit Tuition Waiver Calculator
                        </h3>
                        <p style="font-size: 0.83rem; color: var(--uni-body);">
                            Enter your SSC &amp; HSC GPA to preview your automatic Twin Campus admission merit waiver.
                        </p>
                    </div>

                    <div style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 0.85rem;">
                        <div>
                            <label style="display: block; font-size: 0.72rem; font-weight: 700; color: var(--uni-muted); margin-bottom: 0.25rem;">SSC GPA (out of 5.00)</label>
                            <input type="number" step="0.05" min="2.00" max="5.00" x-model.number="calcSscGpa" class="uni-search-input" style="width: 130px; padding-left: 0.75rem; font-family: var(--font-mono); font-weight: 700;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.72rem; font-weight: 700; color: var(--uni-muted); margin-bottom: 0.25rem;">HSC GPA (out of 5.00)</label>
                            <input type="number" step="0.05" min="2.00" max="5.00" x-model.number="calcHscGpa" class="uni-search-input" style="width: 130px; padding-left: 0.75rem; font-family: var(--font-mono); font-weight: 700;">
                        </div>
                        <div style="padding: 0.52rem 1rem; border-radius: 10px; background: var(--uni-bg); border: 1px solid var(--uni-primary-border); display: flex; align-items: center; gap: 0.65rem;">
                            <div>
                                <div style="font-size: 0.68rem; font-weight: 700; color: var(--uni-muted); text-transform: uppercase;">Estimated Waiver</div>
                                <div style="font-family: var(--font-display); font-size: 1.2rem; font-weight: 800; color: var(--uni-teal);" x-text="estimatedWaiver() + '%'"></div>
                            </div>
                            <a href="{{ route('public.admission.create') }}" class="uni-btn-sm uni-btn-teal">Apply Now &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 8. Campuses & Physical Academic Infrastructure (#campuses) -->
    <section class="uni-section uni-section-tinted" id="campuses">
        <div class="container">
            <div class="uni-section-head">
                <div>
                    <div class="uni-section-kicker">Campuses &amp; Infrastructure</div>
                    <h2 class="uni-section-title">Campuses, Libraries &amp; Research Buildings</h2>
                    <p class="uni-section-desc">
                        Purpose-built academic halls, computer science complexes, executive hubs, digital library archives, and convocation venues.
                    </p>
                </div>
            </div>

            @if($campuses->isNotEmpty())
                <div class="grid-2" style="margin-bottom: 1.75rem;">
                    @foreach($campuses as $campus)
                        <div class="uni-card">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.7rem;">
                                <span class="uni-badge {{ $campus->is_main ? 'badge-blue' : 'badge-teal' }}">
                                    {{ $campus->is_main ? 'Primary Main Campus' : 'Executive City Campus' }}
                                </span>
                                <span style="font-family: var(--font-mono); font-size: 0.74rem; font-weight: 700; color: var(--uni-muted);">{{ $campus->code }}</span>
                            </div>
                            <h3 style="font-family: var(--font-display); font-size: 1.12rem; font-weight: 800; color: var(--uni-ink); margin-bottom: 0.5rem;">
                                {{ $campus->name }}
                            </h3>
                            <div style="font-size: 0.84rem; color: var(--uni-body); display: flex; flex-direction: column; gap: 0.35rem;">
                                <div><i data-lucide="map-pin" style="width: 14px; height: 14px; color: var(--uni-primary); vertical-align: -2px; margin-right: 4px;"></i> {{ $campus->address }}</div>
                                <div><i data-lucide="mail" style="width: 14px; height: 14px; color: var(--uni-primary); vertical-align: -2px; margin-right: 4px;"></i> {{ $campus->contact_email }} &bull; {{ $campus->contact_phone }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if($buildings->isNotEmpty())
                <div class="grid-3">
                    @foreach($buildings as $bld)
                        <div class="uni-card uni-card-hover">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.6rem;">
                                <span class="uni-badge badge-slate" style="font-family: var(--font-mono);">{{ $bld->code }}</span>
                                <span class="uni-badge badge-teal" style="text-transform: capitalize;">{{ $bld->primary_use }}</span>
                            </div>
                            <h4 style="font-family: var(--font-display); font-size: 1rem; font-weight: 800; color: var(--uni-ink); margin-bottom: 0.4rem;">
                                {{ $bld->name }}
                            </h4>
                            <p style="font-size: 0.82rem; color: var(--uni-muted); margin-bottom: 0.8rem; line-height: 1.55;">
                                {{ $bld->description }}
                            </p>
                            <div style="padding-top: 0.6rem; border-top: 1px solid var(--uni-border); font-size: 0.78rem; font-weight: 600; color: var(--uni-body); display: flex; justify-content: space-between;">
                                <span>{{ $bld->total_floors }} Floors</span>
                                <span>{{ $bld->rooms_count }} Classrooms &amp; Labs</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- 9. Official Bulletins & University Notices (#notices) -->
    <section class="uni-section" id="notices">
        <div class="container">
            <div class="uni-section-head">
                <div>
                    <div class="uni-section-kicker">Official Communications</div>
                    <h2 class="uni-section-title">Latest University Bulletins &amp; Notices</h2>
                    <p class="uni-section-desc">
                        Official announcements, academic schedules, and circulars published by the Office of the Registrar and Departments.
                    </p>
                </div>
                <a href="{{ route('login') }}" class="uni-btn-sm uni-btn-outline" style="padding: 0.58rem 1.05rem;">
                    <span>View All in Portal</span>
                    <i data-lucide="arrow-right" style="width: 15px; height: 15px;"></i>
                </a>
            </div>

            <div class="grid-2" x-show="notices.length > 0">
                <template x-for="notice in notices" :key="notice.id">
                    <div class="uni-card uni-card-hover" style="display: flex; flex-direction: column; justify-content: space-between; gap: 1rem;">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.65rem; flex-wrap: wrap;">
                                <div style="display: flex; gap: 0.4rem; align-items: center;">
                                    <span x-show="notice.is_emergency" class="uni-badge badge-red">URGENT</span>
                                    <span class="uni-badge badge-blue" x-text="notice.department"></span>
                                </div>
                                <span style="font-family: var(--font-mono); font-size: 0.74rem; color: var(--uni-muted);" x-text="notice.published_at"></span>
                            </div>

                            <h3 style="font-family: var(--font-display); font-size: 1.06rem; font-weight: 800; color: var(--uni-ink); margin-bottom: 0.45rem;" x-text="notice.title"></h3>
                            <p style="font-size: 0.85rem; color: var(--uni-muted); line-height: 1.6;" x-text="notice.content.length > 170 ? notice.content.slice(0, 170) + '...' : notice.content"></p>
                        </div>

                        <div style="padding-top: 0.72rem; border-top: 1px solid var(--uni-border); display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 0.77rem; color: var(--uni-muted);">
                                Issued by <strong style="color: var(--uni-ink);" x-text="notice.publisher"></strong>
                            </span>
                            <button type="button" @click="selectedNotice = notice" style="background: none; border: none; color: var(--uni-primary); font-weight: 700; font-size: 0.82rem; cursor: pointer;">
                                Read Bulletin &rarr;
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div x-show="notices.length === 0" x-cloak class="uni-card" style="text-align: center; padding: 2.5rem; color: var(--uni-muted);">
                No public university announcements posted for this cycle yet.
            </div>
        </div>
    </section>

    <!-- 9B. Admission & Academic Quick FAQ Accordion (#faq) -->
    <section class="uni-section uni-section-tinted" id="faq">
        <div class="container">
            <div class="uni-section-head">
                <div>
                    <div class="uni-section-kicker">Prospective Student Guide</div>
                    <h2 class="uni-section-title">Frequently Asked Questions</h2>
                    <p class="uni-section-desc">
                        Quick answers about online admission applications, automatic merit waivers, grading policy, and official student identity.
                    </p>
                </div>
                <a href="{{ route('public.admission.create') }}" class="uni-btn-sm uni-btn-teal">
                    <i data-lucide="user-plus" style="width: 15px; height: 15px;"></i>
                    <span>Start Application</span>
                </a>
            </div>

            <div class="grid-2">
                @php
                    $faqItems = [
                        ['q' => 'How do I apply online for undergraduate or graduate admission?', 'a' => 'Click "Apply Online" in the header or Hero section to complete the self-service admission form with your photograph and SSC/HSC details. Once submitted, you receive an Application Number (ADM-YYYY-XXXX).'],
                        ['q' => 'Where can I track my submitted admission application?', 'a' => 'Open the Online Admission page and click the "Track Submitted Application" button at the top to check live review updates, reschedule/modify requests, or your issued Student University ID upon approval.'],
                        ['q' => 'How are automatic merit scholarships & waivers calculated?', 'a' => 'Merit waivers are automatically calculated from your SSC & HSC GPAs during admission submission (5% up to 50% automatically for GPA 3.50 to 5.00 in both exams), with Chancellor Excellence awards available up to 100%.'],
                        ['q' => 'How do students, faculty, and staff sign in to the Campus Portal?', 'a' => 'Click "Portal" in the top bar and sign in using your hyphen-free numeric University Official/System ID and password, or enable biometric Face Verification from your profile after your first login.'],
                    ];
                @endphp
                @foreach($faqItems as $idx => $faq)
                    <div class="uni-card" style="padding: 1.15rem 1.25rem; cursor: pointer;" @click="openFaq = (openFaq === {{ $idx }} ? null : {{ $idx }})">
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;">
                            <h3 style="font-family: var(--font-display); font-size: 0.96rem; font-weight: 700; color: var(--uni-ink); line-height: 1.35;">{{ $faq['q'] }}</h3>
                            <span style="width: 28px; height: 28px; border-radius: 8px; background: var(--uni-surface); border: 1px solid var(--uni-border); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; color: var(--uni-primary); font-weight: 800;"
                                  x-text="openFaq === {{ $idx }} ? '−' : '+'"></span>
                        </div>
                        <p x-show="openFaq === {{ $idx }}" x-cloak style="font-size: 0.85rem; color: var(--uni-muted); line-height: 1.65; margin-top: 0.7rem; padding-top: 0.7rem; border-top: 1px solid var(--uni-border);">
                            {{ $faq['a'] }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 10. Footer (#contact) -->
    <footer class="uni-footer" id="contact">
        <div class="container">
            <div class="uni-footer-grid">
                <div>
                    <div class="uni-brand" style="margin-bottom: 0.9rem;">
                        <div class="uni-crest">
                            <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus University Logo" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                        </div>
                        <div class="uni-brand-text">
                            <div class="uni-brand-name">{{ $university['name'] }}</div>
                            <div class="uni-brand-sub">{{ $university['code'] }} &bull; Charter Registry</div>
                        </div>
                    </div>
                    <p style="font-size: 0.83rem; color: var(--uni-muted); line-height: 1.65; margin-bottom: 1.1rem;">
                        Committed to international academic integrity, innovative scientific inquiry, and accessible higher education.
                    </p>
                    <a href="{{ route('login') }}" class="uni-btn-sm uni-btn-primary">
                        <i data-lucide="log-in" style="width: 15px; height: 15px;"></i>
                        <span>Portal</span>
                    </a>
                </div>

                <div>
                    <div style="font-family: var(--font-display); font-weight: 800; font-size: 0.88rem; color: var(--uni-ink); margin-bottom: 0.8rem;">Portfolio Navigation</div>
                    <div style="display: flex; flex-direction: column; gap: 0.48rem; font-size: 0.83rem; color: var(--uni-muted);">
                        <a href="#about" class="uni-nav-link" style="font-weight: 500;">About the University</a>
                        <a href="#faculties" class="uni-nav-link" style="font-weight: 500;">Faculties &amp; Departments</a>
                        <a href="#faculty-directory" class="uni-nav-link" style="font-weight: 500;">Faculty Members Directory</a>
                        <a href="#programs" class="uni-nav-link" style="font-weight: 500;">Degree Programs &amp; Scholarships</a>
                        <a href="#campuses" class="uni-nav-link" style="font-weight: 500;">Campuses &amp; Facilities</a>
                        <a href="#notices" class="uni-nav-link" style="font-weight: 500;">University Bulletins</a>
                    </div>
                </div>

                <div>
                    <div style="font-family: var(--font-display); font-weight: 800; font-size: 0.88rem; color: var(--uni-ink); margin-bottom: 0.8rem;">Department Helpdesks</div>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.82rem; color: var(--uni-muted);">
                        @forelse($departments->take(5) as $dept)
                            <div>
                                <strong style="color: var(--uni-ink);">{{ $dept->code }}:</strong>
                                <span>{{ $dept->contact_email ?? $university['contact_email'] }}</span>
                            </div>
                        @empty
                            <div>General Desk: {{ $university['contact_email'] }}</div>
                        @endforelse
                    </div>
                </div>

                <div>
                    <div style="font-family: var(--font-display); font-weight: 800; font-size: 0.88rem; color: var(--uni-ink); margin-bottom: 0.8rem;">Campus Addresses</div>
                    <div style="display: flex; flex-direction: column; gap: 0.7rem; font-size: 0.82rem; color: var(--uni-muted);">
                        @forelse($campuses as $camp)
                            <div>
                                <div style="font-weight: 700; color: var(--uni-ink);">{{ $camp->name }}</div>
                                <div>{{ $camp->address }}</div>
                                <div>{{ $camp->contact_phone }}</div>
                            </div>
                        @empty
                            <div>{{ $university['contact_email'] }}</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div style="padding-top: 1.4rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.9rem; font-size: 0.79rem; color: var(--uni-muted);">
                <div>
                    &copy; {{ date('Y') }} <strong>{{ $university['name'] }}</strong> ({{ $university['code'] }}). All institutional rights reserved.
                </div>
                <div>
                    Active Term: <strong>{{ $university['academic_semester'] }}</strong> &bull;
                    <a href="{{ route('login') }}" style="color: var(--uni-primary); font-weight: 700;">Institutional Login Portal &rarr;</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Faculty Member Full Profile Modal -->
    <div x-show="selectedFacultyMember" x-cloak class="uni-modal-backdrop" @click.self="selectedFacultyMember = null">
        <div class="uni-modal" x-show="selectedFacultyMember" style="padding: 1.5rem;">
            <template x-if="selectedFacultyMember">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; padding-bottom: 1.1rem; border-bottom: 1px solid var(--uni-border);">
                        <div style="display: flex; align-items: center; gap: 0.9rem;">
                            <template x-if="selectedFacultyMember.avatar_url">
                                <img :src="selectedFacultyMember.avatar_url" :alt="selectedFacultyMember.name" style="width: 68px; height: 68px; border-radius: 14px; object-fit: cover; border: 1px solid var(--uni-border);">
                            </template>
                            <template x-if="!selectedFacultyMember.avatar_url">
                                <div style="width: 68px; height: 68px; border-radius: 14px; background: var(--uni-primary-soft); color: var(--uni-primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.3rem; border: 1px solid var(--uni-primary-border);" x-text="selectedFacultyMember.initials"></div>
                            </template>
                            <div>
                                <div style="display: flex; gap: 0.4rem; flex-wrap: wrap; margin-bottom: 0.3rem;">
                                    <span class="uni-badge badge-blue" x-text="selectedFacultyMember.designation"></span>
                                    <template x-if="selectedFacultyMember.role_badge">
                                        <span class="uni-badge badge-teal" x-text="selectedFacultyMember.role_badge"></span>
                                    </template>
                                </div>
                                <h3 style="font-family: var(--font-display); font-size: 1.25rem; font-weight: 800; color: var(--uni-ink);" x-text="selectedFacultyMember.name"></h3>
                                <div style="font-size: 0.83rem; color: var(--uni-muted);" x-text="selectedFacultyMember.department_name + ' • ' + selectedFacultyMember.faculty_name"></div>
                            </div>
                        </div>

                        <button type="button" @click="selectedFacultyMember = null" style="background: var(--uni-surface); border: 1px solid var(--uni-border); width: 34px; height: 34px; border-radius: 8px; cursor: pointer; font-weight: 700; color: var(--uni-body); flex-shrink: 0;">&times;</button>
                    </div>

                    <div style="padding: 1.15rem 0; display: flex; flex-direction: column; gap: 0.9rem; font-size: 0.86rem;">
                        <div class="grid-2" style="gap: 0.8rem;">
                            <div style="padding: 0.85rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border);">
                                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted);">Academic Qualification</div>
                                <div style="font-weight: 700; color: var(--uni-ink); margin-top: 2px;" x-text="selectedFacultyMember.qualification"></div>
                            </div>
                            <div style="padding: 0.85rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border);">
                                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted);">Teaching Experience</div>
                                <div style="font-weight: 700; color: var(--uni-ink); margin-top: 2px;" x-text="(selectedFacultyMember.experience_years || 0) + '+ Years (' + selectedFacultyMember.employment_type + ')'"></div>
                            </div>
                            <div style="padding: 0.85rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border);">
                                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted);">Faculty Office &amp; Consultation</div>
                                <div style="font-weight: 600; color: var(--uni-ink); margin-top: 2px;" x-text="(selectedFacultyMember.room_number ? 'Room ' + selectedFacultyMember.room_number : 'Department Faculty Suite') + (selectedFacultyMember.office_hours ? ' • ' + selectedFacultyMember.office_hours : '')"></div>
                            </div>
                            <div style="padding: 0.85rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border);">
                                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted);">Institutional Email</div>
                                <div style="font-weight: 600; color: var(--uni-primary); margin-top: 2px; word-break: break-all;" x-text="selectedFacultyMember.email"></div>
                            </div>
                        </div>

                        <div x-show="selectedFacultyMember.specializations.length > 0">
                            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted); margin-bottom: 0.4rem;">Research &amp; Teaching Specializations</div>
                            <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                                <template x-for="(spec, i) in selectedFacultyMember.specializations" :key="i">
                                    <span class="uni-badge badge-blue" x-text="spec"></span>
                                </template>
                            </div>
                        </div>

                        <div x-show="selectedFacultyMember.taught_courses && selectedFacultyMember.taught_courses.length > 0">
                            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted); margin-bottom: 0.4rem;">Current Assigned Courses</div>
                            <div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                                <template x-for="(c, ci) in selectedFacultyMember.taught_courses" :key="ci">
                                    <span class="uni-badge badge-teal" x-text="c.code + ': ' + c.title + ' (Sec ' + c.section + ')'"></span>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div style="padding-top: 0.9rem; border-top: 1px solid var(--uni-border); display: flex; justify-content: flex-end; gap: 0.65rem; flex-wrap: wrap;">
                        <a :href="'mailto:' + selectedFacultyMember.email" class="uni-btn-sm uni-btn-primary">
                            Contact Faculty via Email
                        </a>
                        <button type="button" @click="selectedFacultyMember = null" class="uni-tab-btn">Close</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Public Notice Reader Modal -->
    <div x-show="selectedNotice" x-cloak class="uni-modal-backdrop" @click.self="selectedNotice = null">
        <div class="uni-modal" x-show="selectedNotice" style="padding: 1.5rem;">
            <template x-if="selectedNotice">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; padding-bottom: 0.9rem; border-bottom: 1px solid var(--uni-border);">
                        <div>
                            <div style="display: flex; gap: 0.4rem; margin-bottom: 0.35rem; flex-wrap: wrap;">
                                <span class="uni-badge badge-blue" x-text="selectedNotice.department"></span>
                                <span class="uni-badge badge-slate" x-text="selectedNotice.published_at"></span>
                            </div>
                            <h3 style="font-family: var(--font-display); font-size: 1.2rem; font-weight: 800; color: var(--uni-ink);" x-text="selectedNotice.title"></h3>
                        </div>
                        <button type="button" @click="selectedNotice = null" style="background: var(--uni-surface); border: 1px solid var(--uni-border); width: 34px; height: 34px; border-radius: 8px; cursor: pointer; font-weight: 700; color: var(--uni-body); flex-shrink: 0;">&times;</button>
                    </div>

                    <div style="padding: 1.15rem 0; font-size: 0.92rem; color: var(--uni-body); line-height: 1.75; white-space: pre-line;" x-text="selectedNotice.content"></div>

                    <div style="padding-top: 0.9rem; border-top: 1px solid var(--uni-border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                        <span style="font-size: 0.8rem; color: var(--uni-muted);">
                            Published by: <strong style="color: var(--uni-ink);" x-text="selectedNotice.publisher"></strong>
                        </span>
                        <button type="button" @click="selectedNotice = null" class="uni-tab-btn">Close</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Floating Back-To-Top Button -->
    <button type="button"
            x-show="showBackTop"
            x-cloak
            x-transition.opacity
            @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            class="uni-back-top"
            aria-label="Back to top"
            title="Back to top">
        <i data-lucide="arrow-up" style="width: 18px; height: 18px;"></i>
    </button>

    <script>
        window.__PORTFOLIO_DATA__ = @json([
            'faculty' => $facultyCards,
            'notices' => $noticeCards,
        ]);

        function universityPortfolio() {
            return {
                mobileNavOpen: false,
                selectedFaculty: 'all',
                selectedDepartment: 'all',
                facultySearch: '',
                selectedFacultyMember: null,
                selectedNotice: null,
                openFaq: 0,
                calcSscGpa: 5.00,
                calcHscGpa: 5.00,
                scrollProgress: 0,
                showBackTop: false,
                activeSection: 'about',
                themeMode: localStorage.getItem('tc_theme') || 'light',
                facultyList: window.__PORTFOLIO_DATA__.faculty || [],
                notices: window.__PORTFOLIO_DATA__.notices || [],

                initPortfolio() {
                    this.initTheme();

                    const updateScroll = () => {
                        const doc = document.documentElement;
                        const maxScroll = Math.max(1, doc.scrollHeight - window.innerHeight);
                        this.scrollProgress = Math.min(100, Math.round((window.scrollY / maxScroll) * 100));
                        this.showBackTop = window.scrollY > 420;
                    };
                    window.addEventListener('scroll', updateScroll, { passive: true });
                    updateScroll();

                    const sectionIds = ['about', 'faculties', 'faculty-directory', 'programs', 'campuses', 'notices', 'contact'];
                    if ('IntersectionObserver' in window) {
                        const observer = new IntersectionObserver((entries) => {
                            entries.forEach((entry) => {
                                if (entry.isIntersecting) {
                                    this.activeSection = entry.target.id;
                                }
                            });
                        }, { rootMargin: '-30% 0px -55% 0px' });

                        sectionIds.forEach((id) => {
                            const el = document.getElementById(id);
                            if (el) observer.observe(el);
                        });
                    }
                },

                estimatedWaiver() {
                    const ssc = parseFloat(this.calcSscGpa) || 0;
                    const hsc = parseFloat(this.calcHscGpa) || 0;
                    const minGpa = Math.min(ssc, hsc);
                    if (ssc >= 5.0 && hsc >= 5.0) return 50;
                    if (minGpa >= 4.8) return 30;
                    if (minGpa >= 4.5) return 20;
                    if (minGpa >= 4.0) return 10;
                    if (minGpa >= 3.5) return 5;
                    return 0;
                },

                initTheme() {
                    const valid = ['light', 'dark', 'system'];
                    if (!valid.includes(this.themeMode)) {
                        this.themeMode = 'light';
                    }
                    this.applyMode(this.themeMode);
                    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
                        if (this.themeMode === 'system') {
                            this.applyMode('system');
                        }
                    });
                },

                setTheme(mode) {
                    this.themeMode = mode;
                    localStorage.setItem('tc_theme', mode);
                    this.applyMode(mode);
                },

                applyMode(mode) {
                    const active = mode === 'system'
                        ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
                        : mode;
                    document.documentElement.setAttribute('data-theme', active);
                    document.documentElement.style.colorScheme = active;
                },

                get filteredFaculty() {
                    const q = this.facultySearch.trim().toLowerCase();
                    return this.facultyList.filter((m) => {
                        const deptMatch = this.selectedDepartment === 'all' || m.department_code === this.selectedDepartment;
                        if (!deptMatch) return false;
                        if (!q) return true;
                        const haystack = [
                            m.name,
                            m.designation,
                            m.department_name,
                            m.department_code,
                            m.faculty_name,
                            m.qualification,
                            ...(m.specializations || []),
                        ].join(' ').toLowerCase();
                        return haystack.includes(q);
                    });
                }
            };
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>
</body>
</html>
