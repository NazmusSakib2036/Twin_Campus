<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Campus;
use App\Models\CostPackage;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\Department;
use App\Models\ExamPermission;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Role;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StudentInvoice;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdmitCardAndExamPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $examController;
    protected User $student;
    protected Semester $semester;
    protected Program $program;
    protected Course $course;
    protected Course $course2;
    protected Section $section;
    protected Section $section2;

    protected function setUp(): void
    {
        parent::setUp();

        Campus::create([
            'name' => 'Main Campus',
            'code' => 'MAIN',
            'address' => '111/2 Academic Boulevard, Dhaka-1230',
            'status' => 'active',
        ]);

        $fac = Faculty::create(['name' => 'Engineering', 'code' => 'FSE']);
        $dept = Department::create([
            'faculty_id' => $fac->id,
            'name' => 'Department of CSE',
            'code' => 'CSE',
        ]);

        $this->program = Program::create([
            'department_id' => $dept->id,
            'name' => 'Bachelor of Science in Computer Science and Engineering',
            'code' => 'CSE',
            'degree_level' => 'undergraduate',
            'total_credits' => 140.0,
            'duration_semesters' => 8,
        ]);

        $session = AcademicSession::create(['name' => '2026-2027', 'year' => 2026, 'is_current' => true, 'status' => 'active']);
        $this->semester = Semester::create([
            'academic_session_id' => $session->id,
            'name' => 'Spring 2027',
            'term' => 'spring',
            'start_date' => now()->subDays(15)->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'is_current' => true,
            'registration_open' => true,
        ]);

        $pkg = CostPackage::create([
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

        $superRole = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin']);
        $examRole = Role::firstOrCreate(['slug' => 'examination-controller'], ['name' => 'Examination Controller']);
        $stuRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student']);

        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@admit.test',
            'official_id' => 'ADM-9001',
            'password' => Hash::make('password'),
            'account_type' => 'admin',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $this->superAdmin->roles()->attach($superRole->id);

        $this->examController = User::create([
            'name' => 'Exam Controller',
            'email' => 'examctrl@admit.test',
            'official_id' => 'EXC-9002',
            'password' => Hash::make('password'),
            'account_type' => 'staff',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $this->examController->roles()->attach($examRole->id);

        $this->student = User::create([
            'name' => 'Md. Shareya Parves',
            'email' => 'shareya@admit.test',
            'phone' => '01799000111',
            'official_id' => '41260303610',
            'password' => Hash::make('02122005'),
            'account_type' => 'student',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
            'department_id' => $dept->id,
        ]);
        $this->student->roles()->attach($stuRole->id);

        StudentProfile::create([
            'user_id' => $this->student->id,
            'full_legal_name' => 'Md. Shareya Parves',
            'faculty_id' => $fac->id,
            'department_id' => $dept->id,
            'program_id' => $this->program->id,
            'cost_package_id' => $pkg->id,
            'admission_semester_id' => $this->semester->id,
            'academic_session_id' => $session->id,
            'batch' => 'Batch 61',
        ]);

        $this->course = Course::create([
            'department_id' => $dept->id,
            'code' => 'CSE1101',
            'title' => 'Introduction to Computers',
            'credit_hours' => 3.0,
            'lecture_hours' => 3.0,
            'lab_hours' => 0.0,
            'course_type' => 'theory',
        ]);
        $this->course2 = Course::create([
            'department_id' => $dept->id,
            'code' => 'MATH1101',
            'title' => 'Differential Calculus and Integral Calculus',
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
            'enrolled_count' => 1,
        ]);
        $this->section2 = Section::create([
            'course_id' => $this->course2->id,
            'semester_id' => $this->semester->id,
            'name' => 'A',
            'capacity' => 40,
            'enrolled_count' => 1,
        ]);

        CourseRegistration::create([
            'student_user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'section_id' => $this->section->id,
            'semester_id' => $this->semester->id,
            'status' => 'registered',
        ]);
        CourseRegistration::create([
            'student_user_id' => $this->student->id,
            'course_id' => $this->course2->id,
            'section_id' => $this->section2->id,
            'semester_id' => $this->semester->id,
            'status' => 'registered',
        ]);
        // Net semester payable = 6 credits * 3000 + 5500 semester fee = 23,500
        // 40% = 9,400 | 30% = 7,050 | 70% Midterm target = 16,450 | 100% Final target = 23,500
    }

    public function test_admit_card_enforces_70_percent_for_midterm_and_100_percent_for_final_and_renders_white_pdf(): void
    {
        // Create another inactive semester to prove Admit Card strictly stays locked to Running Active Semester
        $otherSem = Semester::create([
            'academic_session_id' => $this->semester->academic_session_id,
            'name' => 'Fall 2027',
            'term' => 'fall',
            'start_date' => now()->addMonths(6)->toDateString(),
            'end_date' => now()->addMonths(10)->toDateString(),
            'is_current' => false,
            'registration_open' => false,
        ]);

        // Unpaid -> Midterm Admit Card is LOCKED (requires 16,450.00 = 70%), and Semester cannot be switched
        $this->actingAs($this->student)
            ->get('/student/admit-card?exam_type=midterm&semester_id=' . $otherSem->id)
            ->assertStatus(200)
            ->assertSee('Running Semester:')
            ->assertSee('Spring 2027')
            ->assertDontSee('name="semester_id"')
            ->assertDontSee('Fall 2027')
            ->assertSee('Mid Term Examination Admit Card Locked')
            ->assertSee('16,450.00')
            ->assertSee('Take an Exam Permission')
            ->assertDontSee('Controller of Examinations');

        $this->actingAs($this->student)
            ->get('/student/admit-card/pdf?exam_type=midterm&semester_id=' . $this->semester->id)
            ->assertSessionHas('error');

        $invoice = StudentInvoice::where('student_user_id', $this->student->id)->firstOrFail();

        // Only 40% paid (9,400) -> STILL LOCKED (missing remaining 30% = 7,050)
        $invoice->update(['paid_amount' => 9400.00, 'due_amount' => 14100.00, 'status' => 'partially_paid']);
        $this->actingAs($this->student)
            ->get('/student/admit-card?exam_type=midterm')
            ->assertStatus(200)
            ->assertSee('Mid Term Examination Admit Card Locked')
            ->assertSee('7,050.00');

        // Clear 40% + 30% = 70% (16,450) -> MIDTERM WHITE ADMIT CARD UNLOCKS
        $invoice->update(['paid_amount' => 16450.00, 'due_amount' => 7050.00]);
        $this->actingAs($this->student)
            ->get('/student/admit-card?exam_type=midterm')
            ->assertStatus(200)
            ->assertSee('ADMIT CARD')
            ->assertSee('41260303610')
            ->assertSee('Md. Shareya Parves')
            ->assertSee('CSE1101')
            ->assertSee('MATH1101')
            ->assertSee('Valid for Mid Term Examination, Spring 2027')
            ->assertSee('Controller of Examinations')
            ->assertDontSee('>Allowed<', false);

        $pdfResponse = $this->actingAs($this->student)
            ->get('/student/admit-card/pdf?exam_type=midterm&semester_id=' . $this->semester->id);
        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        // At 70% paid, FINAL Admit Card is STILL LOCKED (requires 100% -> 7,050 remaining)
        $this->actingAs($this->student)
            ->get('/student/admit-card?exam_type=final')
            ->assertStatus(200)
            ->assertSee('Final Examination Admit Card Locked')
            ->assertSee('7,050.00')
            ->assertDontSee('Valid for Final Examination, Spring 2027');

        // 100% Cleared (23,500) -> FINAL WHITE ADMIT CARD UNLOCKS
        $invoice->update(['paid_amount' => 23500.00, 'due_amount' => 0.00, 'status' => 'paid']);
        $this->actingAs($this->student)
            ->get('/student/admit-card?exam_type=final')
            ->assertStatus(200)
            ->assertSee('Valid for Final Examination, Spring 2027')
            ->assertSee('ACCOUNTS CLEARED (100%)');
    }

    public function test_online_demo_partial_payment_issues_one_day_qr_and_expires_after_exam_date(): void
    {
        $today = now()->toDateString();

        // Demo online partial payment of 2,500 towards CSE1101 Midterm Exam today
        $this->actingAs($this->student)
            ->post('/student/admit-card/permission/online', [
                'semester_id' => $this->semester->id,
                'exam_type' => 'midterm',
                'course_id' => $this->course->id,
                'exam_date' => $today,
                'payment_channel' => 'demo_sslcommerz',
                'paid_amount' => 2500.00,
                'student_note' => 'Partial fee for Midterm CSE1101',
            ])
            ->assertSessionHas('success');

        $perm = ExamPermission::where('student_user_id', $this->student->id)->firstOrFail();
        $this->assertSame('approved', $perm->status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $perm->short_code);

        // Student invoice reduced by 2,500 (23,500 -> 21,000 due)
        $invoice = StudentInvoice::where('student_user_id', $this->student->id)->firstOrFail();
        $this->assertEquals(2500.00, (float) $invoice->paid_amount);
        $this->assertEquals(21000.00, (float) $invoice->due_amount);

        // Student portal shows live QR SVG & 6-digit code
        $this->actingAs($this->student)
            ->get('/student/admit-card?exam_type=midterm')
            ->assertStatus(200)
            ->assertSee('#' . $perm->short_code)
            ->assertSee('Open Public Verification');

        // Public verification page (/exam-permission/{6digit}) is always white, shows Print/Download buttons, & hides private phone/email
        $this->get('/exam-permission/' . $perm->short_code)
            ->assertStatus(200)
            ->assertSee('color-scheme: light')
            ->assertSee('Print Pass')
            ->assertSee('Download PDF')
            ->assertDontSee('#0B1220')
            ->assertSee('VALID FOR EXAM TODAY')
            ->assertSee('CSE1101')
            ->assertSee('Md. Shareya Parves')
            ->assertSee('41260303610')
            ->assertSee('Verification')
            ->assertSee('Institutional Payment Verified')
            ->assertDontSee('Section &amp; Room', false)
            ->assertDontSee('Security Audit')
            ->assertDontSee('01799000111')
            ->assertDontSee('shareya@admit.test');

        $epPdf = $this->get('/exam-permission/' . $perm->short_code . '/download');
        $epPdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $epPdf->headers->get('content-type'));

        // Date over -> QR code vanishes on student portal AND public page flags EXPIRED
        $perm->update(['exam_date' => now()->subDay()->toDateString()]);

        $this->actingAs($this->student)
            ->get('/student/admit-card?exam_type=midterm')
            ->assertStatus(200)
            ->assertSee('QR Code Removed (Exam Date Passed)')
            ->assertDontSee('Open Public Verification');

        $this->get('/exam-permission/' . $perm->short_code)
            ->assertStatus(200)
            ->assertSee('EXPIRED')
            ->assertDontSee('VALID FOR EXAM TODAY');

        // Upcoming future exam date -> Public verification says NOT VALID TODAY
        $perm->update(['exam_date' => now()->addDay()->toDateString()]);
        $this->get('/exam-permission/' . $perm->short_code)
            ->assertStatus(200)
            ->assertSee('NOT VALID TODAY')
            ->assertDontSee('VALID FOR EXAM TODAY');
    }

    public function test_manual_prepaid_mobile_payment_admin_review_approve_and_reject_flows(): void
    {
        $today = now()->toDateString();

        // Student submits already-paid bKash details for CSE1101 -> pending (no QR code yet)
        $this->actingAs($this->student)
            ->post('/student/admit-card/permission/manual', [
                'semester_id' => $this->semester->id,
                'exam_type' => 'midterm',
                'course_id' => $this->course->id,
                'exam_date' => $today,
                'payment_channel' => 'bkash',
                'sender_phone' => '01755667788',
                'transaction_id' => 'BKS-FAKE-001',
                'paid_amount' => 3000.00,
                'student_note' => 'Paid from agent wallet',
            ])
            ->assertSessionHas('success');

        $rejectedCandidate = ExamPermission::where('transaction_id', 'BKS-FAKE-001')->firstOrFail();
        $this->assertSame('pending', $rejectedCandidate->status);
        $this->assertNull($rejectedCandidate->short_code);

        // Duplicate transaction ID blocked while pending
        $this->actingAs($this->student)
            ->post('/student/admit-card/permission/manual', [
                'semester_id' => $this->semester->id,
                'exam_type' => 'midterm',
                'course_id' => $this->course2->id,
                'exam_date' => $today,
                'payment_channel' => 'bkash',
                'sender_phone' => '01755667788',
                'transaction_id' => 'BKS-FAKE-001',
                'paid_amount' => 3000.00,
            ])
            ->assertSessionHas('error');

        // Student blocked from admin review page
        $this->actingAs($this->student)
            ->get('/admin/exam-permissions')
            ->assertStatus(403);

        // Examination Controller reviews & rejects BKS-FAKE-001 -> Student sees rejection reason
        $this->actingAs($this->examController)
            ->get('/admin/exam-permissions')
            ->assertStatus(200)
            ->assertSee('01755667788')
            ->assertSee('BKS-FAKE-001');

        $this->actingAs($this->examController)
            ->post("/admin/exam-permissions/{$rejectedCandidate->id}/reject", [
                'rejection_reason' => 'Transaction ID not found in bKash settlement log.',
            ])
            ->assertSessionHas('success');

        $this->actingAs($this->student)
            ->get('/student/admit-card?exam_type=midterm')
            ->assertStatus(200)
            ->assertSee('REJECTED')
            ->assertSee('Transaction ID not found in bKash settlement log.')
            ->assertSee('No QR Issued (Rejected)');

        // Student submits valid Nagad transaction for MATH1101 & Super Admin approves -> QR issued + invoice credited
        $this->actingAs($this->student)
            ->post('/student/admit-card/permission/manual', [
                'semester_id' => $this->semester->id,
                'exam_type' => 'midterm',
                'course_id' => $this->course2->id,
                'exam_date' => $today,
                'payment_channel' => 'nagad',
                'sender_phone' => '01811223344',
                'transaction_id' => 'NGD-VALID-909',
                'paid_amount' => 4000.00,
            ])
            ->assertSessionHas('success');

        $validPerm = ExamPermission::where('transaction_id', 'NGD-VALID-909')->firstOrFail();

        $this->actingAs($this->superAdmin)
            ->post("/admin/exam-permissions/{$validPerm->id}/approve", [
                'credit_to_invoice' => '1',
            ])
            ->assertSessionHas('success');

        $validPerm->refresh();
        $this->assertSame('approved', $validPerm->status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $validPerm->short_code);

        $invoice = StudentInvoice::where('student_user_id', $this->student->id)->firstOrFail();
        $this->assertEquals(4000.00, (float) $invoice->paid_amount);

        // Public scan verifies MATH1101 cleanly with Accounts Approved and keeps Nagad phone/trx private
        $this->get('/exam-permission/' . $validPerm->short_code)
            ->assertStatus(200)
            ->assertSee('VALID FOR EXAM TODAY')
            ->assertSee('Accounts Approved')
            ->assertSee('MATH1101')
            ->assertDontSee('01811223344')
            ->assertDontSee('NGD-VALID-909');
    }
}
