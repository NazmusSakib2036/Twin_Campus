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

    <!-- Typography: Inter, Plus Jakarta Sans, Playfair Display, JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Playfair+Display:wght@600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Local Interactive Icons & Alpine Engine -->
    <script src="{{ asset('js/lucide.min.js') }}"></script>
    <script src="{{ asset('js/alpine.min.js') }}" defer></script>

    <style>
        :root {
            --uni-bg: #FFFFFF;
            --uni-surface: #F8FAFC;
            --uni-surface-alt: #F1F5F9;
            --uni-border: #E2E8F0;
            --uni-border-strong: #CBD5E1;
            --uni-ink: #0F172A;
            --uni-body: #334155;
            --uni-muted: #64748B;
            --uni-primary: #1D4ED8;
            --uni-primary-dark: #1E40AF;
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
            --uni-shadow-sm: 0 1px 3px rgba(15, 23, 42, 0.05), 0 1px 2px rgba(15, 23, 42, 0.03);
            --uni-shadow-md: 0 8px 24px rgba(15, 23, 42, 0.06);
            --uni-shadow-lg: 0 18px 44px rgba(15, 23, 42, 0.08);
            --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --font-display: 'Plus Jakarta Sans', 'Inter', sans-serif;
            --font-serif: 'Playfair Display', Georgia, serif;
            --font-mono: 'JetBrains Mono', monospace;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
            background-color: var(--uni-bg);
            color: var(--uni-ink);
        }

        body {
            font-family: var(--font-sans);
            background-color: var(--uni-bg);
            color: var(--uni-ink);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        [x-cloak] { display: none !important; }

        a {
            color: inherit;
            text-decoration: none;
        }

        .container {
            width: 100%;
            max-width: 1240px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        /* Top Utility Ribbon */
        .uni-top-strip {
            background: var(--uni-surface);
            border-bottom: 1px solid var(--uni-border);
            font-size: 0.78rem;
            color: var(--uni-body);
            padding: 0.5rem 0;
        }

        .uni-top-strip-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .uni-status-dot {
            display: inline-block;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10B981;
            margin-right: 0.4rem;
        }

        /* Main White Sticky Navbar */
        .uni-header {
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--uni-border);
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.03);
        }

        .uni-header-inner {
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
        }

        .uni-brand {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            flex-shrink: 0;
        }

        .uni-crest {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: transparent;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.16);
        }

        .uni-brand-name {
            font-family: var(--font-display);
            font-weight: 800;
            font-size: 1.05rem;
            color: var(--uni-ink);
            line-height: 1.15;
            letter-spacing: -0.3px;
        }

        .uni-brand-sub {
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--uni-primary);
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .uni-nav {
            display: flex;
            align-items: center;
            gap: 1.6rem;
        }

        .uni-nav-link {
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--uni-body);
            transition: color 0.18s ease;
            white-space: nowrap;
        }

        .uni-nav-link:hover {
            color: var(--uni-primary);
        }

        .uni-header-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .uni-portal-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.25rem;
            border-radius: 10px;
            background: var(--uni-primary);
            color: #FFFFFF;
            font-weight: 700;
            font-size: 0.875rem;
            border: 1px solid var(--uni-primary);
            box-shadow: 0 4px 14px rgba(29, 78, 216, 0.24);
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .uni-portal-btn:hover {
            background: var(--uni-primary-dark);
            border-color: var(--uni-primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(29, 78, 216, 0.3);
        }

        .uni-mobile-toggle {
            display: none;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 1px solid var(--uni-border);
            background: var(--uni-bg);
            color: var(--uni-ink);
            cursor: pointer;
        }

        /* Buttons */
        .btn-primary-lg {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            padding: 0.85rem 1.6rem;
            border-radius: 12px;
            background: var(--uni-primary);
            color: #FFFFFF;
            font-weight: 700;
            font-size: 0.92rem;
            box-shadow: 0 8px 20px rgba(29, 78, 216, 0.22);
            transition: all 0.2s ease;
        }

        .btn-primary-lg:hover {
            background: var(--uni-primary-dark);
            transform: translateY(-1px);
        }

        .btn-outline-lg {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            padding: 0.85rem 1.5rem;
            border-radius: 12px;
            background: #FFFFFF;
            color: var(--uni-ink);
            border: 1px solid var(--uni-border-strong);
            font-weight: 600;
            font-size: 0.92rem;
            transition: all 0.2s ease;
        }

        .btn-outline-lg:hover {
            border-color: var(--uni-primary);
            color: var(--uni-primary);
            background: var(--uni-primary-soft);
        }

        /* Hero Section */
        .uni-hero {
            position: relative;
            padding: 4.5rem 0 4.5rem;
            background:
                radial-gradient(circle at 88% 15%, rgba(219, 234, 254, 0.55) 0%, rgba(255, 255, 255, 0) 48%),
                radial-gradient(circle at 8% 85%, rgba(240, 253, 250, 0.7) 0%, rgba(255, 255, 255, 0) 45%),
                #FFFFFF;
            border-bottom: 1px solid var(--uni-border);
        }

        .uni-hero-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 3rem;
            align-items: center;
        }

        .uni-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.38rem 0.9rem;
            border-radius: 9999px;
            background: var(--uni-primary-soft);
            border: 1px solid var(--uni-primary-border);
            color: var(--uni-primary);
            font-size: 0.76rem;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin-bottom: 1.25rem;
        }

        .uni-hero-title {
            font-family: var(--font-serif);
            font-size: clamp(2.15rem, 4vw, 3.25rem);
            font-weight: 800;
            color: var(--uni-ink);
            line-height: 1.12;
            letter-spacing: -0.02em;
            margin-bottom: 1.2rem;
        }

        .uni-hero-subtitle {
            font-size: 1.05rem;
            color: var(--uni-body);
            line-height: 1.72;
            max-width: 600px;
            margin-bottom: 2rem;
        }

        .uni-hero-card {
            background: #FFFFFF;
            border: 1px solid var(--uni-border);
            border-radius: 20px;
            padding: 1.75rem;
            box-shadow: var(--uni-shadow-lg);
        }

        .uni-snapshot-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin: 1.25rem 0;
        }

        .uni-snapshot-item {
            padding: 1rem;
            border-radius: 14px;
            background: var(--uni-surface);
            border: 1px solid var(--uni-border);
        }

        .uni-snapshot-num {
            font-family: var(--font-display);
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--uni-ink);
            line-height: 1.1;
        }

        .uni-snapshot-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--uni-muted);
            margin-top: 0.25rem;
        }

        /* Sections */
        .uni-section {
            padding: 4.5rem 0;
        }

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
            margin-bottom: 2.5rem;
        }

        .uni-section-kicker {
            font-size: 0.76rem;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--uni-primary);
            margin-bottom: 0.45rem;
        }

        .uni-section-title {
            font-family: var(--font-display);
            font-size: clamp(1.6rem, 2.6vw, 2.15rem);
            font-weight: 800;
            color: var(--uni-ink);
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .uni-section-desc {
            font-size: 0.96rem;
            color: var(--uni-muted);
            max-width: 640px;
            margin-top: 0.45rem;
        }

        /* Grids */
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.5rem;
        }

        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1.5rem;
        }

        .grid-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1.25rem;
        }

        /* Clean White Card */
        .uni-card {
            background: #FFFFFF;
            border: 1px solid var(--uni-border);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--uni-shadow-sm);
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }

        .uni-card-hover:hover {
            transform: translateY(-2px);
            box-shadow: var(--uni-shadow-md);
            border-color: var(--uni-border-strong);
        }

        /* Badges */
        .uni-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.2px;
        }

        .badge-blue { background: var(--uni-primary-soft); color: var(--uni-primary); border: 1px solid var(--uni-primary-border); }
        .badge-teal { background: var(--uni-teal-soft); color: var(--uni-teal); border: 1px solid var(--uni-teal-border); }
        .badge-amber { background: var(--uni-amber-soft); color: var(--uni-amber); border: 1px solid var(--uni-amber-border); }
        .badge-slate { background: var(--uni-surface-alt); color: var(--uni-body); border: 1px solid var(--uni-border); }
        .badge-red { background: var(--uni-danger-soft); color: var(--uni-danger); border: 1px solid #FECACA; }

        /* Filter Tabs */
        .uni-tab-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .uni-tab-btn {
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid var(--uni-border);
            background: #FFFFFF;
            color: var(--uni-body);
            transition: all 0.18s ease;
        }

        .uni-tab-btn:hover {
            border-color: var(--uni-primary);
            color: var(--uni-primary);
        }

        .uni-tab-btn.active {
            background: var(--uni-primary);
            border-color: var(--uni-primary);
            color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(29, 78, 216, 0.2);
        }

        /* Faculty Search Bar */
        .uni-search-wrap {
            position: relative;
            min-width: 280px;
            flex: 1;
            max-width: 380px;
        }

        .uni-search-input {
            width: 100%;
            height: 42px;
            padding: 0 1rem 0 2.6rem;
            border-radius: 10px;
            border: 1px solid var(--uni-border-strong);
            background: #FFFFFF;
            color: var(--uni-ink);
            font-size: 0.875rem;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .uni-search-input:focus {
            border-color: var(--uni-primary);
            box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.12);
        }

        /* Table */
        .uni-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
        }

        .uni-table th {
            text-align: left;
            padding: 0.7rem 0.9rem;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--uni-muted);
            background: var(--uni-surface);
            border-bottom: 1px solid var(--uni-border);
        }

        .uni-table td {
            padding: 0.65rem 0.9rem;
            border-bottom: 1px solid var(--uni-border);
            color: var(--uni-body);
        }

        /* Modal */
        .uni-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 100;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
        }

        .uni-modal {
            background: #FFFFFF;
            border: 1px solid var(--uni-border);
            border-radius: 20px;
            width: 100%;
            max-width: 640px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.2);
        }

        /* Footer */
        .uni-footer {
            background: var(--uni-surface);
            border-top: 1px solid var(--uni-border);
            padding: 4rem 0 2rem;
            color: var(--uni-body);
        }

        .uni-footer-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr 1.2fr 0.9fr;
            gap: 2.5rem;
            padding-bottom: 2.5rem;
            border-bottom: 1px solid var(--uni-border);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .uni-hero-grid,
            .grid-3,
            .grid-4,
            .uni-footer-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .uni-nav {
                display: none;
            }

            .uni-mobile-toggle {
                display: inline-flex;
            }
        }

        @media (max-width: 768px) {
            .uni-hero {
                padding: 3rem 0;
            }

            .uni-hero-grid,
            .grid-2,
            .grid-3,
            .grid-4,
            .uni-footer-grid {
                grid-template-columns: 1fr;
            }

            .uni-section {
                padding: 3.25rem 0;
            }
        }
    </style>
