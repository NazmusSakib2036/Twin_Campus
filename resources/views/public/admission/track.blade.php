<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Track Online Admission Application — {{ $officeContact['university_name'] }}</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v={{ file_exists(public_path('favicon.png')) ? filemtime(public_path('favicon.png')) : '2' }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : '2' }}">
    <link rel="apple-touch-icon" href="{{ asset('images/tc-logo-sm.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="{{ asset('js/lucide.min.js') }}"></script>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: #F8FAFC; color: #0F172A; line-height: 1.6; }
        .container { max-width: 680px; margin: 0 auto; padding: 0 1.25rem; }
        .card { background: #FFF; border: 1px solid #E2E8F0; border-radius: 16px; padding: 2rem; box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05); }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.45rem; padding: 0.65rem 1.1rem; border-radius: 10px; font-size: 0.86rem; font-weight: 700; text-decoration: none; cursor: pointer; border: 1px solid transparent; }
        .btn-primary { background: #1D4ED8; color: #FFF; }
        .btn-outline { background: #FFF; color: #0F172A; border-color: #CBD5E1; }
        .input { width: 100%; padding: 0.65rem 0.9rem; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 0.9rem; }
        .label { display: block; font-size: 0.8rem; font-weight: 700; margin-bottom: 0.35rem; }
    </style>
</head>
<body>
    <header style="background: #FFF; border-bottom: 1px solid #E2E8F0;">
        <div style="max-width: 1180px; margin: 0 auto; padding: 0.9rem 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
            <a href="{{ route('home') }}" style="display: flex; align-items: center; gap: 0.7rem; text-decoration: none; color: inherit;">
                <img src="{{ asset('images/tc-logo-sm.png') }}" alt="Twin Campus University Logo" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; display: block; flex-shrink: 0;">
                <div>
                    <div style="font-weight: 800; font-size: 0.96rem;">{{ $officeContact['university_name'] }}</div>
                    <div style="font-size: 0.74rem; color: #64748B;">Admission Application Tracker</div>
                </div>
            </a>
            <div style="display: flex; gap: 0.55rem;">
                <a href="{{ route('public.admission.create') }}" class="btn btn-primary">Apply Online</a>
                <a href="{{ route('login') }}" class="btn btn-outline">Portal</a>
            </div>
        </div>
    </header>

    <main class="container" style="padding: 3rem 1.25rem;">
        <div class="card">
            <h1 style="font-size: 1.45rem; font-weight: 800; margin-bottom: 0.35rem;">Track Your Admission Application</h1>
            <p style="font-size: 0.88rem; color: #64748B; margin-bottom: 1.5rem;">
                Enter your Application Number (e.g. <code>ADM-2026-0001</code>) or Email Address to view verification status, modification messages, or enrollment confirmation.
            </p>

            @if($notFound)
                <div style="background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; border-radius: 10px; padding: 0.85rem 1rem; font-size: 0.84rem; margin-bottom: 1.25rem;">
                    No admission application found matching those details. Please double-check your Application Number or call the Admission Office at <strong>{{ $officeContact['phone'] }}</strong>.
                </div>
            @endif

            <form action="{{ route('public.admission.track') }}" method="GET" style="display: flex; flex-direction: column; gap: 1rem;">
                <div>
                    <label class="label">Application Number</label>
                    <input type="text" name="app_no" value="{{ $appNo }}" class="input" placeholder="e.g. ADM-2026-0001">
                </div>
                <div>
                    <label class="label">Applicant Email Address</label>
                    <input type="email" name="email" value="{{ $email }}" class="input" placeholder="student@example.com">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.8rem;">
                    <i data-lucide="search" style="width: 16px; height: 16px;"></i>
                    <span>Check Application Status</span>
                </button>
            </form>

            <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid #E2E8F0; font-size: 0.82rem; color: #475569;">
                <div><strong>Admission Office Helpline:</strong> {{ $officeContact['phone'] }}</div>
                <div><strong>Email:</strong> {{ $officeContact['email'] }} &bull; <strong>Hours:</strong> {{ $officeContact['hours'] }}</div>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
    </script>
</body>
</html>
