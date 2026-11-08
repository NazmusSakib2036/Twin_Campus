@extends('layouts.app')

@section('title', $notice->title . ' - Twin Campus')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 no-print">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('notices.index') }}" class="hover:underline">Notice Board</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Official Notice</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Institutional Notice
            </h1>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="window.print()" class="btn btn-secondary flex items-center gap-2">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Print Notice</span>
            </button>
            <a href="{{ route('notices.index') }}" class="btn btn-secondary flex items-center gap-2">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Back to Board</span>
            </a>
        </div>
    </div>

    <!-- Official Memo Container -->
    <div class="tc-card p-10 max-w-3xl mx-auto border-2 print:border-none print:shadow-none print:p-0" style="background: var(--bg-card); border-color: var(--border-color);">
        <div class="flex items-center justify-between pb-6 border-b-2" style="border-color: var(--border-color);">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: var(--brand-primary); color: #fff;">
                    <i data-lucide="graduation-cap" class="w-7 h-7"></i>
                </div>
                <div>
                    <h2 class="text-lg font-black uppercase tracking-wider" style="color: var(--brand-primary);">
                        TWIN CAMPUS UNIVERSITY
                    </h2>
                    <p class="text-2xs font-semibold uppercase tracking-wider text-muted">
                        {{ $notice->department?->name ?? 'Office of the Registrar & University Syndicate' }}
                    </p>
                </div>
            </div>
            <div>
                <span class="badge {{ $notice->priority === 'urgent' ? 'badge-danger' : 'badge-info' }} uppercase text-xs">
                    {{ $notice->priority }}
                </span>
            </div>
        </div>

        <div class="py-6 border-b" style="border-color: var(--border-color);">
            <div class="flex justify-between items-center text-xs text-muted mb-2">
                <span>Ref: <strong class="font-mono text-primary">TC/NOT/{{ $notice->id }}/{{ date('Y') }}</strong></span>
                <span>Date: <strong class="text-primary">{{ \Carbon\Carbon::parse($notice->publish_date ?? $notice->created_at)->format('F d, Y') }}</strong></span>
            </div>
            <h1 class="text-xl font-bold text-primary mt-2">
                {{ $notice->title }}
            </h1>
        </div>

        <div class="py-6 prose dark:prose-invert max-w-none text-sm leading-relaxed" style="color: var(--text-secondary);">
            {!! nl2br(e($notice->content)) !!}
        </div>

        <div class="mt-8 pt-6 border-t flex items-center justify-between" style="border-color: var(--border-color);">
            <div class="text-xs text-muted">
                <p class="font-semibold text-primary">Digitally Authorized by:</p>
                <p>{{ $notice->publisher?->name ?? 'Registrar' }}</p>
                <p class="text-2xs">Twin Campus Operating System</p>
            </div>
            <div class="text-right">
                <div class="p-2 bg-white rounded-lg border inline-block">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(50)->generate(route('notices.show', $notice)) !!}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
