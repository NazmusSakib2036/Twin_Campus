<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Admission;
use App\Models\Building;
use App\Models\Campus;
use App\Models\CostPackage;
use App\Models\Course;
use App\Models\Curriculum;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Faculty;
use App\Models\FacultyCourseAssignment;
use App\Models\FacultyProfile;
use App\Models\MaintenanceRequest;
use App\Models\Notice;
use App\Models\Permission;
use App\Models\Program;
use App\Models\RecycleBinEntry;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\Scholarship;
use App\Models\Semester;
use App\Models\StaffProfile;
use App\Models\StudentInvoice;
use App\Models\StudentProfile;
use App\Models\StudentWaiver;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AcademicIntelligenceService;
use App\Services\OfficialIdentityService;
use App\Services\RecycleBinService;
use Carbon\Carbon;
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
        $roles = Role::whereNotIn('slug', ['auditor', 'librarian', 'alumni', 'university-administrator', 'hr-manager'])->orderBy('id')->get();
        $departments = Department::all();
        $recycleCount = RecycleBinEntry::where('category', 'users')->count();

        $roleStats = [
            'students' => User::where('account_type', 'student')->count(),
            'faculty' => User::where('account_type', 'faculty')->count(),
            'staff' => User::where('account_type', 'staff')->count(),
            'admin' => User::where('account_type', 'admin')->count(),
            'staff_admin' => User::whereIn('account_type', ['staff', 'admin'])->count(),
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
            'facultyCourseAssignments.course.department',
            'facultyCourseAssignments.semester',
            'staffProfile.designation',
            'staffProfile.department',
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

        $roles = Role::whereNotIn('slug', ['auditor', 'librarian', 'alumni', 'university-administrator', 'hr-manager'])->orderBy('id')->get();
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
     * Show dedicated full-page Account Provisioning form with role-specific academic/HR fields.
     */
    public function createUser(Request $request)
    {
        $roles = Role::whereNotIn('slug', ['auditor', 'librarian', 'alumni', 'university-administrator', 'hr-manager'])
            ->orderBy('id')
            ->get();
        $departments = Department::orderBy('name')->get();
        $designations = Designation::orderBy('rank_order')->orderBy('title')->get();
        $programs = Program::where('status', 'active')->orderBy('code')->get();
        $costPackages = CostPackage::with('program')->orderBy('program_id')->get();
        $courses = Course::with('department')->where('status', 'active')->orderBy('code')->get();
        $runningSemester = Semester::where('is_current', true)->first();

        $defaultType = in_array($request->query('type'), ['student', 'faculty', 'staff', 'admin'], true)
            ? $request->query('type')
            : 'faculty';

        return view('admin.users.create', compact(
            'roles',
            'departments',
            'designations',
            'programs',
            'costPackages',
            'courses',
            'runningSemester',
            'defaultType'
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
            'phone' => ['required_if:provisioning_form,1', 'nullable', 'string', 'max:30'],
            'date_of_birth' => ['required_if:account_type,faculty', 'required_if:provisioning_form,1', 'nullable', 'date'],
            'password' => ['nullable', 'string', 'min:6'],
            'auto_dob_password' => ['nullable', 'boolean'],
            'account_type' => ['required', 'string', 'in:student,faculty,staff,admin'],
            'role_id' => ['required', 'exists:roles,id'],
            'department_id' => ['required_if:account_type,faculty', 'nullable', 'exists:departments,id'],

            // Shared profile attributes
            'gender' => ['nullable', 'in:male,female,other'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'national_id' => ['nullable', 'string', 'max:50'],
            'present_address' => ['nullable', 'string', 'max:255'],
            'employment_type' => ['nullable', 'string', 'in:full_time,part_time,contract,visiting,adjunct'],
            'joining_date' => ['nullable', 'date'],

            // Faculty appointment & required B.Sc. + optional M.Sc./Ph.D.
            'designation_id' => ['required_if:account_type,faculty', 'nullable', 'exists:designations,id'],
            'specialization' => ['nullable', 'string', 'max:255'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:70'],
            'publications_count' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'room_number' => ['nullable', 'string', 'max:50'],
            'office_hours' => ['nullable', 'string', 'max:120'],
            'bsc_degree' => ['nullable', 'string', 'max:150'],
            'bsc_university' => ['required_if:account_type,faculty', 'nullable', 'string', 'max:180'],
            'bsc_passing_year' => ['required_if:account_type,faculty', 'nullable', 'string', 'max:10'],
            'bsc_cgpa' => ['required_if:account_type,faculty', 'nullable', 'string', 'max:20'],
            'msc_degree' => ['nullable', 'string', 'max:150'],
            'msc_university' => ['nullable', 'string', 'max:180'],
            'msc_passing_year' => ['nullable', 'string', 'max:10'],
            'msc_cgpa' => ['nullable', 'string', 'max:20'],
            'phd_degree' => ['nullable', 'string', 'max:180'],
            'phd_university' => ['nullable', 'string', 'max:180'],
            'phd_passing_year' => ['nullable', 'string', 'max:10'],
            'phd_status' => ['nullable', 'string', 'max:40'],
            'initial_course_ids' => ['nullable', 'array'],
            'initial_course_ids.*' => ['integer', 'exists:courses,id'],

            // Staff / Admin operational & optional educational credentials
            'shift' => ['nullable', 'string', 'max:60'],
            'office_desk' => ['nullable', 'string', 'max:80'],
            'duties_description' => ['nullable', 'string', 'max:1000'],
            'staff_ssc_board' => ['nullable', 'string', 'max:120'],
            'staff_ssc_year' => ['nullable', 'string', 'max:10'],
            'staff_ssc_gpa' => ['nullable', 'string', 'max:20'],
            'staff_hsc_board' => ['nullable', 'string', 'max:120'],
            'staff_hsc_year' => ['nullable', 'string', 'max:10'],
            'staff_hsc_gpa' => ['nullable', 'string', 'max:20'],
            'staff_bachelor_degree' => ['nullable', 'string', 'max:150'],
            'staff_bachelor_uni' => ['nullable', 'string', 'max:150'],
            'staff_bachelor_year' => ['nullable', 'string', 'max:10'],
            'staff_bachelor_cgpa' => ['nullable', 'string', 'max:20'],
            'staff_skills' => ['nullable', 'string', 'max:255'],
            'admin_bachelor_degree' => ['nullable', 'string', 'max:150'],
            'admin_bachelor_uni' => ['nullable', 'string', 'max:150'],
            'admin_bachelor_year' => ['nullable', 'string', 'max:10'],
            'admin_masters_degree' => ['nullable', 'string', 'max:150'],
            'admin_masters_uni' => ['nullable', 'string', 'max:150'],
            'admin_masters_year' => ['nullable', 'string', 'max:10'],
            'admin_phd_note' => ['nullable', 'string', 'max:200'],

            // Student fields
            'program_id' => ['nullable', 'exists:programs,id'],
            'cost_package_id' => ['nullable', 'exists:cost_packages,id'],
            'batch' => ['nullable', 'string', 'max:30'],
            'student_category' => ['nullable', 'string', 'max:30'],
            'guardian_name' => ['nullable', 'string', 'max:100'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'guardian_relationship' => ['nullable', 'string', 'max:30'],
            'student_ssc_board' => ['nullable', 'string', 'max:120'],
            'student_ssc_year' => ['nullable', 'string', 'max:10'],
            'student_ssc_gpa' => ['nullable', 'string', 'max:20'],
            'student_hsc_board' => ['nullable', 'string', 'max:120'],
            'student_hsc_year' => ['nullable', 'string', 'max:10'],
            'student_hsc_gpa' => ['nullable', 'string', 'max:20'],
        ], [
            'designation_id.required_if' => 'Academic Designation is required for Faculty accounts.',
            'department_id.required_if' => 'Department assignment is required for Faculty accounts.',
            'bsc_university.required_if' => 'B.Sc. University name is required for Faculty accounts.',
            'bsc_passing_year.required_if' => 'B.Sc. passing year is required for Faculty accounts.',
            'bsc_cgpa.required_if' => 'B.Sc. CGPA / Result is required for Faculty accounts.',
            'date_of_birth.required_if' => 'Date of Birth is required to auto-generate the DOB initial password.',
        ]);

        // Initial password rule: auto-derived from DOB (DDMMYYYY) unless custom password explicitly chosen
        $dobFormatted = $request->filled('date_of_birth')
            ? Carbon::parse($data['date_of_birth'])->format('dmY')
            : null;

        if ($request->boolean('auto_dob_password') && $dobFormatted) {
            $plainPassword = $dobFormatted;
        } elseif ($request->filled('password')) {
            $plainPassword = $data['password'];
        } elseif ($dobFormatted) {
            $plainPassword = $dobFormatted;
        } else {
            $plainPassword = 'Campus@2027';
        }

        $prefixMap = ['admin' => '10', 'faculty' => '20', 'staff' => '30', 'student' => '41'];
        $prefix2 = $prefixMap[$data['account_type']] ?? '99';
        if ($data['account_type'] === 'student' && !empty($data['department_id'])) {
            $deptCode = strtoupper((string) Department::where('id', $data['department_id'])->value('code'));
            $prefix2 = OfficialIdentityService::CODE_PREFIX_MAP[$deptCode] ?? '41';
        }

        $systemId = User::generateUniqueSystemId(null, $prefix2);
        $dobYmd = $request->filled('date_of_birth') ? Carbon::parse($data['date_of_birth'])->format('Y-m-d') : null;

        $user = DB::transaction(function () use ($data, $systemId, $plainPassword, $dobYmd, $request) {
            $user = User::create([
                'system_id' => $systemId,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($plainPassword),
                'account_type' => $data['account_type'],
                'status' => 'active',
                'profile_completion_status' => 'uninitiated',
                'verification_status' => 'unverified',
                'department_id' => $data['department_id'] ?? null,
                'email_verified_at' => now(),
            ]);

            $user->roles()->sync([$data['role_id']]);

            if ($data['account_type'] === 'faculty') {
                $dept = !empty($data['department_id']) ? Department::find($data['department_id']) : null;
                $facInput = [
                    'bsc_degree' => $data['bsc_degree'] ?: 'B.Sc.',
                    'bsc_university' => $data['bsc_university'] ?? null,
                    'bsc_passing_year' => $data['bsc_passing_year'] ?? null,
                    'bsc_cgpa' => $data['bsc_cgpa'] ?? null,
                    'msc_degree' => $data['msc_degree'] ?? null,
                    'msc_university' => $data['msc_university'] ?? null,
                    'msc_passing_year' => $data['msc_passing_year'] ?? null,
                    'msc_cgpa' => $data['msc_cgpa'] ?? null,
                    'phd_degree' => $data['phd_degree'] ?? null,
                    'phd_university' => $data['phd_university'] ?? null,
                    'phd_passing_year' => $data['phd_passing_year'] ?? null,
                    'phd_status' => $data['phd_status'] ?? null,
                ];

                FacultyProfile::create(array_merge([
                    'user_id' => $user->id,
                    'full_legal_name' => $user->name,
                    'date_of_birth' => $dobYmd,
                    'gender' => $data['gender'] ?? null,
                    'blood_group' => $data['blood_group'] ?? null,
                    'national_id' => $data['national_id'] ?? null,
                    'present_address' => $data['present_address'] ?? null,
                    'phone' => $user->phone,
                    'department_id' => $user->department_id,
                    'faculty_id' => $dept?->faculty_id,
                    'designation_id' => $data['designation_id'] ?? null,
                    'employment_type' => $data['employment_type'] ?? 'full_time',
                    'joining_date' => $data['joining_date'] ?? now()->toDateString(),
                    'academic_qualification' => FacultyProfile::composeQualificationSummary($facInput),
                    'specialization' => $data['specialization'] ?? null,
                    'experience_years' => $data['experience_years'] ?? 0,
                    'publications_count' => $data['publications_count'] ?? null,
                    'room_number' => $data['room_number'] ?? null,
                    'office_hours' => $data['office_hours'] ?? null,
                ], $facInput));

                $courseIds = collect($request->input('initial_course_ids', []))->filter()->unique()->values();
                if ($courseIds->isNotEmpty()) {
                    $runningSemester = Semester::where('is_current', true)->first();
                    if ($runningSemester) {
                        foreach ($courseIds as $cid) {
                            FacultyCourseAssignment::updateOrCreate(
                                [
                                    'faculty_user_id' => $user->id,
                                    'course_id' => (int) $cid,
                                    'semester_id' => $runningSemester->id,
                                ],
                                [
                                    'role_type' => 'primary',
                                    'assigned_by' => Auth::id(),
                                    'is_active' => true,
                                    'notes' => 'Initial course allocation during Faculty onboarding.',
                                ]
                            );
                        }
                    }
                }
            } elseif ($data['account_type'] === 'staff') {
                $staffEdu = array_filter([
                    'ssc' => !empty($data['staff_ssc_board']) || !empty($data['staff_ssc_gpa']) ? [
                        'board_or_school' => $data['staff_ssc_board'] ?? null,
                        'year' => $data['staff_ssc_year'] ?? null,
                        'gpa' => $data['staff_ssc_gpa'] ?? null,
                    ] : null,
                    'hsc_or_diploma' => !empty($data['staff_hsc_board']) || !empty($data['staff_hsc_gpa']) ? [
                        'board_or_institute' => $data['staff_hsc_board'] ?? null,
                        'year' => $data['staff_hsc_year'] ?? null,
                        'gpa' => $data['staff_hsc_gpa'] ?? null,
                    ] : null,
                    'bachelor' => !empty($data['staff_bachelor_degree']) || !empty($data['staff_bachelor_uni']) ? [
                        'degree' => $data['staff_bachelor_degree'] ?? null,
                        'university' => $data['staff_bachelor_uni'] ?? null,
                        'year' => $data['staff_bachelor_year'] ?? null,
                        'cgpa' => $data['staff_bachelor_cgpa'] ?? null,
                    ] : null,
                    'skills_and_certifications' => $data['staff_skills'] ?? null,
                ]);

                StaffProfile::create([
                    'user_id' => $user->id,
                    'full_legal_name' => $user->name,
                    'date_of_birth' => $dobYmd,
                    'gender' => $data['gender'] ?? null,
                    'blood_group' => $data['blood_group'] ?? null,
                    'national_id' => $data['national_id'] ?? null,
                    'present_address' => $data['present_address'] ?? null,
                    'phone' => $user->phone,
                    'department_id' => $user->department_id,
                    'designation_id' => $data['designation_id'] ?? null,
                    'employment_type' => $data['employment_type'] ?? 'full_time',
                    'joining_date' => $data['joining_date'] ?? now()->toDateString(),
                    'shift' => $data['shift'] ?? null,
                    'office_desk' => $data['office_desk'] ?? null,
                    'duties_description' => $data['duties_description'] ?? null,
                    'education_qualifications' => !empty($staffEdu) ? $staffEdu : null,
                ]);
            } elseif ($data['account_type'] === 'admin') {
                $adminEdu = array_filter([
                    'bachelor' => !empty($data['admin_bachelor_degree']) || !empty($data['admin_bachelor_uni']) ? [
                        'degree' => $data['admin_bachelor_degree'] ?? null,
                        'university' => $data['admin_bachelor_uni'] ?? null,
                        'year' => $data['admin_bachelor_year'] ?? null,
                    ] : null,
                    'masters' => !empty($data['admin_masters_degree']) || !empty($data['admin_masters_uni']) ? [
                        'degree' => $data['admin_masters_degree'] ?? null,
                        'university' => $data['admin_masters_uni'] ?? null,
                        'year' => $data['admin_masters_year'] ?? null,
                    ] : null,
                    'doctorate_or_fellowship' => $data['admin_phd_note'] ?? null,
                ]);

                StaffProfile::create([
                    'user_id' => $user->id,
                    'full_legal_name' => $user->name,
                    'date_of_birth' => $dobYmd,
                    'gender' => $data['gender'] ?? null,
                    'blood_group' => $data['blood_group'] ?? null,
                    'national_id' => $data['national_id'] ?? null,
                    'present_address' => $data['present_address'] ?? null,
                    'phone' => $user->phone,
                    'department_id' => $user->department_id,
                    'designation_id' => $data['designation_id'] ?? null,
                    'employment_type' => $data['employment_type'] ?? 'full_time',
                    'joining_date' => $data['joining_date'] ?? now()->toDateString(),
                    'shift' => $data['shift'] ?? null,
                    'office_desk' => $data['office_desk'] ?? null,
                    'duties_description' => $data['duties_description'] ?? null,
                    'education_qualifications' => !empty($adminEdu) ? $adminEdu : null,
                ]);
            } elseif ($data['account_type'] === 'student') {
                $prog = !empty($data['program_id']) ? Program::find($data['program_id']) : null;
                $studentEdu = array_filter([
                    'ssc' => !empty($data['student_ssc_board']) || !empty($data['student_ssc_gpa']) ? [
                        'board_or_school' => $data['student_ssc_board'] ?? null,
                        'year' => $data['student_ssc_year'] ?? null,
                        'gpa' => $data['student_ssc_gpa'] ?? null,
                    ] : null,
                    'hsc_or_diploma' => !empty($data['student_hsc_board']) || !empty($data['student_hsc_gpa']) ? [
                        'board_or_institute' => $data['student_hsc_board'] ?? null,
                        'year' => $data['student_hsc_year'] ?? null,
                        'gpa' => $data['student_hsc_gpa'] ?? null,
                    ] : null,
                ]);

                StudentProfile::create([
                    'user_id' => $user->id,
                    'full_legal_name' => $user->name,
                    'date_of_birth' => $dobYmd,
                    'gender' => $data['gender'] ?? null,
                    'blood_group' => $data['blood_group'] ?? null,
                    'national_id' => $data['national_id'] ?? null,
                    'present_address' => $data['present_address'] ?? null,
                    'phone' => $user->phone,
                    'department_id' => $prog?->department_id ?? $user->department_id,
                    'faculty_id' => $prog?->department?->faculty_id,
                    'program_id' => $prog?->id,
                    'cost_package_id' => $data['cost_package_id'] ?? null,
                    'batch' => $data['batch'] ?? null,
                    'student_category' => $data['student_category'] ?? 'regular',
                    'guardian_name' => $data['guardian_name'] ?? null,
                    'guardian_phone' => $data['guardian_phone'] ?? null,
                    'guardian_relationship' => $data['guardian_relationship'] ?? null,
                    'enrollment_date' => now()->toDateString(),
                    'education_qualifications' => !empty($studentEdu) ? $studentEdu : null,
                ]);
            }

            return $user;
        });

        $roleModel = Role::find($data['role_id']);

        session()->flash('new_user_access', [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $roleModel?->name ?? ucfirst($user->account_type),
            'account_type' => ucfirst($user->account_type),
            'login_id' => $user->official_id ?? $user->system_id,
            'email' => $user->email,
            'phone' => $user->phone ?: 'Not provided',
            'password' => $plainPassword,
            'status' => strtoupper($user->status),
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', "Account created for {$user->name} (Login ID: {$user->system_id}).");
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
        $admissions = Admission::with(['program', 'semester', 'campus', 'approver', 'reviewer', 'enrolledUser'])->latest()->paginate(15);
        $stats = [
            'total' => Admission::count(),
            'applied' => Admission::whereIn('status', ['applied', 'modification_required'])->count(),
            'approved' => Admission::where('status', 'approved')->count(),
            'with_waiver' => Admission::where('waiver_percentage', '>', 0)->count(),
            'online' => Admission::where('submission_source', 'online')->count(),
        ];

        return view('admin.admissions.index', compact('admissions', 'stats'));
    }

    public function showAdmission(Admission $admission)
    {
        $admission->load([
            'program.department.faculty',
            'semester.academicSession',
            'campus',
            'approver',
            'reviewer',
            'enrolledUser.studentProfile',
        ]);

        return view('admin.admissions.show', compact('admission'));
    }

    public function createAdmission()
    {
        $preferredOrder = ['CSE' => 1, 'ECSE' => 2, 'EEE' => 3, 'BTEX' => 4, 'ENG' => 5, 'BBA' => 6, 'LLB' => 7];
        $programs = Program::with('department.faculty')
            ->where('status', 'active')
            ->get()
            ->sortBy(fn ($prog) => $preferredOrder[$prog->code] ?? 99)
            ->values();

        $semesters = Semester::with('academicSession')
            ->orderByDesc('is_current')
            ->orderBy('start_date')
            ->get();

        $campuses = Campus::where('status', 'active')
            ->orderByDesc('is_main')
            ->get();

        $defaultSemester = $semesters->firstWhere('is_current', true) ?? $semesters->first();
        $defaultSession = Admission::suggestIntakeSession($defaultSemester);
        $defaultBatch = Admission::suggestNextBatch($defaultSemester);
        $defaultCampus = $campuses->first();

        return view('admin.admissions.create', compact(
            'programs',
            'semesters',
            'campuses',
            'defaultSemester',
            'defaultSession',
            'defaultBatch',
            'defaultCampus'
        ));
    }

    public function storeAdmission(Request $request)
    {
        $data = $request->validate([
            'applicant_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                function ($attribute, $value, $fail) {
                    $existing = User::withTrashed()->where('email', $value)->first();
                    if ($existing) {
                        if ($existing->trashed()) {
                            $fail("Email '{$value}' belongs to a deleted user in the Recycle Bin ({$existing->name}). Restore or permanently delete it from Recycle Bin first, or use a different email.");
                        } else {
                            $fail("An active " . ucfirst($existing->account_type) . " account ({$existing->name}, {$existing->system_id}) already uses email '{$value}'. Please use a unique email address.");
                        }
                    }
                },
            ],
            'phone' => ['required', 'string', 'max:30'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'program_id' => ['required', 'exists:programs,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'ssc_gpa' => ['required', 'numeric', 'min:0', 'max:5'],
            'hsc_gpa' => ['required', 'numeric', 'min:0', 'max:5'],
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'admission_session' => ['nullable', 'string', 'in:spring,summer,fall'],
            'batch' => ['nullable', 'string', 'max:30'],
            'section' => ['nullable', 'string', 'max:20'],
            'shift' => ['nullable', 'string', 'in:day,evening'],
            'student_category' => ['nullable', 'string', 'in:regular,diploma_transfer,credit_transfer,international'],
            'quota_type' => ['nullable', 'string', 'max:40'],
            'test_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'waiver_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_waiver_manual' => ['nullable', 'boolean'],
            'date_of_birth' => ['required', 'date'],
            'gender' => ['required', 'string', 'in:male,female,other'],
            'blood_group' => ['required', 'string', 'max:10'],
            'religion' => ['required', 'string', 'max:30'],
            'nationality' => ['required', 'string', 'max:50'],
            'national_id' => ['required', 'string', 'max:50'],
            'present_address' => ['required', 'string', 'max:500'],
            'permanent_address' => ['required', 'string', 'max:500'],
            'father_name' => ['required', 'string', 'max:100'],
            'mother_name' => ['required', 'string', 'max:100'],
            'guardian_name' => ['required', 'string', 'max:100'],
            'guardian_phone' => ['required', 'string', 'max:30'],
            'guardian_email' => ['nullable', 'email', 'max:100'],
            'guardian_relationship' => ['required', 'string', 'max:30'],
            'ssc_board' => ['nullable', 'string', 'max:50'],
            'ssc_year' => ['nullable', 'integer', 'min:1990', 'max:2035'],
            'ssc_group' => ['nullable', 'string', 'max:40'],
            'ssc_roll' => ['nullable', 'string', 'max:40'],
            'hsc_board' => ['nullable', 'string', 'max:50'],
            'hsc_year' => ['nullable', 'integer', 'min:1990', 'max:2035'],
            'hsc_group' => ['nullable', 'string', 'max:40'],
            'hsc_roll' => ['nullable', 'string', 'max:40'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'documents_checklist' => ['nullable', 'array'],
        ]);

        $semester = Semester::find($data['semester_id']);
        $autoWaiver = Admission::calculateMeritWaiver((float) $data['ssc_gpa'], (float) $data['hsc_gpa']);
        $finalWaiver = $request->filled('waiver_percentage')
            ? round((float) $data['waiver_percentage'], 2)
            : $autoWaiver;

        $isManualWaiver = $request->boolean('is_waiver_manual') || abs($finalWaiver - $autoWaiver) > 0.01;
        $sessionTerm = $data['admission_session'] ?? Admission::suggestIntakeSession($semester);
        $batch = !empty($data['batch']) ? trim($data['batch']) : Admission::suggestNextBatch($semester);
        $documents = $request->input('documents_checklist', []);
        unset($data['documents_checklist'], $data['photo']);

        $appNumber = Admission::generateUniqueApplicationNumber();
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $uploadDir = public_path('uploads/admissions');
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $file = $request->file('photo');
            $filename = strtolower($appNumber) . '_' . time() . '_' . uniqid() . '.' . ($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($uploadDir, $filename);
            $photoPath = 'uploads/admissions/' . $filename;
        }

        $admission = Admission::create(array_merge($data, [
            'application_number' => $appNumber,
            'submission_source' => 'admin',
            'photo_path' => $photoPath,
            'admission_session' => $sessionTerm,
            'batch' => $batch,
            'section' => $data['section'] ?? 'A',
            'shift' => $data['shift'] ?? 'day',
            'student_category' => $data['student_category'] ?? 'regular',
            'nationality' => $data['nationality'] ?? 'Bangladeshi',
            'waiver_percentage' => $finalWaiver,
            'is_waiver_manual' => $isManualWaiver,
            'documents' => !empty($documents) ? ['verified_checklist' => $documents] : null,
            'status' => 'applied',
        ]));

        return redirect()->route('admin.admissions.index')
            ->with('success', "Admission candidate registered (App No: {$appNumber}, {$batch}, " . ucfirst($sessionTerm) . " Session, Waiver: {$finalWaiver}%).");
    }

    public function updateAdmissionEmail(Request $request, Admission $admission)
    {
        if ($admission->status === 'approved') {
            return back()->with('error', 'Cannot modify email of an already approved admission.');
        }

        $data = $request->validate([
            'email' => [
                'required',
                'email',
                'max:150',
                function ($attribute, $value, $fail) {
                    $existing = User::withTrashed()->where('email', $value)->first();
                    if ($existing) {
                        if ($existing->trashed()) {
                            $fail("Email '{$value}' is used by a deleted account in the Recycle Bin ({$existing->name}).");
                        } else {
                            $fail("Email '{$value}' is already used by active account {$existing->name} ({$existing->system_id}).");
                        }
                    }
                },
            ],
        ]);

        $admission->update(['email' => $data['email']]);

        return back()->with('success', "Updated email for {$admission->application_number} ({$admission->applicant_name}) to {$data['email']}. You can now click Approve & Enroll.");
    }

    public function approveAdmission(Request $request, Admission $admission)
    {
        if ($admission->status === 'approved' && $admission->enrolled_user_id) {
            return back()->with('info', "Admission {$admission->application_number} is already approved.");
        }

        $existingUser = User::withTrashed()->where('email', $admission->email)->first();
        if ($existingUser) {
            $isTrashed = $existingUser->trashed();
            $msg = $isTrashed
                ? "Cannot approve admission: a deleted account for '{$existingUser->name}' ({$existingUser->email}) is currently in the Recycle Bin. Restore or permanently delete it there first, or edit this applicant's email."
                : "Cannot approve admission: an active " . ucfirst($existingUser->account_type) . " account ({$existingUser->name}, {$existingUser->system_id}) already uses email '{$admission->email}' in User Accounts. Either change this applicant's email or manage the existing account.";

            return back()
                ->with('error', $msg)
                ->with('admission_conflict', [
                    'admission_id' => $admission->id,
                    'application_number' => $admission->application_number,
                    'applicant_name' => $admission->applicant_name,
                    'email' => $admission->email,
                    'is_trashed' => $isTrashed,
                    'user_id' => $existingUser->id,
                    'user_name' => $existingUser->name,
                    'system_id' => $existingUser->system_id,
                    'account_type' => $existingUser->account_type,
                ]);
        }

        if ($request->filled('waiver_percentage')) {
            $request->validate(['waiver_percentage' => ['numeric', 'min:0', 'max:100']]);
            $newWaiver = round((float) $request->input('waiver_percentage'), 2);
            $autoW = Admission::calculateMeritWaiver((float) $admission->ssc_gpa, (float) $admission->hsc_gpa);
            $admission->waiver_percentage = $newWaiver;
            $admission->is_waiver_manual = abs($newWaiver - $autoW) > 0.01;
            $admission->save();
        }

        $initialPassword = $admission->date_of_birth
            ? $admission->date_of_birth->format('dmY')
            : 'Student@2027';

        $user = DB::transaction(function () use ($admission, $initialPassword) {
            $admission->load(['program.department', 'semester']);

            $admission->update([
                'status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            $systemId = User::generateUniqueSystemId();
            $studentRole = Role::where('slug', 'student')->first();

            $user = User::create([
                'system_id' => $systemId,
                'name' => $admission->applicant_name,
                'email' => $admission->email,
                'phone' => $admission->phone,
                'password' => Hash::make($initialPassword),
                'account_type' => 'student',
                'status' => 'active',
                'profile_completion_status' => 'uninitiated',
                'verification_status' => 'unverified',
                'campus_id' => $admission->campus_id ?? Campus::where('is_main', true)->value('id'),
                'department_id' => $admission->program?->department_id,
            ]);

            if ($studentRole) {
                $user->roles()->sync([$studentRole->id]);
            }

            // Pre-populate StudentProfile with full onboarding details collected during admission
            StudentProfile::create([
                'user_id' => $user->id,
                'full_legal_name' => $admission->applicant_name,
                'date_of_birth' => $admission->date_of_birth,
                'gender' => $admission->gender,
                'blood_group' => $admission->blood_group,
                'nationality' => $admission->nationality ?? 'Bangladeshi',
                'national_id' => $admission->national_id,
                'present_address' => $admission->present_address,
                'permanent_address' => $admission->permanent_address,
                'phone' => $admission->phone,
                'emergency_contact' => $admission->guardian_phone,
                'avatar_url' => $admission->photo_path,
                'faculty_id' => $admission->program?->department?->faculty_id,
                'department_id' => $admission->program?->department_id,
                'program_id' => $admission->program_id,
                'degree_level' => $admission->program?->degree_level ?? 'undergraduate',
                'admission_semester_id' => $admission->semester_id,
                'academic_session_id' => $admission->semester?->academic_session_id,
                'batch' => $admission->batch ?? Admission::suggestNextBatch($admission->semester),
                'section' => $admission->section ?? 'A',
                'enrollment_date' => now(),
                'student_category' => $admission->student_category ?? 'regular',
                'father_name' => $admission->father_name,
                'mother_name' => $admission->mother_name,
                'guardian_name' => $admission->guardian_name,
                'guardian_phone' => $admission->guardian_phone,
                'guardian_email' => $admission->guardian_email,
                'guardian_relationship' => $admission->guardian_relationship,
                'remaining_credits' => $admission->program?->total_credits ?? 140.0,
                'academic_status' => 'good_standing',
            ]);

            // Auto-attach approved Merit/Admission Tuition Waiver if > 0%
            $waiverPct = (float) ($admission->waiver_percentage ?? 0);
            if ($waiverPct <= 0 && $admission->ssc_gpa !== null && $admission->hsc_gpa !== null && !$admission->is_waiver_manual) {
                $waiverPct = Admission::calculateMeritWaiver((float) $admission->ssc_gpa, (float) $admission->hsc_gpa);
            }

            if ($waiverPct > 0 && $admission->semester_id) {
                $codeMap = [
                    '50' => 'MERIT-50',
                    '30' => 'MERIT-30',
                    '20' => 'MERIT-20',
                    '10' => 'MERIT-10',
                    '5' => 'MERIT-05',
                ];
                $lookupCode = $codeMap[(string) ((int) $waiverPct)] ?? 'MERIT-CUSTOM';
                $scholarship = Scholarship::where('code', $lookupCode)->first()
                    ?? Scholarship::firstOrCreate(
                        ['code' => $lookupCode],
                        [
                            'name' => "Admission Merit Waiver ({$waiverPct}%)",
                            'waiver_percentage' => $waiverPct,
                            'description' => 'Automatically granted upon Admission approval',
                            'status' => 'active',
                        ]
                    );

                StudentWaiver::create([
                    'student_user_id' => $user->id,
                    'scholarship_id' => $scholarship->id,
                    'semester_id' => $admission->semester_id,
                    'discount_percentage' => $waiverPct,
                    'approved_by' => Auth::id(),
                    'status' => 'approved',
                ]);
            }

            $admission->update(['enrolled_user_id' => $user->id]);

            // Auto-issue permanent, immutable hyphen-free numeric University ID & Digital ID Card
            app(OfficialIdentityService::class)->generateOfficialId($user, Auth::user(), $admission);
            $user->refresh();

            return $user;
        });

        $loginId = $user->official_id ?? $user->system_id;

        session()->flash('new_student_access', [
            'name' => $user->name,
            'email' => $user->email,
            'official_id' => $loginId,
            'system_id' => $loginId,
            'password' => $initialPassword,
            'phone' => $user->phone,
        ]);

        return redirect()->route('admin.admissions.index')
            ->with('success', "Admission approved & enrolled! Student Login ID: {$loginId} | Initial Password: '{$initialPassword}' (Immutable ID).");
    }

    public function rejectAdmission(Request $request, Admission $admission)
    {
        if ($admission->status === 'approved') {
            return back()->with('error', 'Cannot reject an already approved and enrolled admission.');
        }

        $data = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $admission->update([
            'status' => 'rejected',
            'review_notes' => $data['review_notes'] ?: 'Application declined after Admission Office verification.',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return redirect()->route('admin.admissions.index')
            ->with('success', "Admission application {$admission->application_number} ({$admission->applicant_name}) marked as Rejected.");
    }

    public function requestAdmissionModification(Request $request, Admission $admission)
    {
        if ($admission->status === 'approved') {
            return back()->with('error', 'Cannot request modifications for an already approved admission.');
        }

        $data = $request->validate([
            'review_notes' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $admission->update([
            'status' => 'modification_required',
            'review_notes' => $data['review_notes'],
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return redirect()->route('admin.admissions.show', $admission)
            ->with('success', "Modification request sent to applicant ({$admission->application_number}). The student can update and resubmit online.");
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
    public function academics(Request $request)
    {
        $faculties = Faculty::with(['departments.programs', 'dean'])->get();
        $departments = Department::withCount('courses')->orderBy('code')->get();
        $programs = Program::with('department')->orderBy('id')->get();

        $selectedProgramId = $request->integer('program_id')
            ?: ($programs->firstWhere('code', 'CSE')?->id ?? $programs->first()?->id);
        $selectedProgram = $programs->firstWhere('id', $selectedProgramId) ?? $programs->first();

        $curriculumGroups = collect();
        if ($selectedProgram) {
            $items = Curriculum::where('program_id', $selectedProgram->id)
                ->with(['course.prerequisites', 'course.department'])
                ->orderBy('semester_level')
                ->orderBy('id')
                ->get();

            $curriculumGroups = $items->groupBy('semester_level')->map(function ($group, $level) {
                return [
                    'level' => (int) $level,
                    'year' => intdiv((int) $level - 1, 3) + 1,
                    'semester_in_year' => (((int) $level - 1) % 3) + 1,
                    'items' => $group,
                    'credits' => (float) $group->sum(fn ($c) => (float) ($c->course?->credit_hours ?? 0)),
                ];
            })->sortKeys()->values();
        }

        $deptFilterId = $request->integer('department_id');
        $coursesQuery = Course::with(['prerequisites', 'department'])
            ->when($deptFilterId, fn ($q) => $q->where('department_id', $deptFilterId));
        if ($search = trim((string) $request->query('search', ''))) {
            $coursesQuery->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%");
            });
        }
        $courses = $coursesQuery->orderBy('code')->paginate(25)->withQueryString();

        return view('admin.academics.index', compact(
            'faculties', 'departments', 'programs',
            'selectedProgram', 'curriculumGroups', 'courses', 'deptFilterId'
        ));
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
            'account_type' => ['required', 'string', 'in:student,faculty,staff,admin'],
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

