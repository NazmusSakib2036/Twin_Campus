@php
    $ugcScaleRows = [
        ['80-100', 'A+', '4.00', 'Outstanding'],
        ['75-79',  'A',  '3.75', 'Excellent'],
        ['70-74',  'A-', '3.50', 'Very Good'],
        ['65-69',  'B+', '3.25', 'Good'],
        ['60-64',  'B',  '3.00', 'Satisfactory'],
        ['55-59',  'B-', '2.75', 'Above Average'],
        ['50-54',  'C+', '2.50', 'Average'],
        ['45-49',  'C',  '2.25', 'Below Average'],
        ['40-44',  'D',  '2.00', 'Pass'],
        ['00-39',  'F',  '0.00', 'Fail'],
    ];
@endphp

<div class="tc-card" style="padding: 1.25rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.9rem;">
        <div>
            <h3 style="font-size: 1rem; font-weight: 700; color: var(--text-main);">
                Official UGC Uniform Grading Policy (100 Marks Basis)
            </h3>
            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.15rem;">
                Assessment Weightage: Midterm (30) + Final Exam (40) + Attendance (10) + Class Test (5) + Assignment (5) + Presentation (10) = 100
            </p>
        </div>
        <span class="tc-badge tc-badge-info">4.00 GPA Scale</span>
    </div>

    <div class="tc-table-container">
        <table class="tc-table" style="width: 100%; border-collapse: collapse; font-size: 0.86rem; text-align: center;">
            <thead>
                <tr>
                    <th style="text-align: center;">Range of Marks</th>
                    <th style="text-align: center;">Letter Grade</th>
                    <th style="text-align: center;">Grade Point</th>
                    <th style="text-align: center;">Academic Remarks</th>
                </tr>
            </thead>
            <tbody>
                @foreach($ugcScaleRows as [$range, $letter, $gp, $remarks])
                    <tr>
                        <td style="font-family: monospace; font-weight: 600;">{{ $range }}</td>
                        <td style="font-weight: 700; color: {{ $letter === 'F' ? '#DC2626' : 'var(--primary)' }};">{{ $letter }}</td>
                        <td style="font-family: monospace; font-weight: 600;">{{ $gp }}</td>
                        <td style="color: var(--text-muted);">{{ $remarks }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
