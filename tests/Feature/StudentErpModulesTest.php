<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\CostPackage;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\GradingScale;
use App\Models\Program;
use App\Models\Role;
use App\Models\Room;
use App\Models\Scholarship;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StudentProfile;
use App\Models\StudentSemesterRegistration;
use App\Models\StudentWaiver;
use App\Models\User;
use App\Models\AcademicSession;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentErpModulesTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $faculty;
    protected User $student;
    protected Semester $semester;
    protected Program $program;
    protected Course $course;
    protected Section $section;
    protected CostPackage $costPackage;

    protected function setUp(): void
    {
        parent::setUp();

        $campus = Campus::create([
            'name' => 'Main Campus',
            'code' => 'MAIN',
            'address' => 'Dhaka',
            'status' => 'active',
        ]);

        $fac = Faculty::create(['name' => 'Engineering', 'code' => 'FSE']);
        $dept = Department::create([
            'faculty_id' => $fac->id,
            'name' => 'CSE Dept',
            'code' => 'CSE',
        ]);

        $this->program = Program::create([
            'department_id' => $dept->id,
            'name' => 'Bachelor of Science in Computer Science & Engineering',
            'code' => 'CSE',
            'degree_level' => 'undergraduate',
            'total_credits' => 140.0,
            'duration_semesters' => 8,
        ]);

        $session = AcademicSession::create(['name' => '2026-2027', 'year' => 2026, 'is_current' => true, 'status' => 'active']);
        $this->semester = Semester::create([
            'academic_session_id' => $session->id,
            'name' => 'Fall 2026',
            'term' => 'fall',
            'start_date' => '2026-09-19',
            'end_date' => '2026-12-26',
            'is_current' => true,
            'registration_open' => true,
            'registration_start_date' => now()->subDays(10)->toDateString(),
            'registration_end_date' => now()->addDays(20)->toDateString(),
            'add_drop_start_date' => now()->subDays(2)->toDateString(),
            'add_drop_end_date' => now()->addDays(15)->toDateString(),
            'semester_drop_last_date' => now()->addDays(25)->toDateString(),
            'first_installment_last_date' => '2026-10-20',
            'second_installment_last_date' => '2026-10-28',
            'third_installment_last_date' => '2026-12-15',
        ]);

        $this->costPackage = CostPackage::create([
            'program_id' => $this->program->id,
            'package_code' => '0677',
            'package_name' => '0677',
            'serial_number' => '677',
            'currency' => 'Taka',
            'per_credit_fee' => 3000.00,
            'semester_fee' => 5500.00,
            'admission_fee' => 13000.00,
            'lab_library_fee' => 5000.00,
            'foundation_course_fee' => 5000.00,
            'is_active' => true,
        ]);

        $this->costPackage->rates()->createMany([
            ['cost_head' => 'Foundation Course Fee', 'cost_amount' => 5000.00, 'frequency_type' => 'Per Non-Credit', 'sort_order' => 1],
            ['cost_head' => 'Semester Fee', 'cost_amount' => 5500.00, 'frequency_type' => 'Per Semester', 'sort_order' => 2],
            ['cost_head' => 'Admission Fee', 'cost_amount' => 13000.00, 'frequency_type' => 'One Time', 'sort_order' => 3],
            ['cost_head' => 'Computer Lab & Library Fee', 'cost_amount' => 5000.00, 'frequency_type' => 'One Time', 'sort_order' => 4],
            ['cost_head' => 'Per Credit Fee', 'cost_amount' => 3000.00, 'frequency_type' => 'Per Credit', 'sort_order' => 5],
        ]);

        $superRole = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin']);
        $facRole = Role::firstOrCreate(['slug' => 'teacher-faculty'], ['name' => 'Teacher / Faculty']);
        $stuRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student']);

        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@erp.test',
            'official_id' => 'ADM-0001',
            'password' => Hash::make('password'),
            'account_type' => 'admin',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $this->superAdmin->roles()->attach($superRole->id);

        $this->faculty = User::create([
            'name' => 'Prof. Rahman',
            'email' => 'faculty@erp.test',
            'official_id' => 'FAC-0001',
            'password' => Hash::make('password'),
            'account_type' => 'faculty',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
            'department_id' => $dept->id,
        ]);
        $this->faculty->roles()->attach($facRole->id);

        $this->student = User::create([
            'name' => 'Tariqul Islam',
            'email' => 'student@erp.test',
            'official_id' => '412601020304',
            'password' => Hash::make('02122005'),
            'account_type' => 'student',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
            'campus_id' => $campus->id,
            'department_id' => $dept->id,
        ]);
        $this->student->roles()->attach($stuRole->id);

        StudentProfile::create([
            'user_id' => $this->student->id,
            'full_legal_name' => 'Tariqul Islam',
            'faculty_id' => $fac->id,
            'department_id' => $dept->id,
            'program_id' => $this->program->id,
            'cost_package_id' => $this->costPackage->id,
            'admission_semester_id' => $this->semester->id,
            'academic_session_id' => $session->id,
            'batch' => 'Batch 60',
        ]);

        $this->course = Course::create([
            'department_id' => $dept->id,
            'code' => 'CSE2319',
            'title' => 'Database Management System',
            'credit_hours' => 3.0,
            'lecture_hours' => 3.0,
            'lab_hours' => 0.0,
            'course_type' => 'theory',
        ]);

        $this->section = Section::create([
            'course_id' => $this->course->id,
            'semester_id' => $this->semester->id,
            'name' => 'A',
            'capacity' => 40,
            'enrolled_count' => 0,
            'faculty_user_id' => $this->faculty->id,
        ]);

        GradingScale::create(['letter_grade' => 'A+', 'min_percentage' => 80.00, 'max_percentage' => 100.00, 'grade_point' => 4.00, 'remarks' => 'Outstanding']);
    }

    public function test_all_nine_student_erp_pages_render_for_student_and_admin_preview(): void
    {
        // Generate an invoice with Cost Package 0677 (3 credits @ 3000 + 5500 semester = 14,500)
        CourseRegistration::create([
            'student_user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'section_id' => $this->section->id,
            'semester_id' => $this->semester->id,
            'status' => 'registered',
        ]);
        $financeService = app(FinanceService::class);
        $invoice = $financeService->generateSemesterInvoice($this->student, $this->semester);
        $financeService->processPayment($invoice, 5800.00, 'bkash', 'TRX-12345');

        $routes = [
            '/student/waiver-info',
            '/student/cost-package',
            '/student/semester-schedule',
            '/student/semester-registration',
            '/student/result',
            '/student/result?view=semester',
            '/student/payable-list',
            '/student/payment-information',
            '/student/financial-summary',
            '/student/financial-details',
        ];

        foreach ($routes as $url) {
            $this->actingAs($this->student)->get($url)->assertStatus(200);
            $this->actingAs($this->superAdmin)->get($url)->assertStatus(200);
        }

        // Verify Cost Package content & 40/30/30 Payable math
        $this->actingAs($this->student)->get('/student/cost-package')
            ->assertSee('0677')
            ->assertSee('Foundation Course Fee')
            ->assertSee('3000.0');

        $this->actingAs($this->student)->get('/student/payable-list')
            ->assertSee('14500.0')
            ->assertSee('5800.0') // 40% of 14500
            ->assertSee('4350.0'); // 30% of 14500
    }

    public function test_super_admin_registration_lock_blocks_and_allows_student_registration(): void
    {
        // Turn OFF Registration via Super Admin ERP Control Center
        $this->actingAs($this->superAdmin)
            ->post("/admin/erp-controls/semester/{$this->semester->id}/toggle-registration", [
                'registration_open' => '0',
            ])
            ->assertSessionHas('success');

        $this->assertFalse((bool) $this->semester->fresh()->registration_open);

        // Student is strictly blocked from registering via Student Portal OR /courses/register
        $this->actingAs($this->student)
            ->post('/student/semester-registration/register', [
                'course_id' => $this->course->id,
                'section_id' => $this->section->id,
            ])
            ->assertSessionHas('error');

        $this->actingAs($this->student)
            ->post('/courses/register', [
                'course_id' => $this->course->id,
                'section_id' => $this->section->id,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('course_registrations', [
            'student_user_id' => $this->student->id,
            'course_id' => $this->course->id,
        ]);

        // Super Admin turns ON Registration
        $this->actingAs($this->superAdmin)
            ->post("/admin/erp-controls/semester/{$this->semester->id}/toggle-registration", [
                'registration_open' => '1',
            ])
            ->assertSessionHas('success');

        $this->actingAs($this->student)
            ->post('/student/semester-registration/register', [
                'course_id' => $this->course->id,
                'section_id' => $this->section->id,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('course_registrations', [
            'student_user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => 'registered',
        ]);
    }

    public function test_faculty_can_publish_100_mark_result_and_student_sees_full_and_semester_views(): void
    {
        CourseRegistration::create([
            'student_user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'section_id' => $this->section->id,
            'semester_id' => $this->semester->id,
            'status' => 'registered',
        ]);

        // Result publishing is CLOSED by default at semester start -> Faculty is blocked
        $this->actingAs($this->faculty)
            ->post('/faculty/results/save', [
                'section_id' => $this->section->id,
                'publish_action' => 'publish',
                'marks' => [[
                    'student_user_id' => $this->student->id,
                    'midterm_marks' => 25,
                    'final_marks' => 35,
                    'attendance_marks' => 9,
                    'class_test_marks' => 4,
                    'assignment_marks' => 4,
                    'presentation_marks' => 8,
                ]],
            ])
            ->assertSessionHas('error');

        // Super Admin opens Result Publishing Window with Dates after exam
        $this->actingAs($this->superAdmin)
            ->post("/admin/erp-controls/semester/{$this->semester->id}/result-window", [
                'result_publish_open' => '1',
                'result_publish_start_date' => now()->subDay()->toDateString(),
                'result_publish_end_date' => now()->addDays(7)->toDateString(),
            ])
            ->assertSessionHas('success');

        // Out-of-bounds mark (>30 midterm) fails validation
        $this->actingAs($this->faculty)
            ->post('/faculty/results/save', [
                'section_id' => $this->section->id,
                'publish_action' => 'publish',
                'marks' => [[
                    'student_user_id' => $this->student->id,
                    'midterm_marks' => 35,
                    'final_marks' => 35,
                    'attendance_marks' => 8,
                    'class_test_marks' => 4,
                    'assignment_marks' => 4,
                    'presentation_marks' => 8,
                ]],
            ])
            ->assertSessionHasErrors('marks.0.midterm_marks');

        // Exact 100-mark submission: 25 + 35 + 9 + 4 + 4 + 8 = 85.00 (A+, 4.00) -> auto-locks section!
        $this->actingAs($this->faculty)
            ->post('/faculty/results/save', [
                'section_id' => $this->section->id,
                'publish_action' => 'publish',
                'marks' => [[
                    'student_user_id' => $this->student->id,
                    'midterm_marks' => 25,
                    'final_marks' => 35,
                    'attendance_marks' => 9,
                    'class_test_marks' => 4,
                    'assignment_marks' => 4,
                    'presentation_marks' => 8,
                ]],
            ])
            ->assertSessionHas('success');

        $this->assertTrue((bool) $this->section->fresh()->result_locked);

        // Faculty CANNOT submit/update a second time while locked
        $this->actingAs($this->faculty)
            ->post('/faculty/results/save', [
                'section_id' => $this->section->id,
                'publish_action' => 'publish',
                'marks' => [[
                    'student_user_id' => $this->student->id,
                    'midterm_marks' => 28,
                    'final_marks' => 38,
                    'attendance_marks' => 9,
                    'class_test_marks' => 5,
                    'assignment_marks' => 5,
                    'presentation_marks' => 9,
                ]],
            ])
            ->assertSessionHas('error');

        // Faculty requests One-Time Edit Permission -> Super Admin / Dept Head grants it
        $this->actingAs($this->faculty)
            ->post("/faculty/results/{$this->section->id}/request-edit", [
                'edit_request_reason' => 'Rechecking final script question 3 calculation.',
            ])
            ->assertSessionHas('success');

        $this->actingAs($this->superAdmin)
            ->post("/admin/erp-controls/section/{$this->section->id}/grant-reopen")
            ->assertSessionHas('success');

        $this->assertTrue((bool) $this->section->fresh()->reopen_granted);

        // Faculty submits One-Time correction (89.00) -> succeeds AND locks again automatically!
        $this->actingAs($this->faculty)
            ->post('/faculty/results/save', [
                'section_id' => $this->section->id,
                'publish_action' => 'publish',
                'marks' => [[
                    'student_user_id' => $this->student->id,
                    'midterm_marks' => 27,
                    'final_marks' => 37,
                    'attendance_marks' => 9,
                    'class_test_marks' => 4,
                    'assignment_marks' => 4,
                    'presentation_marks' => 8,
                ]],
            ])
            ->assertSessionHas('success');

        $this->assertTrue((bool) $this->section->fresh()->result_locked);
        $this->assertFalse((bool) $this->section->fresh()->reopen_granted);

        $this->assertDatabaseHas('results', [
            'student_user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'total_marks' => 89.00,
            'letter_grade' => 'A+',
            'is_final' => 1,
            'status' => 'published',
        ]);

        // Student Full View shows Transcript Copy + CGPA (without 100-mark assessment breakdown), Semester-wise view shows TGP 12.00
        $this->actingAs($this->student)->get('/student/result')
            ->assertStatus(200)
            ->assertSee('Transcript Copy')
            ->assertSee('4.000')
            ->assertSee('A+')
            ->assertDontSee('Complete 100-Mark Assessment Breakdown');

        $this->actingAs($this->student)->get('/student/result?view=semester')
            ->assertStatus(200)
            ->assertSee('CSE2319')
            ->assertSee('12.00');
    }

    public function test_super_admin_controls_schedule_packages_and_waivers(): void
    {
        $this->actingAs($this->superAdmin)->get('/admin/erp-controls')->assertStatus(200);

        // Save Semester Schedule
        $this->actingAs($this->superAdmin)
            ->post("/admin/erp-controls/semester/{$this->semester->id}/schedule", [
                'registration_start_date' => '2026-08-15',
                'registration_end_date' => '2026-09-11',
                'class_start_date' => '2026-09-19',
                'class_end_date' => '2026-12-16',
                'midterm_start_date' => '2026-11-05',
                'midterm_end_date' => '2026-11-14',
            ])
            ->assertSessionHas('success');

        // Grant 50% Waiver
        $sch = Scholarship::create(['name' => 'Merit 50', 'code' => 'M50', 'waiver_percentage' => 50]);
        $this->actingAs($this->superAdmin)
            ->post('/admin/erp-controls/waivers', [
                'student_user_id' => $this->student->id,
                'semester_id' => $this->semester->id,
                'scholarship_id' => $sch->id,
                'discount_percentage' => 50.0,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('student_waivers', [
            'student_user_id' => $this->student->id,
            'semester_id' => $this->semester->id,
            'discount_percentage' => 50.00,
        ]);

        $this->actingAs($this->student)->get('/student/waiver-info')
            ->assertStatus(200)
            ->assertSee('Merit 50')
            ->assertSee('50.00%');
    }

    public function test_full_cse_and_multi_department_course_plans_and_ugc_grading_policy(): void
    {
        // Seed full 6-department / 7-program catalogs
        $deptEee = Department::create(['faculty_id' => $this->program->department->faculty_id, 'name' => 'EEE Dept', 'code' => 'EEE']);
        $deptBtex = Department::create(['faculty_id' => $this->program->department->faculty_id, 'name' => 'BTEX Dept', 'code' => 'BTEX']);
        $deptBba = Department::create(['faculty_id' => $this->program->department->faculty_id, 'name' => 'BBA Dept', 'code' => 'BBA']);
        $deptEng = Department::create(['faculty_id' => $this->program->department->faculty_id, 'name' => 'ENG Dept', 'code' => 'ENG']);
        $deptLaw = Department::create(['faculty_id' => $this->program->department->faculty_id, 'name' => 'LAW Dept', 'code' => 'LAW']);

        $progEcse = Program::create(['department_id' => $this->program->department_id, 'name' => 'ECSE', 'code' => 'ECSE', 'degree_level' => 'undergraduate', 'total_credits' => 118, 'duration_semesters' => 9]);
        $progEee  = Program::create(['department_id' => $deptEee->id, 'name' => 'EEE', 'code' => 'EEE', 'degree_level' => 'undergraduate', 'total_credits' => 150, 'duration_semesters' => 12]);
        $progBtex = Program::create(['department_id' => $deptBtex->id, 'name' => 'BTEX', 'code' => 'BTEX', 'degree_level' => 'undergraduate', 'total_credits' => 156, 'duration_semesters' => 12]);
        $progBba  = Program::create(['department_id' => $deptBba->id, 'name' => 'BBA', 'code' => 'BBA', 'degree_level' => 'undergraduate', 'total_credits' => 126, 'duration_semesters' => 12]);
        $progEng  = Program::create(['department_id' => $deptEng->id, 'name' => 'ENG', 'code' => 'ENG', 'degree_level' => 'undergraduate', 'total_credits' => 124, 'duration_semesters' => 12]);
        $progLlb  = Program::create(['department_id' => $deptLaw->id, 'name' => 'LLB', 'code' => 'LLB', 'degree_level' => 'undergraduate', 'total_credits' => 132, 'duration_semesters' => 12]);

        $this->seed(\Database\Seeders\CurriculumCoursePlanSeeder::class);

        $cse = Program::where('code', 'CSE')->first();
        $this->assertEquals(152.0, (float) $cse->total_credits);
        $this->assertEquals(12, $cse->duration_semesters);

        // Verify exact uploaded CSE syllabus courses & prerequisites
        $this->assertDatabaseHas('courses', ['code' => 'CSE 1101', 'credit_hours' => 2.0]);
        $this->assertDatabaseHas('courses', ['code' => 'CSE 4000', 'credit_hours' => 4.0]);
        $this->assertDatabaseHas('courses', ['code' => 'CSE 4389', 'credit_hours' => 1.0]);
        $this->assertDatabaseHas('courses', ['code' => 'EEE 4000']);
        $this->assertDatabaseHas('courses', ['code' => 'TEX 4000']);
        $this->assertDatabaseHas('courses', ['code' => 'BUS 4000']);
        $this->assertDatabaseHas('courses', ['code' => 'ENG 4000']);
        $this->assertDatabaseHas('courses', ['code' => 'LAW 4000']);

        // Student Course Plan renders CSE Year 1..4 & Semester 1..3 + any department program
        $this->actingAs($this->student)->get('/student/course-plan')
            ->assertStatus(200)
            ->assertSee('Year: 1')
            ->assertSee('Year: 4')
            ->assertSee('ENG 1102')
            ->assertSee('CSE 4000')
            ->assertSee('Project and Thesis');

        foreach ([$progEee, $progBtex, $progBba, $progEng, $progLlb, $progEcse] as $prog) {
            $this->actingAs($this->student)->get('/student/course-plan?program_id=' . $prog->id)
                ->assertStatus(200);
        }

        // Result Sheet shows full 10-grade Official UGC Grading Policy from Image 1
        $this->actingAs($this->student)->get('/student/result')
            ->assertStatus(200)
            ->assertSee('Official UGC Uniform Grading Policy')
            ->assertSee('80-100')
            ->assertSee('75-79')
            ->assertSee('00-39');

        // Admin Curricula & Depts renders full program syllabus & filters
        $this->actingAs($this->superAdmin)->get('/admin/academics?program_id=' . $cse->id)
            ->assertStatus(200)
            ->assertSee('Program Course Plan')
            ->assertSee('CSE 4355');

        // Active semester offers cross-department Year 1 Sem 1 & 2 sections for CSE student (ENG 1102, CSE 1101, MATH 1101, PHY 1203)
        $this->actingAs($this->student)->get('/student/semester-registration?tab=new')
            ->assertStatus(200)
            ->assertSee('ENG 1102')
            ->assertSee('CSE 1101')
            ->assertSee('MATH 1101')
            ->assertSee('PHY 1203');

        // Admin User Directory properly isolates activeUserAccess & newUserAccess modals (no blank fields on faculty)
        $this->actingAs($this->superAdmin)->get('/admin/users')
            ->assertStatus(200)
            ->assertSee('x-show="newUserAccess"', false)
            ->assertSee('loginId:')
            ->assertSee('Prof. Rahman');

        // Super Admin bulk section offering works cleanly
        $this->actingAs($this->superAdmin)
            ->post('/admin/erp-controls/offer-section', [
                'semester_id' => $this->semester->id,
                'program_id' => $cse->id,
                'max_semester_level' => 12,
            ])
            ->assertSessionHas('success');
    }

    public function test_super_admin_and_faculty_assign_course_room_and_auto_generate_routine(): void
    {
        $building = \App\Models\Building::create([
            'campus_id' => $this->student->campus_id,
            'name' => 'Academic Complex',
            'code' => 'BLD-1',
            'total_floors' => 4,
            'primary_use' => 'academic',
        ]);
        $floor = \App\Models\Floor::create(['building_id' => $building->id, 'floor_number' => 1, 'floor_name' => '1st Floor']);
        $room = Room::create([
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'room_number' => 'CR-401',
            'name' => 'Smart Hall 401',
            'room_type' => 'classroom',
            'capacity' => 50,
            'status' => 'available',
        ]);

        $deptHeadRole = Role::firstOrCreate(['slug' => 'department-head'], ['name' => 'Department Head']);
        $deptHead = User::create([
            'system_id' => '202600000088',
            'name' => 'Dr. CSE Dept Head',
            'email' => 'dh.routine@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'faculty',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
            'department_id' => $this->program->department_id,
            'campus_id' => $this->student->campus_id,
        ]);
        $deptHead->roles()->sync([$deptHeadRole->id]);

        // Ensure faculty has matching department_id for strict department policy
        $this->faculty->update(['department_id' => $this->program->department_id]);

        // Regular Faculty CANNOT see instructor/course assignment form or self-assign via POST /routine/assign
        $this->actingAs($this->faculty)
            ->get('/routine?day=all')
            ->assertStatus(200)
            ->assertDontSee('Course, Instructor &amp; Room Assignment', false);

        $this->actingAs($this->faculty)
            ->post('/routine/assign', [
                'course_id' => $this->course->id,
                'section_name' => 'B',
                'faculty_user_id' => $this->faculty->id,
                'room_id' => $room->id,
                'capacity' => 50,
                'days' => ['Sunday', 'Tuesday'],
                'start_time' => '10:00',
                'end_time' => '11:30',
            ])
            ->assertForbidden();

        // Department Head assigns Faculty instructor to teach Course Sec B in Smart Hall 401 on Sunday & Tuesday
        $this->actingAs($deptHead)
            ->post('/routine/assign', [
                'course_id' => $this->course->id,
                'section_name' => 'B',
                'faculty_user_id' => $this->faculty->id,
                'room_id' => $room->id,
                'capacity' => 50,
                'days' => ['Sunday', 'Tuesday'],
                'start_time' => '10:00',
                'end_time' => '11:30',
            ])
            ->assertSessionHas('success');

        $newSection = Section::where('course_id', $this->course->id)
            ->where('semester_id', $this->semester->id)
            ->where('name', 'B')
            ->first();

        $this->assertNotNull($newSection);
        $this->assertEquals($this->faculty->id, $newSection->faculty_user_id);
        $this->assertEquals($room->id, $newSection->room_id);

        // ClassSchedule rows auto-created for both weekdays
        $this->assertDatabaseHas('class_schedules', [
            'section_id' => $newSection->id,
            'room_id' => $room->id,
            'faculty_user_id' => $this->faculty->id,
            'day_of_week' => 'Sunday',
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
            'is_published' => 1,
        ]);
        $this->assertDatabaseHas('class_schedules', [
            'section_id' => $newSection->id,
            'day_of_week' => 'Tuesday',
        ]);

        // Regular Faculty CANNOT delete routine slots assigned by Dept Head / Super Admin
        $scheduleSlot = \App\Models\ClassSchedule::where('section_id', $newSection->id)->firstOrFail();
        $this->actingAs($this->faculty)
            ->delete(route('routine.schedule.destroy', $scheduleSlot))
            ->assertForbidden();

        // Super Admin assigning a conflicting section to the exact same room/time slot is blocked
        $otherCourse = Course::create([
            'department_id' => $this->program->department_id,
            'code' => 'CSE 9999',
            'title' => 'Conflict Check Course',
            'credit_hours' => 3.0,
            'lecture_hours' => 3.0,
            'lab_hours' => 0.0,
            'course_type' => 'theory',
        ]);

        $this->actingAs($this->superAdmin)
            ->post('/routine/assign', [
                'course_id' => $otherCourse->id,
                'section_name' => 'A',
                'faculty_user_id' => $this->faculty->id,
                'room_id' => $room->id,
                'days' => ['Sunday'],
                'start_time' => '10:30',
                'end_time' => '12:00',
            ])
            ->assertSessionHas('error');

        // Super Admin assigns non-conflicting slot successfully
        $this->actingAs($this->superAdmin)
            ->post('/routine/assign', [
                'course_id' => $otherCourse->id,
                'section_name' => 'A',
                'faculty_user_id' => $this->faculty->id,
                'room_id' => $room->id,
                'days' => ['Wednesday'],
                'start_time' => '14:00',
                'end_time' => '15:30',
            ])
            ->assertSessionHas('success');

        $this->actingAs($this->faculty)->get('/routine?day=all')
            ->assertStatus(200)
            ->assertSee('Smart Hall 401')
            ->assertSee('CSE 9999');

        // Top Department filter on /routine strictly scopes assignable courses & faculty to that department
        $bbaDept = Department::create([
            'faculty_id' => $this->program->department->faculty_id,
            'name' => 'Department of Business Administration',
            'code' => 'BBA',
            'status' => 'active',
        ]);
        $bbaCourse = Course::create([
            'department_id' => $bbaDept->id,
            'code' => 'BUS 1101',
            'title' => 'Principles of Management',
            'credit_hours' => 3.0,
            'lecture_hours' => 3.0,
            'lab_hours' => 0.0,
            'course_type' => 'theory',
            'status' => 'active',
        ]);
        $bbaFaculty = User::create([
            'system_id' => '202600000089',
            'name' => 'Dr. BBA Instructor',
            'email' => 'bba.inst@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'faculty',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
            'department_id' => $bbaDept->id,
            'campus_id' => $this->student->campus_id,
        ]);

        $this->actingAs($this->superAdmin)
            ->get('/routine?day=all&department_id=' . $bbaDept->id)
            ->assertStatus(200)
            ->assertSee('BUS 1101')
            ->assertSee('Dr. BBA Instructor')
            ->assertDontSee('CSE 9999')
            ->assertDontSee($this->faculty->name);

        // Without top filter, Super Admin sees both courses & Alpine course->faculty scoping, while cross-dept POST is blocked
        $this->actingAs($this->superAdmin)
            ->get('/routine?day=all')
            ->assertStatus(200)
            ->assertSee('BUS 1101')
            ->assertSee('CSE 9999')
            ->assertSee('filteredFaculties()', false);

        $this->actingAs($this->superAdmin)
            ->post('/routine/assign', [
                'course_id' => $bbaCourse->id,
                'section_name' => 'A',
                'faculty_user_id' => $this->faculty->id,
                'room_id' => $room->id,
                'days' => ['Thursday'],
                'start_time' => '10:00',
                'end_time' => '11:30',
            ])
            ->assertSessionHas('error');
    }

    public function test_student_registration_dynamically_updates_payable_and_excludes_dropped_or_phantom_courses(): void
    {
        // Before registering any course, student has ZERO phantom invoices and ZERO phantom results
        $this->assertDatabaseMissing('student_invoices', ['student_user_id' => $this->student->id]);
        $this->actingAs($this->student)->get('/student/payable-list')->assertStatus(200);
        $this->assertDatabaseMissing('student_invoices', ['student_user_id' => $this->student->id]);

        // Register 3-credit course (finalize=false to test pre-lock dynamic drop) -> Payable invoice auto-created: 3 * 3000 + 5500 = 14,500
        $this->actingAs($this->student)
            ->post('/student/semester-registration/register', [
                'course_id' => $this->course->id,
                'section_id' => $this->section->id,
                'finalize' => false,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('student_invoices', [
            'student_user_id' => $this->student->id,
            'semester_id' => $this->semester->id,
            'payable_amount' => 14500.00,
        ]);

        // Drop that course -> unpaid invoice auto-removed (no stale balance left)
        $reg = CourseRegistration::where('student_user_id', $this->student->id)->firstOrFail();
        $this->actingAs($this->student)
            ->delete("/student/semester-registration/{$reg->id}/drop")
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('student_invoices', [
            'student_user_id' => $this->student->id,
            'deleted_at' => null,
        ]);
    }

    public function test_student_three_tab_registration_with_ter_and_three_tab_course_result_views(): void
    {
        // Register a course
        $this->actingAs($this->student)
            ->post('/student/semester-registration/register', [
                'course_id' => $this->course->id,
                'section_id' => $this->section->id,
            ])
            ->assertSessionHas('success');

        $reg = CourseRegistration::where('student_user_id', $this->student->id)->firstOrFail();

        // Tab 1: Last Registration
        $this->actingAs($this->student)->get('/student/semester-registration?tab=last')
            ->assertStatus(200)
            ->assertSee('Last Registration')
            ->assertSee('Total Credit Taken')
            ->assertSee('CSE2319');

        // Tab 2: New Registration when Closed by Super Admin -> shows "Semester registration is closed."
        $this->semester->update(['registration_open' => false]);
        $this->actingAs($this->student)->get('/student/semester-registration?tab=new')
            ->assertStatus(200)
            ->assertSee('Semester registration is closed.');

        // Tab 3: All Registration + TER Fill Up submission
        $this->actingAs($this->student)->get('/student/semester-registration?tab=all')
            ->assertStatus(200)
            ->assertSee('Has Accounts Clearance')
            ->assertSee('TER Fill Up')
            ->assertSee('Fill TER');

        $this->actingAs($this->student)
            ->post("/student/semester-registration/{$reg->id}/ter", [
                'ter_rating' => 5,
                'ter_comments' => 'Clear lectures and lab demos.',
            ])
            ->assertSessionHas('success');

        $this->actingAs($this->student)->get('/student/semester-registration?tab=all')
            ->assertStatus(200)
            ->assertSee('Done');

        // Result 3 Tabs: Academic Transcript | Semester-wise Transcript | Semester-wise Result
        $this->actingAs($this->student)->get('/student/result?tab=transcript')
            ->assertStatus(200)
            ->assertSee('Transcript Copy')
            ->assertSee('Your CGPA:- 0.000');

        $this->actingAs($this->student)->get('/student/result?tab=sem_transcript')
            ->assertStatus(200)
            ->assertSee('Semester-wise Transcript');

        $this->actingAs($this->student)->get('/student/result?tab=sem_result')
            ->assertStatus(200)
            ->assertSee('Please Select Semester')
            ->assertSee('Semester GPA:-');
    }

    public function test_one_time_student_registration_lock_view_only_filter_and_date_enforcement(): void
    {
        $course1 = Course::create([
            'department_id' => $this->program->department_id,
            'code' => 'CSE1101',
            'title' => 'Structured Programming',
            'credit_hours' => 3.0,
            'lecture_hours' => 3.0,
            'lab_hours' => 0.0,
            'course_type' => 'theory',
        ]);
        $sec1 = Section::create([
            'course_id' => $course1->id,
            'semester_id' => $this->semester->id,
            'faculty_user_id' => $this->faculty->id,
            'name' => 'A',
            'capacity' => 40,
            'enrolled_count' => 0,
            'schedule_summary' => 'Sun 08:30-10:00',
        ]);

        \App\Models\Curriculum::create([
            'program_id' => $this->program->id,
            'course_id' => $course1->id,
            'semester_level' => 1,
            'is_elective' => false,
        ]);
        \App\Models\Curriculum::create([
            'program_id' => $this->program->id,
            'course_id' => $this->course->id,
            'semester_level' => 2,
            'is_elective' => false,
        ]);

        // 1. Top Semester Filter & Search on New Registration
        $this->actingAs($this->student)
            ->get('/student/semester-registration?tab=new&semester_level=1')
            ->assertStatus(200)
            ->assertSee('CSE1101')
            ->assertDontSee('CSE2319');

        $this->actingAs($this->student)
            ->get('/student/semester-registration?tab=new&search=Database%20Management')
            ->assertStatus(200)
            ->assertSee('CSE2319')
            ->assertDontSee('CSE1101');

        // 2. Batch multi-select registration immediately locks student for this semester
        $this->actingAs($this->student)
            ->post('/student/semester-registration/register', [
                'section_ids' => [$sec1->id, $this->section->id],
            ])
            ->assertSessionHas('success');

        $lock = StudentSemesterRegistration::where('student_user_id', $this->student->id)
            ->where('semester_id', $this->semester->id)
            ->firstOrFail();
        $this->assertTrue((bool) $lock->is_locked);

        // 3. New Registration stays viewable (view-only) with filter, while duplicate register & drop are blocked
        $this->assertSame('Asia/Dhaka', config('app.timezone'));
        $this->actingAs($this->student)
            ->get('/student/semester-registration?tab=new')
            ->assertStatus(200)
            ->assertSee('View Only (Registration Completed)')
            ->assertDontSee('Your one-time registration was submitted on');

        $course3 = Course::create([
            'department_id' => $this->program->department_id,
            'code' => 'CSE3101',
            'title' => 'Software Engineering',
            'credit_hours' => 3.0,
            'lecture_hours' => 3.0,
            'lab_hours' => 0.0,
            'course_type' => 'theory',
        ]);
        $sec3 = Section::create([
            'course_id' => $course3->id,
            'semester_id' => $this->semester->id,
            'faculty_user_id' => $this->faculty->id,
            'name' => 'A',
            'capacity' => 40,
            'enrolled_count' => 0,
        ]);

        $this->actingAs($this->student)
            ->post('/student/semester-registration/register', [
                'section_ids' => [$sec3->id],
            ])
            ->assertSessionHas('error');

        $this->actingAs($this->student)
            ->post('/courses/register', [
                'course_id' => $course3->id,
                'section_id' => $sec3->id,
            ])
            ->assertSessionHas('error');

        $reg1 = CourseRegistration::where('student_user_id', $this->student->id)
            ->where('course_id', $course1->id)
            ->firstOrFail();

        $this->actingAs($this->student)
            ->delete("/student/semester-registration/{$reg1->id}/drop")
            ->assertSessionHas('error');

        // 4. Super Admin unlocks student registration -> student can drop again within valid dates
        $this->actingAs($this->superAdmin)
            ->post("/admin/erp-controls/student-registration/{$lock->id}/unlock")
            ->assertSessionHas('success');

        $this->assertFalse((bool) $lock->fresh()->is_locked);

        $this->actingAs($this->student)
            ->delete("/student/semester-registration/{$reg1->id}/drop")
            ->assertSessionHas('success');

        // 5. Registration & Drop date boundaries enforcement
        // Future start date blocks registration even if registration_open = true
        $this->semester->update([
            'registration_start_date' => now()->addDays(2)->toDateString(),
            'registration_end_date' => now()->addDays(15)->toDateString(),
            'add_drop_start_date' => now()->addDays(16)->toDateString(),
            'add_drop_end_date' => now()->addDays(20)->toDateString(),
        ]);
        $this->actingAs($this->student)
            ->post('/student/semester-registration/register', [
                'section_ids' => [$sec3->id],
            ])
            ->assertSessionHas('error');

        // Past registration end date + past add/drop & drop dates block both registration and drop
        $this->semester->update([
            'registration_start_date' => now()->subDays(15)->toDateString(),
            'registration_end_date' => now()->subDays(5)->toDateString(),
            'add_drop_start_date' => now()->subDays(4)->toDateString(),
            'add_drop_end_date' => now()->subDays(1)->toDateString(),
            'semester_drop_last_date' => now()->subDays(1)->toDateString(),
        ]);
        $reg2 = CourseRegistration::where('student_user_id', $this->student->id)
            ->where('course_id', $this->course->id)
            ->firstOrFail();

        $this->actingAs($this->student)
            ->delete("/student/semester-registration/{$reg2->id}/drop")
            ->assertSessionHas('error');

        // Active Add/Drop window allows drop even after initial registration_end_date
        $this->semester->update([
            'add_drop_end_date' => now()->addDays(2)->toDateString(),
            'semester_drop_last_date' => now()->addDays(5)->toDateString(),
        ]);
        $this->actingAs($this->student)
            ->delete("/student/semester-registration/{$reg2->id}/drop")
            ->assertSessionHas('success');
    }

    public function test_semester_registration_restricted_to_super_admin_and_dept_head_with_sidebar_link(): void
    {
        $deptHeadRole = Role::firstOrCreate(['slug' => 'department-head'], ['name' => 'Department Head']);
        $deanRole = Role::firstOrCreate(['slug' => 'dean'], ['name' => 'Dean']);
        $accountsRole = Role::firstOrCreate(['slug' => 'accounts-officer'], ['name' => 'Accounts Officer']);

        $deptHead = User::create([
            'name' => 'Dr. Dept Head',
            'email' => 'depthead@erp.test',
            'official_id' => 'DHD-9001',
            'password' => Hash::make('password'),
            'account_type' => 'faculty',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $deptHead->roles()->attach($deptHeadRole->id);

        $dean = User::create([
            'name' => 'Dr. Dean User',
            'email' => 'dean@erp.test',
            'official_id' => 'DEN-9002',
            'password' => Hash::make('password'),
            'account_type' => 'faculty',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $dean->roles()->attach($deanRole->id);

        $accountsUser = User::create([
            'name' => 'Accounts Officer',
            'email' => 'accounts@erp.test',
            'official_id' => 'ACC-9003',
            'password' => Hash::make('password'),
            'account_type' => 'staff',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $accountsUser->roles()->attach($accountsRole->id);

        // Close self-registration & lock student to prove Super Admin / Dept Head can still register any student
        $this->semester->update(['registration_open' => false]);
        \App\Models\StudentSemesterRegistration::create([
            'student_user_id' => $this->student->id,
            'semester_id' => $this->semester->id,
            'is_locked' => true,
            'submitted_at' => now(),
        ]);

        // Super Admin sees "Semester Registration" link in sidebar and can register any student
        $this->actingAs($this->superAdmin)
            ->get('/student/semester-registration?student_id=' . $this->student->id . '&tab=new')
            ->assertOk()
            ->assertSee('Semester Registration')
            ->assertSee('Register Selected Courses for Student');

        $this->actingAs($this->superAdmin)
            ->post('/student/semester-registration/register', [
                'student_user_id' => $this->student->id,
                'section_ids' => [$this->section->id],
            ])
            ->assertSessionHas('success');

        $reg = CourseRegistration::where('student_user_id', $this->student->id)
            ->where('course_id', $this->course->id)
            ->firstOrFail();

        // Department Head sees sidebar link, can view page, drop, and re-register for any student
        $this->actingAs($deptHead)
            ->get('/student/semester-registration?student_id=' . $this->student->id . '&tab=last')
            ->assertOk()
            ->assertSee('Semester Registration')
            ->assertSee('CSE2319');

        $this->actingAs($deptHead)
            ->delete("/student/semester-registration/{$reg->id}/drop")
            ->assertSessionHas('success');

        $this->actingAs($deptHead)
            ->post('/student/semester-registration/register', [
                'student_user_id' => $this->student->id,
                'section_ids' => [$this->section->id],
            ])
            ->assertSessionHas('success');

        // Other non-student roles (Dean, Accounts Officer, Regular Faculty) are strictly blocked (403) & do not see sidebar link
        foreach ([$dean, $accountsUser, $this->faculty] as $blockedActor) {
            $this->actingAs($blockedActor)->get('/dashboard')
                ->assertOk()
                ->assertDontSee('/student/semester-registration');

            $this->actingAs($blockedActor)
                ->get('/student/semester-registration')
                ->assertStatus(403);

            $this->actingAs($blockedActor)
                ->post('/student/semester-registration/register', [
                    'student_user_id' => $this->student->id,
                    'section_ids' => [$this->section->id],
                ])
                ->assertStatus(403);

            $this->actingAs($blockedActor)
                ->delete("/student/semester-registration/{$reg->id}/drop")
                ->assertStatus(403);
        }
    }
}
