<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrectionRequest;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\Exam;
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
use Illuminate\Support\Str;

class AcademicOperationsController extends Controller
{
    protected AcademicIntelligenceService $academicIntelligence;

    public function __construct(AcademicIntelligenceService $academicIntelligence)
    {
        $this->academicIntelligence = $academicIntelligence;
    }

    // 1. ROUTINE & TIMETABLE
    public function routine(Request $request)
    {
        $user = Auth::user();
        $selectedDay = $request->query('day', Carbon::now()->format('l'));
        $semester = Semester::where('is_current', true)->first();

        $query = ClassSchedule::with(['section.course', 'room.building', 'faculty'])
            ->where('semester_id', $semester?->id);

        if ($user->isStudent()) {
            $registeredSectionIds = $user->courseRegistrations()
                ->where('semester_id', $semester?->id)
                ->pluck('section_id')
                ->all();
            $query->whereIn('section_id', $registeredSectionIds);
        } elseif ($user->isFaculty()) {
            $query->where('faculty_user_id', $user->id);
        }

        if ($selectedDay !== 'all') {
            $query->where('day_of_week', $selectedDay);
        }

        $schedules = $query->orderBy('start_time')->get();
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        return view('academic.routine', compact('schedules', 'selectedDay', 'days', 'semester'));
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
    public function courses()
    {
        $user = Auth::user();
        $semester = Semester::where('is_current', true)->first();

        $allCourses = Course::with(['department', 'prerequisites'])->where('status', 'active')->get();

        $userRegistrations = CourseRegistration::where('student_user_id', $user->id)
            ->where('semester_id', $semester?->id)
            ->with(['course', 'section.faculty'])
            ->get();

        return view('academic.courses', compact('allCourses', 'userRegistrations', 'semester'));
    }

    /**
     * Register in a course section (with prerequisite check)
     */
    public function registerCourse(Request $request)
    {
        $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'section_id' => ['required', 'exists:sections,id'],
        ]);

        $user = Auth::user();
        $course = Course::with('prerequisites')->findOrFail($request->input('course_id'));
        $section = Section::findOrFail($request->input('section_id'));
        $semester = Semester::where('is_current', true)->first();

        // Capacity check
        if ($section->enrolled_count >= $section->capacity) {
            return back()->with('error', 'Selected section has reached maximum seating capacity.');
        }

        // Prerequisite validation
        foreach ($course->prerequisites as $prereq) {
            $passed = Result::where('student_user_id', $user->id)
                ->where('course_id', $prereq->id)
                ->where('letter_grade', '!=', 'F')
                ->exists();

            if (!$passed) {
                return back()->with('error', "Prerequisite Requirement Unfulfilled: You must complete {$prereq->code} ({$prereq->title}) before enrolling.");
            }
        }

        CourseRegistration::updateOrCreate(
            ['student_user_id' => $user->id, 'course_id' => $course->id, 'semester_id' => $semester->id],
            [
                'section_id' => $section->id,
                'status' => 'registered',
                'advisor_approved' => true, // Auto advisor approval for regular registration
                'advisor_approved_at' => now(),
            ]
        );

        $section->increment('enrolled_count');

        return back()->with('success', "Successfully registered in {$course->code} (Section {$section->name}).");
    }

    // 4. EXAMINATIONS & TRANSCRIPTS
    public function examinations()
    {
        $user = Auth::user();
        $semester = Semester::where('is_current', true)->first();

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
     * Download or view Official Academic Transcript
     */
    public function transcript()
    {
        $user = Auth::user()->load(['studentProfile.department', 'studentProfile.program']);
        $results = Result::where('student_user_id', $user->id)
            ->where('status', 'published')
            ->with(['course', 'semester'])
            ->orderBy('semester_id')
            ->get();

        $cgpa = $this->academicIntelligence->calculateCumulativeGpa($user);
        $totalCredits = $results->where('letter_grade', '!=', 'F')->sum('credits_earned');

        $transcript = Transcript::firstOrCreate(
            ['student_user_id' => $user->id],
            [
                'cumulative_gpa' => $cgpa,
                'total_credits_earned' => $totalCredits,
                'academic_standing' => $cgpa < 2.00 ? 'Academic Probation' : 'Good Standing',
                'qr_code_token' => hash('sha256', "TRANSCRIPT_{$user->id}_" . Str::random(16)),
                'is_official' => true,
            ]
        );

        return view('academic.transcript', compact('user', 'results', 'cgpa', 'totalCredits', 'transcript'));
    }
}

