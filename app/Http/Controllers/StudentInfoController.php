<?php

namespace App\Http\Controllers;

use App\Models\ClassSchedule;
use App\Models\CourseRegistration;
use App\Models\Department;
use App\Models\Payment;
use App\Models\Result;
use App\Models\Semester;
use App\Models\StudentInvoice;
use App\Models\User;
use App\Services\AcademicIntelligenceService;
use App\Services\FinanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentInfoController extends Controller
{
    public function __construct(
        protected AcademicIntelligenceService $academicService,
        protected FinanceService $financeService
    ) {}

    /**
     * Resolve whether actor sees all departments or is locked to their own faculty department.
     */
    protected function resolveDepartmentScope(User $actor): array
    {
        if ($actor->isStudent()) {
            abort(403, 'Student accounts cannot access Institutional Student Info lookup.');
        }

        $isGlobalAdmin = $actor->hasRole('super-admin')
            || (!$actor->isFaculty() && ($actor->isAdmin() || $actor->hasAnyRole([
                'vice-chancellor', 'pro-vice-chancellor', 'registrar',
                'academic-officer', 'accounts-officer', 'examination-controller', 'admission-officer',
            ])));

        if ($isGlobalAdmin) {
            return [false, null];
        }

        if ($actor->isFaculty() || $actor->hasAnyRole(['department-head', 'dean'])) {
            $deptId = $actor->department_id
                ?: Department::where('head_user_id', $actor->id)->value('id');
            return [true, $deptId ? (int) $deptId : 0];
        }

        abort(403, 'Access restricted to Faculty, Administrators, and Super Administrators.');
    }

    /**
     * Display the Student Info search portal & comprehensive academic/financial dossier.
     */
    public function index(Request $request)
    {
        $actor = Auth::user();
        [$isDeptLocked, $lockedDeptId] = $this->resolveDepartmentScope($actor);

        $departments = $isDeptLocked
            ? Department::where('id', $lockedDeptId)->get()
            : Department::orderBy('name')->get();

        $selectedDeptId = $isDeptLocked
            ? $lockedDeptId
            : ($request->filled('department_id') ? $request->integer('department_id') : null);

        $searchQuery = trim((string) $request->query('q', ''));
        $requestedStudentId = $request->integer('student_id') ?: null;
        $runningSemester = Semester::where('is_current', true)->first() ?? Semester::orderByDesc('id')->first();

        // Base scoped student query
        $scopedQuery = User::where('account_type', 'student')
            ->with(['department', 'studentProfile.program', 'studentProfile.department']);

        if ($isDeptLocked) {
            $scopedQuery->where(function ($sub) use ($lockedDeptId) {
                $sub->where('department_id', $lockedDeptId)
                    ->orWhereHas('studentProfile', fn ($sp) => $sp->where('department_id', $lockedDeptId));
            });
        } elseif ($selectedDeptId) {
            $scopedQuery->where(function ($sub) use ($selectedDeptId) {
                $sub->where('department_id', $selectedDeptId)
                    ->orWhereHas('studentProfile', fn ($sp) => $sp->where('department_id', $selectedDeptId));
            });
        }

        // Quick selectable directory list for Super Admin / Global Admin ONLY (never exposed in Faculty portal)
        $directoryStudents = !$isDeptLocked
            ? (clone $scopedQuery)
                ->orderBy('name')
                ->limit(200)
                ->get()
            : collect();

        $selectedStudent = null;
        $searchMatches = collect();
        $scopeWarning = null;

        if ($requestedStudentId) {
            $target = User::where('account_type', 'student')
                ->with(['department', 'studentProfile.program', 'studentProfile.department', 'studentProfile.costPackage'])
                ->find($requestedStudentId);

            if ($target) {
                $targetDeptId = (int) ($target->studentProfile?->department_id ?? $target->department_id ?? 0);
                if ($isDeptLocked && $targetDeptId !== (int) $lockedDeptId) {
                    abort(403, 'Access denied: Faculty can only inspect students within their own department.');
                }
                $selectedStudent = $target;
            }
        } elseif ($searchQuery !== '') {
            if ($isDeptLocked) {
                // Faculty portal requires exact full Student ID or full Student Name (no partial/dropdown browsing)
                $normalizedQuery = mb_strtolower($searchQuery);
                $exactMatches = (clone $scopedQuery)
                    ->where(function ($q) use ($searchQuery, $normalizedQuery) {
                        $q->where('official_id', $searchQuery)
                            ->orWhere('system_id', $searchQuery)
                            ->orWhereRaw('LOWER(TRIM(name)) = ?', [$normalizedQuery])
                            ->orWhereHas('studentProfile', fn ($sp) => $sp->whereRaw('LOWER(TRIM(full_legal_name)) = ?', [$normalizedQuery]));
                    })
                    ->orderBy('name')
                    ->limit(10)
                    ->get();

                if ($exactMatches->count() === 1) {
                    $selectedStudent = $exactMatches->first();
                } elseif ($exactMatches->count() > 1) {
                    $searchMatches = $exactMatches;
                } else {
                    $scopeWarning = "No student with exact ID or full name '{$searchQuery}' was found in your department.";
                }
            } else {
                // Super Admin / Admin portal: check exact ID match first, then allow flexible partial search
                $exact = (clone $scopedQuery)
                    ->where(function ($q) use ($searchQuery) {
                        $q->where('official_id', $searchQuery)
                            ->orWhere('system_id', $searchQuery);
                    })
                    ->first();

                if ($exact) {
                    $selectedStudent = $exact;
                } else {
                    $searchMatches = (clone $scopedQuery)
                        ->where(function ($q) use ($searchQuery) {
                            $q->where('official_id', 'like', "%{$searchQuery}%")
                                ->orWhere('system_id', 'like', "%{$searchQuery}%")
                                ->orWhere('name', 'like', "%{$searchQuery}%");
                        })
                        ->orderBy('name')
                        ->limit(25)
                        ->get();

                    if ($searchMatches->count() === 1) {
                        $selectedStudent = $searchMatches->first();
                    } elseif ($searchMatches->isEmpty()) {
                        $scopeWarning = "No student matching '{$searchQuery}' was found.";
                    }
                }
            }
        }

        $dossier = null;
        if ($selectedStudent) {
            $dossier = $this->buildStudentDossier($selectedStudent, $runningSemester);
        }

        return view('student-info.index', compact(
            'actor',
            'isDeptLocked',
            'lockedDeptId',
            'departments',
            'selectedDeptId',
            'searchQuery',
            'requestedStudentId',
            'directoryStudents',
            'searchMatches',
            'selectedStudent',
            'dossier',
            'runningSemester',
            'scopeWarning'
        ));
    }

    /**
     * Build complete academic, exam-clearance, and schedule dossier for a student.
     */
    protected function buildStudentDossier(User $student, ?Semester $runningSemester): array
    {
        $student->loadMissing(['department', 'studentProfile.program', 'studentProfile.department', 'studentProfile.admissionSemester']);
        $profile = $student->studentProfile;

        // Live cumulative CGPA & Completed Credits from published results
        $publishedResults = Result::where('student_user_id', $student->id)
            ->where('status', 'published')
            ->with('course')
            ->get();

        $totalCgpa = 0.00;
        $totalCompletedCredits = 0.0;
        if ($publishedResults->isNotEmpty()) {
            $weighted = 0.0;
            $attempted = 0.0;
            foreach ($publishedResults->groupBy('course_id') as $attempts) {
                $best = $attempts->sortByDesc('grade_point')->first();
                $credits = (float) ($best->course?->credit_hours ?? 3.0);
                $gp = (float) $best->grade_point;
                $attempted += $credits;
                $weighted += ($gp * $credits);
                if ($gp > 0.0) {
                    $totalCompletedCredits += $credits;
                }
            }
            $totalCgpa = $attempted > 0 ? round($weighted / $attempted, 2) : 0.00;
        } else {
            $totalCgpa = (float) ($profile?->current_cgpa ?? 0.00);
            $totalCompletedCredits = (float) ($profile?->completed_credits ?? 0.0);
        }

        // Student Track Status: Regular vs Other (Diploma/ECSE/Transfer/Evening)
        $rawCategory = strtolower(trim((string) ($profile?->student_category ?? 'regular')));
        $isRegularTrack = $rawCategory === '' || $rawCategory === 'regular';
        $trackLabel = $isRegularTrack ? 'Regular' : 'Other (' . ucwords(str_replace(['_', '-'], ' ', $rawCategory)) . ')';
        $academicStatus = ucfirst((string) ($profile?->academic_status ?? 'regular'));

        // Running semester registrations, sections & timetable
        $registrations = collect();
        $schedules = collect();
        $runningSectionLabel = $profile?->section ?: 'Not Assigned';
        $runningRegisteredCredits = 0.0;
        $enrolledSemesterNo = 1;

        if ($runningSemester) {
            $registrations = CourseRegistration::where('student_user_id', $student->id)
                ->where('semester_id', $runningSemester->id)
                ->whereIn('status', ['registered', 'approved'])
                ->with(['course', 'section.faculty', 'section.room'])
                ->get()
                ->sortBy(fn ($cr) => $cr->course?->code ?? '')
                ->values();

            $runningRegisteredCredits = (float) $registrations->sum(fn ($cr) => (float) ($cr->course?->credit_hours ?? 0));

            $sectionNames = $registrations->map(fn ($cr) => $cr->section?->name)->filter()->unique()->values();
            if ($sectionNames->isNotEmpty()) {
                $runningSectionLabel = $sectionNames->implode(', ');
            }

            $sectionIds = $registrations->pluck('section_id')->filter()->unique()->values()->all();
            if (!empty($sectionIds)) {
                $dayOrder = [
                    'Saturday' => 1, 'Sunday' => 2, 'Monday' => 3,
                    'Tuesday' => 4, 'Wednesday' => 5, 'Thursday' => 6, 'Friday' => 7,
                ];
                $schedules = ClassSchedule::where('semester_id', $runningSemester->id)
                    ->whereIn('section_id', $sectionIds)
                    ->with(['section.course', 'room.building', 'faculty'])
                    ->orderBy('start_time')
                    ->get()
                    ->sortBy(fn ($s) => ($dayOrder[$s->day_of_week] ?? 9) . '-' . $s->start_time)
                    ->values();
            }

            $studentSemIds = CourseRegistration::where('student_user_id', $student->id)
                ->whereIn('status', ['registered', 'approved'])
                ->pluck('semester_id')
                ->unique()
                ->all();
            $orderedSemIds = Semester::whereIn('id', $studentSemIds)
                ->orderBy('start_date')
                ->orderBy('id')
                ->pluck('id')
                ->values()
                ->all();
            $pos = array_search($runningSemester->id, $orderedSemIds, true);
            $enrolledSemesterNo = $pos !== false ? ($pos + 1) : 1;
        }

        // Financial Summary + Midterm (70%) & Final (100%) Clearance Calculation
        $runningInvoice = $runningSemester
            ? $this->financeService->syncSemesterInvoiceFromRegistrations($student, $runningSemester)
            : null;

        $allInvoices = StudentInvoice::where('student_user_id', $student->id)->with('semester')->get();
        $previousDues = 0.0;
        if ($runningSemester) {
            $targetTs = $runningSemester->start_date?->timestamp ?? $runningSemester->id;
            $previousDues = (float) $allInvoices
                ->filter(fn ($inv) => $inv->semester_id !== $runningSemester->id && ($inv->semester?->start_date?->timestamp ?? $inv->semester_id) < $targetTs)
                ->sum('due_amount');
        }

        $chargePresent = (float) ($runningInvoice?->payable_amount ?? 0.0);
        $runningPaid = (float) ($runningInvoice?->paid_amount ?? 0.0);
        $runningDue = (float) ($runningInvoice?->due_amount ?? 0.0);
        $overallDue = (float) $allInvoices->sum('due_amount');

        $totalGivenPayment = (float) Payment::where('student_user_id', $student->id)
            ->where('status', 'completed')
            ->sum('amount');

        $breakdown = $this->financeService->calculateInstallmentBreakdown($chargePresent, $previousDues, $runningPaid);
        $midtermRequiredTotal = round($previousDues + $breakdown['first_payable'] + $breakdown['second_payable'], 2);
        $midtermNeedToPay = max(0.0, round($midtermRequiredTotal - $runningPaid, 2));
        $hasFinancialObligation = ($chargePresent > 0.01 || $previousDues > 0.01);
        $midtermCleared = !$hasFinancialObligation || ($midtermNeedToPay <= 0.01);

        $finalRequiredTotal = round($previousDues + $chargePresent, 2);
        $finalNeedToPay = max(0.0, round($finalRequiredTotal - $runningPaid, 2));
        $finalCleared = !$hasFinancialObligation || ($finalNeedToPay <= 0.01);

        return [
            'name' => $profile?->full_legal_name ?? $student->name,
            'official_id' => $student->official_id ?? $student->system_id,
            'program_name' => $profile?->program?->name ?? 'Bachelor of Science',
            'program_code' => $profile?->program?->code ?? ($student->department?->code ?? 'N/A'),
            'department_name' => $profile?->department?->name ?? ($student->department?->name ?? 'N/A'),
            'department_code' => $profile?->department?->code ?? ($student->department?->code ?? 'N/A'),
            'batch' => $profile?->batch ?? 'N/A',
            'is_regular_track' => $isRegularTrack,
            'track_label' => $trackLabel,
            'academic_status' => $academicStatus,
            'account_status' => ucfirst((string) $student->status),
            'total_completed_credits' => $totalCompletedCredits,
            'total_cgpa' => $totalCgpa,
            'running_semester_name' => $runningSemester?->name ?? 'N/A',
            'enrolled_semester_no' => $enrolledSemesterNo,
            'running_section' => $runningSectionLabel,
            'running_registered_credits' => $runningRegisteredCredits,
            'running_payable' => $chargePresent,
            'previous_dues' => $previousDues,
            'running_paid' => $runningPaid,
            'running_due' => $runningDue,
            'overall_due' => $overallDue,
            'total_given_payment' => $totalGivenPayment,
            'midterm_required_total' => $midtermRequiredTotal,
            'midterm_need_to_pay' => $midtermNeedToPay,
            'midterm_cleared' => $midtermCleared,
            'final_required_total' => $finalRequiredTotal,
            'final_need_to_pay' => $finalNeedToPay,
            'final_cleared' => $finalCleared,
            'has_financial_obligation' => $hasFinancialObligation,
            'registrations' => $registrations,
            'schedules' => $schedules,
        ];
    }
}
