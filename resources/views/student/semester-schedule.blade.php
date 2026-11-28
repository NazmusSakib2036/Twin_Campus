@extends('layouts.app')

@section('title', 'Show Semester Schedule - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--text-main);">
            Show Semester Schedule
        </h1>
        <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem; color: var(--text-muted);">
            <a href="{{ route('dashboard') }}" style="color: var(--primary); text-decoration: none;"><i data-lucide="home" style="width: 14px; height: 14px;"></i></a>
            <span>/</span>
            <span style="color: var(--primary); font-weight: 600;">SEMESTER SCHEDULE</span>
            <span>/</span>
            <span>SHOW</span>
        </div>
    </div>

    @include('student._student_selector')

    @if($semesters->isNotEmpty())
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
        <form method="GET" style="display: flex; align-items: center; gap: 0.65rem;">
            @if(request('student_id'))
                <input type="hidden" name="student_id" value="{{ request('student_id') }}">
            @endif
            <label style="font-size: 0.85rem; font-weight: 600; color: var(--text-muted);">Select Semester:</label>
            <select name="semester_id" onchange="this.form.submit()" class="tc-input" style="background: #e1f3f8; color: #166579; font-weight: 600; min-width: 210px;">
                @foreach($semesters as $sem)
                    <option value="{{ $sem->id }}" {{ $semester?->id === $sem->id ? 'selected' : '' }}>
                        {{ $sem->name }} {{ $sem->is_current ? '(Active)' : '' }}
                    </option>
                @endforeach
            </select>
        </form>

        @if($semester)
            <span class="tc-badge {{ $semester->registration_open ? 'tc-badge-success' : 'tc-badge-danger' }}" style="padding: 0.45rem 0.9rem; font-size: 0.82rem;">
                Semester Registration: {{ $semester->registration_open ? 'OPEN' : 'CLOSED by Admin' }}
            </span>
        @endif
    </div>
    @endif

    @if($semester)
    @php
        $fmt = fn($d) => $d ? $d->format('d/m/Y') : 'TBA';
    @endphp
    <div class="tc-card" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1.25rem;">
        <div style="background: #cdecf4; color: #1f6d82; padding: 0.9rem 1.25rem; border-radius: 6px; font-size: 1.15rem; font-weight: 600;">
            Semester: {{ $semester->name }}
        </div>

        <div class="tc-table-container">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.92rem;">
                <tbody>
                    <tr style="border-top: 1px solid var(--border-color); border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; width: 30%; color: var(--text-main);">Registration Start Date</td>
                        <td style="padding: 0.8rem 0.6rem; width: 20%; color: var(--text-muted);">{{ $fmt($semester->registration_start_date) }}</td>
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; width: 30%; color: var(--text-main);">Registration End Date</td>
                        <td style="padding: 0.8rem 0.6rem; width: 20%; color: var(--text-muted);">{{ $fmt($semester->registration_end_date) }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; color: var(--text-main);">Class Start Date</td>
                        <td style="padding: 0.8rem 0.6rem; color: var(--text-muted);">{{ $fmt($semester->class_start_date ?? $semester->start_date) }}</td>
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; color: var(--text-main);">Class End Date</td>
                        <td style="padding: 0.8rem 0.6rem; color: var(--text-muted);">{{ $fmt($semester->class_end_date ?? $semester->end_date) }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; color: var(--text-main);">First Installment (40%) Payment Last Date</td>
                        <td style="padding: 0.8rem 0.6rem; color: var(--text-muted);">{{ $fmt($semester->first_installment_last_date) }}</td>
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; color: var(--text-main);">Second Installment (30%) Payment Last Date</td>
                        <td style="padding: 0.8rem 0.6rem; color: var(--text-muted);">{{ $fmt($semester->second_installment_last_date) }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; color: var(--text-main);">Third Installment (30%) Payment Last Date</td>
                        <td style="padding: 0.8rem 0.6rem; color: var(--text-muted);">{{ $fmt($semester->third_installment_last_date) }}</td>
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; color: var(--text-main);">Semester Drop Last Date</td>
                        <td style="padding: 0.8rem 0.6rem; color: var(--text-muted);">{{ $fmt($semester->semester_drop_last_date) }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; color: var(--text-main);">Add Drop Start Date</td>
                        <td style="padding: 0.8rem 0.6rem; color: var(--text-muted);">{{ $fmt($semester->add_drop_start_date) }}</td>
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; color: var(--text-main);">Add Drop End Date</td>
                        <td style="padding: 0.8rem 0.6rem; color: var(--text-muted);">{{ $fmt($semester->add_drop_end_date) }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; color: var(--text-main);">Mid Term Start Date</td>
                        <td style="padding: 0.8rem 0.6rem; color: var(--text-muted);">{{ $fmt($semester->midterm_start_date) }}</td>
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; color: var(--text-main);">Mid Term End Date</td>
                        <td style="padding: 0.8rem 0.6rem; color: var(--text-muted);">{{ $fmt($semester->midterm_end_date) }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; color: var(--text-main);">Final Exam Start Date</td>
                        <td style="padding: 0.8rem 0.6rem; color: var(--text-muted);">{{ $fmt($semester->final_exam_start_date) }}</td>
                        <td style="padding: 0.8rem 0.6rem; font-weight: 700; color: var(--text-main);">Final Exam End Date</td>
                        <td style="padding: 0.8rem 0.6rem; color: var(--text-muted);">{{ $fmt($semester->final_exam_end_date) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    @else
        <div class="tc-card" style="padding: 2rem; text-align: center; color: var(--text-muted);">
            No semester schedule records found.
        </div>
    @endif
</div>
@endsection
