@extends('layouts.app')

@section('title', 'Institutional Notices & Circulars - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span>Communications</span>
                <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                <span style="color: var(--primary); font-weight: 600;">Notice Board</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Official Bulletins & Notices
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Official communications published by the University Syndicate, Registrar, and Academic Departments.
            </p>
        </div>
    </div>

    <!-- Notices Feed -->
    <div class="tc-card">
        <div class="tc-card-body" style="padding: 1.5rem;">
            @if($notices->isEmpty())
                <div style="text-align: center; padding: 3rem 1.5rem; color: var(--text-muted);">
                    <i data-lucide="bell-off" style="width: 40px; height: 40px; opacity: 0.4; margin: 0 auto 0.75rem; display: block;"></i>
                    <p style="font-weight: 600;">No published notices at this time.</p>
                </div>
            @else
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    @foreach($notices as $notice)
                        <div style="padding: 1.25rem; border-radius: 12px; border: 1px solid var(--border-subtle); background: var(--bg-card-hover);">
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.5rem;">
                                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                    @if($notice->is_emergency)
                                        <span class="tc-badge tc-badge-danger">URGENT</span>
                                    @endif
                                    <span class="tc-badge tc-badge-info" style="text-transform: uppercase;">
                                        {{ $notice->target_audience ?? 'All' }}
                                    </span>
                                    <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted);">
                                        {{ $notice->department?->name ?? 'University Wide' }}
                                    </span>
                                </div>
                                <span style="font-size: 0.78rem; color: var(--text-muted); font-family: monospace;">
                                    {{ \Carbon\Carbon::parse($notice->published_at ?? $notice->created_at)->format('M d, Y') }}
                                </span>
                            </div>

                            <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">
                                <a href="{{ route('notices.show', $notice) }}" style="color: var(--primary); text-decoration: none;">
                                    {{ $notice->title }}
                                </a>
                            </h3>

                            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.4rem; line-height: 1.5;">
                                {{ Str::limit(strip_tags($notice->content), 220) }}
                            </p>

                            <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                                <span style="font-size: 0.78rem; color: var(--text-muted);">
                                    Issued by: <strong style="color: var(--text-main);">{{ $notice->publisher?->name ?? 'Office of the Registrar' }}</strong>
                                </span>
                                <div style="display: flex; align-items: center; gap: 0.65rem;">
                                    <a href="{{ route('notices.show', $notice) }}" class="tc-btn tc-btn-outline tc-btn-sm">
                                        Read Full Notice &rarr;
                                    </a>
                                    @if(auth()->user()->isAdmin())
                                        <form action="{{ route('admin.notices.destroy', $notice) }}" method="POST" style="display: inline;" onsubmit="return confirm('Unpublish notice and move to Recycle Bin?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm" style="color: var(--accent-danger);" title="Delete Notice to Recycle Bin">
                                                <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($notices->hasPages())
                    <div style="margin-top: 1.25rem;">
                        {{ $notices->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
