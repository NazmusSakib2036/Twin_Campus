<?php

namespace App\Http\Controllers;

use App\Models\CourseRegistration;
use App\Models\FacultyCourseAssignment;
use App\Models\GradingScale;
use App\Models\Result;
use App\Models\Section;
use App\Models\Semester;
use App\Services\AcademicIntelligenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FacultyResultController extends Controller
{
    public function __construct(
        protected AcademicIntelligenceService $academicService
    ) {}

    /**
     * Resolve letter grade and grade point for a 100-mark score using DB GradingScale with UGC fallback.
     */
    protected function resolveGrade(float $totalMarks): array
    {
        $score = max(0.0, min(100.0, round($totalMarks, 2)));
        $scale = GradingScale::getGradeForPercentage($score);
        if ($scale) {
            return [$scale->letter_grade, (float) $scale->grade_point];
        }

        $tiers = [
            [80.0, 'A+', 4.00],
            [75.0, 'A', 3.75],
            [70.0, 'A-', 3.50],
            [65.0, 'B+', 3.25],
            [60.0, 'B', 3.00],
            [55.0, 'B-', 2.75],
            [50.0, 'C+', 2.50],
            [45.0, 'C', 2.25],
            [40.0, 'D', 2.00],
        ];

        foreach ($tiers as [$min, $letter, $gp]) {
            if ($score >= $min) {
                return [$letter, $gp];
            }
        }

        return ['F', 0.00];
    }

    /**
     * Display the Faculty 100-Mark Assessment & Result Publishing Portal.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $isOversight = $user->hasAnyRole([
            'super-admin', 'examination-controller', 'department-head', 'dean',
        ]);

        if (!$isOversight && !$user->isFaculty()) {
            abort(403, 'Result Publishing is restricted to Faculty and Academic Administration.');
        }

        $semesters = Semester::orderByDesc('start_date')->get();
        $selectedSemesterId = $request->integer('semester_id')
            ?: ($semesters->firstWhere('is_current', true)?->id ?? $semesters->first()?->id);
        $semester = $semesters->firstWhere('id', $selectedSemesterId) ?? $semesters->first();

        $sectionsQuery = Section::with(['course.department', 'semester', 'faculty', 'room', 'resultSubmitter', 'reopenGranter'])
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id));

        if (!$isOversight) {
            $assignedPairs = FacultyCourseAssignment::where('faculty_user_id', $user->id)
                ->where('is_active', true)
                ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
                ->get(['course_id', 'semester_id', 'section_id']);

            $sectionsQuery->where(function ($q) use ($user, $assignedPairs) {
                $q->where('faculty_user_id', $user->id);
                if ($assignedPairs->isNotEmpty()) {
                    $q->orWhereIn('id', $assignedPairs->pluck('section_id')->filter()->all());
                    foreach ($assignedPairs as $ap) {
                        $q->orWhere(function ($sub) use ($ap) {
                            $sub->where('course_id', $ap->course_id)
                                ->where('semester_id', $ap->semester_id);
                        });
                    }
                }
            });
        }

        $sections = $sectionsQuery->orderBy('course_id')->orderBy('name')->get();
        $selectedSectionId = $request->integer('section_id') ?: $sections->first()?->id;
        $selectedSection = $sections->firstWhere('id', $selectedSectionId);

        $windowOpen = $semester ? $semester->isResultPublishingOpenForFaculty() : false;
        $isSectionLocked = $selectedSection ? ($selectedSection->result_locked && !$selectedSection->reopen_granted) : false;
        $canEditMarks = $isOversight || ($windowOpen && !$isSectionLocked);

        $roster = collect();
        if ($selectedSection) {
            $registrations = CourseRegistration::where('section_id', $selectedSection->id)
                ->whereIn('status', ['registered', 'approved'])
                ->with(['student.studentProfile'])
                ->get()
                ->sortBy(fn ($cr) => $cr->student?->official_id ?? $cr->student_user_id)
                ->values();

            $existingResults = Result::where('section_id', $selectedSection->id)
                ->where('semester_id', $selectedSection->semester_id)
                ->where('course_id', $selectedSection->course_id)
                ->get()
                ->keyBy('student_user_id');

            $roster = $registrations->map(function ($reg) use ($existingResults) {
                $student = $reg->student;
                $res = $existingResults->get($reg->student_user_id);

                return [
                    'registration' => $reg,
                    'student' => $student,
                    'result' => $res,
                ];
            });
        }

        return view('faculty.results.index', compact(
            'user', 'isOversight', 'semesters', 'semester',
            'sections', 'selectedSection', 'roster',
            'windowOpen', 'isSectionLocked', 'canEditMarks'
        ));
    }

    /**
     * Save Draft or Publish Final 100-mark breakdown results for a section.
     * Enforces Super Admin/Dept Head Result Publishing Window AND Single-Submit Lock + One-Time Reopen.
     */
    public function saveMarks(Request $request)
    {
        $user = Auth::user();
        $isOversight = $user->hasAnyRole([
            'super-admin', 'examination-controller', 'department-head', 'dean',
        ]);

        if (!$isOversight && !$user->isFaculty()) {
            abort(403, 'Unauthorized gradebook access.');
        }

        $validated = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'publish_action' => ['required', 'in:draft,publish'],
            'marks' => ['required', 'array', 'min:1'],
            'marks.*.student_user_id' => ['required', 'exists:users,id'],
            'marks.*.midterm_marks' => ['required', 'numeric', 'min:0', 'max:30'],
            'marks.*.final_marks' => ['required', 'numeric', 'min:0', 'max:40'],
            'marks.*.attendance_marks' => ['required', 'numeric', 'min:0', 'max:10'],
            'marks.*.class_test_marks' => ['required', 'numeric', 'min:0', 'max:5'],
            'marks.*.assignment_marks' => ['required', 'numeric', 'min:0', 'max:5'],
            'marks.*.presentation_marks' => ['required', 'numeric', 'min:0', 'max:10'],
        ], [
            'marks.*.midterm_marks.max' => 'Midterm marks cannot exceed 30.',
            'marks.*.final_marks.max' => 'Final Exam marks cannot exceed 40.',
            'marks.*.attendance_marks.max' => 'Attendance marks cannot exceed 10.',
            'marks.*.class_test_marks.max' => 'Class Test marks cannot exceed 5.',
            'marks.*.assignment_marks.max' => 'Assignment marks cannot exceed 5.',
            'marks.*.presentation_marks.max' => 'Presentation marks cannot exceed 10.',
        ]);

        $section = Section::with(['course', 'semester'])->findOrFail($validated['section_id']);

        if (!$isOversight && (int) $section->faculty_user_id !== (int) $user->id) {
            $hasCourseAllocation = FacultyCourseAssignment::where('faculty_user_id', $user->id)
                ->where('course_id', $section->course_id)
                ->where('semester_id', $section->semester_id)
                ->where('is_active', true)
                ->exists();
            if (!$hasCourseAllocation) {
                abort(403, 'You can only submit grades for sections or courses assigned to you.');
            }
        }

        // Strict Faculty Governance Controls
        if (!$isOversight) {
            if (!$section->semester || !$section->semester->isResultPublishingOpenForFaculty()) {
                return back()->with('error', 'Result Publishing window is currently CLOSED. Wait for Super Admin or Department Head to open result submission after examinations.');
            }

            if ($section->result_locked && !$section->reopen_granted) {
                return back()->with('error', 'Results for this section are LOCKED after initial submission. Please request One-Time Edit Permission from Super Admin or Department Head.');
            }
        }

        $isPublishing = $validated['publish_action'] === 'publish';
        $courseCredits = (float) ($section->course?->credit_hours ?? 3.0);

        $enrolledStudentIds = CourseRegistration::where('section_id', $section->id)
            ->whereIn('status', ['registered', 'approved'])
            ->pluck('student_user_id')
            ->toArray();

        $savedCount = 0;

        DB::transaction(function () use ($validated, $section, $isPublishing, $courseCredits, $enrolledStudentIds, $user, &$savedCount) {
            foreach ($validated['marks'] as $row) {
                $studentId = (int) $row['student_user_id'];
                if (!in_array($studentId, $enrolledStudentIds, true)) {
                    continue;
                }

                $midterm = round((float) $row['midterm_marks'], 2);
                $final = round((float) $row['final_marks'], 2);
                $attendance = round((float) $row['attendance_marks'], 2);
                $classTest = round((float) $row['class_test_marks'], 2);
                $assignment = round((float) $row['assignment_marks'], 2);
                $presentation = round((float) $row['presentation_marks'], 2);

                $total = round($midterm + $final + $attendance + $classTest + $assignment + $presentation, 2);
                [$letterGrade, $gradePoint] = $this->resolveGrade($total);
                $creditsEarned = ($gradePoint > 0.0) ? $courseCredits : 0.0;

                Result::updateOrCreate(
                    [
                        'student_user_id' => $studentId,
                        'semester_id' => $section->semester_id,
                        'course_id' => $section->course_id,
                    ],
                    [
                        'section_id' => $section->id,
                        'midterm_marks' => $midterm,
                        'final_marks' => $final,
                        'attendance_marks' => $attendance,
                        'class_test_marks' => $classTest,
                        'assignment_marks' => $assignment,
                        'presentation_marks' => $presentation,
                        'total_marks' => $total,
                        'letter_grade' => $letterGrade,
                        'grade_point' => $gradePoint,
                        'credits_earned' => $creditsEarned,
                        'is_final' => $isPublishing,
                        'status' => $isPublishing ? 'published' : 'draft',
                        'published_at' => $isPublishing ? now() : null,
                        'published_by' => $user->id,
                    ]
                );

                if ($isPublishing) {
                    CourseRegistration::where('student_user_id', $studentId)
                        ->where('section_id', $section->id)
                        ->where('semester_id', $section->semester_id)
                        ->update([
                            'grade_point' => $gradePoint,
                            'letter_grade' => $letterGrade,
                        ]);

                    $studentUser = \App\Models\User::with('studentProfile')->find($studentId);
                    if ($studentUser) {
                        $this->academicService->calculateCumulativeGpa($studentUser);
                    }
                }

                $savedCount++;
            }

            // Single-submit lock: Publishing permanently locks section & consumes any One-Time Reopen grant
            if ($isPublishing && $savedCount > 0) {
                $section->update([
                    'result_locked' => true,
                    'result_submitted_at' => now(),
                    'result_submitted_by' => $user->id,
                    'reopen_granted' => false,
                    'edit_requested_at' => null,
                    'edit_request_reason' => null,
                ]);
            }
        });

        $msg = $isPublishing
            ? "Published Final Results for {$savedCount} student(s) in {$section->course->code} (Section {$section->name}). Section is now LOCKED against further edits without Admin/Head approval."
            : "Saved Draft Gradebook for {$savedCount} student(s) in {$section->course->code} (Section {$section->name}).";

        return redirect()
            ->route('faculty.results.index', ['semester_id' => $section->semester_id, 'section_id' => $section->id])
            ->with('success', $msg);
    }

    /**
     * Faculty requests One-Time Edit Permission for a locked section.
     */
    public function requestEdit(Request $request, Section $section)
    {
        $user = Auth::user();
        if (!$user->isFaculty() || (int) $section->faculty_user_id !== (int) $user->id) {
            abort(403, 'Unauthorized edit request.');
        }

        $validated = $request->validate([
            'edit_request_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $section->update([
            'edit_requested_at' => now(),
            'edit_request_reason' => $validated['edit_request_reason'],
        ]);

        return back()->with('success', "One-Time Edit Request submitted to Super Admin & Department Head for {$section->course?->code} (Sec {$section->name}).");
    }
}
