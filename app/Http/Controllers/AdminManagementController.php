<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Admission;
use App\Models\Building;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\MaintenanceRequest;
use App\Models\Notice;
use App\Models\Permission;
use App\Models\Program;
use App\Models\RecycleBinEntry;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\Semester;
use App\Models\StudentInvoice;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AcademicIntelligenceService;
use App\Services\OfficialIdentityService;
use App\Services\RecycleBinService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminManagementController extends Controller
{
    protected AcademicIntelligenceService $academicIntelligence;
    protected RecycleBinService $recycleBin;

    public function __construct(AcademicIntelligenceService $academicIntelligence, RecycleBinService $recycleBin)
    {
        $this->academicIntelligence = $academicIntelligence;
        $this->recycleBin = $recycleBin;
    }

    // 1. USER ACCOUNTS MANAGEMENT & ALL-ROLE INTELLIGENCE DIRECTORY
    public function users(Request $request)
    {
        $accountType = $request->query('type', 'all');
        $statusFilter = $request->query('status', 'all');
        $roleSlug = $request->query('role', 'all');
        $search = $request->query('search');

        $query = User::with([
            'roles',
            'department',
            'campus',
            'digitalIdCard',
            'studentProfile.program',
            'studentInvoices',
            'results' => fn ($q) => $q->where('status', 'published'),
            'facultyProfile.designation',
            'taughtSections.course',
            'staffProfile.designation',
            'guardianProfile.linkedStudent',
        ])->latest();

        if ($accountType !== 'all') {
            $query->where('account_type', $accountType);
        }

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($roleSlug !== 'all') {
            $query->whereHas('roles', fn ($q) => $q->where('slug', $roleSlug));
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('system_id', 'like', "%{$search}%")
                  ->orWhere('official_id', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15);
        $roles = Role::all();
        $departments = Department::all();
        $recycleCount = RecycleBinEntry::where('category', 'users')->count();

        $roleStats = [
            'students' => User::where('account_type', 'student')->count(),
            'faculty' => User::where('account_type', 'faculty')->count(),
            'staff_admin' => User::whereIn('account_type', ['staff', 'admin'])->count(),
            'guardian_alumni' => User::whereIn('account_type', ['guardian', 'alumni'])->count(),
            'total_student_due' => (float) StudentInvoice::sum('due_amount'),
        ];

        return view('admin.users.index', compact(
            'users',
            'roles',
            'departments',
            'accountType',
            'statusFilter',
            'roleSlug',
            'search',
            'recycleCount',
            'roleStats'
        ));
    }

    /**
     * Full 360-Degree User Account Inspector (Profile, Activity, Payments, Results, Security)
     */
    public function showUser(User $user)
    {
        $user->load([
            'roles',
            'userPermissions',
            'department',
            'campus',
            'studentProfile.program',
            'studentProfile.department',
            'studentProfile.admissionSemester',
            'facultyProfile.designation',
            'facultyProfile.department',
            'staffProfile.designation',
            'staffProfile.department',
            'guardianProfile.linkedStudent',
            'alumniProfile',
            'officialIdentityRecord',
            'digitalIdCard',
            'faceAuthConsent',
            'faceTemplate',
            'profileDocuments',
            'profileSubmissions.reviewer',
            'profileAuditLogs.actor',
            'taughtSections.course',
        ]);

        $loginLogs = $user->loginLogs()->take(25)->get();
        $activityLogs = $user->activityLogs()->take(25)->get();
        $faceLogs = $user->faceLogs()->latest('created_at')->take(20)->get();

        $invoices = $user->studentInvoices()->with(['semester', 'payments'])->latest()->get();
        $payments = $user->payments()->with('invoice')->latest('payment_date')->get();

        $financialSummary = [
            'total_billed' => $invoices->sum('payable_amount'),
            'total_paid' => $payments->where('status', 'completed')->sum('amount'),
            'total_due' => $invoices->sum('due_amount'),
            'total_waiver' => $invoices->sum('waiver_amount'),
        ];

        $registrations = $user->courseRegistrations()->with(['section.course', 'semester'])->latest()->get();
        $results = $user->results()->with(['course', 'semester'])->latest()->get();
        $marks = $user->marks()->with(['course', 'exam'])->latest()->get();

        $academicMetrics = null;
        if ($user->isStudent()) {
            $academicMetrics = [
                'risk' => $this->academicIntelligence->assessAcademicRisk($user),
                'attendance' => $this->academicIntelligence->calculateAttendancePercentage($user),
            ];
        }

        $roles = Role::all();
        $departments = Department::all();
        $permissions = Permission::all();

        return view('admin.users.show', compact(
            'user',
            'loginLogs',
            'activityLogs',
            'faceLogs',
            'invoices',
            'payments',
            'financialSummary',
            'registrations',
            'results',
            'marks',
            'academicMetrics',
            'roles',
            'departments',
            'permissions'
        ));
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

        $systemId = User::generateUniqueSystemId();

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

        $appNumber = Admission::generateUniqueApplicationNumber();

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
        $systemId = User::generateUniqueSystemId();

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
            if ($key === 'recycle_bin_retention_days') {
                if (Auth::user()->isSuperAdmin()) {
                    $this->recycleBin->updateRetentionDays((int) $val, Auth::user());
                }
                continue;
            }
            SystemSetting::where('key', $key)->update(['value' => $val]);
        }

        return back()->with('success', 'Institutional system settings updated successfully.');
    }

    /**
     * Soft-delete a User Account (Moves to Recycle Bin & immediately stops logins, sessions & ID card)
     */
    public function destroyUser(Request $request, User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own active session account.');
        }

        if ($user->isSuperAdmin() && !Auth::user()->isSuperAdmin()) {
            return back()->with('error', 'Only a Super Administrator can remove a Super Administrator account.');
        }

        $reason = $request->input('reason', 'Account moved to Recycle Bin by administrator');
        $this->recycleBin->moveToRecycleBin($user, Auth::user(), $reason);

        return redirect()->route('admin.users.index')
            ->with('success', "Account '{$user->name}' removed from active system and moved to the Recycle Bin. All logins and ID access have been disabled.");
    }

    /**
     * Update User Role, Account Type & Department
     */
    public function updateUserRole(Request $request, User $user)
    {
        $data = $request->validate([
            'account_type' => ['required', 'string', 'in:student,faculty,staff,admin,guardian,alumni'],
            'role_id' => ['required', 'exists:roles,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
        ]);

        $user->update([
            'account_type' => $data['account_type'],
            'department_id' => $data['department_id'] ?? null,
        ]);

        $user->roles()->sync([$data['role_id']]);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'user_role_updated',
            'module' => 'User Accounts',
            'description' => "Updated role and department mapping for {$user->name} (#{$user->system_id}).",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "Role, account type, and department updated for {$user->name}.");
    }

    /**
     * Force Logout user from all active sessions & devices
     */
    public function forceLogoutUser(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Cannot force logout your own current admin session.');
        }

        DB::table('sessions')->where('user_id', $user->id)->delete();

        return back()->with('success', "All active sessions terminated for {$user->name}. User must sign in again.");
    }

    /**
     * Admin Reset / Clear Biometric Face Authentication for a user
     */
    public function clearUserFaceAuth(User $user)
    {
        $user->faceTemplate()?->delete();
        $user->faceAuthConsent()?->delete();
        $user->update(['face_auth_enabled' => false]);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'user_face_cleared',
            'module' => 'User Accounts',
            'description' => "Cleared biometric face template for {$user->name}.",
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Face authentication data cleared and disabled for {$user->name}.");
    }

    /**
     * Direct Admin Profile Approval & Official ID Generation from User 360 View
     */
    public function approveUserProfileDirect(User $user)
    {
        $user->update([
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);

        if ($activeProfile = $user->active_profile) {
            if (in_array('is_locked', $activeProfile->getFillable())) {
                $activeProfile->update(['is_locked' => true]);
            }
        }

        $record = app(OfficialIdentityService::class)->generateOfficialId($user, Auth::user());

        return back()->with('success', "Profile approved & Official ID ({$record->official_id}) issued for {$user->name}.");
    }

    /**
     * Soft-Delete Admission Candidate into Recycle Bin
     */
    public function destroyAdmission(Admission $admission)
    {
        $this->recycleBin->moveToRecycleBin($admission, Auth::user(), 'Admission record moved to Recycle Bin');
        return back()->with('success', "Admission record for {$admission->applicant_name} moved to Recycle Bin.");
    }

    /**
     * Soft-Delete Course into Recycle Bin (disables course immediately)
     */
    public function destroyCourse(Course $course)
    {
        $this->recycleBin->moveToRecycleBin($course, Auth::user(), 'Course removed from active catalog');
        return back()->with('success', "Course {$course->code} moved to Recycle Bin and archived.");
    }

    /**
     * Soft-Delete Department into Recycle Bin (disables department immediately)
     */
    public function destroyDepartment(Department $department)
    {
        $this->recycleBin->moveToRecycleBin($department, Auth::user(), 'Department deactivated and moved to Recycle Bin');
        return back()->with('success', "Department '{$department->name}' moved to Recycle Bin and deactivated.");
    }

    /**
     * Soft-Delete Campus Room into Recycle Bin
     */
    public function destroyRoom(Room $room)
    {
        $this->recycleBin->moveToRecycleBin($room, Auth::user(), 'Facility room closed and moved to Recycle Bin');
        return back()->with('success', "Room {$room->room_number} moved to Recycle Bin.");
    }

    /**
     * Soft-Delete Notice into Recycle Bin (unpublishes immediately)
     */
    public function destroyNotice(Notice $notice)
    {
        $this->recycleBin->moveToRecycleBin($notice, Auth::user(), 'Notice unpublished and moved to Recycle Bin');
        return redirect()->route('notices.index')->with('success', "Notice '{$notice->title}' moved to Recycle Bin.");
    }
}

