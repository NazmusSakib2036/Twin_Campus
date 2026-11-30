@extends('layouts.app')

@section('title', 'Faculty Result Publishing (100 Marks) - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.82rem; color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
                <span>/</span>
                <span>Faculty Assessment</span>
                <span>/</span>
                <span style="color: var(--primary); font-weight: 600;">Result Publishing (100 Marks)</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">
                Faculty Result Publishing &amp; 100-Mark Gradebook
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted);">
                Grading Distribution: Midterm (<strong>30</strong>) + Final (<strong>40</strong>) + Attendance (<strong>10</strong>) + Class Test (<strong>5</strong>) + Assignment (<strong>5</strong>) + Presentation (<strong>10</strong>) = <strong>100%</strong>.
            </p>
        </div>
    </div>

    <!-- Semester & Assigned Section Filter -->
    <div class="tc-card" style="padding: 1.15rem;">
        <form method="GET" style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.25rem;">Academic Semester</label>
                <select name="semester_id" onchange="this.form.submit()" class="tc-input" style="min-width: 190px;">
                    @foreach($semesters as $sem)
                        <option value="{{ $sem->id }}" {{ $semester?->id === $sem->id ? 'selected' : '' }}>
                            {{ $sem->name }} {{ $sem->is_current ? '(Active)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="flex: 1; min-width: 260px;">
                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.25rem;">Assigned Course &amp; Section</label>
                <select name="section_id" onchange="this.form.submit()" class="tc-input" style="width: 100%;">
                    @forelse($sections as $sec)
                        <option value="{{ $sec->id }}" {{ $selectedSection?->id === $sec->id ? 'selected' : '' }}>
                            {{ $sec->course?->code }} &mdash; {{ $sec->course?->title }} (Sec {{ $sec->name }} | {{ $sec->faculty?->name ?? 'Unassigned' }})
                        </option>
                    @empty
                        <option value="">No sections available in {{ $semester?->name }}</option>
                    @endforelse
                </select>
            </div>
        </form>
    </div>

    @if($selectedSection)
    <!-- Result Window & Single-Submit Lock Status Notices -->
    @if(!$isOversight)
        @if(!$windowOpen)
            <div class="tc-card" style="padding: 1.15rem; background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.35); color: #991B1B;">
                <strong>Result Publishing is Currently CLOSED.</strong>
                Super Admin / Department Head opens result submission after examinations (current status: CLOSED
                @if($semester?->result_publish_start_date && $semester?->result_publish_end_date)
                    &bull; Window: {{ $semester->result_publish_start_date->format('d M Y') }} &ndash; {{ $semester->result_publish_end_date->format('d M Y') }}
                @endif
                ). Marks cannot be submitted until opened.
            </div>
        @elseif($isSectionLocked)
            <div class="tc-card" style="padding: 1.25rem; background: #fffbeb; border: 1px solid #fcd34d; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <strong style="color: #92400e;">Gradebook LOCKED After Submission</strong>
                    <p style="font-size: 0.84rem; color: #78350f; margin-top: 0.2rem;">
                        Results for {{ $selectedSection->course?->code }} (Section {{ $selectedSection->name }}) were published on
                        {{ $selectedSection->result_submitted_at?->format('d M Y, h:i A') ?? 'record' }}. Faculty can only submit once unless granted One-Time Edit Permission by Super Admin or Department Head.
                    </p>
                    @if($selectedSection->edit_requested_at)
                        <div class="tc-badge tc-badge-warning" style="margin-top: 0.45rem;">
                            One-Time Edit Request Pending ({{ $selectedSection->edit_requested_at->diffForHumans() }})
                        </div>
                    @endif
                </div>
                <form method="POST" action="{{ route('faculty.results.request-edit', $selectedSection) }}" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                    @csrf
                    <input type="text" name="edit_request_reason" required minlength="5" class="tc-input" style="min-width: 240px;" placeholder="Reason for requesting one-time edit...">
                    <button type="submit" class="tc-btn tc-btn-primary">
                        Request One-Time Edit Permission
                    </button>
                </form>
            </div>
        @elseif($selectedSection->reopen_granted)
            <div class="tc-card" style="padding: 1rem 1.25rem; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.35); color: #065F46;">
                <strong>One-Time Edit Permission ACTIVE:</strong> Approved by {{ $selectedSection->reopenGranter?->name ?? 'Administration' }}. Once you publish your changes, this section will automatically lock again.
            </div>
        @endif
    @endif

    <div class="tc-card" style="padding: 0; overflow: hidden;">
        <div style="background: #cdecf4; color: #1f6d82; padding: 0.95rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <div style="font-size: 1.1rem; font-weight: 700;">
                    {{ $selectedSection->course?->code }} &mdash; {{ $selectedSection->course?->title }} (Section {{ $selectedSection->name }})
                </div>
                <div style="font-size: 0.82rem;">
                    Instructor: <strong>{{ $selectedSection->faculty?->name ?? 'TBA' }}</strong> &bull;
                    Credits: <strong>{{ number_format((float) ($selectedSection->course?->credit_hours ?? 3.0), 1) }}</strong> &bull;
                    Registered Students: <strong>{{ $roster->count() }}</strong>
                </div>
            </div>
            <div>
                @if($isSectionLocked)
                    <span class="tc-badge tc-badge-danger">Locked (Submitted)</span>
                @elseif($selectedSection->reopen_granted)
                    <span class="tc-badge tc-badge-warning">1-Time Edit Open</span>
                @elseif($windowOpen || $isOversight)
                    <span class="tc-badge tc-badge-success">Submission Open</span>
                @else
                    <span class="tc-badge tc-badge-danger">Window Closed</span>
                @endif
            </div>
        </div>

        @if($roster->isNotEmpty())
        <form method="POST" action="{{ route('faculty.results.save') }}" id="gradebookForm">
            @csrf
            <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">

            <div class="tc-table-container">
                <table class="tc-table" style="width: 100%; font-size: 0.86rem;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student ID &amp; Name</th>
                            <th>Midterm<br><small style="color: var(--primary);">Max 30</small></th>
                            <th>Final<br><small style="color: var(--primary);">Max 40</small></th>
                            <th>Attend.<br><small style="color: var(--primary);">Max 10</small></th>
                            <th>Class Test<br><small style="color: var(--primary);">Max 5</small></th>
                            <th>Assignment<br><small style="color: var(--primary);">Max 5</small></th>
                            <th>Presentation<br><small style="color: var(--primary);">Max 10</small></th>
                            <th>Total<br><small>100</small></th>
                            <th>Grade / GP</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($roster as $idx => $item)
                            @php
                                $st = $item['student'];
                                $res = $item['result'];
                                $mid = old("marks.{$idx}.midterm_marks", $res?->midterm_marks ?? 0);
                                $fin = old("marks.{$idx}.final_marks", $res?->final_marks ?? 0);
                                $att = old("marks.{$idx}.attendance_marks", $res?->attendance_marks ?? 0);
                                $ct  = old("marks.{$idx}.class_test_marks", $res?->class_test_marks ?? 0);
                                $asg = old("marks.{$idx}.assignment_marks", $res?->assignment_marks ?? 0);
                                $prs = old("marks.{$idx}.presentation_marks", $res?->presentation_marks ?? 0);
                                $disabledAttr = $canEditMarks ? '' : 'disabled';
                            @endphp
                            <tr class="grade-row">
                                <td>{{ $idx + 1 }}</td>
                                <td>
                                    <input type="hidden" name="marks[{{ $idx }}][student_user_id]" value="{{ $st?->id }}">
                                    <div style="font-weight: 700;">{{ $st?->name }}</div>
                                    <div style="font-size: 0.76rem; color: var(--text-muted);">
                                        {{ $st?->official_id ?? $st?->system_id ?? ('USR-' . $st?->id) }}
                                    </div>
                                </td>
                                <td><input type="number" step="0.5" min="0" max="30" name="marks[{{ $idx }}][midterm_marks]" value="{{ $mid }}" class="tc-input mark-input" style="width: 72px; padding: 0.38rem;" required {{ $disabledAttr }}></td>
                                <td><input type="number" step="0.5" min="0" max="40" name="marks[{{ $idx }}][final_marks]" value="{{ $fin }}" class="tc-input mark-input" style="width: 72px; padding: 0.38rem;" required {{ $disabledAttr }}></td>
                                <td><input type="number" step="0.5" min="0" max="10" name="marks[{{ $idx }}][attendance_marks]" value="{{ $att }}" class="tc-input mark-input" style="width: 68px; padding: 0.38rem;" required {{ $disabledAttr }}></td>
                                <td><input type="number" step="0.5" min="0" max="5" name="marks[{{ $idx }}][class_test_marks]" value="{{ $ct }}" class="tc-input mark-input" style="width: 64px; padding: 0.38rem;" required {{ $disabledAttr }}></td>
                                <td><input type="number" step="0.5" min="0" max="5" name="marks[{{ $idx }}][assignment_marks]" value="{{ $asg }}" class="tc-input mark-input" style="width: 64px; padding: 0.38rem;" required {{ $disabledAttr }}></td>
                                <td><input type="number" step="0.5" min="0" max="10" name="marks[{{ $idx }}][presentation_marks]" value="{{ $prs }}" class="tc-input mark-input" style="width: 70px; padding: 0.38rem;" required {{ $disabledAttr }}></td>
                                <td class="row-total" style="font-weight: 800; font-size: 0.95rem; color: var(--primary);">0.0</td>
                                <td class="row-grade" style="font-weight: 700;">-</td>
                                <td>
                                    @if($res && $res->status === 'published')
                                        <span class="tc-badge tc-badge-success">Published</span>
                                    @elseif($res)
                                        <span class="tc-badge tc-badge-warning">Draft</span>
                                    @else
                                        <span class="tc-badge" style="background: #f1f5f9; color: #64748b;">Pending</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($canEditMarks)
            <div style="padding: 1.15rem 1.25rem; background: #f8fafc; border-top: 1px solid var(--border-color); display: flex; justify-content: flex-end; gap: 0.75rem; flex-wrap: wrap;">
                <button type="submit" name="publish_action" value="draft" class="tc-btn" style="background: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-main);">
                    <i data-lucide="save" style="width: 16px; height: 16px;"></i>
                    <span>Save Draft</span>
                </button>
                <button type="submit" name="publish_action" value="publish" class="tc-btn tc-btn-primary">
                    <i data-lucide="send" style="width: 16px; height: 16px;"></i>
                    <span>{{ $selectedSection->reopen_granted ? 'Publish One-Time Update & Re-Lock' : 'Publish Final Results & Lock Gradebook' }}</span>
                </button>
            </div>
            @endif
        </form>
        @else
            <div style="padding: 2.25rem; text-align: center; color: var(--text-muted);">
                No students are currently registered in Section {{ $selectedSection->name }}.
            </div>
        @endif
    </div>
    @else
        <div class="tc-card" style="padding: 2.25rem; text-align: center; color: var(--text-muted);">
            No course sections are assigned in {{ $semester?->name ?? 'this semester' }}.
        </div>
    @endif

    @include('components.grading-scale-table')
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function ugcGrade(total) {
        if (total >= 80) return ['A+', '4.00'];
        if (total >= 75) return ['A', '3.75'];
        if (total >= 70) return ['A-', '3.50'];
        if (total >= 65) return ['B+', '3.25'];
        if (total >= 60) return ['B', '3.00'];
        if (total >= 55) return ['B-', '2.75'];
        if (total >= 50) return ['C+', '2.50'];
        if (total >= 45) return ['C', '2.25'];
        if (total >= 40) return ['D', '2.00'];
        return ['F', '0.00'];
    }

    function updateRow(row) {
        let sum = 0;
        row.querySelectorAll('.mark-input').forEach(inp => {
            const val = parseFloat(inp.value);
            if (!isNaN(val)) sum += val;
        });
        const [letter, gp] = ugcGrade(sum);
        row.querySelector('.row-total').textContent = sum.toFixed(1);
        row.querySelector('.row-grade').textContent = letter + ' (' + gp + ')';
    }

    document.querySelectorAll('.grade-row').forEach(row => {
        updateRow(row);
        row.querySelectorAll('.mark-input').forEach(inp => {
            inp.addEventListener('input', () => updateRow(row));
        });
    });

    const autoBtn = document.getElementById('btnAutoFillAtt');
    if (autoBtn) {
        autoBtn.addEventListener('click', () => {
            document.querySelectorAll('.grade-row').forEach(row => {
                const suggested = row.getAttribute('data-suggested-att') || '0';
                const attInput = row.querySelector('.att-input');
                if (attInput) {
                    attInput.value = suggested;
                    updateRow(row);
                }
            });
        });
    }
});
</script>
@endsection
