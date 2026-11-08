@extends('layouts.app')

@section('title', 'Official Academic Transcript - ' . $user->name)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 no-print">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('academic.examinations') }}" class="hover:underline">Examinations & Results</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Official Academic Transcript</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Academic Transcript & Grade Record
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Office of the Controller of Examinations &bull; Verification Token: <span class="font-mono">{{ substr($transcript->qr_code_token, 0, 16) }}</span>
            </p>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="window.print()" class="btn btn-primary flex items-center gap-2 shadow-sm">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Print Official Transcript</span>
            </button>
        </div>
    </div>

    <!-- Printable Official Document Container -->
    <div class="tc-card p-10 max-w-4xl mx-auto border-2 print:border-none print:shadow-none print:p-0" style="background: var(--bg-card); border-color: var(--border-color);">
        <!-- University Official Header -->
        <div class="text-center pb-6 border-b-2" style="border-color: var(--border-color);">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl mb-2" style="background: var(--brand-primary); color: #fff;">
                <i data-lucide="graduation-cap" class="w-8 h-8"></i>
            </div>
            <h1 class="text-2xl font-black uppercase tracking-wider" style="color: var(--brand-primary);">
                TWIN CAMPUS UNIVERSITY
            </h1>
            <p class="text-xs font-semibold tracking-widest uppercase text-muted">
                Office of the Controller of Examinations & Academic Records
            </p>
            <div class="mt-4 inline-block px-4 py-1 rounded border text-xs font-bold uppercase tracking-wider" style="background: var(--bg-hover); border-color: var(--border-color); color: var(--text-primary);">
                Official Transcript of Academic Record
            </div>
        </div>

        <!-- Student & Program Metadata Grid -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 my-6 p-4 rounded-xl text-xs" style="background: var(--bg-hover); border: 1px solid var(--border-color);">
            <div>
                <span class="text-muted block">Student Full Name:</span>
                <strong class="text-sm text-primary block mt-0.5">{{ $user->name }}</strong>
            </div>
            <div>
                <span class="text-muted block">Official University ID:</span>
                <strong class="text-sm text-primary font-mono block mt-0.5">{{ $user->official_id ?? 'PENDING' }}</strong>
            </div>
            <div>
                <span class="text-muted block">Degree Program:</span>
                <strong class="text-primary block mt-0.5">{{ $user->studentProfile?->program?->name ?? 'Bachelor of Science' }}</strong>
            </div>
            <div>
                <span class="text-muted block">Department:</span>
                <strong class="text-primary block mt-0.5">{{ $user->studentProfile?->department?->name ?? 'Computer Science' }}</strong>
            </div>
        </div>

        <!-- Course Grade Records Grouped by Semester -->
        @php
            $groupedResults = $results->groupBy(fn($r) => $r->semester?->name ?? 'Term Courses');
        @endphp

        <div class="space-y-6">
            @foreach($groupedResults as $semesterName => $semesterResults)
                <div>
                    <h3 class="text-sm font-bold uppercase tracking-wider mb-2 pb-1 border-b flex items-center justify-between" style="border-color: var(--border-color); color: var(--brand-primary);">
                        <span>{{ $semesterName }}</span>
                        <span class="text-xs font-normal text-muted">Earned: {{ $semesterResults->sum('credits_earned') }} CH</span>
                    </h3>
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b" style="border-color: var(--border-color); color: var(--text-muted);">
                                <th class="py-2">Course Code</th>
                                <th class="py-2">Course Title</th>
                                <th class="py-2 text-center">Credit Hours</th>
                                <th class="py-2 text-center">Letter Grade</th>
                                <th class="py-2 text-right">Grade Point</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($semesterResults as $res)
                                <tr class="border-b" style="border-color: var(--border-color);">
                                    <td class="py-2 font-mono font-bold">{{ $res->course->code }}</td>
                                    <td class="py-2 font-medium">{{ $res->course->title }}</td>
                                    <td class="py-2 text-center">{{ number_format($res->credits_earned, 1) }}</td>
                                    <td class="py-2 text-center font-bold">{{ $res->letter_grade }}</td>
                                    <td class="py-2 text-right font-mono">{{ number_format($res->grade_point, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>

        <!-- Transcript Cumulative Summary & Official Seals -->
        <div class="mt-8 pt-6 border-t-2" style="border-color: var(--border-color);">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                <div class="p-4 rounded-xl border" style="background: var(--bg-hover); border-color: var(--border-color);">
                    <div class="grid grid-cols-3 text-center divide-x" style="divide-color: var(--border-color);">
                        <div>
                            <span class="text-2xs uppercase text-muted block">Credits Earned</span>
                            <span class="text-xl font-bold font-mono">{{ number_format($totalCredits, 1) }}</span>
                        </div>
                        <div>
                            <span class="text-2xs uppercase text-muted block">Cumulative GPA</span>
                            <span class="text-xl font-bold font-mono text-emerald-500">{{ number_format($cgpa, 2) }}</span>
                        </div>
                        <div>
                            <span class="text-2xs uppercase text-muted block">Academic Standing</span>
                            <span class="text-xs font-bold block mt-1 {{ $cgpa < 2.0 ? 'text-rose-500' : 'text-emerald-500' }}">
                                {{ $transcript->academic_standing }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Digital Verification & Controller Signature -->
                <div class="flex items-center justify-end gap-6 text-right">
                    <div>
                        <p class="text-xs font-mono text-muted">Issued on: {{ now()->format('d M Y') }}</p>
                        <div class="mt-2 font-serif text-sm font-bold italic" style="color: var(--brand-primary);">
                            Prof. Dr. M. Rahman
                        </div>
                        <p class="text-2xs uppercase tracking-wider text-muted font-bold">
                            Controller of Examinations
                        </p>
                    </div>
                    <div class="p-2 bg-white rounded-lg border shadow-sm">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(70)->generate(route('academic.transcript')) !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .no-print, header, aside, .sidebar, .topbar {
        display: none !important;
    }
    body {
        background: #fff !important;
        color: #000 !important;
    }
    .tc-card {
        border: none !important;
        box-shadow: none !important;
    }
}
</style>
@endsection
