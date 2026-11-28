@if($isAdminPreview && $studentsList->isNotEmpty())
<div class="tc-card" style="padding: 0.9rem 1.25rem; border-left: 4px solid var(--primary); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
    <div style="display: flex; align-items: center; gap: 0.65rem;">
        <i data-lucide="eye" style="width: 18px; height: 18px; color: var(--primary);"></i>
        <span style="font-size: 0.85rem; font-weight: 600; color: var(--text-main);">
            Administrator Student Inspector:
        </span>
        <span style="font-size: 0.82rem; color: var(--text-muted);">
            Viewing {{ $student?->name ?? 'N/A' }} ({{ $student?->official_id ?? 'No ID' }})
        </span>
    </div>
    <form method="GET" style="display: flex; align-items: center; gap: 0.5rem;">
        @foreach(request()->except(['student_id', '_token']) as $k => $v)
            @if(!is_array($v))
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endif
        @endforeach
        <select name="student_id" onchange="this.form.submit()" class="tc-input" style="padding: 0.45rem 0.75rem; min-width: 260px;">
            @foreach($studentsList as $st)
                <option value="{{ $st->id }}" {{ ($student?->id === $st->id) ? 'selected' : '' }}>
                    {{ $st->official_id ?? ('USR-' . $st->id) }} &mdash; {{ $st->name }}
                </option>
            @endforeach
        </select>
    </form>
</div>
@endif
