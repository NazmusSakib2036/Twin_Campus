<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $user->name }} — Faculty Profile | {{ $university['name'] }}</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/tc-logo-sm.png') }}">

    <script>
        (function () {
            const valid = ['light', 'dark', 'system'];
            const stored = localStorage.getItem('tc_theme');
            const pref = valid.includes(stored) ? stored : 'light';
            const active = pref === 'system'
                ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
                : pref;
            document.documentElement.setAttribute('data-theme', active);
            document.documentElement.style.colorScheme = active;
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="{{ asset('js/lucide.min.js') }}"></script>

    <style>
        :root, [data-theme="light"] {
            color-scheme: light;
            --uni-bg: #FFFFFF;
            --uni-page: #F5F7FC;
            --uni-surface: #F8FAFC;
            --uni-surface-alt: #F1F5F9;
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
            --uni-shadow: 0 10px 28px rgba(15, 23, 42, 0.06);
            --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --font-display: 'Plus Jakarta Sans', 'Inter', sans-serif;
            --font-mono: 'JetBrains Mono', monospace;
        }
        [data-theme="dark"] {
            color-scheme: dark;
            --uni-bg: #111A2E;
            --uni-page: #0B1220;
            --uni-surface: #162036;
            --uni-surface-alt: #1E293B;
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
            --uni-shadow: 0 18px 42px rgba(0, 0, 0, 0.38);
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: var(--font-sans);
            background: var(--uni-page);
            color: var(--uni-ink);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        a { color: inherit; text-decoration: none; }
        .container { width: 100%; max-width: 1220px; margin: 0 auto; padding: 0 1.25rem; }

        .pf-header {
            background: var(--uni-bg);
            border-bottom: 1px solid var(--uni-border);
            position: sticky;
            top: 0;
            z-index: 40;
        }
        .pf-header-inner {
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .pf-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 0;
        }
        .pf-crest {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            overflow: hidden;
            flex-shrink: 0;
            border: 1.5px solid var(--uni-primary-border);
        }
        .pf-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.54rem 1rem;
            border-radius: 10px;
            font-size: 0.83rem;
            font-weight: 700;
            border: 1px solid transparent;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .pf-btn-primary { background: var(--uni-primary); color: #FFFFFF; }
        .pf-btn-primary:hover { background: var(--uni-primary-dark); }
        .pf-btn-outline { background: var(--uni-bg); color: var(--uni-ink); border-color: var(--uni-border-strong); }
        .pf-btn-outline:hover { border-color: var(--uni-primary); color: var(--uni-primary); }

        .pf-banner {
            background: linear-gradient(135deg, var(--uni-primary-soft) 0%, var(--uni-bg) 100%);
            border-bottom: 1px solid var(--uni-border);
            padding: 1.5rem 0;
        }
        .pf-breadcrumb {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.45rem;
            font-size: 0.8rem;
            color: var(--uni-muted);
            margin-bottom: 0.5rem;
        }
        .pf-breadcrumb a:hover { color: var(--uni-primary); }

        .pf-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.8fr) minmax(260px, 0.8fr);
            gap: 1.5rem;
            align-items: start;
            padding: 2rem 0 3.25rem;
        }
        .pf-card {
            background: var(--uni-bg);
            border: 1px solid var(--uni-border);
            border-radius: 18px;
            padding: 1.65rem;
            box-shadow: var(--uni-shadow);
        }
        .pf-profile-top {
            display: flex;
            align-items: center;
            gap: 1.35rem;
            padding-bottom: 1.4rem;
            border-bottom: 1px solid var(--uni-border);
            flex-wrap: wrap;
        }
        .pf-portrait {
            width: 112px;
            height: 126px;
            border-radius: 16px;
            object-fit: cover;
            border: 2px solid var(--uni-border);
            flex-shrink: 0;
        }
        .pf-portrait-fallback {
            width: 112px;
            height: 126px;
            border-radius: 16px;
            background: var(--uni-primary-soft);
            border: 2px solid var(--uni-primary-border);
            color: var(--uni-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: var(--font-display);
            font-size: 2.1rem;
            font-weight: 800;
            flex-shrink: 0;
        }
        .pf-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.24rem 0.68rem;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 700;
        }
        .pf-badge-blue { background: var(--uni-primary-soft); color: var(--uni-primary); border: 1px solid var(--uni-primary-border); }
        .pf-badge-teal { background: var(--uni-teal-soft); color: var(--uni-teal); border: 1px solid var(--uni-teal-border); }
        .pf-badge-slate { background: var(--uni-surface-alt); color: var(--uni-body); border: 1px solid var(--uni-border); }

        .pf-kv-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.25rem;
            font-size: 0.89rem;
        }
        .pf-kv-table tr { border-bottom: 1px solid var(--uni-border); }
        .pf-kv-table tr:last-child { border-bottom: none; }
        .pf-kv-table th {
            width: 34%;
            text-align: left;
            padding: 0.85rem 1rem 0.85rem 0;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.45px;
            color: var(--uni-muted);
            vertical-align: top;
        }
        .pf-kv-table td {
            padding: 0.85rem 0;
            color: var(--uni-ink);
            font-weight: 500;
        }

        .pf-subhead {
            font-family: var(--font-display);
            font-size: 1rem;
            font-weight: 800;
            color: var(--uni-ink);
            margin: 1.5rem 0 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .pf-colleague-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.7rem;
            border-radius: 12px;
            border: 1px solid var(--uni-border);
            background: var(--uni-surface);
            transition: border-color 0.15s ease, transform 0.15s ease;
        }
        .pf-colleague-link:hover {
            border-color: var(--uni-primary-border);
            transform: translateY(-1px);
        }

        @media (max-width: 960px) {
            .pf-layout { grid-template-columns: 1fr; }
        }
        @media (max-width: 600px) {
            .pf-card { padding: 1.25rem; }
            .pf-kv-table th, .pf-kv-table td { display: block; width: 100%; padding: 0.35rem 0; }
            .pf-kv-table tr { padding: 0.55rem 0; display: block; }
        }
    </style>
</head>
<body>
    <header class="pf-header">
        <div class="container pf-header-inner">
            <a href="{{ route('home') }}" class="pf-brand">
                <div class="pf-crest">
                    <img src="{{ asset('images/tc-logo-sm.png') }}" alt="{{ $university['name'] }}" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                </div>
                <div style="min-width: 0;">
                    <div style="font-family: var(--font-display); font-weight: 800; font-size: 0.95rem; color: var(--uni-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $university['name'] }}</div>
                    <div style="font-size: 0.67rem; font-weight: 700; color: var(--uni-primary); text-transform: uppercase; letter-spacing: 0.5px;">Faculty Information Profile</div>
                </div>
            </a>

            <div style="display: flex; align-items: center; gap: 0.55rem;">
                <a href="{{ route('home') }}#faculty-directory" class="pf-btn pf-btn-outline">
                    <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i>
                    <span>All Faculty</span>
                </a>
                <a href="{{ route('login') }}" class="pf-btn pf-btn-primary">
                    <i data-lucide="log-in" style="width: 15px; height: 15px;"></i>
                    <span>Portal</span>
                </a>
            </div>
        </div>
    </header>

    <div class="pf-banner">
        <div class="container">
            <div class="pf-breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <span>/</span>
                <a href="{{ route('home') }}#faculty-directory">Faculty Member</a>
                <span>/</span>
                <span style="color: var(--uni-ink); font-weight: 700;">{{ $user->name }}</span>
            </div>
            <h1 style="font-family: var(--font-display); font-size: clamp(1.35rem, 2.5vw, 1.85rem); font-weight: 800; color: var(--uni-ink);">
                Faculty Information &amp; Academic Dossier
            </h1>
        </div>
    </div>

    <main class="container" style="flex: 1;">
        <div class="pf-layout">
            <!-- Left Main Academic Info Card -->
            <div class="pf-card">
                <div class="pf-profile-top">
                    @if($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="{{ $user->name }}" class="pf-portrait">
                    @else
                        <div class="pf-portrait-fallback">{{ $initials }}</div>
                    @endif

                    <div style="flex: 1; min-width: 220px;">
                        <div style="display: flex; flex-wrap: wrap; gap: 0.4rem; margin-bottom: 0.5rem;">
                            <span class="pf-badge pf-badge-blue">{{ $designation }}</span>
                            @if($roleBadge)
                                <span class="pf-badge pf-badge-teal">{{ $roleBadge }}</span>
                            @endif
                            @if($dept)
                                <span class="pf-badge pf-badge-slate">{{ $dept->code }}</span>
                            @endif
                        </div>

                        <h2 style="font-family: var(--font-display); font-size: 1.5rem; font-weight: 800; color: var(--uni-ink); line-height: 1.2;">
                            {{ $user->name }}
                        </h2>
                        <div style="font-size: 0.9rem; color: var(--uni-muted); margin-top: 0.25rem;">
                            {{ $dept?->name ?? 'University Faculty' }}@if($faculty) &bull; {{ $faculty->name }}@endif
                        </div>
                    </div>
                </div>

                <table class="pf-kv-table">
                    <tbody>
                        <tr>
                            <th>Designation</th>
                            <td>{{ $roleBadge ? "{$designation} & {$roleBadge}" : $designation }}</td>
                        </tr>
                        <tr>
                            <th>Department</th>
                            <td>{{ $dept?->name ?? 'University Core' }}</td>
                        </tr>
                        @if($faculty)
                            <tr>
                                <th>Faculty</th>
                                <td>{{ $faculty->name }}</td>
                            </tr>
                        @endif
                        <tr>
                            <th>Academic Qualification</th>
                            <td>{{ trim((string) ($fp?->academic_qualification ?? '')) ?: 'Advanced Academic Scholar' }}</td>
                        </tr>
                        <tr>
                            <th>Teaching Experience</th>
                            <td>{{ (int) ($fp?->experience_years ?? 0) }}+ Years ({{ ucfirst(str_replace('_', ' ', $fp?->employment_type ?? 'full_time')) }})</td>
                        </tr>
                        @if(($fp?->publications_count ?? 0) > 0)
                            <tr>
                                <th>Research Publications</th>
                                <td>{{ $fp->publications_count }} Peer-Reviewed Publications</td>
                            </tr>
                        @endif
                        <tr>
                            <th>Office &amp; Consultation</th>
                            <td>
                                {{ $fp?->room_number ? 'Room ' . $fp->room_number : 'Department Faculty Suite' }}
                                @if($fp?->office_hours)
                                    &bull; {{ $fp->office_hours }}
                                @endif
                            </td>
                        </tr>
                        @if(!empty($fp?->phone) || !empty($user->phone))
                            <tr>
                                <th>Phone</th>
                                <td style="font-family: var(--font-mono);">{{ $fp?->phone ?? $user->phone }}</td>
                            </tr>
                        @endif
                        <tr>
                            <th>Institutional Email</th>
                            <td>
                                <a href="mailto:{{ $user->email }}" style="color: var(--uni-primary); font-weight: 700;">{{ $user->email }}</a>
                            </td>
                        </tr>
                    </tbody>
                </table>

                @if($degrees->isNotEmpty())
                    <h3 class="pf-subhead">
                        <i data-lucide="graduation-cap" style="width: 18px; height: 18px; color: var(--uni-primary);"></i>
                        <span>Educational Credentials</span>
                    </h3>
                    <div style="display: grid; gap: 0.65rem;">
                        @foreach($degrees as $deg)
                            <div style="padding: 0.85rem 1rem; border-radius: 12px; background: var(--uni-surface); border: 1px solid var(--uni-border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                                <div>
                                    <div style="font-size: 0.7rem; font-weight: 800; color: var(--uni-primary); text-transform: uppercase;">{{ $deg['level'] }}</div>
                                    <div style="font-weight: 700; color: var(--uni-ink); font-size: 0.9rem;">{{ $deg['degree'] }}</div>
                                    @if($deg['institution'])
                                        <div style="font-size: 0.8rem; color: var(--uni-muted);">{{ $deg['institution'] }}</div>
                                    @endif
                                </div>
                                <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                                    @if($deg['year'])
                                        <span class="pf-badge pf-badge-slate">{{ $deg['year'] }}</span>
                                    @endif
                                    @if($deg['detail'])
                                        <span class="pf-badge pf-badge-teal">{{ $deg['detail'] }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if(count($specializations) > 0)
                    <h3 class="pf-subhead">
                        <i data-lucide="sparkles" style="width: 18px; height: 18px; color: var(--uni-primary);"></i>
                        <span>Research &amp; Teaching Specializations</span>
                    </h3>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.45rem;">
                        @foreach($specializations as $spec)
                            <span class="pf-badge pf-badge-blue">{{ $spec }}</span>
                        @endforeach
                    </div>
                @endif

                @if(count($taughtCourses) > 0)
                    <h3 class="pf-subhead">
                        <i data-lucide="book-open" style="width: 18px; height: 18px; color: var(--uni-teal);"></i>
                        <span>Courses Taught</span>
                    </h3>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.45rem;">
                        @foreach($taughtCourses as $course)
                            <span class="pf-badge pf-badge-teal">{{ $course['code'] }}: {{ $course['title'] }} (Sec {{ $course['section'] }})</span>
                        @endforeach
                    </div>
                @endif

                <div style="margin-top: 1.75rem; padding-top: 1.25rem; border-top: 1px solid var(--uni-border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                    <a href="{{ route('home') }}#faculty-directory" class="pf-btn pf-btn-outline">
                        <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i>
                        <span>Back to Faculty Directory</span>
                    </a>
                    <a href="mailto:{{ $user->email }}" class="pf-btn pf-btn-primary">
                        <i data-lucide="mail" style="width: 15px; height: 15px;"></i>
                        <span>Contact via Email</span>
                    </a>
                </div>
            </div>

            <!-- Right Sidebar: Department Colleagues & Related Departments -->
            <aside style="display: flex; flex-direction: column; gap: 1.25rem;">
                @if($colleagues->isNotEmpty())
                    <div class="pf-card" style="padding: 1.25rem;">
                        <h3 style="font-family: var(--font-display); font-size: 0.88rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; color: var(--uni-ink); padding-bottom: 0.7rem; border-bottom: 2px solid var(--uni-primary); margin-bottom: 0.9rem;">
                            {{ $dept?->code ?? 'Department' }} Colleagues
                        </h3>
                        <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                            @foreach($colleagues as $col)
                                @php
                                    $cImg = $col->avatar_url && file_exists(public_path($col->avatar_url)) ? asset($col->avatar_url) : null;
                                    $cWords = preg_split('/\s+/', trim($col->name));
                                    $cInit = count($cWords) >= 2 ? strtoupper(substr($cWords[0], 0, 1) . substr(end($cWords), 0, 1)) : strtoupper(substr($col->name, 0, 2));
                                @endphp
                                <a href="{{ route('public.faculty.show', $col) }}" class="pf-colleague-link">
                                    @if($cImg)
                                        <img src="{{ $cImg }}" alt="{{ $col->name }}" style="width: 42px; height: 42px; border-radius: 10px; object-fit: cover; flex-shrink: 0;">
                                    @else
                                        <div style="width: 42px; height: 42px; border-radius: 10px; background: var(--uni-primary-soft); color: var(--uni-primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.85rem; flex-shrink: 0;">
                                            {{ $cInit }}
                                        </div>
                                    @endif
                                    <div style="min-width: 0;">
                                        <div style="font-weight: 700; font-size: 0.85rem; color: var(--uni-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $col->name }}</div>
                                        <div style="font-size: 0.74rem; color: var(--uni-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            {{ $col->facultyProfile?->designation?->title ?? 'Faculty Member' }}
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="pf-card" style="padding: 1.25rem;">
                    <h3 style="font-family: var(--font-display); font-size: 0.88rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; color: var(--uni-ink); padding-bottom: 0.7rem; border-bottom: 2px solid var(--uni-primary); margin-bottom: 0.9rem;">
                        Academic Departments
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                        @foreach($departments as $d)
                            <a href="{{ route('home') }}#faculty-directory"
                               style="padding: 0.55rem 0.8rem; border-radius: 9px; font-size: 0.81rem; font-weight: 600; border: 1px solid {{ $dept && $dept->id === $d->id ? 'var(--uni-primary)' : 'var(--uni-border)' }}; background: {{ $dept && $dept->id === $d->id ? 'var(--uni-primary-soft)' : 'var(--uni-surface)' }}; color: {{ $dept && $dept->id === $d->id ? 'var(--uni-primary)' : 'var(--uni-body)' }};">
                                {{ $d->name }} ({{ $d->code }})
                            </a>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <footer style="background: var(--uni-bg); border-top: 1px solid var(--uni-border); padding: 1.35rem 0; text-align: center; font-size: 0.8rem; color: var(--uni-muted);">
        &copy; {{ date('Y') }} <strong>{{ $university['name'] }}</strong> ({{ $university['code'] }}). All rights reserved.
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) window.lucide.createIcons();
        });
    </script>
</body>
</html>
