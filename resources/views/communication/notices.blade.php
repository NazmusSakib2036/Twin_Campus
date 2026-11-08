@extends('layouts.app')

@section('title', 'Institutional Notices & Circulars - Twin Campus')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Communications</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Notice Board</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Official Bulletins & Notices
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Official communications published by the University Syndicate, Registrar, and Academic Departments.
            </p>
        </div>
    </div>

    <!-- Notices Feed -->
    <div class="tc-card p-6">
        @if($notices->isEmpty())
            <div class="text-center py-10 text-muted">
                <i data-lucide="bell-off" class="w-12 h-12 mx-auto mb-2 opacity-40"></i>
                <p>No published notices at this time.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach($notices as $notice)
                    <div class="p-5 rounded-xl border transition hover:shadow-sm" style="background: var(--bg-hover); border-color: var(--border-color);">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 mb-2">
                            <div class="flex items-center gap-2">
                                <span class="badge {{ $notice->priority === 'urgent' ? 'badge-danger' : ($notice->priority === 'important' ? 'badge-warning' : 'badge-info') }} text-2xs uppercase">
                                    {{ $notice->priority }}
                                </span>
                                <span class="badge badge-secondary text-2xs uppercase">
                                    {{ $notice->category }}
                                </span>
                                @if($notice->department)
                                    <span class="text-2xs font-semibold text-muted">{{ $notice->department->name }}</span>
                                @else
                                    <span class="text-2xs font-semibold text-muted">University Wide</span>
                                @endif
                            </div>
                            <span class="text-xs text-muted font-mono">
                                {{ \Carbon\Carbon::parse($notice->publish_date ?? $notice->created_at)->format('M d, Y') }}
                            </span>
                        </div>

                        <h3 class="text-base font-bold text-primary mt-1">
                            <a href="{{ route('notices.show', $notice) }}" class="hover:underline hover:text-blue-600">
                                {{ $notice->title }}
                            </a>
                        </h3>

                        <p class="text-xs text-secondary mt-1.5 line-clamp-2 leading-relaxed">
                            {{ Str::limit(strip_tags($notice->content), 200) }}
                        </p>

                        <div class="mt-4 pt-3 border-t flex items-center justify-between text-xs" style="border-color: var(--border-color);">
                            <span class="text-muted">Issued by: <strong>{{ $notice->publisher?->name ?? 'Office of the Registrar' }}</strong></span>
                            <a href="{{ route('notices.show', $notice) }}" class="text-blue-500 font-semibold hover:underline flex items-center gap-1">
                                <span>Read Full Notice</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-6">
                {{ $notices->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

