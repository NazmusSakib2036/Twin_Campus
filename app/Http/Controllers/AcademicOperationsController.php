<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrectionRequest;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\Department;
use App\Models\Curriculum;
use App\Models\Exam;
use App\Models\FacultyCourseAssignment;
use App\Models\Mark;
use App\Models\Result;
use App\Models\Room;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Transcript;
use App\Models\User;
use App\Services\AcademicIntelligenceService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AcademicOperationsController extends Controller
{
    protected AcademicIntelligenceService $academicIntelligence;

    public function __construct(AcademicIntelligenceService $academicIntelligence)
    {
        $this->academicIntelligence = $academicIntelligence;
    }

    protected function isAcademicOversightAdmin(User $user): bool
    {
        return !$user->isStudent() && ($user->isAdmin() || $user->hasRole(['academic-officer', 'examination-controller']));
    }

    // 1. ROUTINE & TIMETABLE (with Super Admin & Faculty Section/Room Auto-Routine Generator)
    public function routine(Request $request)
    {
        $user = Auth::user();
        $isAdminOversight = $this->isAcademicOversightAdmin($user) || $user->hasAnyRole(['department-head', 'dean']);
        $canManageRoutine = $user->hasAnyRole(['super-admin', 'department-head']);
        $isDeptHeadOnly = $user->hasRole('department-head') && !$user->hasRole('super-admin');
        $scopedDeptId = $isDeptHeadOnly
            ? ($user->department_id ?: Department::where('head_user_id', $user->id)->value('id'))
            : null;
        $selectedDay = $request->query('day', ($isAdminOversight || $user->isFaculty()) ? 'all' : Carbon::now()->format('l'));
        $departmentId = $scopedDeptId ?: ($request->filled('department_id') ? $request->integer('department_id') : null);
        $semester = Semester::where('is_current', true)->first();

        $query = ClassSchedule::with(['section.course.department', 'room.building', 'faculty'])
            ->where('semester_id', $semester?->id);

        if ($user->isStudent()) {
            $registeredSectionIds = $user->courseRegistrations()
                ->where('semester_id', $semester?->id)
                ->whereIn('status', ['registered', 'approved'])
                ->pluck('section_id')
                ->all();
            $query->whereIn('section_id', $registeredSectionIds);
        } elseif (!$isAdminOversight && $user->isFaculty()) {
            $query->where('faculty_user_id', $user->id);
        }

        if ($isAdminOversight && $departmentId) {
            $query->whereHas('section.course', fn ($q) => $q->where('department_id', $departmentId));
        }

        if ($selectedDay !== 'all') {
            $query->where('day_of_week', $selectedDay);
        }

        $schedules = $query->orderBy('day_of_week')->orderBy('start_time')->get();
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $departments = $isAdminOversight && !$isDeptHeadOnly ? Department::orderBy('name')->get() : collect();
        $selectedDepartment = $departmentId ? Department::find($departmentId) : null;

        $assignableCourses = $canManageRoutine
            ? Course::with('department')
                ->where('status', 'active')
                ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
                ->orderBy('code')
                ->get()
            : collect();
        $facultyUsers = $canManageRoutine
            ? User::where('account_type', 'faculty')
                ->where('status', 'active')
                ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
                ->with('department')
                ->orderBy('name')
                ->get()
            : collect();
        $rooms = $canManageRoutine
            ? Room::with('building')->orderBy('room_number')->get()
            : collect();

        return view('academic.routine', compact(
            'schedules', 'selectedDay', 'days', 'semester', 'isAdminOversight',
            'canManageRoutine', 'departments', 'departmentId', 'selectedDepartment',
            'assignableCourses', 'facultyUsers', 'rooms'
        ));
    }

    /**
     * Super Admin & Department Head assign Course + Section + Instructor + Room + Schedule Days/Time
     * and automatically create/update the live Class Routine (ClassSchedule).
     */
    public function assignSectionRoutine(Request $request)
    {
        $actor = Auth::user();
        if (!$actor->hasAnyRole(['super-admin', 'department-head'])) {
            abort(403, 'Only Super Administrators and Department Heads can assign course instructors and routines.');
        }

        $isDeptHeadOnly = $actor->hasRole('department-head') && !$actor->hasRole('super-admin');
        $scopedDeptId = $isDeptHeadOnly
            ? ($actor->department_id ?: Department::where('head_user_id', $actor->id)->value('id'))
            : null;

        $semester = $request->filled('semester_id')
            ? Semester::findOrFail($request->input('semester_id'))
            : (Semester::where('is_current', true)->first() ?? Semester::orderByDesc('id')->first());

        if (!$semester) {
            return back()->with('error', 'No active semester configured.');
        }

        $validated = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'section_name' => ['required', 'string', 'max:20'],
            'faculty_user_id' => ['required', 'exists:users,id'],
            'room_id' => ['required', 'exists:rooms,id'],
            'capacity' => ['nullable', 'integer', 'min:5', 'max:250'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['required', 'in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $course = Course::findOrFail($validated['course_id']);
        $faculty = User::where('account_type', 'faculty')->where('status', 'active')->findOrFail($validated['faculty_user_id']);

        if ($scopedDeptId !== null && ((int) $course->department_id !== (int) $scopedDeptId || (int) $faculty->department_id !== (int) $scopedDeptId)) {
            return back()->with('error', 'Department Heads can only assign courses and faculty within their own department.');
        }

        if (!empty($course->department_id) && !empty($faculty->department_id) && (int) $course->department_id !== (int) $faculty->department_id) {
            return back()->with('error', 'Strict Department Policy: Faculty can only be assigned as instructor for courses within their own department.');
        }

        $sectionName = strtoupper(trim($validated['section_name']));
        $facultyId = (int) $faculty->id;
        $roomId = (int) $validated['room_id'];
        $startTime = $validated['start_time'] . ':00';
        $endTime = $validated['end_time'] . ':00';

        $existingSection = Section::where('course_id', $validated['course_id'])
            ->where('semester_id', $semester->id)
            ->where('name', $sectionName)
            ->first();

        // Conflict Detection (Room & Faculty time overlap on selected weekdays)
        foreach ($validated['days'] as $day) {
            $roomConflict = ClassSchedule::where('semester_id', $semester->id)
                ->where('room_id', $roomId)
                ->where('day_of_week', $day)
                ->when($existingSection, fn ($q) => $q->where('section_id', '!=', $existingSection->id))
                ->where('start_time', '<', $endTime)
                ->where('end_time', '>', $startTime)
                ->with('section.course', 'room')
                ->first();

            if ($roomConflict) {
                $roomLabel = $roomConflict->room?->room_number ?? 'selected room';
                return back()->with('error', "Room Conflict: {$roomLabel} is already booked on {$day} (" . substr($roomConflict->start_time, 0, 5) . '-' . substr($roomConflict->end_time, 0, 5) . ") for {$roomConflict->section?->course?->code}.");
            }

            $facultyConflict = ClassSchedule::where('semester_id', $semester->id)
                ->where('faculty_user_id', $facultyId)
                ->where('day_of_week', $day)
                ->when($existingSection, fn ($q) => $q->where('section_id', '!=', $existingSection->id))
                ->where('start_time', '<', $endTime)
                ->where('end_time', '>', $startTime)
                ->with('section.course')
                ->first();

            if ($facultyConflict) {
                return back()->with('error', "Instructor Conflict: Assigned faculty already teaches {$facultyConflict->section?->course?->code} on {$day} (" . substr($facultyConflict->start_time, 0, 5) . '-' . substr($facultyConflict->end_time, 0, 5) . ').');
            }
        }

        $section = DB::transaction(function () use ($actor, $validated, $semester, $sectionName, $facultyId, $roomId, $startTime, $endTime) {
            $sec = Section::updateOrCreate(
                [
                    'course_id' => $validated['course_id'],
                    'semester_id' => $semester->id,
                    'name' => $sectionName,
                ],
                [
                    'faculty_user_id' => $facultyId,
                    'room_id' => $roomId,
                    'capacity' => $validated['capacity'] ?? 45,
                ]
            );

            FacultyCourseAssignment::updateOrCreate(
                [
                    'faculty_user_id' => $facultyId,
                    'course_id' => $validated['course_id'],
                    'semester_id' => $semester->id,
                ],
                [
                    'section_id' => $sec->id,
                    'section_label' => $sectionName,
                    'role_type' => 'primary',
                    'assigned_by' => $actor->id,
                    'is_active' => true,
                ]
            );

            // Replace schedule slots for this section -> auto-generates fresh Class Routine
            ClassSchedule::where('section_id', $sec->id)->where('semester_id', $semester->id)->delete();

            foreach (array_unique($validated['days']) as $day) {
                ClassSchedule::create([
                    'section_id' => $sec->id,
                    'semester_id' => $semester->id,
                    'room_id' => $roomId,
                    'faculty_user_id' => $facultyId,
                    'day_of_week' => $day,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'is_published' => true,
                ]);
            }

            return $sec->load(['course', 'room', 'faculty']);
        });

        return back()->with('success', "Assigned {$section->course?->code} (Sec {$section->name}) to {$section->faculty?->name} in Room {$section->room?->room_number} — Class Routine automatically generated!");
    }

    /**
     * Delete a ClassSchedule slot (Super Admin or Department Head only).
     */
    public function deleteSchedule(ClassSchedule $schedule)
    {
        $actor = Auth::user();
        if (!$actor->hasAnyRole(['super-admin', 'department-head'])) {
            abort(403, 'Only Super Administrators and Department Heads can modify or delete routine slots.');
        }

        if ($actor->hasRole('department-head') && !$actor->hasRole('super-admin')) {
            $scopedDeptId = $actor->department_id ?: Department::where('head_user_id', $actor->id)->value('id');
            $schedule->loadMissing('section.course');
            if ($scopedDeptId && (int) $schedule->section?->course?->department_id !== (int) $scopedDeptId) {
                abort(403, 'Out of department scope.');
            }
        }

        $schedule->delete();
        return back()->with('success', 'Class schedule slot removed from timetable.');
    }

    // 2. ATTENDANCE MANAGEMENT
    public function attendance(Request $request)
    {
        $user = Auth::user();
        $semester = Semester::where('is_current', true)->first();

        if ($user->isStudent()) {
            $attendanceSummary = $this->academicIntelligence->calculateAttendancePercentage($user);
            $recentRecords = AttendanceRecord::where('student_user_id', $user->id)
                ->with(['session.section.course', 'session.faculty'])
                ->latest()
                ->paginate(15);

            return view('academic.attendance-student', compact('attendanceSummary', 'recentRecords'));
        }

        // Super Admin / Academic Officer Institution-Wide Attendance Monitor
        if ($this->isAcademicOversightAdmin($user)) {
            $sections = Section::where('semester_id', $semester?->id)
                ->with(['course.department', 'faculty', 'room', 'attendanceSessions' => fn ($q) => $q->latest()->withCount('records')])
                ->get();

            $recentSessions = AttendanceSession::with(['section.course', 'faculty'])
                ->withCount('records')
                ->latest('session_date')
                ->latest('id')
                ->take(20)
                ->get();

            $students = User::where('account_type', 'student')
                ->where('status', 'active')
                ->with('department')
                ->orderBy('name')
                ->get()
                ->map(function (User $stu) {
                    $metrics = $this->academicIntelligence->calculateAttendancePercentage($stu);
                    return (object) [
                        'student' => $stu,
                        'percentage' => $metrics['percentage'],
                        'present_count' => $metrics['present_count'],
                        'total_sessions' => $metrics['total_sessions'],
                    ];
                });

            $pendingCorrections = AttendanceCorrectionRequest::where('status', 'pending')
                ->with(['student', 'faculty', 'record.session.section.course'])
                ->latest()
                ->get();

            $openSessionsCount = AttendanceSession::where('is_active', true)->where('status', 'open')->count();
            $totalSessionsCount = AttendanceSession::count();
            $avgAttendance = $students->isNotEmpty() ? round($students->avg('percentage'), 1) : 100.0;

            return view('academic.attendance-admin', compact(
                'semester',
                'sections',
                'recentSessions',
                'students',
                'pendingCorrections',
                'openSessionsCount',
                'totalSessionsCount',
                'avgAttendance'
            ));
        }

        // Faculty Attendance Portal
        $sections = Section::where('faculty_user_id', $user->id)
            ->where('semester_id', $semester?->id)
            ->with(['course', 'attendanceSessions' => fn($q) => $q->latest()->take(5)])
            ->get();

        $correctionRequests = AttendanceCorrectionRequest::where('faculty_user_id', $user->id)
            ->where('status', 'pending')
            ->with(['student', 'record.session.section.course'])
            ->get();

        return view('academic.attendance-faculty', compact('sections', 'correctionRequests'));
    }

    /**
     * Faculty launches dynamic live QR session for a class
     */
    public function launchQrSession(Request $request, Section $section)
    {
        $qrToken = hash('sha256', "ATT_{$section->id}_" . now()->toIso8601String() . '_' . Str::random(24));
        $expiresAt = now()->addMinutes(15); // Dynamic 15 min window

        $session = AttendanceSession::create([
            'section_id' => $section->id,
            'faculty_user_id' => Auth::id(),
            'session_date' => now()->toDateString(),
            'session_time' => now()->toTimeString(),
            'topic' => $request->input('topic', 'Class Lecture'),
            'qr_token' => $qrToken,
            'token_expires_at' => $expiresAt,
            'is_active' => true,
            'status' => 'open',
        ]);

        return view('academic.attendance-qr-live', compact('section', 'session'));
    }

    /**
     * Student scans QR code to record attendance
     */
    public function scanQr(Request $request)
    {
        $request->validate([
            'qr_token' => ['required', 'string'],
        ]);

        $token = $request->input('qr_token');
        $session = AttendanceSession::where('qr_token', $token)->first();

        if (!$session || !$session->is_active || now()->gt($session->token_expires_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Attendance QR code has expired or is invalid. Please contact the course faculty.',
            ], 422);
        }

        $student = Auth::user();

        // Check if student is enrolled in this section
        $isEnrolled = CourseRegistration::where('student_user_id', $student->id)
            ->where('section_id', $session->section_id)
            ->exists();

        if (!$isEnrolled) {
            return response()->json([
                'success' => false,
                'message' => 'You are not enrolled in this course section.',
            ], 403);
        }

        // Check duplicate attendance record
        $alreadyRecorded = AttendanceRecord::where('attendance_session_id', $session->id)
            ->where('student_user_id', $student->id)
            ->exists();

        if ($alreadyRecorded) {
            return response()->json([
                'success' => true,
                'message' => 'Your attendance is already recorded for this session.',
            ]);
        }

        AttendanceRecord::create([
            'attendance_session_id' => $session->id,
            'student_user_id' => $student->id,
            'status' => 'present',
            'verification_method' => 'qr_scan',
            'check_in_time' => now(),
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Attendance successfully marked present for {$session->section->course->code}!",
        ]);
    }

    // 3. COURSES & REGISTRATION
    public function courses(Request $request)
    {
        $user = Auth::user();
        $semester = Semester::where('is_current', true)->first();

        if ($this->isAcademicOversightAdmin($user)) {
            $search = trim((string) $request->query('search', ''));
            $departmentId = $request->query('department_id');

            $allCourses = Course::with(['department', 'prerequisites', 'sections' => fn ($q) => $q->with(['faculty', 'room'])])
                ->where('status', 'active')
                ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
                ->orderBy('code')
                ->get();

            $registrationsQuery = CourseRegistration::with(['student.department', 'course.department', 'section.faculty', 'semester'])
                ->latest();

            if ($semester) {
                $registrationsQuery->where('semester_id', $semester->id);
            }

            if ($departmentId) {
                $registrationsQuery->whereHas('course', fn ($q) => $q->where('department_id', $departmentId));
            }

            if ($search !== '') {
                $registrationsQuery->where(function ($q) use ($search) {
                    $q->whereHas('student', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                           ->orWhere('official_id', 'like', "%{$search}%")
                           ->orWhere('system_id', 'like', "%{$search}%");
                    })->orWhereHas('course', function ($cq) use ($search) {
                        $cq->where('code', 'like', "%{$search}%")
                           ->orWhere('title', 'like', "%{$search}%");
                    });
                });
            }

            $allRegistrations = $registrationsQuery->get();
            $departments = Department::orderBy('name')->get();
            $students = User::where('account_type', 'student')->where('status', 'active')->orderBy('name')->get();
            $sections = Section::with(['course', 'faculty'])->get();

            return view('academic.courses-admin', compact(
                'allCourses',
                'allRegistrations',
                'departments',
                'students',
                'sections',
                'semester',
                'search',
                'departmentId'
            ));
        }

        if ($user->isFaculty() && !$user->isStudent()) {
            $allCourses = Course::with(['department', 'prerequisites'])->where('status', 'active')->orderBy('code')->get();
            $teachingSections = Section::where('faculty_user_id', $user->id)
                ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
                ->with(['course.department', 'room'])
                ->get();
            $assignedCourses = FacultyCourseAssignment::where('faculty_user_id', $user->id)
                ->where('is_active', true)
                ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
                ->with(['course.department', 'section.room', 'assigner'])
                ->orderBy('id')
                ->get();

            return view('academic.courses', compact('allCourses', 'teachingSections', 'assignedCourses', 'semester'))
                ->with('userRegistrations', collect());
        }

        $programId = $user->studentProfile?->program_id;
        $programCourseIds = $programId
            ? \App\Models\Curriculum::where('program_id', $programId)->pluck('course_id')->toArray()
            : [];

        $allCourses = Course::with([
                'department',
                'prerequisites',
                'sections' => fn ($q) => $q->when($semester, fn ($sq) => $sq->where('semester_id', $semester->id)),
            ])
            ->where('status', 'active')
            ->when(!empty($programCourseIds), fn ($q) => $q->whereIn('id', $programCourseIds))
            ->orderBy('code')
            ->get();

        $userRegistrations = CourseRegistration::where('student_user_id', $user->id)
            ->where('semester_id', $semester?->id)
            ->with(['course', 'section.faculty'])
            ->get();

        return view('academic.courses', compact('allCourses', 'userRegistrations', 'semester'));
    }

    /**
     * Register a student in a course section (with prerequisite check)
     */
    public function registerCourse(Request $request)
    {
        $actor = Auth::user();
        $isAdmin = $actor->hasAnyRole(['super-admin', 'department-head']);

        if (!$actor->isStudent() && !$isAdmin) {
            abort(403, 'Only students, Super Admin, and Department Heads can register student courses.');
        }

        if ($isAdmin && !$request->filled('student_user_id')) {
            return back()->with('error', 'Administrator accounts do not take courses. Please select a student account to assign enrollment.');
        }

        $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'student_user_id' => [$isAdmin ? 'required' : 'nullable', 'exists:users,id'],
        ]);

        $targetStudent = $isAdmin
            ? User::where('account_type', 'student')->findOrFail($request->input('student_user_id'))
            : $actor;

        $course = Course::with('prerequisites')->findOrFail($request->input('course_id'));
        $section = Section::findOrFail($request->input('section_id'));
        $semester = Semester::where('is_current', true)->first();

        if (!$isAdmin && (!$semester || !$semester->isRegistrationActiveToday())) {
            return back()->with('error', $semester?->getRegistrationClosedReason() ?? 'Semester & Course Registration is currently CLOSED.');
        }

        if (!$isAdmin && $semester) {
            $isStudentLocked = \App\Models\StudentSemesterRegistration::where('student_user_id', $targetStudent->id)
                ->where('semester_id', $semester->id)
                ->where('is_locked', true)
                ->exists();
            if ($isStudentLocked) {
                return back()->with('error', "Your semester registration for {$semester->name} is already completed & locked.");
            }
        }

        // Capacity check
        if ($section->enrolled_count >= $section->capacity) {
            return back()->with('error', 'Selected section has reached maximum seating capacity.');
        }

        // Prerequisite validation
        foreach ($course->prerequisites as $prereq) {
            $passed = Result::where('student_user_id', $targetStudent->id)
                ->where('course_id', $prereq->id)
                ->where('letter_grade', '!=', 'F')
                ->exists();

            if (!$passed) {
                return back()->with('error', "Prerequisite Requirement Unfulfilled: {$targetStudent->name} must complete {$prereq->code} ({$prereq->title}) before enrolling.");
            }
        }

        CourseRegistration::updateOrCreate(
            ['student_user_id' => $targetStudent->id, 'course_id' => $course->id, 'semester_id' => $semester->id],
            [
                'section_id' => $section->id,
                'status' => 'registered',
                'advisor_approved' => true,
                'advisor_approved_at' => now(),
                'advisor_user_id' => $isAdmin ? $actor->id : null,
            ]
        );

        $section->increment('enrolled_count');
        app(\App\Services\FinanceService::class)->syncSemesterInvoiceFromRegistrations($targetStudent, $semester);

        if (!$isAdmin && $request->boolean('finalize', true)) {
            \App\Models\StudentSemesterRegistration::updateOrCreate(
                ['student_user_id' => $targetStudent->id, 'semester_id' => $semester->id],
                ['is_locked' => true, 'submitted_at' => now()]
            );
        }

        return back()->with('success', "Successfully registered {$targetStudent->name} in {$course->code} (Section {$section->name}).");
    }

    // 4. EXAMINATIONS & TRANSCRIPTS
    public function examinations(Request $request)
    {
        $user = Auth::user();
        $semester = Semester::where('is_current', true)->first();

        if ($this->isAcademicOversightAdmin($user)) {
            $search = trim((string) $request->query('search', ''));

            $exams = Exam::when($semester, fn ($q) => $q->where('semester_id', $semester->id))
                ->with(['course', 'semester'])
                ->get();

            $studentsQuery = User::where('account_type', 'student')
                ->where('status', 'active')
                ->with(['department', 'studentProfile.program', 'results' => fn ($q) => $q->where('status', 'published')->with(['course', 'semester'])])
                ->orderBy('name');

            if ($search !== '') {
                $studentsQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('official_id', 'like', "%{$search}%")
                      ->orWhere('system_id', 'like', "%{$search}%");
                });
            }

            $studentResultsSummary = $studentsQuery->get()->map(function (User $stu) {
                $publishedResults = $stu->results;
                $cgpa = $this->academicIntelligence->calculateCumulativeGpa($stu);
                $earnedCredits = $publishedResults->where('letter_grade', '!=', 'F')->sum('credits_earned');

                return (object) [
                    'student' => $stu,
                    'cgpa' => $cgpa,
                    'earned_credits' => (float) $earnedCredits,
                    'courses_count' => $publishedResults->count(),
                    'results' => $publishedResults,
                ];
            });

            $allPublishedResults = Result::where('status', 'published')
                ->with(['student.department', 'course', 'semester'])
                ->when($search !== '', function ($q) use ($search) {
                    $q->whereHas('student', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                           ->orWhere('official_id', 'like', "%{$search}%");
                    })->orWhereHas('course', function ($cq) use ($search) {
                        $cq->where('code', 'like', "%{$search}%")
                           ->orWhere('title', 'like', "%{$search}%");
                    });
                })
                ->latest('published_at')
                ->take(30)
                ->get();

            $honorsCount = $studentResultsSummary->filter(fn ($r) => $r->cgpa >= 3.50 && $r->courses_count > 0)->count();
            $withResults = $studentResultsSummary->filter(fn ($r) => $r->courses_count > 0);
            $avgCgpa = $withResults->isNotEmpty() ? round($withResults->avg('cgpa'), 2) : 0.00;

            return view('academic.examinations-admin', compact(
                'semester',
                'exams',
                'studentResultsSummary',
                'allPublishedResults',
                'honorsCount',
                'avgCgpa',
                'search'
            ));
        }

        $exams = Exam::where('semester_id', $semester?->id)->with('course')->get();

        $results = Result::where('student_user_id', $user->id)
            ->with(['course', 'semester'])
            ->latest('published_at')
            ->get();

        $cgpa = $this->academicIntelligence->calculateCumulativeGpa($user);
        $totalCredits = $results->where('letter_grade', '!=', 'F')->sum('credits_earned');

        return view('academic.examinations', compact('exams', 'results', 'cgpa', 'totalCredits', 'semester'));
    }

    /**
     * Download or view Official Academic Transcript (Student own, or Admin viewing a selected student's)
     */
    public function transcript(Request $request)
    {
        $actor = Auth::user();
        $isAdmin = $this->isAcademicOversightAdmin($actor);

        if ($isAdmin) {
            $studentId = $request->query('student_id');
            if (!$studentId) {
                return redirect()->route('examinations.index')
                    ->with('info', 'Select a student from the Examination & Results Ledger to view their Official Academic Transcript.');
            }
            $targetUser = User::where('account_type', 'student')
                ->with(['studentProfile.department', 'studentProfile.program'])
                ->findOrFail($studentId);
        } elseif ($actor->isStudent()) {
            $targetUser = $actor->load(['studentProfile.department', 'studentProfile.program']);
        } else {
            abort(403, 'Academic transcripts are issued exclusively for enrolled students.');
        }

        $results = Result::where('student_user_id', $targetUser->id)
            ->where('status', 'published')
            ->with(['course', 'semester'])
            ->orderBy('semester_id')
            ->get();

        $cgpa = $this->academicIntelligence->calculateCumulativeGpa($targetUser);
        $totalCredits = $results->where('letter_grade', '!=', 'F')->sum('credits_earned');
        $totalGradePoints = $results->where('letter_grade', '!=', 'F')->sum(function ($res) {
            $credits = (float) ($res->course?->credit_hours ?? $res->credits_earned ?? 3.0);
            return (float) $res->grade_point * $credits;
        });

        $transcript = Transcript::firstOrCreate(
            ['student_user_id' => $targetUser->id],
            [
                'cumulative_gpa' => $cgpa,
                'total_credits_earned' => $totalCredits,
                'academic_standing' => $cgpa < 2.00 && $results->isNotEmpty() ? 'Academic Probation' : 'Good Standing',
                'qr_code_token' => hash('sha256', "TRANSCRIPT_{$targetUser->id}_" . Str::random(16)),
                'is_official' => true,
            ]
        );

        return view('academic.transcript', [
            'user' => $targetUser,
            'results' => $results,
            'cgpa' => $cgpa,
            'totalCredits' => $totalCredits,
            'totalGradePoints' => $totalGradePoints,
            'transcript' => $transcript,
        ]);
    }
}