</head>
<body x-data="universityPortfolio()">
    <!-- 1. Top Utility Information Bar -->
    <div class="uni-top-strip">
        <div class="container uni-top-strip-inner">
            <div style="display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap;">
                <span style="display: inline-flex; align-items: center; font-weight: 600;">
                    <span class="uni-status-dot"></span>
                    Academic Term: {{ $currentSemester?->name ?? $university['academic_semester'] }} &bull; Session {{ $currentSemester?->academicSession?->name ?? $university['academic_year'] }}
                </span>
                @if($currentSemester?->registration_open)
                    <span class="uni-badge badge-teal" style="padding: 0.12rem 0.55rem;">Course Registration Open</span>
                @endif
            </div>
            <div style="display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap; color: var(--uni-muted);">
                @php $mainCampus = $campuses->first(); @endphp
                <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
                    <i data-lucide="mail" style="width: 13px; height: 13px; color: var(--uni-primary);"></i>
                    {{ $university['contact_email'] }}
                </span>
                @if($mainCampus?->contact_phone)
                    <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
                        <i data-lucide="phone" style="width: 13px; height: 13px; color: var(--uni-primary);"></i>
                        {{ $mainCampus->contact_phone }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- 2. Sticky Pure White Navigation Header with Portal Access -->
    <header class="uni-header">
        <div class="container uni-header-inner">
            <a href="{{ route('home') }}" class="uni-brand">
                <div class="uni-crest">
                    <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus University Logo" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;">
                </div>
                <div>
                    <div class="uni-brand-name">{{ $university['name'] }}</div>
                    <div class="uni-brand-sub">{{ $university['code'] }} &bull; Knowledge &bull; Innovation &bull; Integrity</div>
                </div>
            </a>

            <nav class="uni-nav" aria-label="Main University Navigation">
                <a href="#about" class="uni-nav-link">About</a>
                <a href="#faculties" class="uni-nav-link">Faculties</a>
                <a href="#faculty-directory" class="uni-nav-link">Faculty Members</a>
                <a href="#programs" class="uni-nav-link">Programs</a>
                <a href="#campuses" class="uni-nav-link">Campuses</a>
                <a href="#notices" class="uni-nav-link">Notices</a>
                <a href="#contact" class="uni-nav-link">Contact</a>
            </nav>

            <div class="uni-header-actions" style="display: flex; align-items: center; gap: 0.55rem;">
                <a href="{{ route('public.admission.track') }}" class="uni-nav-link" style="font-size: 0.82rem; font-weight: 700; padding: 0.45rem 0.7rem;">Track Admission</a>
                <a href="{{ route('public.admission.create') }}" class="uni-portal-btn" style="background: #0F766E; border-color: #0F766E;" title="Apply Online for Admission">
                    <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i>
                    <span>Apply Online</span>
                </a>
                <a href="{{ route('login') }}" class="uni-portal-btn" title="Sign in to Twin Campus Portal">
                    <i data-lucide="log-in" style="width: 16px; height: 16px;"></i>
                    <span>Portal</span>
                </a>
                <button type="button" class="uni-mobile-toggle" @click="mobileNavOpen = !mobileNavOpen" aria-label="Toggle Menu">
                    <i data-lucide="menu" style="width: 20px; height: 20px;"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Menu Dropdown -->
        <div x-show="mobileNavOpen" x-cloak style="background: #FFFFFF; border-top: 1px solid var(--uni-border); padding: 1rem 1.5rem;">
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <a href="#about" @click="mobileNavOpen = false" class="uni-nav-link">About University</a>
                <a href="#faculties" @click="mobileNavOpen = false" class="uni-nav-link">Faculties & Departments</a>
                <a href="#faculty-directory" @click="mobileNavOpen = false" class="uni-nav-link">Faculty Directory</a>
                <a href="#programs" @click="mobileNavOpen = false" class="uni-nav-link">Programs & Scholarships</a>
                <a href="#campuses" @click="mobileNavOpen = false" class="uni-nav-link">Campuses & Facilities</a>
                <a href="#notices" @click="mobileNavOpen = false" class="uni-nav-link">Official Notices</a>
                <a href="#contact" @click="mobileNavOpen = false" class="uni-nav-link">Contact Directory</a>
                <a href="{{ route('public.admission.create') }}" class="uni-portal-btn" style="background: #0F766E; border-color: #0F766E; justify-content: center; margin-top: 0.25rem;">
                    <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i>
                    <span>Apply Online</span>
                </a>
                <a href="{{ route('public.admission.track') }}" class="uni-nav-link" style="text-align: center;">Track Admission Application</a>
                <a href="{{ route('login') }}" class="uni-portal-btn" style="justify-content: center; margin-top: 0.25rem;">
                    <i data-lucide="log-in" style="width: 16px; height: 16px;"></i>
                    <span>Portal</span>
                </a>
            </div>
        </div>
    </header>

    <!-- 3. Editorial Hero Section -->
    <section class="uni-hero" id="top">
        <div class="container uni-hero-grid">
            <div>
                <div class="uni-eyebrow">
                    <i data-lucide="graduation-cap" style="width: 15px; height: 15px;"></i>
                    <span>Chartered Research & Academic Excellence &bull; Est. Institutional Registry</span>
                </div>

                <h1 class="uni-hero-title">{{ $university['name'] }}</h1>

                <p class="uni-hero-subtitle">
                    Advancing higher education through multidisciplinary faculties, outcome-based curricula, and distinguished academic mentorship across Science & Engineering, Business Administration, Humanities, and Law.
                </p>

                <div style="display: flex; flex-wrap: wrap; gap: 0.9rem; align-items: center;">
                    <a href="{{ route('login') }}" class="btn-primary-lg">
                        <i data-lucide="shield-check" style="width: 18px; height: 18px;"></i>
                        <span>Enter University Portal</span>
                    </a>
                    <a href="#faculties" class="btn-outline-lg">
                        <i data-lucide="book-open" style="width: 18px; height: 18px;"></i>
                        <span>Explore All Faculties</span>
                    </a>
                </div>
            </div>

            <!-- Right: Institutional Factbook Card -->
            <div class="uni-hero-card">
                <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 1rem; border-bottom: 1px solid var(--uni-border);">
                    <div>
                        <div style="font-size: 0.72rem; font-weight: 800; color: var(--uni-primary); text-transform: uppercase; letter-spacing: 0.8px;">Institutional Factbook</div>
                        <div style="font-family: var(--font-display); font-weight: 800; font-size: 1.1rem; color: var(--uni-ink); margin-top: 2px;">
                            University at a Glance
                        </div>
                    </div>
                    <span class="uni-badge badge-blue">{{ $university['code'] }} &bull; {{ $university['academic_year'] }}</span>
                </div>

                <div class="uni-snapshot-grid">
                    <div class="uni-snapshot-item">
                        <div class="uni-snapshot-num">{{ $stats['faculties_count'] }}</div>
                        <div class="uni-snapshot-label">Academic Faculties</div>
                    </div>
                    <div class="uni-snapshot-item">
                        <div class="uni-snapshot-num">{{ $stats['departments_count'] }}</div>
                        <div class="uni-snapshot-label">Teaching Departments</div>
                    </div>
                    <div class="uni-snapshot-item">
                        <div class="uni-snapshot-num">{{ $stats['faculty_members_count'] }}</div>
                        <div class="uni-snapshot-label">Faculty & Scholars</div>
                    </div>
                    <div class="uni-snapshot-item">
                        <div class="uni-snapshot-num">{{ $stats['programs_count'] }} / {{ $stats['courses_count'] }}</div>
                        <div class="uni-snapshot-label">Programs & Courses</div>
                    </div>
                </div>

                @if($mainCampus)
                    <div style="padding: 1rem; border-radius: 12px; background: var(--uni-primary-soft); border: 1px solid var(--uni-primary-border); display: flex; align-items: flex-start; gap: 0.75rem;">
                        <div style="width: 36px; height: 36px; border-radius: 10px; background: #FFFFFF; color: var(--uni-primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid var(--uni-primary-border);">
                            <i data-lucide="map-pin" style="width: 18px; height: 18px;"></i>
                        </div>
                        <div style="font-size: 0.82rem;">
                            <div style="font-weight: 700; color: var(--uni-ink);">{{ $mainCampus->name }}</div>
                            <div style="color: var(--uni-body); margin-top: 2px;">{{ $mainCampus->address }}</div>
                            <div style="color: var(--uni-primary); font-weight: 600; margin-top: 4px;">
                                {{ $stats['buildings_count'] }} Academic Buildings &bull; {{ $stats['rooms_count'] }} Classrooms & Labs
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <!-- 4. University Profile, Mission & Governance Leadership (#about) -->
    <section class="uni-section uni-section-tinted" id="about">
        <div class="container">
            <div class="uni-section-head">
                <div>
                    <div class="uni-section-kicker">University Profile & Governance</div>
                    <h2 class="uni-section-title">Academic Mission & Institutional Pillars</h2>
                    <p class="uni-section-desc">
                        Designed to cultivate analytical leadership, ethical scholarship, and technical mastery under transparent institutional governance.
                    </p>
                </div>
                <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
                    <span class="uni-badge badge-slate">UGC 4.00 Grading Scale</span>
                    <span class="uni-badge badge-teal">Outcome-Based Curricula</span>
                </div>
            </div>

            <div class="grid-3" style="margin-bottom: 3rem;">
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
                    <h3 style="font-family: var(--font-display); font-size: 1.05rem; font-weight: 800; margin-bottom: 0.45rem;">Research & Smart Laboratories</h3>
                    <p style="font-size: 0.88rem; color: var(--uni-muted); line-height: 1.65;">
                        Dedicated GPU-powered AI & Neural Systems laboratories, Cloud clusters, electronics instrumentation suites, and a multi-tier digital thesis archive.
                    </p>
                </div>

                <div class="uni-card uni-card-hover">
                    <div style="width: 44px; height: 44px; border-radius: 12px; background: var(--uni-amber-soft); color: var(--uni-amber); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                        <i data-lucide="landmark" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h3 style="font-family: var(--font-display); font-size: 1.05rem; font-weight: 800; margin-bottom: 0.45rem;">Merit Scholarships & Access</h3>
                    <p style="font-size: 0.88rem; color: var(--uni-muted); line-height: 1.65;">
                        Up to 100% Chancellor's Merit waivers, Dean's Honor List awards, and need-based financial aid empowering deserving students across all programs.
                    </p>
                </div>
            </div>

            <!-- Institutional Leadership Strip -->
            @if($leadership->isNotEmpty())
                <div>
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
                        <h3 style="font-family: var(--font-display); font-size: 1.15rem; font-weight: 800; color: var(--uni-ink); display: flex; align-items: center; gap: 0.5rem;">
                            <i data-lucide="users" style="width: 18px; height: 18px; color: var(--uni-primary);"></i>
                            Institutional Administration & Academic Council
                        </h3>
                    </div>

                    <div class="grid-3">
                        @foreach($leadership as $leader)
                            @php
                                $lPhoto = $leader->avatar_url && file_exists(public_path($leader->avatar_url))
                                    ? asset($leader->avatar_url)
                                    : null;
                                $lWords = preg_split('/\s+/', trim($leader->name));
                                $lInitials = count($lWords) >= 2
                                    ? strtoupper(substr($lWords[0], 0, 1) . substr(end($lWords), 0, 1))
                                    : strtoupper(substr($leader->name, 0, 2));
                                $lRole = $leader->roles->first()?->name ?? ucfirst($leader->account_type);
                            @endphp
                            <div class="uni-card" style="padding: 1.15rem; display: flex; align-items: center; gap: 1rem;">
                                @if($lPhoto)
                                    <img src="{{ $lPhoto }}" alt="{{ $leader->name }}" style="width: 52px; height: 52px; border-radius: 12px; object-fit: cover; border: 1px solid var(--uni-border); flex-shrink: 0;">
                                @else
                                    <div style="width: 52px; height: 52px; border-radius: 12px; background: var(--uni-primary-soft); color: var(--uni-primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1rem; border: 1px solid var(--uni-primary-border); flex-shrink: 0;">
                                        {{ $lInitials }}
                                    </div>
                                @endif
                                <div style="min-width: 0;">
                                    <div style="font-weight: 700; font-size: 0.95rem; color: var(--uni-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $leader->name }}</div>
                                    <div style="font-size: 0.78rem; font-weight: 600; color: var(--uni-primary);">{{ $lRole }}</div>
                                    <div style="font-size: 0.75rem; color: var(--uni-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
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
                    <div class="uni-section-kicker">Academic Schools & Structure</div>
                    <h2 class="uni-section-title">All Faculties & Academic Departments</h2>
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
                <div style="display: flex; flex-direction: column; gap: 2rem;">
                    @foreach($faculties as $faculty)
                        <div class="uni-card" x-show="selectedFaculty === 'all' || selectedFaculty === '{{ $faculty->code }}'" style="padding: 1.75rem;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--uni-border);">
                                <div>
                                    <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap; margin-bottom: 0.45rem;">
                                        <span class="uni-badge badge-blue" style="font-family: var(--font-mono);">{{ $faculty->code }}</span>
                                        <span class="uni-badge badge-teal">{{ $faculty->departments->count() }} {{ Str::plural('Department', $faculty->departments->count()) }}</span>
                                    </div>
                                    <h3 style="font-family: var(--font-display); font-size: 1.35rem; font-weight: 800; color: var(--uni-ink);">
                                        {{ $faculty->name }}
                                    </h3>
                                    @if($faculty->description)
                                        <p style="font-size: 0.9rem; color: var(--uni-muted); margin-top: 0.35rem;">{{ $faculty->description }}</p>
                                    @endif
                                </div>

                                <div style="padding: 0.65rem 1rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border); text-align: left;">
                                    <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--uni-muted);">Faculty Dean</div>
                                    <div style="font-size: 0.88rem; font-weight: 700; color: var(--uni-ink); margin-top: 2px;">
                                        {{ $faculty->dean?->name ?? 'Office of the Dean (' . $faculty->code . ')' }}
                                    </div>
                                </div>
                            </div>

                            <!-- Departments under this Faculty -->
                            <div class="grid-2" style="margin-top: 1.5rem;">
                                @forelse($faculty->departments as $dept)
                                    <div style="padding: 1.25rem; border-radius: 14px; background: var(--uni-surface); border: 1px solid var(--uni-border); display: flex; flex-direction: column; justify-content: space-between; gap: 1rem;">
                                        <div>
                                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                                <span class="uni-badge badge-slate" style="font-family: var(--font-mono);">{{ $dept->code }}</span>
                                                <span style="font-size: 0.75rem; font-weight: 600; color: var(--uni-primary);">
                                                    {{ $dept->courses->count() }} Active {{ Str::plural('Course', $dept->courses->count()) }}
                                                </span>
                                            </div>

                                            <h4 style="font-family: var(--font-display); font-size: 1.02rem; font-weight: 800; color: var(--uni-ink);">
                                                {{ $dept->name }}
                                            </h4>

                                            <div style="margin-top: 0.65rem; font-size: 0.82rem; color: var(--uni-body); display: flex; flex-direction: column; gap: 0.25rem;">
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
                                            <div style="padding-top: 0.75rem; border-top: 1px solid var(--uni-border);">
                                                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted); margin-bottom: 0.4rem;">Offered Degree Programs</div>
                                                <div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                                                    @foreach($dept->programs as $prog)
                                                        <span class="uni-badge badge-blue" style="font-weight: 600;">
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
                    <div class="uni-section-kicker">Academic Faculty & Scholars</div>
                    <h2 class="uni-section-title">Faculty Members & Research Profiles</h2>
                    <p class="uni-section-desc">
                        Explore professors, associate professors, and academic researchers driving instruction and innovation across departments.
                    </p>
                </div>

                <!-- Search & Department Filters -->
                <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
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
                            <!-- Profile Header -->
                            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                                <template x-if="member.avatar_url">
                                    <img :src="member.avatar_url" :alt="member.name" style="width: 64px; height: 64px; border-radius: 14px; object-fit: cover; border: 1px solid var(--uni-border); flex-shrink: 0;">
                                </template>
                                <template x-if="!member.avatar_url">
                                    <div style="width: 64px; height: 64px; border-radius: 14px; background: linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%); color: var(--uni-primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.25rem; border: 1px solid var(--uni-primary-border); flex-shrink: 0;" x-text="member.initials"></div>
                                </template>

                                <div style="min-width: 0;">
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.35rem; margin-bottom: 0.35rem;">
                                        <span class="uni-badge badge-blue" x-text="member.designation"></span>
                                        <template x-if="member.role_badge">
                                            <span class="uni-badge badge-teal" x-text="member.role_badge"></span>
                                        </template>
                                    </div>
                                    <h3 style="font-family: var(--font-display); font-size: 1.06rem; font-weight: 800; color: var(--uni-ink); line-height: 1.25;" x-text="member.name"></h3>
                                    <div style="font-size: 0.78rem; font-weight: 600; color: var(--uni-muted); margin-top: 2px;">
                                        <span x-text="member.department_name"></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Academic Info -->
                            <div style="display: flex; flex-direction: column; gap: 0.55rem; font-size: 0.84rem; color: var(--uni-body); padding: 0.85rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border);">
                                <div>
                                    <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted);">Academic Qualification</div>
                                    <div style="font-weight: 600; color: var(--uni-ink);" x-text="member.qualification"></div>
                                </div>
                                <div style="display: flex; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap; font-size: 0.78rem; color: var(--uni-muted); padding-top: 0.35rem; border-top: 1px solid var(--uni-border);">
                                    <span>Experience: <strong style="color: var(--uni-ink);" x-text="(member.experience_years || 0) + '+ Years'"></strong></span>
                                    <span x-show="member.room_number">Office: <strong style="color: var(--uni-ink);" x-text="member.room_number"></strong></span>
                                </div>
                            </div>

                            <!-- Research Specialization Tags -->
                            <div x-show="member.specializations.length > 0" style="margin-top: 0.85rem; display: flex; flex-wrap: wrap; gap: 0.35rem;">
                                <template x-for="(spec, idx) in member.specializations" :key="idx">
                                    <span class="uni-badge badge-slate" style="font-weight: 600;" x-text="spec"></span>
                                </template>
                            </div>
                        </div>

                        <!-- Card Footer -->
                        <div style="padding-top: 0.85rem; border-top: 1px solid var(--uni-border); display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;">
                            <a :href="'mailto:' + member.email" style="font-size: 0.78rem; color: var(--uni-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" x-text="member.email"></a>
                            <button type="button" @click="selectedFacultyMember = member" class="uni-tab-btn" style="padding: 0.38rem 0.85rem; font-size: 0.78rem; font-weight: 700; color: var(--uni-primary); border-color: var(--uni-primary-border); background: var(--uni-primary-soft); flex-shrink: 0;">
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
                    <div class="uni-section-kicker">Degrees, Aid & Academic Standards</div>
                    <h2 class="uni-section-title">Academic Programs, Scholarships & Grading Policy</h2>
                    <p class="uni-section-desc">
                        Credit hours, semester architecture, core courses, and merit-based financial assistance governed under UGC guidelines.
                    </p>
                </div>
            </div>

            <!-- Active Degree Programs -->
            @if($programs->isNotEmpty())
                <div class="grid-2" style="margin-bottom: 2.5rem;">
                    @foreach($programs as $program)
                        <div class="uni-card uni-card-hover">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem; margin-bottom: 0.75rem;">
                                <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                                    <span class="uni-badge badge-blue" style="font-family: var(--font-mono);">{{ $program->code }}</span>
                                    <span class="uni-badge badge-slate" style="text-transform: capitalize;">{{ $program->degree_level }}</span>
                                </div>
                                <span style="font-size: 0.78rem; font-weight: 700; color: var(--uni-teal);">
                                    {{ number_format($program->total_credits, 1) }} Credits &bull; {{ $program->duration_semesters }} Semesters
                                </span>
                            </div>

                            <h3 style="font-family: var(--font-display); font-size: 1.15rem; font-weight: 800; color: var(--uni-ink); margin-bottom: 0.35rem;">
                                {{ $program->name }}
                            </h3>
                            <div style="font-size: 0.84rem; color: var(--uni-muted); margin-bottom: 1rem;">
                                {{ $program->department?->name }} ({{ $program->department?->faculty?->name }})
                            </div>

                            @if($program->curricula->isNotEmpty())
                                <div style="padding-top: 0.85rem; border-top: 1px solid var(--uni-border);">
                                    <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted); margin-bottom: 0.45rem;">Core Curriculum Highlights</div>
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                                        @foreach($program->curricula->take(6) as $curr)
                                            @if($curr->course)
                                                <span class="uni-badge badge-slate" style="font-size: 0.72rem;">
                                                    <strong style="font-family: var(--font-mono); color: var(--uni-primary);">{{ $curr->course->code }}</strong>
                                                    {{ Str::limit($curr->course->title, 26) }}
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

            <!-- Scholarships & Grading Scale Split -->
            <div class="grid-2">
                <!-- Scholarships -->
                <div class="uni-card">
                    <h3 style="font-family: var(--font-display); font-size: 1.1rem; font-weight: 800; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i data-lucide="sparkles" style="width: 18px; height: 18px; color: var(--uni-amber);"></i>
                        Merit Scholarships & Tuition Waivers
                    </h3>
                    @if($scholarships->isEmpty())
                        <p style="font-size: 0.88rem; color: var(--uni-muted);">Scholarship schedules are published prior to each semester intake.</p>
                    @else
                        <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                            @foreach($scholarships as $sch)
                                <div style="padding: 1rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border); display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
                                    <div>
                                        <div style="font-weight: 700; font-size: 0.94rem; color: var(--uni-ink);">{{ $sch->name }}</div>
                                        <div style="font-size: 0.8rem; color: var(--uni-muted); margin-top: 2px;">{{ $sch->description }}</div>
                                    </div>
                                    <span class="uni-badge badge-amber" style="font-size: 0.85rem; padding: 0.35rem 0.75rem; flex-shrink: 0;">
                                        {{ number_format($sch->waiver_percentage, 0) }}% Waiver
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- UGC Grading Standard -->
                <div class="uni-card">
                    <h3 style="font-family: var(--font-display); font-size: 1.1rem; font-weight: 800; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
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
        </div>
    </section>

    <!-- 8. Campuses & Physical Academic Infrastructure (#campuses) -->
    <section class="uni-section uni-section-tinted" id="campuses">
        <div class="container">
            <div class="uni-section-head">
                <div>
                    <div class="uni-section-kicker">Campuses & Infrastructure</div>
                    <h2 class="uni-section-title">Campuses, Libraries & Research Buildings</h2>
                    <p class="uni-section-desc">
                        Purpose-built academic halls, computer science complexes, executive hubs, digital library archives, and convocation venues.
                    </p>
                </div>
            </div>

            <!-- Campuses List -->
            @if($campuses->isNotEmpty())
                <div class="grid-2" style="margin-bottom: 2rem;">
                    @foreach($campuses as $campus)
                        <div class="uni-card">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                                <span class="uni-badge {{ $campus->is_main ? 'badge-blue' : 'badge-teal' }}">
                                    {{ $campus->is_main ? 'Primary Main Campus' : 'Executive City Campus' }}
                                </span>
                                <span style="font-family: var(--font-mono); font-size: 0.75rem; font-weight: 700; color: var(--uni-muted);">{{ $campus->code }}</span>
                            </div>
                            <h3 style="font-family: var(--font-display); font-size: 1.15rem; font-weight: 800; color: var(--uni-ink); margin-bottom: 0.5rem;">
                                {{ $campus->name }}
                            </h3>
                            <div style="font-size: 0.85rem; color: var(--uni-body); display: flex; flex-direction: column; gap: 0.35rem;">
                                <div><i data-lucide="map-pin" style="width: 14px; height: 14px; color: var(--uni-primary); vertical-align: -2px; margin-right: 4px;"></i> {{ $campus->address }}</div>
                                <div><i data-lucide="mail" style="width: 14px; height: 14px; color: var(--uni-primary); vertical-align: -2px; margin-right: 4px;"></i> {{ $campus->contact_email }} &bull; {{ $campus->contact_phone }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Academic Buildings Grid -->
            @if($buildings->isNotEmpty())
                <div class="grid-3">
                    @foreach($buildings as $bld)
                        <div class="uni-card uni-card-hover">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem;">
                                <span class="uni-badge badge-slate" style="font-family: var(--font-mono);">{{ $bld->code }}</span>
                                <span class="uni-badge badge-teal" style="text-transform: capitalize;">{{ $bld->primary_use }}</span>
                            </div>
                            <h4 style="font-family: var(--font-display); font-size: 1rem; font-weight: 800; color: var(--uni-ink); margin-bottom: 0.4rem;">
                                {{ $bld->name }}
                            </h4>
                            <p style="font-size: 0.82rem; color: var(--uni-muted); margin-bottom: 0.85rem; line-height: 1.55;">
                                {{ $bld->description }}
                            </p>
                            <div style="padding-top: 0.65rem; border-top: 1px solid var(--uni-border); font-size: 0.78rem; font-weight: 600; color: var(--uni-body); display: flex; justify-content: space-between;">
                                <span>{{ $bld->total_floors }} Floors</span>
                                <span>{{ $bld->rooms_count }} Classrooms & Labs</span>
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
                    <h2 class="uni-section-title">Latest University Bulletins & Notices</h2>
                    <p class="uni-section-desc">
                        Official announcements, academic schedules, and circulars published by the Office of the Registrar and Departments.
                    </p>
                </div>
                <a href="{{ route('login') }}" class="btn-outline-lg" style="padding: 0.55rem 1.1rem; font-size: 0.84rem;">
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
                                <span style="font-family: var(--font-mono); font-size: 0.75rem; color: var(--uni-muted);" x-text="notice.published_at"></span>
                            </div>

                            <h3 style="font-family: var(--font-display); font-size: 1.08rem; font-weight: 800; color: var(--uni-ink); margin-bottom: 0.45rem;" x-text="notice.title"></h3>
                            <p style="font-size: 0.86rem; color: var(--uni-muted); line-height: 1.6;" x-text="notice.content.length > 170 ? notice.content.slice(0, 170) + '...' : notice.content"></p>
                        </div>

                        <div style="padding-top: 0.75rem; border-top: 1px solid var(--uni-border); display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 0.78rem; color: var(--uni-muted);">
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

    <!-- 10. Authoritative White-Theme University Footer & Contact Directory (#contact) -->
    <footer class="uni-footer" id="contact">
        <div class="container">
            <div class="uni-footer-grid">
                <!-- Column 1: University Brand -->
                <div>
                    <div class="uni-brand" style="margin-bottom: 1rem;">
                        <div class="uni-crest">
                            <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus University Logo" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;">
                        </div>
                        <div>
                            <div class="uni-brand-name">{{ $university['name'] }}</div>
                            <div class="uni-brand-sub">{{ $university['code'] }} &bull; Charter Registry</div>
                        </div>
                    </div>
                    <p style="font-size: 0.84rem; color: var(--uni-muted); line-height: 1.65; margin-bottom: 1.15rem;">
                        Committed to international academic integrity, innovative scientific inquiry, and accessible higher education.
                    </p>
                    <a href="{{ route('login') }}" class="uni-portal-btn" style="padding: 0.5rem 1.05rem; font-size: 0.82rem;">
                        <i data-lucide="log-in" style="width: 15px; height: 15px;"></i>
                        <span>Portal</span>
                    </a>
                </div>

                <!-- Column 2: Quick Links -->
                <div>
                    <div style="font-family: var(--font-display); font-weight: 800; font-size: 0.88rem; color: var(--uni-ink); margin-bottom: 0.85rem;">Portfolio Navigation</div>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.84rem; color: var(--uni-muted);">
                        <a href="#about" class="uni-nav-link" style="font-weight: 500;">About the University</a>
                        <a href="#faculties" class="uni-nav-link" style="font-weight: 500;">Faculties & Departments</a>
                        <a href="#faculty-directory" class="uni-nav-link" style="font-weight: 500;">Faculty Members Directory</a>
                        <a href="#programs" class="uni-nav-link" style="font-weight: 500;">Degree Programs & Scholarships</a>
                        <a href="#campuses" class="uni-nav-link" style="font-weight: 500;">Campuses & Facilities</a>
                        <a href="#notices" class="uni-nav-link" style="font-weight: 500;">University Bulletins</a>
                    </div>
                </div>

                <!-- Column 3: Departmental Contacts -->
                <div>
                    <div style="font-family: var(--font-display); font-weight: 800; font-size: 0.88rem; color: var(--uni-ink); margin-bottom: 0.85rem;">Department Helpdesks</div>
                    <div style="display: flex; flex-direction: column; gap: 0.55rem; font-size: 0.82rem; color: var(--uni-muted);">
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

                <!-- Column 4: Campus Addresses -->
                <div>
                    <div style="font-family: var(--font-display); font-weight: 800; font-size: 0.88rem; color: var(--uni-ink); margin-bottom: 0.85rem;">Campus Addresses</div>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.82rem; color: var(--uni-muted);">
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

            <div style="padding-top: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; font-size: 0.8rem; color: var(--uni-muted);">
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
        <div class="uni-modal" x-show="selectedFacultyMember" style="padding: 1.75rem;">
            <template x-if="selectedFacultyMember">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--uni-border);">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <template x-if="selectedFacultyMember.avatar_url">
                                <img :src="selectedFacultyMember.avatar_url" :alt="selectedFacultyMember.name" style="width: 72px; height: 72px; border-radius: 16px; object-fit: cover; border: 1px solid var(--uni-border);">
                            </template>
                            <template x-if="!selectedFacultyMember.avatar_url">
                                <div style="width: 72px; height: 72px; border-radius: 16px; background: var(--uni-primary-soft); color: var(--uni-primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.4rem; border: 1px solid var(--uni-primary-border);" x-text="selectedFacultyMember.initials"></div>
                            </template>
                            <div>
                                <div style="display: flex; gap: 0.4rem; flex-wrap: wrap; margin-bottom: 0.35rem;">
                                    <span class="uni-badge badge-blue" x-text="selectedFacultyMember.designation"></span>
                                    <template x-if="selectedFacultyMember.role_badge">
                                        <span class="uni-badge badge-teal" x-text="selectedFacultyMember.role_badge"></span>
                                    </template>
                                </div>
                                <h3 style="font-family: var(--font-display); font-size: 1.3rem; font-weight: 800; color: var(--uni-ink);" x-text="selectedFacultyMember.name"></h3>
                                <div style="font-size: 0.85rem; color: var(--uni-muted);" x-text="selectedFacultyMember.department_name + ' • ' + selectedFacultyMember.faculty_name"></div>
                            </div>
                        </div>

                        <button type="button" @click="selectedFacultyMember = null" style="background: var(--uni-surface); border: 1px solid var(--uni-border); width: 34px; height: 34px; border-radius: 8px; cursor: pointer; font-weight: 700; color: var(--uni-body);">&times;</button>
                    </div>

                    <div style="padding: 1.25rem 0; display: flex; flex-direction: column; gap: 1rem; font-size: 0.88rem;">
                        <div class="grid-2" style="gap: 0.85rem;">
                            <div style="padding: 0.85rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border);">
                                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted);">Academic Qualification</div>
                                <div style="font-weight: 700; color: var(--uni-ink); margin-top: 2px;" x-text="selectedFacultyMember.qualification"></div>
                            </div>
                            <div style="padding: 0.85rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border);">
                                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted);">Teaching Experience</div>
                                <div style="font-weight: 700; color: var(--uni-ink); margin-top: 2px;" x-text="(selectedFacultyMember.experience_years || 0) + '+ Years (' + selectedFacultyMember.employment_type + ')'"></div>
                            </div>
                            <div style="padding: 0.85rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border);">
                                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted);">Faculty Office & Consultation</div>
                                <div style="font-weight: 600; color: var(--uni-ink); margin-top: 2px;" x-text="(selectedFacultyMember.room_number ? 'Room ' + selectedFacultyMember.room_number : 'Department Faculty Suite') + (selectedFacultyMember.office_hours ? ' • ' + selectedFacultyMember.office_hours : '')"></div>
                            </div>
                            <div style="padding: 0.85rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border);">
                                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted);">Institutional Email</div>
                                <div style="font-weight: 600; color: var(--uni-primary); margin-top: 2px;" x-text="selectedFacultyMember.email"></div>
                            </div>
                        </div>

                        <div x-show="selectedFacultyMember.specializations.length > 0">
                            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted); margin-bottom: 0.45rem;">Research & Teaching Specializations</div>
                            <div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                                <template x-for="(spec, i) in selectedFacultyMember.specializations" :key="i">
                                    <span class="uni-badge badge-blue" x-text="spec"></span>
                                </template>
                            </div>
                        </div>

                        <div x-show="selectedFacultyMember.taught_courses && selectedFacultyMember.taught_courses.length > 0">
                            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--uni-muted); margin-bottom: 0.45rem;">Current Assigned Courses</div>
                            <div style="display: flex; flex-wrap: wrap; gap: 0.45rem;">
                                <template x-for="(c, ci) in selectedFacultyMember.taught_courses" :key="ci">
                                    <span class="uni-badge badge-teal" x-text="c.code + ': ' + c.title + ' (Sec ' + c.section + ')'"></span>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div style="padding-top: 1rem; border-top: 1px solid var(--uni-border); display: flex; justify-content: flex-end; gap: 0.75rem;">
                        <a :href="'mailto:' + selectedFacultyMember.email" class="uni-portal-btn" style="padding: 0.5rem 1rem; font-size: 0.82rem;">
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
        <div class="uni-modal" x-show="selectedNotice" style="padding: 1.75rem;">
            <template x-if="selectedNotice">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; padding-bottom: 1rem; border-bottom: 1px solid var(--uni-border);">
                        <div>
                            <div style="display: flex; gap: 0.4rem; margin-bottom: 0.4rem;">
                                <span class="uni-badge badge-blue" x-text="selectedNotice.department"></span>
                                <span class="uni-badge badge-slate" x-text="selectedNotice.published_at"></span>
                            </div>
                            <h3 style="font-family: var(--font-display); font-size: 1.25rem; font-weight: 800; color: var(--uni-ink);" x-text="selectedNotice.title"></h3>
                        </div>
                        <button type="button" @click="selectedNotice = null" style="background: var(--uni-surface); border: 1px solid var(--uni-border); width: 34px; height: 34px; border-radius: 8px; cursor: pointer; font-weight: 700; color: var(--uni-body);">&times;</button>
                    </div>

                    <div style="padding: 1.25rem 0; font-size: 0.94rem; color: var(--uni-body); line-height: 1.75; white-space: pre-line;" x-text="selectedNotice.content"></div>

                    <div style="padding-top: 1rem; border-top: 1px solid var(--uni-border); display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 0.82rem; color: var(--uni-muted);">
                            Published by: <strong style="color: var(--uni-ink);" x-text="selectedNotice.publisher"></strong>
                        </span>
                        <button type="button" @click="selectedNotice = null" class="uni-tab-btn">Close</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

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
                facultyList: window.__PORTFOLIO_DATA__.faculty || [],
                notices: window.__PORTFOLIO_DATA__.notices || [],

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
