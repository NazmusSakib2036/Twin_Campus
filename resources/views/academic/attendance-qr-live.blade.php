@extends('layouts.app')

@section('title', 'Live Attendance Session - ' . $section->course->code)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('academic.attendance') }}" class="hover:underline">Attendance Portal</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Live Session Projector</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Live Attendance QR Display
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Project this screen in the classroom. Students scan this QR code with their mobile device to record attendance.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="toggleFullScreen()" class="btn btn-secondary flex items-center gap-2">
                <i data-lucide="maximize" class="w-4 h-4"></i>
                <span>Fullscreen Display</span>
            </button>
            <a href="{{ route('academic.attendance') }}" class="btn btn-secondary flex items-center gap-2">
                <i data-lucide="x-circle" class="w-4 h-4"></i>
                <span>Close Session</span>
            </a>
        </div>
    </div>

    <!-- Live QR Session Card -->
    <div class="tc-card p-8 text-center max-w-2xl mx-auto border-2" style="border-color: var(--brand-primary);" id="projector-card">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider mb-4" style="background: rgba(16, 185, 129, 0.15); color: #10B981;">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            Dynamic QR Session Active
        </div>

        <h2 class="text-2xl font-bold" style="color: var(--text-primary);">
            {{ $section->course->code }} — {{ $section->course->title }}
        </h2>
        <p class="text-sm font-medium mt-1" style="color: var(--text-secondary);">
            Section: {{ $section->name }} &bull; Topic: {{ $session->topic }}
        </p>

        <!-- QR Display Canvas -->
        <div class="my-8 flex justify-center">
            <div class="p-6 rounded-2xl bg-white shadow-xl inline-block border" style="border-color: #E2E8F0;">
                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(280)->generate($session->qr_token) !!}
            </div>
        </div>

        <!-- Token & Countdown -->
        <div class="p-4 rounded-xl mb-6 flex flex-col md:flex-row items-center justify-around gap-4" style="background: var(--bg-hover);">
            <div>
                <span class="text-xs uppercase font-bold" style="color: var(--text-muted);">Session Token</span>
                <p class="font-mono text-sm font-semibold tracking-wider" style="color: var(--brand-primary);">
                    {{ substr($session->qr_token, 0, 16) }}...
                </p>
            </div>
            <div class="h-8 w-px hidden md:block" style="background: var(--border-color);"></div>
            <div>
                <span class="text-xs uppercase font-bold" style="color: var(--text-muted);">Time Remaining</span>
                <p id="countdown" class="text-2xl font-black font-mono" style="color: #EF4444;">15:00</p>
            </div>
        </div>

        <div class="text-xs flex items-center justify-center gap-2" style="color: var(--text-muted);">
            <i data-lucide="shield-check" class="w-4 h-4 text-emerald-500"></i>
            <span>Geofenced & session-verified. Tokens expire automatically after 15 minutes to prevent remote proxy attendance.</span>
        </div>
    </div>
</div>

<script>
    let remainingSeconds = 15 * 60;
    const countdownEl = document.getElementById('countdown');

    const timer = setInterval(() => {
        remainingSeconds--;
        if (remainingSeconds <= 0) {
            clearInterval(timer);
            countdownEl.textContent = 'EXPIRED';
            countdownEl.style.color = '#94A3B8';
        } else {
            const mins = Math.floor(remainingSeconds / 60);
            const secs = remainingSeconds % 60;
            countdownEl.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        }
    }, 1000);

    function toggleFullScreen() {
        const card = document.getElementById('projector-card');
        if (!document.fullscreenElement) {
            if (card.requestFullscreen) {
                card.requestFullscreen();
            }
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        }
    }
</script>
@endsection

