<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Permission Verification - {{ $institutionName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, sans-serif;
            background: #0B1220;
            color: #F8FAFC;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
        }
        .tc-card {
            background: #111A2E;
            border: 1px solid #1E2D4A;
            border-radius: 16px;
            max-width: 580px;
            width: 100%;
            overflow: hidden;
            box-shadow: 0 20px 30px -10px rgba(0,0,0,0.6);
        }
        .tc-hdr {
            padding: 1.35rem 1.75rem;
            background: linear-gradient(135deg, rgba(37,99,235,0.16) 0%, rgba(16,185,129,0.12) 100%);
            border-bottom: 1px solid #1E2D4A;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .tc-status {
            margin: 1.25rem 1.75rem 0;
            padding: 0.9rem 1.1rem;
            border-radius: 8px;
            font-size: 0.88rem;
            font-weight: 700;
        }
        .state-valid { background: rgba(16,185,129,0.14); border-left: 4px solid #10B981; color: #34D399; }
        .state-upcoming { background: rgba(245,158,11,0.14); border-left: 4px solid #F59E0B; color: #FBBF24; }
        .state-expired, .state-rejected, .state-invalid { background: rgba(239,68,68,0.14); border-left: 4px solid #EF4444; color: #FCA5A5; }
        .state-pending { background: rgba(148,163,184,0.14); border-left: 4px solid #94A3B8; color: #CBD5E1; }
        .tc-body { padding: 1.35rem 1.75rem; }
        .tc-student-top {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.1rem;
            background: #0E1626;
            border: 1px solid #1E2D4A;
            border-radius: 12px;
            padding: 1rem;
        }
        .tc-photo {
            width: 68px;
            height: 82px;
            border-radius: 8px;
            border: 1px solid #2D3F63;
            overflow: hidden;
            background: #17233B;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            color: #60A5FA;
            flex-shrink: 0;
        }
        .tc-photo img { width: 100%; height: 100%; object-fit: cover; }
        .tc-grid {
            display: grid;
            grid-template-columns: 145px 1fr;
            gap: 0.65rem 1rem;
            font-size: 0.84rem;
            background: #0E1626;
            border: 1px solid #1E2D4A;
            border-radius: 12px;
            padding: 1.15rem;
        }
        .tc-lbl { color: #94A3B8; font-weight: 500; }
        .tc-val { color: #FFFFFF; font-weight: 700; word-break: break-word; }
        .tc-mono { font-family: 'JetBrains Mono', monospace; color: #60A5FA; }
        .tc-footer {
            padding: 1rem 1.75rem;
            background: #0E1626;
            border-top: 1px solid #1E2D4A;
            text-align: center;
            font-size: 0.74rem;
            color: #64748B;
        }
    </style>
</head>
<body>
    <div class="tc-card">
        <div class="tc-hdr">
            <div>
                <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.08em; color: #60A5FA; font-weight: 700;">
                    Official Exam Hall Gate Verification
                </div>
                <h1 style="font-size: 1.12rem; font-weight: 800; color: #ffffff; margin-top: 0.2rem;">
                    {{ $institutionName }}
                </h1>
            </div>
            @if($found)
                <div style="text-align: right;">
                    <div style="font-size: 0.68rem; color: #94A3B8; text-transform: uppercase;">Permission Code</div>
                    <div class="tc-mono" style="font-size: 1.1rem; font-weight: 800;">#{{ $permission->short_code }}</div>
                </div>
            @endif
        </div>

        @if(!$found)
            <div class="tc-status state-invalid">
                INVALID PERMISSION CODE &mdash; No matching institutional exam permission record exists.
            </div>
            <div class="tc-body" style="color: #94A3B8; font-size: 0.86rem;">
                Please verify the 6-digit permission code or inspect the student's Admit Card on the official portal.
            </div>
        @else
            @if($verifyState === 'valid_today')
                <div class="tc-status state-valid">
                    &#10003; VERIFIED &mdash; VALID FOR EXAM TODAY ({{ $permission->exam_date?->format('d M Y') }})
                    <div style="font-size: 0.76rem; font-weight: 500; margin-top: 0.2rem; color: #A7F3D0;">
                        Student is permitted to sit ONLY for the course listed below today.
                    </div>
                </div>
            @elseif($verifyState === 'upcoming')
                <div class="tc-status state-upcoming">
                    NOT VALID TODAY &mdash; Valid Only On {{ $permission->exam_date?->format('d M Y') }}
                    <div style="font-size: 0.76rem; font-weight: 500; margin-top: 0.2rem; color: #FDE68A;">
                        This one-day pass is approved, but cannot be used before its scheduled exam date.
                    </div>
                </div>
            @elseif($verifyState === 'expired')
                <div class="tc-status state-expired">
                    &#10007; EXPIRED &mdash; EXAM DATE PASSED ({{ $permission->exam_date?->format('d M Y') }})
                    <div style="font-size: 0.76rem; font-weight: 500; margin-top: 0.2rem; color: #FECACA;">
                        One-day permission validity ended after {{ $permission->exam_date?->format('d M Y') }}. Student must obtain a new pass.
                    </div>
                </div>
            @elseif($verifyState === 'rejected')
                <div class="tc-status state-rejected">
                    &#10007; PERMISSION REJECTED BY ADMINISTRATION
                </div>
            @else
                <div class="tc-status state-pending">
                    PENDING VERIFICATION &mdash; Not Approved For Exam Hall Entry
                </div>
            @endif

            <div class="tc-body">
                <div class="tc-student-top">
                    <div class="tc-photo">
                        @if($studentPhotoUri)
                            <img src="{{ $studentPhotoUri }}" alt="{{ $permission->student->name }}">
                        @else
                            {{ strtoupper(substr($permission->student->name, 0, 2)) }}
                        @endif
                    </div>
                    <div>
                        <div style="font-size: 1.05rem; font-weight: 800; color: #FFFFFF;">
                            {{ $permission->student->studentProfile?->full_legal_name ?? $permission->student->name }}
                        </div>
                        <div class="tc-mono" style="font-size: 0.85rem; margin-top: 0.2rem;">
                            ID No.: {{ $permission->student->official_id ?? $permission->student->system_id }}
                        </div>
                        <div style="font-size: 0.78rem; color: #94A3B8; margin-top: 0.2rem;">
                            {{ $permission->student->studentProfile?->program?->name ?? ($permission->student->department?->name ?? 'Registered Student') }}
                        </div>
                    </div>
                </div>

                <div class="tc-grid">
                    <div class="tc-lbl">Permitted Course</div>
                    <div class="tc-val" style="color: #60A5FA;">
                        {{ $permission->course?->code }} &mdash; {{ $permission->course?->title }}
                    </div>

                    <div class="tc-lbl">Section &amp; Room</div>
                    <div class="tc-val">
                        Sec {{ $permission->courseRegistration?->section?->name ?? 'A' }}
                        @if($permission->courseRegistration?->section?->room)
                            &bull; Room {{ $permission->courseRegistration->section->room->room_number }}
                        @endif
                    </div>

                    <div class="tc-lbl">Exam Session</div>
                    <div class="tc-val">
                        {{ $permission->exam_type_label }} &bull; {{ $permission->semester?->name }}
                    </div>

                    <div class="tc-lbl">Valid Exam Date</div>
                    <div class="tc-val" style="color: {{ $verifyState === 'valid_today' ? '#34D399' : '#F87171' }};">
                        {{ $permission->exam_date?->format('d M Y') }} (Single-Day Pass)
                    </div>

                    <div class="tc-lbl">Verification Mode</div>
                    <div class="tc-val">
                        {{ $permission->submission_mode === 'online_demo_partial' ? 'Auto-Verified Online Partial Payment' : 'Admin & Accounts Reviewed Pass' }}
                    </div>

                    <div class="tc-lbl">Security Check</div>
                    <div class="tc-val">
                        @if($signatureValid)
                            <span style="color: #34D399;">Cryptographic QR Signature Verified</span>
                        @else
                            <span style="color: #93C5FD;">6-Digit Registry Lookup Verified</span>
                        @endif
                    </div>

                    <div class="tc-lbl">Checked At</div>
                    <div class="tc-val">{{ now()->format('d M Y, h:i A') }}</div>
                </div>
            </div>
        @endif

        <div class="tc-footer">
            Twin Campus Examination Control Registry &bull; Sensitive financial &amp; personal details masked for privacy.
        </div>
    </div>
</body>
</html>
