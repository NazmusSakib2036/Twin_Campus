<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Building;
use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Notice;
use App\Models\Payment;
use App\Models\ProfileSubmission;
use App\Models\Result;
use App\Models\Room;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StudentInvoice;
use App\Models\User;
use App\Services\AcademicIntelligenceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    protected AcademicIntelligenceService $academicIntelligence;

    public function __construct(AcademicIntelligenceService $academicIntelligence)
    {
        $this->academicIntelligence = $academicIntelligence;
    }

    public function index()
    {
        $user = Auth::user();
        $todayName = Carbon::now()->format('l'); // Sunday, Monday, etc.

        // 1. ADMIN DASHBOARD
        if ($user->isAdmin() || $user->hasRole(['auditor'])) {
            $todayStr = Carbon::now()->toDateString();
            $todayPaymentQuery = Payment::where('status', 'completed')
                ->where(function ($q) use ($todayStr) {
                    $q->whereDate('payment_date', $todayStr)
                      ->orWhere(function ($sub) use ($todayStr) {
                          $sub->whereNull('payment_date')->whereDate('created_at', $todayStr);
                      });
                });

            $stats = [
                'total_students' => User::where('account_type', 'student')->count(),
                'total_faculty' => User::where('account_type', 'faculty')->count(),
                'total_employees' => User::whereIn('account_type', ['staff', 'admin'])->count(),
                'total_departments' => Department::count(),
                'total_faculties' => Faculty::count(),
                'pending_profile_approvals' => ProfileSubmission::whereIn('status', ['submitted', 'under_review'])->count(),
                'active_courses' => Course::where('status', 'active')->count(),
                'new_admissions' => Admission::where('status', 'applied')->count(),
                'total_collected_fees' => Payment::where('status', 'completed')->sum('amount'),
                'today_collected_fees' => (float) (clone $todayPaymentQuery)->sum('amount'),
                'today_payments_count' => (clone $todayPaymentQuery)->count(),
                'total_due_fees' => StudentInvoice::sum('due_amount'),
                'due_students_count' => StudentInvoice::where('due_amount', '>', 0)->distinct('student_user_id')->count('student_user_id'),
                'total_buildings' => Building::count(),
                'total_rooms' => Room::count(),
            ];

            $recentSubmissions = ProfileSubmission::with(['user', 'user.department'])
                ->whereIn('status', ['submitted', 'under_review', 'correction_required'])
                ->latest()
                ->take(5)
                ->get();

            $recentPayments = Payment::with(['student', 'invoice'])
                ->where('status', 'completed')
                ->latest('payment_date')
                ->latest('id')
                ->take(6)
                ->get();

            $dueInvoices = StudentInvoice::with(['student.department', 'semester'])
                ->where('due_amount', '>', 0)
                ->orderByDesc('due_amount')
                ->take(6)
                ->get();

            $recentNotices = Notice::latest()->take(4)->get();

            return view('dashboards.admin', compact('stats', 'recentSubmissions', 'recentPayments', 'dueInvoices', 'recentNotices'));
        }

        // 2. TEACHER / FACULTY DASHBOARD
        if ($user->isFaculty()) {
            $assignedSections = Section::where('faculty_user_id', $user->id)
                ->with(['course', 'semester', 'room'])
                ->get();

            $todayClasses = ClassSchedule::where('faculty_user_id', $user->id)
                ->where('day_of_week', $todayName)
                ->with(['section', 'section.course', 'room'])
                ->orderBy('start_time')
                ->get();

            $recentNotices = Notice::where(function ($q) use ($user) {
                $q->where('target_audience', 'all')
                  ->orWhere('target_audience', 'teachers')
                  ->orWhere('department_id', $user->department_id);
            })->latest()->take(4)->get();

            return view('dashboards.faculty', compact('assignedSections', 'todayClasses', 'recentNotices'));
        }

        // 3. STUDENT DASHBOARD
        if ($user->isStudent()) {
            $profile = $user->studentProfile;
            $currentSemester = Semester::where('is_current', true)->first();

            // Registered courses this semester
            $registrations = CourseRegistration::where('student_user_id', $user->id)
                ->where('semester_id', $currentSemester?->id)
                ->with(['course', 'section', 'section.faculty', 'section.room'])
                ->get();

            // Today's classes
            $sectionIds = $registrations->pluck('section_id')->all();
            $todayClasses = ClassSchedule::whereIn('section_id', $sectionIds)
                ->where('day_of_week', $todayName)
                ->with(['section.course', 'room', 'faculty'])
                ->orderBy('start_time')
                ->get();

            // Academic Intelligence Metrics
            $attendanceData = $this->academicIntelligence->calculateAttendancePercentage($user);
            $academicRisk = $this->academicIntelligence->assessAcademicRisk($user);

            // Invoices & Financials
            $latestInvoice = StudentInvoice::where('student_user_id', $user->id)
                ->latest()
                ->first();

            // Results history
            $recentResults = Result::where('student_user_id', $user->id)
                ->with('course')
                ->latest()
                ->take(5)
                ->get();

            // Notices
            $notices = Notice::where(function ($q) use ($user) {
                $q->where('target_audience', 'all')
                  ->orWhere('target_audience', 'students')
                  ->orWhere('department_id', $user->department_id);
            })->latest()->take(4)->get();

            return view('dashboards.student', compact(
                'profile',
                'currentSemester',
                'registrations',
                'todayClasses',
                'attendanceData',
                'academicRisk',
                'latestInvoice',
                'recentResults',
                'notices'
            ));
        }

        // 4. GUARDIAN DASHBOARD
        if ($user->isGuardian()) {
            $linkedStudent = $user->guardianProfile?->linkedStudent;
            $wardAttendance = null;
            $wardRisk = null;
            $wardInvoice = null;

            if ($linkedStudent) {
                $wardAttendance = $this->academicIntelligence->calculateAttendancePercentage($linkedStudent);
                $wardRisk = $this->academicIntelligence->assessAcademicRisk($linkedStudent);
                $wardInvoice = StudentInvoice::where('student_user_id', $linkedStudent->id)->latest()->first();
            }

            return view('dashboards.guardian', compact('linkedStudent', 'wardAttendance', 'wardRisk', 'wardInvoice'));
        }

        // 5. STAFF DASHBOARD
        return view('dashboards.staff');
    }
}

