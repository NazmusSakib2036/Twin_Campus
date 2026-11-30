<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code', 'Error') — @yield('title', 'Twin Campus')</title>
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

    <style>
        :root, [data-theme="light"] {
            --err-bg: #F5F7FC;
            --err-card: #FFFFFF;
            --err-surface: #F8FAFC;
            --err-border: #E2E8F0;
            --err-ink: #0F172A;
            --err-muted: #64748B;
            --err-primary: #2563EB;
            --err-primary-soft: #EFF6FF;
            --err-primary-border: #BFDBFE;
            --err-teal: #0F766E;
            --err-teal-soft: #F0FDFA;
            --err-shadow: 0 22px 54px rgba(15, 23, 42, 0.08);
        }
        [data-theme="dark"] {
            --err-bg: #0B1220;
            --err-card: #111A2E;
            --err-surface: #17233D;
            --err-border: #1E2D4A;
            --err-ink: #F8FAFC;
            --err-muted: #94A3B8;
            --err-primary: #3B82F6;
            --err-primary-soft: rgba(59, 130, 246, 0.14);
            --err-primary-border: rgba(59, 130, 246, 0.35);
            --err-teal: #2DD4BF;
            --err-teal-soft: rgba(45, 212, 191, 0.12);
            --err-shadow: 0 24px 56px rgba(0, 0, 0, 0.45);
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: radial-gradient(circle at 15% 15%, rgba(37, 99, 235, 0.08), transparent 45%), var(--err-bg);
            color: var(--err-ink);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 1.5rem 1rem;
        }
        .err-shell {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .err-card {
            width: 100%;
            max-width: 560px;
            background: var(--err-card);
            border: 1px solid var(--err-border);
            border-radius: 22px;
            padding: 2.5rem 2.25rem;
            box-shadow: var(--err-shadow);
            text-align: center;
        }
        .err-crest {
            width: 62px;
            height: 62px;
            border-radius: 50%;
            overflow: hidden;
            margin: 0 auto 1.25rem;
            border: 2px solid var(--err-primary-border);
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.16);
        }
        .err-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.32rem 0.85rem;
            border-radius: 999px;
            background: var(--err-primary-soft);
            border: 1px solid var(--err-primary-border);
            color: var(--err-primary);
            font-size: 0.74rem;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-bottom: 0.85rem;
        }
        .err-code {
            font-size: clamp(3.6rem, 9vw, 5.2rem);
            font-weight: 900;
            line-height: 1;
            letter-spacing: -0.04em;
            background: linear-gradient(135deg, var(--err-primary), #0F766E);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.65rem;
        }
        .err-title {
            font-size: 1.45rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            margin-bottom: 0.55rem;
        }
        .err-desc {
            font-size: 0.92rem;
            color: var(--err-muted);
            line-height: 1.65;
            margin-bottom: 1.75rem;
        }
        .err-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.65rem;
        }
        .err-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.68rem 1.2rem;
            border-radius: 10px;
            font-size: 0.86rem;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .err-btn:hover { transform: translateY(-1px); }
        .err-btn-primary { background: var(--err-primary); color: #FFFFFF; }
        .err-btn-teal { background: #0F766E; color: #FFFFFF; }
        .err-btn-outline { background: var(--err-surface); color: var(--err-ink); border-color: var(--err-border); }
        .err-links {
            margin-top: 1.65rem;
            padding-top: 1.25rem;
            border-top: 1px solid var(--err-border);
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 1.15rem;
            font-size: 0.8rem;
            color: var(--err-muted);
        }
        .err-links a {
            color: var(--err-primary);
            font-weight: 600;
            text-decoration: none;
        }
        .err-links a:hover { text-decoration: underline; }
        @media (max-width: 520px) {
            .err-card { padding: 2rem 1.35rem; }
            .err-actions .err-btn { width: 100%; }
        }
    </style>
</head>
<body>
    <main class="err-shell">
        <div class="err-card">
            <div class="err-crest">
                <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus University Logo" style="width: 100%; height: 100%; object-fit: cover; display: block;">
            </div>

            <div class="err-pill">@yield('badge', 'Twin Campus Operating Platform')</div>
            <div class="err-code">@yield('code', '404')</div>
            <h1 class="err-title">@yield('heading', 'Page Not Found')</h1>
            <p class="err-desc">@yield('message', 'The requested university resource or page could not be found.')</p>

            <div class="err-actions">
                <a href="{{ url('/') }}" class="err-btn err-btn-primary">
                    <span>University Home</span>
                </a>
                <button type="button" onclick="window.history.back()" class="err-btn err-btn-outline">
                    <span>Go Back</span>
                </button>
                <a href="{{ route('login') }}" class="err-btn err-btn-teal">
                    <span>Enter Portal</span>
                </a>
            </div>

            <div class="err-links">
                <a href="{{ route('public.admission.create') }}">Online Admission</a>
                <a href="{{ route('public.admission.track') }}">Track Application</a>
                <a href="{{ route('face-login') }}">Biometric Sign In</a>
            </div>
        </div>
    </main>
    <footer style="text-align: center; font-size: 0.76rem; color: var(--err-muted); padding-top: 1rem;">
        &copy; {{ date('Y') }} Twin Campus International University &bull; Institutional Registry
    </footer>
</body>
</html>
