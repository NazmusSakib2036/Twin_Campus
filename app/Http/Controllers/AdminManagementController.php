<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Admission;
use App\Models\Building;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\MaintenanceRequest;
use App\Models\Program;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\Semester;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AcademicIntelligenceService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminManagementController extends Controller
{
    protected AcademicIntelligenceService $academicIntelligence;

    public function __construct(AcademicIntelligenceService $academicIntelligence)
    {
        $this->academicIntelligence = $academicIntelligence;
    }

    // 1. USER ACCOUNTS MANAGEMENT (No Public Registration!)
    public function users(Request $request)
    {
        $accountType = $request->query('type', 'all');
        $search = $request->query('search');

        $query = User::with(['roles', 'department', 'campus'])->latest();

        if ($accountType !== 'all') {
            $query->where('account_type', $accountType);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('official_id', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15);
        $roles = Role::all();
        $departments = Department::all();

        return view('admin.users.index', compact('users', 'roles', 'departments', 'accountType', 'search'));
    }

    /**
     * Create new user account (Only authorized administrator can create accounts)
     */
    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'account_type' => ['required', 'string', 'in:student,faculty,staff,admin,guardian,alumni'],
            'role_id' => ['required', 'exists:roles,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
        ]);

        $currentYear = date('Y');
        $count = User::whereYear('created_at', $currentYear)->count() + 1;
        $systemId = "USR-{$currentYear}-" . str_pad((string) $count, 4, '0', STR_PAD_LEFT);

        $user = User::create([
            'system_id' => $systemId,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'account_type' => $data['account_type'],
            'status' => 'active',
            'profile_completion_status' => 'uninitiated',
            'verification_status' => 'unverified',
            'department_id' => $data['department_id'] ?? null,
            'email_verified_at' => now(),
        ]);

        $user->roles()->sync([$data['role_id']]);

        return back()->with('success', "Institutional account successfully created for {$user->name} (System UID: {$user->system_id}).");
    }

    /**
     * Toggle User Status (Active / Suspended / Locked)
     */
    public function toggleUserStatus(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot alter the status of your own session account.');
        }

        $newStatus = ($user->status === 'active') ? 'suspended' : 'active';
        $user->update(['status' => $newStatus]);

        return back()->with('success', "Account status for {$user->name} set to " . strtoupper($newStatus) . ".");
    }

    /**
     * Manually Issue / Generate Official ID & Digital Card for an Approved User
     */
    public function issueOfficialId(User $user)
    {
        if (!$user->isProfileApproved()) {
            return back()->with('error', 'Official ID cannot be generated before profile approval.');
        }

        $service = app(\App\Services\OfficialIdentityService::class);
        $record = $service->generateOfficialId($user, Auth::user());

        return back()->with('success', "Official Identity ({$record->official_id}) and Digital ID Card successfully issued for {$user->name}.");
    }

    // 2. ADMISSION MANAGEMENT
    public function admissions()
    {
        $admissions = Admission::with(['program', 'semester', 'approver', 'enrolledUser'])->latest()->paginate(15);
        $programs = Program::all();
        $semesters = Semester::where('is_current', true)->get();

        return view('admin.admissions.index', compact('admissions', 'programs', 'semesters'));
    }

    public function storeAdmission(Request $request)
    {
        $data = $request->validate([
            'applicant_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email'],
            'phone' => ['required', 'string'],
            'program_id' => ['required', 'exists:programs,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'ssc_gpa' => ['required', 'numeric', 'min:0', 'max:5'],
            'hsc_gpa' => ['required', 'numeric', 'min:0', 'max:5'],
            'test_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $appCount = Admission::count() + 1;
        $appNumber = 'ADM-2027-' . str_pad((string) $appCount, 4, '0', STR_PAD_LEFT);

        Admission::create(array_merge($data, [
            'application_number' => $appNumber,
            'status' => 'applied',
        ]));

        return back()->with('success', "Admission candidate registered (App No: {$appNumber}).");
    }

    public function approveAdmission(Admission $admission)
    {
        $admission->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        // Automatically create provisioned student user account!
        $currentYear = date('Y');
        $count = User::count() + 1;
        $systemId = "USR-{$currentYear}-" . str_pad((string) $count, 4, '0', STR_PAD_LEFT);

        $studentRole = Role::where('slug', 'student')->first();

        $user = User::create([
            'system_id' => $systemId,
            'name' => $admission->applicant_name,
            'email' => $admission->email,
            'phone' => $admission->phone,
            'password' => Hash::make('Student@2027'),
            'account_type' => 'student',
            'status' => 'active',
            'profile_completion_status' => 'uninitiated',
            'verification_status' => 'unverified',
            'department_id' => $admission->program->department_id,
        ]);

        if ($studentRole) {
            $user->roles()->sync([$studentRole->id]);
        }

        $admission->update(['enrolled_user_id' => $user->id]);

        session()->flash('new_student_access', [
            'name' => $user->name,
            'email' => $user->email,
            'system_id' => $user->system_id,
            'password' => 'Student@2027',
            'phone' => $user->phone,
        ]);

        return back()->with('success', "Admission approved! Created student account for {$admission->applicant_name} ({$admission->email}) with initial password 'Student@2027'. You can now provide these login credentials to the student.");
    }

    /**
     * Reset / Update Password for any User (Admin access management)
     */
    public function resetUserPassword(Request $request, User $user)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user->update([
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('success', "Access credentials updated for {$user->name}. Password has been set to: '{$data['password']}'")
            ->with('updated_credentials', [
                'name' => $user->name,
                'email' => $user->email,
                'system_id' => $user->system_id,
                'password' => $data['password'],
            ]);
    }

    // 3. ACADEMIC STRUCTURE & CURRICULA
    public function academics()
    {
        $faculties = Faculty::with(['departments.programs.curricula.course', 'dean'])->get();
        $departments = Department::with('courses')->get();
        $courses = Course::with('prerequisites')->paginate(12);

        return view('admin.academics.index', compact('faculties', 'departments', 'courses'));
    }

    // 4. FACILITIES & CAMPUS MANAGEMENT
    public function facilities()
    {
        $buildings = Building::with(['rooms', 'floors'])->get();
        $pendingBookings = RoomBooking::with(['room.building', 'requester'])->where('status', 'pending')->get();
        $maintenanceTickets = MaintenanceRequest::with(['building', 'room', 'reporter'])->latest()->take(10)->get();

        return view('admin.facilities.index', compact('buildings', 'pendingBookings', 'maintenanceTickets'));
    }

    public function approveBooking(RoomBooking $booking)
    {
        $booking->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
        ]);

        return back()->with('success', "Room booking request for {$booking->event_title} approved.");
    }

    // 5. STUDENT INTELLIGENCE & ANALYTICS
    public function intelligence()
    {
        $students = User::where('account_type', 'student')
            ->where('verification_status', 'verified')
            ->with(['studentProfile.department', 'studentProfile.program'])
            ->take(20)
            ->get();

        $studentsWithMetrics = $students->map(function ($stu) {
            $risk = $this->academicIntelligence->assessAcademicRisk($stu);
            $attendance = $this->academicIntelligence->calculateAttendancePercentage($stu);
            return [
                'user' => $stu,
                'cgpa' => $risk['cgpa'],
                'risk' => $risk,
                'attendance' => $attendance,
            ];
        });

        // Distribution metrics
        $highRiskCount = $studentsWithMetrics->filter(fn($s) => $s['risk']['level'] === 'Critical Risk')->count();
        $moderateRiskCount = $studentsWithMetrics->filter(fn($s) => $s['risk']['level'] === 'Moderate Risk')->count();
        $goodStandingCount = $studentsWithMetrics->filter(fn($s) => $s['risk']['level'] === 'Good Standing')->count();

        return view('admin.intelligence.index', compact(
            'studentsWithMetrics',
            'highRiskCount',
            'moderateRiskCount',
            'goodStandingCount'
        ));
    }

    // 6. SYSTEM SETTINGS & AUDIT LOGS
    public function settings()
    {
        $settings = SystemSetting::all()->groupBy('group');
        $activityLogs = ActivityLog::with('user')->latest()->take(25)->get();

        return view('admin.settings.index', compact('settings', 'activityLogs'));
    }

    public function updateSettings(Request $request)
    {
        $data = $request->except('_token');

        foreach ($data as $key => $val) {
            SystemSetting::where('key', $key)->update(['value' => $val]);
        }

        return back()->with('success', 'Institutional system settings updated successfully.');
    }
}

