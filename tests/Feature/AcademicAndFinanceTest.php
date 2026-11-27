<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Result;
use App\Models\Role;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StudentProfile;
use App\Models\StudentWaiver;
use App\Models\User;
use App\Services\AcademicIntelligenceService;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AcademicAndFinanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $student;
    protected Semester $semester;
    protected Course $prereqCourse;
    protected Course $advancedCourse;
    protected Section $advancedSection;
    protected Section $prereqSection;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student', 'is_system' => true]);

        $faculty = Faculty::create(['name' => 'Faculty of Engineering', 'code' => 'ENG']);
        $dept = Department::create(['faculty_id' => $faculty->id, 'name' => 'Computer Science', 'code' => 'CSE']);

        $session = AcademicSession::create(['name' => '2026-2027', 'year' => 2027, 'is_current' => true]);
        $this->semester = Semester::create([
            'academic_session_id' => $session->id,
            'name' => 'Spring 2027',
            'term' => 'spring',
            'is_current' => true,
            'start_date' => '2027-01-01',
            'end_date' => '2027-06-30',
            'registration_open' => true,
        ]);

        $this->student = User::create([
            'system_id' => 'USR-2027-STU20',
            'name' => 'Naveed Kabir',
            'email' => 'naveed@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'student',
            'status' => 'active',
            'department_id' => $dept->id,
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $this->student->roles()->sync([$role->id]);

        StudentProfile::create([
            'user_id' => $this->student->id,
            'full_legal_name' => 'Naveed Kabir Legal',
            'department_id' => $dept->id,
        ]);

        // Courses: CSE 101 (Intro) and CSE 201 (Data Structures, requires CSE 101)
        $this->prereqCourse = Course::create([
            'department_id' => $dept->id,
            'code' => 'CSE 101',
            'title' => 'Structured Programming',
            'credit_hours' => 3.0,
            'credits' => 3.0,
            'status' => 'active',
        ]);

        $this->advancedCourse = Course::create([
            'department_id' => $dept->id,
            'code' => 'CSE 201',
            'title' => 'Data Structures',
            'credit_hours' => 3.0,
            'credits' => 3.0,
            'status' => 'active',
        ]);

        // Link prerequisite
        $this->advancedCourse->prerequisites()->attach($this->prereqCourse->id);

        $this->prereqSection = Section::create([
            'course_id' => $this->prereqCourse->id,
            'semester_id' => $this->semester->id,
            'name' => '01',
            'capacity' => 40,
            'enrolled_count' => 0,
        ]);

        $this->advancedSection = Section::create([
            'course_id' => $this->advancedCourse->id,
            'semester_id' => $this->semester->id,
            'name' => '01',
            'capacity' => 40,
            'enrolled_count' => 0,
        ]);
    }

    /**
     * Prerequisite validation blocks registration if student has not completed required course.
     */
    public function test_prerequisite_validation_blocks_unqualified_student(): void
    {
        $response = $this->actingAs($this->student)->post('/courses/register', [
            'course_id' => $this->advancedCourse->id,
            'section_id' => $this->advancedSection->id,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('course_registrations', [
            'student_user_id' => $this->student->id,
            'course_id' => $this->advancedCourse->id,
        ]);
    }

    /**
     * Student can register once prerequisite course is passed.
     */
    public function test_student_can_register_after_passing_prerequisite(): void
    {
        // Record passing grade for prerequisite course
        Result::create([
            'student_user_id' => $this->student->id,
            'course_id' => $this->prereqCourse->id,
            'section_id' => $this->prereqSection->id,
            'semester_id' => $this->semester->id,
            'total_marks' => 88.0,
            'letter_grade' => 'A',
            'grade_point' => 3.75,
            'credits_earned' => 3.0,
            'status' => 'published',
            'published_at' => now(),
        ]);

        $response = $this->actingAs($this->student)->post('/courses/register', [
            'course_id' => $this->advancedCourse->id,
            'section_id' => $this->advancedSection->id,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('course_registrations', [
            'student_user_id' => $this->student->id,
            'course_id' => $this->advancedCourse->id,
            'section_id' => $this->advancedSection->id,
            'status' => 'registered',
        ]);
    }

    /**
     * Test CGPA computation correctly calculates weighted grade points.
     */
    public function test_cgpa_computation_calculates_weighted_grade_points(): void
    {
        $academicService = app(AcademicIntelligenceService::class);

        // Course 1: 3.0 credits, Grade A (3.75) => 11.25 points
        Result::create([
            'student_user_id' => $this->student->id,
            'course_id' => $this->prereqCourse->id,
            'section_id' => $this->prereqSection->id,
            'semester_id' => $this->semester->id,
            'total_marks' => 88.0,
            'letter_grade' => 'A',
            'grade_point' => 3.75,
            'credits_earned' => 3.0,
            'status' => 'published',
            'published_at' => now(),
        ]);

        // Course 2: 3.0 credits, Grade B+ (3.25) => 9.75 points
        Result::create([
            'student_user_id' => $this->student->id,
            'course_id' => $this->advancedCourse->id,
            'section_id' => $this->advancedSection->id,
            'semester_id' => $this->semester->id,
            'total_marks' => 78.0,
            'letter_grade' => 'B+',
            'grade_point' => 3.25,
            'credits_earned' => 3.0,
            'status' => 'published',
            'published_at' => now(),
        ]);

        // Total weighted points: 11.25 + 9.75 = 21.00. Total credits = 6.0. Expected CGPA = 21 / 6 = 3.50.
        $cgpa = $academicService->calculateCumulativeGpa($this->student);
        $this->assertEquals(3.50, $cgpa);
    }

    /**
     * Test finance invoice generation with merit waiver deduction.
     */
    public function test_invoice_calculates_tuition_and_applies_waiver(): void
    {
        $financeService = app(FinanceService::class);

        // Enroll student in 6 credits (prereq + advanced)
        CourseRegistration::create([
            'student_user_id' => $this->student->id,
            'course_id' => $this->prereqCourse->id,
            'section_id' => $this->prereqSection->id,
            'semester_id' => $this->semester->id,
            'status' => 'registered',
        ]);
        CourseRegistration::create([
            'student_user_id' => $this->student->id,
            'course_id' => $this->advancedCourse->id,
            'section_id' => $this->advancedSection->id,
            'semester_id' => $this->semester->id,
            'status' => 'registered',
        ]);

        $scholarship = \App\Models\Scholarship::create([
            'name' => 'Merit 50',
            'code' => 'MERIT50',
            'waiver_percentage' => 50.0,
        ]);

        // 50% tuition waiver
        StudentWaiver::create([
            'student_user_id' => $this->student->id,
            'scholarship_id' => $scholarship->id,
            'semester_id' => $this->semester->id,
            'discount_percentage' => 50.0,
            'status' => 'approved',
        ]);

        $invoice = $financeService->generateSemesterInvoice($this->student, $this->semester);

        // 6 credits @ 2500 = 15,000 tuition. 50% waiver on tuition = 7,500.
        // Fees = 3500 + 2500 + 1000 = 7,000. Total gross = 22,000.
        // Net payable = 22,000 - 7,500 = 14,500.
        $this->assertEquals(22000.00, $invoice->total_amount);
        $this->assertEquals(7500.00, $invoice->waiver_amount);
        $this->assertEquals(14500.00, $invoice->payable_amount);
        $this->assertEquals(14500.00, $invoice->due_amount);
        $this->assertEquals('unpaid', $invoice->status);
    }

    /**
     * Test payment processing clears invoice balance.
     */
    public function test_payment_processing_updates_invoice_status_to_paid(): void
    {
        $financeService = app(FinanceService::class);

        $invoice = $financeService->generateSemesterInvoice($this->student, $this->semester);
        $initialDue = $invoice->due_amount;

        // Process payment in full via bKash
        $payment = $financeService->processPayment($invoice, $initialDue, 'bkash', 'TXN_TEST_12345');

        $this->assertNotNull($payment);
        $this->assertEquals('completed', $payment->status);

        $invoice->refresh();
        $this->assertEquals($initialDue, $invoice->paid_amount);
        $this->assertEquals(0.00, $invoice->due_amount);
        $this->assertEquals('paid', $invoice->status);
    }

    /**
     * Super Admin sees all student dues, daily payments, results, and all roles instead of student personal actions.
     */
    public function test_super_admin_treasury_dues_daily_payments_and_academic_oversight(): void
    {
        $adminRole = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Administrator', 'is_system' => true]);
        $superAdmin = User::create([
            'system_id' => 'USR-2027-SUP99',
            'name' => 'Super Admin Inspector',
            'email' => 'super.oversight@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'admin',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $superAdmin->roles()->sync([$adminRole->id]);

        // Give student a published result and an invoice with partial payment (so both daily payment & exact due exist)
        Result::create([
            'student_user_id' => $this->student->id,
            'course_id' => $this->prereqCourse->id,
            'section_id' => $this->prereqSection->id,
            'semester_id' => $this->semester->id,
            'total_marks' => 90.0,
            'letter_grade' => 'A+',
            'grade_point' => 4.00,
            'credits_earned' => 3.0,
            'status' => 'published',
            'published_at' => now(),
        ]);

        $financeService = app(FinanceService::class);
        $invoice = $financeService->generateSemesterInvoice($this->student, $this->semester);
        $financeService->processPayment($invoice, 10000.00, 'bkash', 'DAILY-TRX-1001', $superAdmin);
        $invoice->refresh();

        // 1. Treasury shows student due & daily payment
        $finRes = $this->actingAs($superAdmin)->get(route('finance.index'));
        $finRes->assertOk();
        $finRes->assertSee('Naveed Kabir');
        $finRes->assertSee('10,000.00');
        $finRes->assertSee(number_format((float) $invoice->due_amount, 2));
        $finRes->assertSee('DAILY-TRX-1001');

        // 2. Super Admin cannot mistakenly enroll themselves as a student
        $selfEnroll = $this->actingAs($superAdmin)->post(route('courses.register'), [
            'course_id' => $this->prereqCourse->id,
            'section_id' => $this->prereqSection->id,
        ]);
        $selfEnroll->assertSessionHas('error');
        $this->assertDatabaseMissing('course_registrations', ['student_user_id' => $superAdmin->id]);

        // 3. Super Admin sees student results & can open student transcript (without creating one for admin)
        $examRes = $this->actingAs($superAdmin)->get(route('examinations.index'));
        $examRes->assertOk();
        $examRes->assertSee('Naveed Kabir');
        $examRes->assertSee('A+');

        $transRes = $this->actingAs($superAdmin)->get(route('academic.transcript', ['student_id' => $this->student->id]));
        $transRes->assertOk();
        $transRes->assertSee('Naveed Kabir');
        $transRes->assertSee('4.00');
        $this->assertDatabaseMissing('transcripts', ['student_user_id' => $superAdmin->id]);

        // 4. All-role User Directory shows student due & CGPA
        $usersRes = $this->actingAs($superAdmin)->get(route('admin.users.index'));
        $usersRes->assertOk();
        $usersRes->assertSee('Students &amp; Fee Dues', false);
        $usersRes->assertSee('Due:');
    }
}
