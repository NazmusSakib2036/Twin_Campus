<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\CostPackage;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\Curriculum;
use App\Models\Payment;
use App\Models\Program;
use App\Models\Result;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StudentInvoice;
use App\Models\StudentSemesterRegistration;
use App\Models\StudentWaiver;
use App\Models\User;
use App\Services\AcademicIntelligenceService;
use App\Services\FinanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudentPortalController extends Controller
{
    public function __construct(
        protected AcademicIntelligenceService $academicService,
        protected FinanceService $financeService
    ) {}

    /**
     * Resolve the student being viewed (student's own account, or Super Admin previewing a student).
     */
    protected function resolveStudent(Request $request): array
    {
        $actor = Auth::user();
        $canInspectAll = $actor->hasAnyRole([
            'super-admin', 'university-administrator', 'accounts-finance-officer',
            'admission-officer', 'examination-controller', 'department-head', 'dean',
        ]);

        if ($actor->isStudent()) {
            $actor->loadMissing(['studentProfile.program', 'studentProfile.department', 'studentProfile.costPackage.rates', 'studentProfile.admissionSemester']);
            return [$actor, $actor, false, collect()];
        }

        if (!$canInspectAll) {
            abort(403, 'Access restricted to registered students and authorized university administrators.');
        }

        $studentsList = User::where('account_type', 'student')
            ->with(['studentProfile.program', 'studentProfile.costPackage'])
            ->orderBy('name')
            ->limit(100)
            ->get();

        $selectedId = $request->integer('student_id') ?: $studentsList->first()?->id;
        $student = $selectedId
            ? User::where('account_type', 'student')
                ->with(['studentProfile.program', 'studentProfile.department', 'studentProfile.costPackage.rates', 'studentProfile.admissionSemester'])
                ->find($selectedId)
            : null;

        return [$actor, $student, true, $studentsList];
    }

    /**
     * 1. Student Waiver Info (/student/waiver-info)
     */
    public function waiverInfo(Request $request)
    {
        [$actor, $student, $isAdminPreview, $studentsList] = $this->resolveStudent($request);

        $waivers = collect();
        $admission = null;
        $totalWaivedAmount = 0.0;

        if ($student) {
            $waivers = StudentWaiver::where('student_user_id', $student->id)
                ->with(['scholarship', 'semester', 'approver'])
                ->orderByDesc('id')
                ->get();

            $admission = Admission::where('enrolled_user_id', $student->id)->latest('id')->first();
            $totalWaivedAmount = (float) StudentInvoice::where('student_user_id', $student->id)->sum('waiver_amount');
        }

        $meritPolicyTiers = [
            ['condition' => 'Only GPA 5.00 (in both SSC & HSC)', 'waiver' => '50%'],
            ['condition' => 'GPA 4.80 - 4.99 (in both SSC & HSC)', 'waiver' => '30%'],
            ['condition' => 'GPA 4.50 - 4.79 (in both SSC & HSC)', 'waiver' => '20%'],
            ['condition' => 'GPA 4.00 - 4.49 (in both SSC & HSC)', 'waiver' => '10%'],
            ['condition' => 'GPA 3.50 - 3.99 (in both SSC & HSC)', 'waiver' => '05%'],
            ['condition' => 'GPA below 3.50 (in both SSC & HSC)', 'waiver' => '00%'],
        ];

        return view('student.waiver-info', compact(
            'actor', 'student', 'isAdminPreview', 'studentsList',
            'waivers', 'admission', 'totalWaivedAmount', 'meritPolicyTiers'
        ));
    }

    /**
     * 2. Student Cost Package (/student/cost-package)
     */
    public function costPackage(Request $request)
    {
        [$actor, $student, $isAdminPreview, $studentsList] = $this->resolveStudent($request);

        $package = $student?->studentProfile?->costPackage;
        if (!$package) {
            $programId = $student?->studentProfile?->program_id;
            $package = CostPackage::with('rates')
                ->when($programId, fn ($q) => $q->where('program_id', $programId))
                ->where('is_active', true)
                ->first()
                ?? CostPackage::with('rates')->where('is_active', true)->first();
        } else {
            $package->loadMissing('rates');
        }

        return view('student.cost-package', compact(
            'actor', 'student', 'isAdminPreview', 'studentsList', 'package'
        ));
    }

    /**
     * 3. Student Semester Schedule (/student/semester-schedule)
     */
    public function semesterSchedule(Request $request)
    {
        [$actor, $student, $isAdminPreview, $studentsList] = $this->resolveStudent($request);

        $semesters = Semester::orderByDesc('start_date')->get();
        $selectedSemesterId = $request->integer('semester_id');
        $semester = $selectedSemesterId
            ? $semesters->firstWhere('id', $selectedSemesterId)
            : ($semesters->firstWhere('is_current', true) ?? $semesters->first());

        return view('student.semester-schedule', compact(
            'actor', 'student', 'isAdminPreview', 'studentsList', 'semesters', 'semester'
        ));
    }

    /**
     * Resolve student context strictly for Semester Registration (Students, Super Admin, and Department Head ONLY).
     */
    protected function resolveRegistrationContext(Request $request): array
    {
        $actor = Auth::user();

        if ($actor->isStudent()) {
            $actor->loadMissing(['studentProfile.program', 'studentProfile.department', 'studentProfile.costPackage.rates', 'studentProfile.admissionSemester']);
            return [$actor, $actor, false, collect()];
        }

        if (!$actor->hasAnyRole(['super-admin', 'department-head'])) {
            abort(403, 'Access to Semester Registration management is restricted strictly to Super Admin and Department Heads.');
        }

        $studentsList = User::where('account_type', 'student')
            ->with(['studentProfile.program', 'studentProfile.costPackage'])
            ->orderBy('name')
            ->limit(1000)
            ->get();

        $selectedId = $request->integer('student_id') ?: $studentsList->first()?->id;
        $student = $selectedId
            ? User::where('account_type', 'student')
                ->with(['studentProfile.program', 'studentProfile.department', 'studentProfile.costPackage.rates', 'studentProfile.admissionSemester'])
                ->find($selectedId)
            : null;

        return [$actor, $student, true, $studentsList];
    }

    /**
     * 4. Student Semester Registration (/student/semester-registration)
     * 3-Tab Experience: Last Registration | New Registration | All Registration (with TER & Accounts Clearance)
     */
    public function semesterRegistration(Request $request)
    {
        [$actor, $student, $isAdminPreview, $studentsList] = $this->resolveRegistrationContext($request);

        $activeTab = in_array($request->query('tab'), ['last', 'new', 'all'], true)
            ? $request->query('tab')
            : 'last';

        $semester = Semester::where('is_current', true)->first() ?? Semester::orderByDesc('id')->first();
        $registrationOpen = $semester ? $semester->isRegistrationActiveToday() : false;
        $dropAllowed = $semester ? $semester->isDropAllowedToday() : false;

        $filterLevel = $request->integer('semester_level') ?: null;
        $searchQuery = trim((string) $request->query('search', ''));

        $registeredCourses = collect();
        $availableSections = collect();
        $curriculumLevelMap = [];
        $availableLevelOptions = [];
        $totalRegisteredCredits = 0.0;
        $lastRegistrationData = null;
        $allRegistrationsBySemester = collect();
        $studentRegLock = null;
        $isLockedForStudent = false;

        if ($student) {
            $allActiveRegs = CourseRegistration::where('student_user_id', $student->id)
                ->whereIn('status', ['registered', 'approved'])
                ->with(['course', 'section.room', 'section.faculty', 'semester'])
                ->get()
                ->sortBy(fn ($cr) => ($cr->semester?->start_date?->timestamp ?? $cr->semester_id) . '-' . ($cr->course?->code ?? ''))
                ->values();

            $invoicesBySem = StudentInvoice::where('student_user_id', $student->id)
                ->get()
                ->keyBy('semester_id');

            $resultsByPair = Result::where('student_user_id', $student->id)
                ->where('status', 'published')
                ->get()
                ->keyBy(fn ($r) => $r->semester_id . ':' . $r->course_id);

            $grouped = $allActiveRegs->groupBy('semester_id')->values();
            $allRegistrationsBySemester = $grouped->map(function ($regs, $idx) use ($invoicesBySem, $resultsByPair) {
                $sem = $regs->first()->semester;
                $inv = $sem ? $invoicesBySem->get($sem->id) : null;
                $hasClearance = $inv ? ((float) $inv->due_amount <= 0.01) : false;
                $credits = (float) $regs->sum(fn ($cr) => (float) ($cr->course?->credit_hours ?? 0));
                $advisorApproved = $regs->every(fn ($cr) => (bool) $cr->advisor_approved);

                $enriched = $regs->map(function ($cr) use ($resultsByPair) {
                    $res = $resultsByPair->get($cr->semester_id . ':' . $cr->course_id);
                    $cr->published_result_label = $res ? "{$res->letter_grade} (" . number_format((float) $res->grade_point, 2) . ")" : '';
                    return $cr;
                });

                return [
                    'semester_no' => $idx + 1,
                    'semester' => $sem,
                    'registration_type' => 'Regular',
                    'advisor_approved' => $advisorApproved,
                    'has_accounts_clearance' => $hasClearance,
                    'total_credits' => $credits,
                    'courses' => $enriched,
                ];
            });

            if ($semester) {
                $studentRegLock = StudentSemesterRegistration::where('student_user_id', $student->id)
                    ->where('semester_id', $semester->id)
                    ->first();
                $isLockedForStudent = (bool) ($studentRegLock?->is_locked ?? false);

                $registeredCourses = $allActiveRegs->where('semester_id', $semester->id)->values();
                $totalRegisteredCredits = (float) $registeredCourses->sum(fn ($cr) => (float) ($cr->course?->credit_hours ?? 0));
                $alreadyEnrolledCourseIds = $registeredCourses->pluck('course_id')->toArray();

                $programId = $student->studentProfile?->program_id;
                $deptId = $student->studentProfile?->department_id;

                if ($programId) {
                    $curriculumLevelMap = Curriculum::where('program_id', $programId)
                        ->pluck('semester_level', 'course_id')
                        ->toArray();
                }
                $programCourseIds = array_keys($curriculumLevelMap);

                $baseSections = Section::where('semester_id', $semester->id)
                    ->where(function ($q) use ($programCourseIds, $deptId) {
                        if (!empty($programCourseIds)) {
                            $q->whereIn('course_id', $programCourseIds);
                        }
                        if ($deptId) {
                            $method = !empty($programCourseIds) ? 'orWhereHas' : 'whereHas';
                            $q->{$method}('course', fn ($cq) => $cq->where('department_id', $deptId));
                        }
                    })
                    ->with(['course.prerequisites', 'faculty', 'room'])
                    ->get()
                    ->reject(fn ($sec) => in_array($sec->course_id, $alreadyEnrolledCourseIds));

                if ($baseSections->isEmpty() && ($deptId || $programId)) {
                    $baseSections = Section::where('semester_id', $semester->id)
                        ->with(['course.prerequisites', 'faculty', 'room'])
                        ->orderBy('course_id')
                        ->get()
                        ->reject(fn ($sec) => in_array($sec->course_id, $alreadyEnrolledCourseIds));
                }

                // Collect unique curriculum semester level filter options
                $levelsPresent = $baseSections
                    ->map(fn ($sec) => $curriculumLevelMap[$sec->course_id] ?? null)
                    ->filter()
                    ->unique()
                    ->sort()
                    ->values();

                foreach ($levelsPresent as $lvl) {
                    $yr = intdiv((int) $lvl - 1, 3) + 1;
                    $sm = (((int) $lvl - 1) % 3) + 1;
                    $availableLevelOptions[(int) $lvl] = "Year {$yr} • Semester {$sm}";
                }

                // Apply Year/Semester Level Filter + Search Query
                $availableSections = $baseSections
                    ->filter(function ($sec) use ($filterLevel, $searchQuery, $curriculumLevelMap) {
                        if ($filterLevel && ($curriculumLevelMap[$sec->course_id] ?? null) !== $filterLevel) {
                            return false;
                        }
                        if ($searchQuery !== '') {
                            $haystack = strtolower(($sec->course?->code ?? '') . ' ' . ($sec->course?->title ?? ''));
                            if (!str_contains($haystack, strtolower($searchQuery))) {
                                return false;
                            }
                        }
                        return true;
                    })
                    ->sortBy(fn ($sec) => [
                        $curriculumLevelMap[$sec->course_id] ?? 99,
                        $sec->course?->code ?? '',
                        $sec->name,
                    ])
                    ->values();
            }

            // Last Registration = active semester entry if registered, otherwise most recent semester registered
            $lastRegistrationData = $allRegistrationsBySemester->first(fn ($g) => $semester && $g['semester']?->id === $semester->id)
                ?? $allRegistrationsBySemester->last();
        }

        $canStudentRegister = ($registrationOpen && !$isLockedForStudent) || $isAdminPreview;

        return view('student.semester-registration', compact(
            'actor', 'student', 'isAdminPreview', 'studentsList',
            'activeTab', 'semester', 'registrationOpen', 'dropAllowed',
            'studentRegLock', 'isLockedForStudent', 'canStudentRegister',
            'filterLevel', 'searchQuery', 'availableLevelOptions',
            'registeredCourses', 'availableSections', 'curriculumLevelMap',
            'totalRegisteredCredits', 'lastRegistrationData', 'allRegistrationsBySemester'
        ));
    }

    /**
     * Submit Teacher Evaluation & Review (TER Fill Up) for a registered course.
     */
    public function submitTer(Request $request, CourseRegistration $registration)
    {
        $actor = Auth::user();
        $isAdmin = $actor->hasAnyRole(['super-admin', 'department-head']);

        if (!$isAdmin && (int) $registration->student_user_id !== (int) $actor->id) {
            abort(403, 'Unauthorized TER submission.');
        }

        $validated = $request->validate([
            'ter_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'ter_comments' => ['nullable', 'string', 'max:500'],
        ]);

        $registration->update([
            'ter_filled_at' => now(),
            'ter_rating' => $validated['ter_rating'],
            'ter_comments' => $validated['ter_comments'] ?? null,
        ]);

        return back()->with('success', "TER Fill Up completed for {$registration->course?->code}.");
    }

    /**
     * Register one or multiple course sections (respecting Super Admin toggle, date window, and one-time per-student lock).
     */
    public function registerCourse(Request $request)
    {
        $actor = Auth::user();
        $isAdmin = $actor->hasAnyRole(['super-admin', 'department-head']);

        if (!$actor->isStudent() && !$isAdmin) {
            abort(403, 'Only students, Super Admin, and Department Heads can manage semester registration.');
        }

        $semester = Semester::where('is_current', true)->first();

        if (!$semester) {
            return back()->with('error', 'No active semester is currently configured.');
        }

        if (!$isAdmin && !$semester->isRegistrationActiveToday()) {
            return back()->with('error', $semester->getRegistrationClosedReason());
        }

        $validated = $request->validate([
            'section_ids' => ['nullable', 'array', 'min:1'],
            'section_ids.*' => ['integer', 'exists:sections,id'],
            'course_id' => ['required_without:section_ids', 'nullable', 'exists:courses,id'],
            'section_id' => ['required_without:section_ids', 'nullable', 'exists:sections,id'],
            'student_user_id' => [$isAdmin ? 'required' : 'nullable', 'exists:users,id'],
        ]);

        $student = $isAdmin
            ? User::where('account_type', 'student')->findOrFail($validated['student_user_id'])
            : $actor;

        if (!$isAdmin) {
            $alreadyLocked = StudentSemesterRegistration::where('student_user_id', $student->id)
                ->where('semester_id', $semester->id)
                ->where('is_locked', true)
                ->exists();

            if ($alreadyLocked) {
                return back()->with('error', "Your semester registration for {$semester->name} is already completed and locked (one-time per semester).");
            }
        }

        // Normalize target section IDs (supports both batch checklist and legacy single-course submit)
        $targetSectionIds = !empty($validated['section_ids'])
            ? array_values(array_unique(array_map('intval', $validated['section_ids'])))
            : [(int) $validated['section_id']];

        $sections = Section::where('semester_id', $semester->id)
            ->whereIn('id', $targetSectionIds)
            ->with('course.prerequisites')
            ->get();

        if ($sections->count() !== count($targetSectionIds)) {
            return back()->with('error', 'One or more selected course sections do not belong to the active semester.');
        }

        if (empty($validated['section_ids']) && !empty($validated['course_id'])) {
            $singleSec = $sections->first();
            if (!$singleSec || (int) $singleSec->course_id !== (int) $validated['course_id']) {
                return back()->with('error', 'Selected section does not match the chosen course.');
            }
        }

        // Pre-validate all selections before committing anything
        foreach ($sections as $section) {
            $course = $section->course;
            if (!$course) {
                continue;
            }

            $alreadyRegistered = CourseRegistration::where('student_user_id', $student->id)
                ->where('course_id', $course->id)
                ->where('semester_id', $semester->id)
                ->whereIn('status', ['registered', 'approved'])
                ->exists();

            if ($alreadyRegistered) {
                return back()->with('error', "{$course->code} is already registered for {$semester->name}.");
            }

            if ($section->enrolled_count >= $section->capacity) {
                return back()->with('error', "Section {$section->name} for {$course->code} is full.");
            }

            foreach ($course->prerequisites as $prereq) {
                $passed = Result::where('student_user_id', $student->id)
                    ->where('course_id', $prereq->id)
                    ->where('status', 'published')
                    ->where('letter_grade', '!=', 'F')
                    ->exists();

                if (!$passed) {
                    return back()->with('error', "Prerequisite {$prereq->code} ({$prereq->title}) must be completed before registering for {$course->code}.");
                }
            }
        }

        DB::transaction(function () use ($sections, $student, $semester, $isAdmin, $actor, $request) {
            foreach ($sections as $section) {
                CourseRegistration::updateOrCreate(
                    ['student_user_id' => $student->id, 'course_id' => $section->course_id, 'semester_id' => $semester->id],
                    [
                        'section_id' => $section->id,
                        'status' => 'registered',
                        'advisor_approved' => true,
                        'advisor_approved_at' => now(),
                        'advisor_user_id' => $isAdmin ? $actor->id : null,
                    ]
                );

                $section->increment('enrolled_count');
            }

            $this->financeService->syncSemesterInvoiceFromRegistrations($student, $semester);

            // Lock student's one-time registration for this semester immediately on student submission
            if (!$isAdmin && $request->boolean('finalize', true)) {
                StudentSemesterRegistration::updateOrCreate(
                    ['student_user_id' => $student->id, 'semester_id' => $semester->id],
                    [
                        'is_locked' => true,
                        'submitted_at' => now(),
                    ]
                );
            }
        });

        $codes = $sections->pluck('course.code')->implode(', ');
        $lockNotice = !$isAdmin && $request->boolean('finalize', true)
            ? ' Semester registration is now finalized and locked for this semester.'
            : '';

        return redirect()->route('student.semester-registration', array_filter([
            'student_id' => $isAdmin ? $student->id : null,
            'tab' => $isAdmin ? 'last' : 'new',
        ]))->with('success', "Successfully registered: {$codes}. Payable list updated automatically.{$lockNotice}");
    }

    /**
     * Drop a registered course (strictly enforces Drop dates AND one-time lock).
     */
    public function dropCourse(Request $request, CourseRegistration $registration)
    {
        $actor = Auth::user();
        $isAdmin = $actor->hasAnyRole(['super-admin', 'department-head']);

        if (!$isAdmin && (int) $registration->student_user_id !== (int) $actor->id) {
            abort(403, 'You cannot drop another student\'s course.');
        }

        $semester = Semester::find($registration->semester_id);
        if (!$isAdmin) {
            $isStudentLocked = StudentSemesterRegistration::where('student_user_id', $registration->student_user_id)
                ->where('semester_id', $registration->semester_id)
                ->where('is_locked', true)
                ->exists();

            if ($isStudentLocked) {
                return back()->with('error', 'Your semester registration is already completed & locked. Changes or drops are disabled for this semester.');
            }

            if (!$semester || !$semester->is_current || !$semester->isDropAllowedToday()) {
                return back()->with('error', 'Course drop deadline has passed or the registration/add-drop window is closed.');
            }
        }

        $section = $registration->section;
        $courseCode = $registration->course?->code ?? 'Course';

        $registration->update(['status' => 'dropped']);
        if ($section && $section->enrolled_count > 0) {
            $section->decrement('enrolled_count');
        }

        // Remove any draft/ungraded result for this dropped course
        Result::where('student_user_id', $registration->student_user_id)
            ->where('semester_id', $registration->semester_id)
            ->where('course_id', $registration->course_id)
            ->where(function ($q) {
                $q->where('status', '!=', 'published')
                  ->orWhere('total_marks', '<=', 0);
            })
            ->delete();

        $studentUser = User::find($registration->student_user_id);
        if ($studentUser && $semester) {
            $this->financeService->syncSemesterInvoiceFromRegistrations($studentUser, $semester);
        }

        return back()->with('success', "{$courseCode} has been dropped from your semester registration and payable fees updated.");
    }

    /**
     * 5. Student Result (/student/result)
     * 3-Tab Experience: Academic Transcript (Transcript Copy) | Semester-wise Transcript | Semester-wise Result
     */
    public function results(Request $request)
    {
        [$actor, $student, $isAdminPreview, $studentsList] = $this->resolveStudent($request);

        $viewMode = $request->query('view', 'full') === 'semester' ? 'semester' : 'full';
        $activeTab = $viewMode === 'semester'
            ? 'sem_result'
            : (in_array($request->query('tab'), ['transcript', 'sem_transcript', 'sem_result'], true)
                ? $request->query('tab')
                : 'transcript');

        $allResults = collect();
        $semesterResults = collect();
        $semesterTranscripts = collect();
        $semesters = collect();
        $selectedSemester = null;
        $semesterGpa = 0.000;
        $semesterCredits = 0.0;
        $semesterTgp = 0.0;
        $cgpa = 0.000;
        $totalCreditsEarned = 0.0;
        $totalFullTgp = 0.0;
        $totalFullCredits = 0.0;

        if ($student) {
            $activePairs = CourseRegistration::where('student_user_id', $student->id)
                ->whereIn('status', ['registered', 'approved'])
                ->get(['semester_id', 'course_id'])
                ->map(fn ($cr) => $cr->semester_id . ':' . $cr->course_id)
                ->toArray();

            $allResults = Result::where('student_user_id', $student->id)
                ->where('status', 'published')
                ->with(['course', 'semester', 'section', 'publisher'])
                ->orderBy('semester_id')
                ->orderBy('course_id')
                ->get()
                ->filter(fn ($res) => in_array($res->semester_id . ':' . $res->course_id, $activePairs, true))
                ->values();

            $this->academicService->calculateCumulativeGpa($student);

            $regSemesterIds = CourseRegistration::where('student_user_id', $student->id)
                ->whereIn('status', ['registered', 'approved'])
                ->pluck('semester_id')
                ->unique();
            $resSemesterIds = $allResults->pluck('semester_id')->unique();
            $mergedSemIds = $regSemesterIds->merge($resSemesterIds)->unique()->values();

            $semesters = $mergedSemIds->isNotEmpty()
                ? Semester::whereIn('id', $mergedSemIds)->orderByDesc('start_date')->get()
                : Semester::orderByDesc('start_date')->get();

            $selectedSemId = $request->has('semester_id')
                ? ($request->filled('semester_id') ? $request->integer('semester_id') : null)
                : $semesters->first()?->id;
            $selectedSemester = $selectedSemId ? $semesters->firstWhere('id', $selectedSemId) : null;

            $semesterTranscripts = $allResults->groupBy('semester_id')->map(function ($group) {
                $sem = $group->first()->semester;
                $cr = (float) $group->sum(fn ($r) => (float) ($r->course?->credit_hours ?? $r->credits_earned ?? 0));
                $tgp = (float) $group->sum(fn ($r) => $r->tgp);
                return [
                    'semester' => $sem,
                    'results' => $group->values(),
                    'credits' => $cr,
                    'tgp' => $tgp,
                    'gpa' => $cr > 0 ? round($tgp / $cr, 3) : 0.000,
                ];
            })->values();

            if ($selectedSemester) {
                $semesterResults = $allResults->where('semester_id', $selectedSemester->id)->values();
                $semesterCredits = (float) $semesterResults->sum(fn ($r) => (float) ($r->course?->credit_hours ?? $r->credits_earned ?? 0));
                $semesterTgp = (float) $semesterResults->sum(fn ($r) => $r->tgp);
                $semesterGpa = $semesterCredits > 0 ? round($semesterTgp / $semesterCredits, 3) : 0.000;
            }

            $totalCreditsEarned = (float) $allResults->where('grade_point', '>', 0)->sum(fn ($r) => (float) ($r->course?->credit_hours ?? $r->credits_earned ?? 0));
            $totalFullCredits = (float) $allResults->sum(fn ($r) => (float) ($r->course?->credit_hours ?? $r->credits_earned ?? 0));
            $totalFullTgp = (float) $allResults->sum(fn ($r) => $r->tgp);
            $cgpa = $totalFullCredits > 0 ? round($totalFullTgp / $totalFullCredits, 3) : 0.000;
        }

        return view('student.result', compact(
            'actor', 'student', 'isAdminPreview', 'studentsList',
            'viewMode', 'activeTab', 'allResults', 'semesterResults', 'semesterTranscripts', 'semesters',
            'selectedSemester', 'semesterGpa', 'semesterCredits', 'semesterTgp',
            'cgpa', 'totalCreditsEarned', 'totalFullCredits', 'totalFullTgp'
        ));
    }

    /**
     * 6. Payable List (/student/payable-list)
     */
    public function payableList(Request $request)
    {
        [$actor, $student, $isAdminPreview, $studentsList] = $this->resolveStudent($request);

        $semesters = Semester::orderBy('start_date')->get();
        $invoices = collect();
        $selectedSemester = null;
        $selectedInvoice = null;
        $breakdown = null;
        $previousDues = 0.0;
        $waiverPct = 0.0;
        $costPackage = null;
        $creditTaken = 0.0;
        $payableDetails = [];

        if ($student) {
            $currentSem = Semester::where('is_current', true)->first();
            if ($currentSem) {
                $this->financeService->syncSemesterInvoiceFromRegistrations($student, $currentSem);
            }

            $invoices = StudentInvoice::where('student_user_id', $student->id)
                ->with(['semester', 'items', 'payments'])
                ->get()
                ->sortBy(fn ($inv) => $inv->semester?->start_date?->timestamp ?? $inv->id)
                ->values();

            $invoiceSemIds = $invoices->pluck('semester_id')->toArray();
            $availableSemesters = $invoices->isNotEmpty()
                ? $semesters->whereIn('id', $invoiceSemIds)->values()
                : $semesters;

            if ($availableSemesters->isEmpty()) {
                $availableSemesters = $semesters;
            }

            $selectedSemId = $request->integer('semester_id')
                ?: ($availableSemesters->firstWhere('is_current', true)?->id ?? $availableSemesters->last()?->id);
            $selectedSemester = $semesters->firstWhere('id', $selectedSemId) ?? $semesters->first();
            $costPackage = $student->studentProfile?->costPackage ?? CostPackage::where('is_active', true)->first();

            if ($selectedSemester) {
                $selectedInvoice = $invoices->firstWhere('semester_id', $selectedSemester->id);

                $selectedTs = $selectedSemester->start_date?->timestamp ?? $selectedSemester->id;
                $previousDues = (float) $invoices
                    ->filter(fn ($inv) => ($inv->semester?->start_date?->timestamp ?? $inv->semester_id) < $selectedTs)
                    ->sum('due_amount');

                $waiver = StudentWaiver::where('student_user_id', $student->id)
                    ->where('semester_id', $selectedSemester->id)
                    ->where('status', 'approved')
                    ->first()
                    ?? StudentWaiver::where('student_user_id', $student->id)
                        ->where('status', 'approved')
                        ->latest('id')
                        ->first();
                $waiverPct = $waiver ? (float) $waiver->discount_percentage : 0.0;

                $creditTaken = (float) CourseRegistration::where('student_user_id', $student->id)
                    ->where('semester_id', $selectedSemester->id)
                    ->whereIn('status', ['registered', 'approved'])
                    ->with('course')
                    ->get()
                    ->sum(fn ($cr) => (float) ($cr->course?->credit_hours ?? 0));

                if ($selectedInvoice) {
                    $chargePresent = (float) $selectedInvoice->payable_amount;
                    $received = (float) $selectedInvoice->paid_amount;

                    $breakdown = $this->financeService->calculateInstallmentBreakdown(
                        $chargePresent,
                        $previousDues,
                        $received
                    );

                    foreach ($selectedInvoice->items as $item) {
                        $headLabel = $item->fee_type === 'tuition' ? 'Total Course Fee' : ($item->fee_type === 'semester' ? 'Semester Fee' : $item->description);
                        $payableDetails[] = [
                            'cost_head' => $headLabel,
                            'credit_taken' => $item->fee_type === 'tuition' ? number_format($creditTaken > 0 ? $creditTaken : 12.0, 1) : 'N/A',
                            'cost_amount' => (float) $item->amount,
                            'deductive_amount' => 0.00,
                        ];
                    }

                    if ((float) $selectedInvoice->waiver_amount > 0) {
                        $payableDetails[] = [
                            'cost_head' => 'Merit / Scholarship Deduction',
                            'credit_taken' => 'N/A',
                            'cost_amount' => 0.00,
                            'deductive_amount' => (float) $selectedInvoice->waiver_amount,
                        ];
                    }
                }
            }
        }

        return view('student.payable-list', compact(
            'actor', 'student', 'isAdminPreview', 'studentsList',
            'semesters', 'invoices', 'selectedSemester', 'selectedInvoice',
            'breakdown', 'previousDues', 'waiverPct', 'costPackage',
            'creditTaken', 'payableDetails'
        ));
    }

    /**
     * 7. Payment Information (/student/payment-information)
     */
    public function paymentInfo(Request $request)
    {
        [$actor, $student, $isAdminPreview, $studentsList] = $this->resolveStudent($request);

        $payments = collect();
        $openInvoices = collect();
        $totalPaid = 0.0;
        $totalDue = 0.0;

        if ($student) {
            $currentSem = Semester::where('is_current', true)->first();
            if ($currentSem) {
                $this->financeService->syncSemesterInvoiceFromRegistrations($student, $currentSem);
            }

            $payments = Payment::where('student_user_id', $student->id)
                ->with(['invoice.semester'])
                ->orderByDesc('payment_date')
                ->get();

            $openInvoices = StudentInvoice::where('student_user_id', $student->id)
                ->where('due_amount', '>', 0)
                ->with('semester')
                ->orderByDesc('id')
                ->get();

            $totalPaid = (float) $payments->where('status', 'completed')->sum('amount');
            $totalDue = (float) $openInvoices->sum('due_amount');
        }

        return view('student.payment-information', compact(
            'actor', 'student', 'isAdminPreview', 'studentsList',
            'payments', 'openInvoices', 'totalPaid', 'totalDue'
        ));
    }

    /**
     * 8. Financial Summary (/student/financial-summary)
     */
    public function financialSummary(Request $request)
    {
        [$actor, $student, $isAdminPreview, $studentsList] = $this->resolveStudent($request);

        $rows = [];
        $totalPayable = 0.0;
        $totalPaid = 0.0;
        $totalDues = 0.0;

        if ($student) {
            $currentSem = Semester::where('is_current', true)->first();
            if ($currentSem) {
                $this->financeService->syncSemesterInvoiceFromRegistrations($student, $currentSem);
            }

            $invoices = StudentInvoice::where('student_user_id', $student->id)
                ->with('semester')
                ->get()
                ->sortBy(fn ($inv) => $inv->semester?->start_date?->timestamp ?? $inv->id)
                ->values();

            $runningDue = 0.0;
            foreach ($invoices as $index => $inv) {
                $payable = (float) $inv->payable_amount;
                $paid = (float) $inv->paid_amount;
                $dues = round($payable - $paid, 2);
                $runningDue = round($runningDue + $dues, 2);

                $totalPayable += $payable;
                $totalPaid += $paid;
                $totalDues += $dues;

                $rows[] = [
                    'sl' => $index + 1,
                    'semester' => $inv->semester?->name ?? 'Semester #' . $inv->semester_id,
                    'payable' => $payable,
                    'paid' => $paid,
                    'dues' => $dues,
                    'cumulative_dues' => $runningDue,
                ];
            }
        }

        return view('student.financial-summary', compact(
            'actor', 'student', 'isAdminPreview', 'studentsList',
            'rows', 'totalPayable', 'totalPaid', 'totalDues'
        ));
    }

    /**
     * 9. Financial Details (/student/financial-details)
     */
    public function financialDetails(Request $request)
    {
        [$actor, $student, $isAdminPreview, $studentsList] = $this->resolveStudent($request);

        $semesterReports = [];

        if ($student) {
            $currentSem = Semester::where('is_current', true)->first();
            if ($currentSem) {
                $this->financeService->syncSemesterInvoiceFromRegistrations($student, $currentSem);
            }

            $invoices = StudentInvoice::where('student_user_id', $student->id)
                ->with(['semester', 'items', 'payments' => fn ($q) => $q->where('status', 'completed')->orderBy('payment_date')])
                ->get()
                ->sortBy(fn ($inv) => $inv->semester?->start_date?->timestamp ?? $inv->id)
                ->values();

            $runningBalance = 0.0;
            foreach ($invoices as $inv) {
                $charges = [];
                if ((float) $inv->waiver_amount > 0) {
                    $charges[] = [
                        'head' => 'Merit / Others Deduction',
                        'cost' => 0.00,
                        'deductive' => (float) $inv->waiver_amount,
                        'payable' => -1 * (float) $inv->waiver_amount,
                    ];
                }

                foreach ($inv->items as $item) {
                    $head = $item->fee_type === 'tuition' ? 'Total Course Fee' : ($item->fee_type === 'semester' ? 'Semester Fee' : $item->description);
                    $charges[] = [
                        'head' => $head,
                        'cost' => (float) $item->amount,
                        'deductive' => 0.00,
                        'payable' => (float) $item->amount,
                    ];
                }

                $totalCostInSem = (float) $inv->payable_amount;
                $totalPaidInSem = (float) $inv->paid_amount;
                $duesInSem = round($totalCostInSem - $totalPaidInSem, 2);
                $runningBalance = round($runningBalance + $duesInSem, 2);

                $semesterReports[] = [
                    'semester_name' => $inv->semester?->name ?? 'Semester',
                    'invoice' => $inv,
                    'charges' => $charges,
                    'payments' => $inv->payments,
                    'total_cost' => $totalCostInSem,
                    'total_paid' => $totalPaidInSem,
                    'dues_in_sem' => $duesInSem,
                    'dues_till_sem' => $runningBalance,
                ];
            }
        }

        return view('student.financial-details', compact(
            'actor', 'student', 'isAdminPreview', 'studentsList', 'semesterReports'
        ));
    }

    /**
     * 10. Official Program Course Plan / Syllabus (/student/course-plan)
     */
    public function coursePlan(Request $request)
    {
        [$actor, $student, $isAdminPreview, $studentsList] = $this->resolveStudent($request);

        $programs = Program::with('department')->where('status', 'active')->orderBy('id')->get();
        $defaultProgramId = $student?->studentProfile?->program_id ?: $programs->firstWhere('code', 'BSCSE')?->id ?: $programs->first()?->id;
        $selectedProgramId = $request->integer('program_id') ?: $defaultProgramId;
        $selectedProgram = $programs->firstWhere('id', $selectedProgramId) ?? $programs->first();

        $semesterGroups = collect();
        $totalMappedCredits = 0.0;
        $passedCourseIds = [];
        $activeCourseIds = [];

        if ($student) {
            $passedCourseIds = Result::where('student_user_id', $student->id)
                ->where('status', 'published')
                ->where('letter_grade', '!=', 'F')
                ->pluck('course_id')
                ->toArray();

            $activeSemester = Semester::where('is_current', true)->first();
            if ($activeSemester) {
                $activeCourseIds = CourseRegistration::where('student_user_id', $student->id)
                    ->where('semester_id', $activeSemester->id)
                    ->whereIn('status', ['registered', 'approved'])
                    ->pluck('course_id')
                    ->toArray();
            }
        }

        if ($selectedProgram) {
            $items = Curriculum::where('program_id', $selectedProgram->id)
                ->with(['course.prerequisites', 'course.department'])
                ->orderBy('semester_level')
                ->orderBy('id')
                ->get();

            $totalMappedCredits = (float) $items->sum(fn ($c) => (float) ($c->course?->credit_hours ?? 0));
            $semesterGroups = $items->groupBy('semester_level')->map(function ($group, $level) {
                $year = intdiv((int) $level - 1, 3) + 1;
                $semInYear = (((int) $level - 1) % 3) + 1;
                $credits = (float) $group->sum(fn ($c) => (float) ($c->course?->credit_hours ?? 0));
                return [
                    'level' => (int) $level,
                    'year' => $year,
                    'semester_in_year' => $semInYear,
                    'items' => $group,
                    'credits' => $credits,
                ];
            })->sortKeys()->values();
        }

        return view('student.course-plan', compact(
            'actor', 'student', 'isAdminPreview', 'studentsList',
            'programs', 'selectedProgram', 'semesterGroups', 'totalMappedCredits',
            'passedCourseIds', 'activeCourseIds'
        ));
    }
}
