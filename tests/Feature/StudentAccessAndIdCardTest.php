<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Department;
use App\Models\DigitalIdCard;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Role;
use App\Models\Semester;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentAccessAndIdCardTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Program $program;
    protected Semester $semester;

    protected function setUp(): void
    {
        parent::setUp();

        SystemSetting::firstOrCreate(['key' => 'university_code'], ['value' => 'TC', 'group' => 'general']);
        SystemSetting::firstOrCreate(['key' => 'current_academic_year'], ['value' => '2027', 'group' => 'general']);

        $adminRole = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Administrator', 'is_system' => true]);
        $studentRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student', 'is_system' => true]);

        $faculty = Faculty::create(['name' => 'Faculty of Engineering', 'code' => 'ENG', 'status' => 'active']);
        $dept = Department::create(['faculty_id' => $faculty->id, 'name' => 'Computer Science', 'code' => 'CSE', 'status' => 'active']);
        $session = \App\Models\AcademicSession::create(['name' => '2026-2027', 'year' => '2027', 'status' => 'active']);
        $this->program = Program::create(['department_id' => $dept->id, 'name' => 'BSc in CSE', 'code' => 'BCSE', 'degree_level' => 'undergraduate', 'total_credits_required' => 140, 'status' => 'active']);
        $this->semester = Semester::create([
            'academic_session_id' => $session->id,
            'name' => 'Spring 2027',
            'term' => 'spring',
            'start_date' => '2027-01-01',
            'end_date' => '2027-06-30',
            'is_current' => true
        ]);

        $this->adminUser = User::create([
            'system_id' => 'USR-2027-ADM1',
            'name' => 'Dr. Shamsul Alam',
            'email' => 'superadmin@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'admin',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $this->adminUser->roles()->attach($adminRole);
    }

    public function test_approving_admission_creates_student_account_with_access_credentials(): void
    {
        $admission = Admission::create([
            'application_number' => 'ADM-2027-0099',
            'applicant_name' => 'Farhan Ahmed',
            'email' => 'farhan@example.com',
            'phone' => '+8801811223344',
            'program_id' => $this->program->id,
            'semester_id' => $this->semester->id,
            'ssc_gpa' => 5.0,
            'hsc_gpa' => 5.0,
            'test_score' => 88.5,
            'status' => 'applied',
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('admin.admissions.approve', $admission));
        $response->assertRedirect();
        $response->assertSessionHas('new_student_access');

        $admission->refresh();
        $this->assertEquals('approved', $admission->status);
        $this->assertNotNull($admission->enrolled_user_id);

        $student = User::find($admission->enrolled_user_id);
        $this->assertNotNull($student);
        $this->assertEquals('Farhan Ahmed', $student->name);
        $this->assertEquals('farhan@example.com', $student->email);
        $this->assertTrue(Hash::check('Student@2027', $student->password));
    }

    public function test_admin_can_reset_student_password_for_account_access(): void
    {
        $student = User::create([
            'system_id' => 'USR-2027-STU99',
            'name' => 'Farhan Ahmed',
            'email' => 'farhan@example.com',
            'phone' => '+8801811223344',
            'password' => Hash::make('Student@2027'),
            'account_type' => 'student',
            'status' => 'active',
            'profile_completion_status' => 'uninitiated',
            'verification_status' => 'unverified',
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('admin.users.reset-password', $student), [
            'password' => 'Farhan@NewPass2027',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $student->refresh();
        $this->assertTrue(Hash::check('Farhan@NewPass2027', $student->password));
    }

    public function test_public_id_card_checker_renders_online_verification_page(): void
    {
        $student = User::create([
            'system_id' => 'USR-2027-STU88',
            'official_id' => 'TC-STU-2027-CSE-0088',
            'name' => 'Md. Nazmus Sakib',
            'email' => 'sakib@example.com',
            'phone' => '+8801313186576',
            'password' => Hash::make('password'),
            'account_type' => 'student',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);

        $card = DigitalIdCard::create([
            'user_id' => $student->id,
            'official_id' => 'TC-STU-2027-CSE-0088',
            'card_uuid' => 'CARD-UUID-TEST-12345',
            'qr_token' => 'QRTOKEN-TEST-1234567890',
            'issue_date' => now(),
            'expiry_date' => now()->addYears(4),
            'is_active' => true,
        ]);

        \App\Models\IdentityVerificationToken::create([
            'digital_id_card_id' => $card->id,
            'user_id' => $student->id,
            'token' => 'QRTOKEN-TEST-1234567890',
            'expires_at' => now()->addYears(4),
        ]);

        $response = $this->get(route('digital-id.verify-public', 'QRTOKEN-TEST-1234567890'));
        $response->assertOk();
        $response->assertSee('INSTITUTIONAL IDENTITY VERIFIED');
        $response->assertSee('Md. Nazmus Sakib');
        $response->assertSee('TC-STU-2027-CSE-0088');
        $response->assertSee('Twin Campus University');
    }

    public function test_official_payment_receipt_renders_and_public_verification_works(): void
    {
        $student = User::create([
            'system_id' => 'USR-2027-STU88',
            'name' => 'Md. Nazmus Sakib',
            'email' => 'sakib.test@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'student',
            'official_id' => 'TC-STU-2027-CSE-0088',
            'department_id' => $this->program->department_id,
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);

        $invoice = \App\Models\StudentInvoice::create([
            'invoice_number' => 'INV-2026-99999',
            'student_user_id' => $student->id,
            'semester_id' => $this->semester->id,
            'total_amount' => 37000.00,
            'payable_amount' => 37000.00,
            'paid_amount' => 37000.00,
            'due_amount' => 0.00,
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'paid',
        ]);

        $payment = \App\Models\Payment::create([
            'payment_number' => 'PAY-2026-99999',
            'student_invoice_id' => $invoice->id,
            'student_user_id' => $student->id,
            'amount' => 37000.00,
            'payment_method' => 'bkash',
            'transaction_reference' => 'TXN99650106',
            'payment_gateway' => 'bkash',
            'payment_date' => now(),
            'status' => 'completed',
        ]);

        // Student can view redesigned receipt + Download PDF
        $response = $this->actingAs($student)->get(route('finance.receipt', $payment));
        $response->assertOk();
        $response->assertSee('RCP-2026-99999');
        $response->assertSee('Md. Nazmus Sakib');
        $response->assertSee('CSE');
        $response->assertSee('tc-barcode-svg');
        $response->assertSee('tc-treasury-stamp');
        $response->assertSee('Download PDF');
        $response->assertSee('BDT 37,000.00');
        $response->assertSee('Thirty Seven Thousand Taka Only');
        $response->assertSee('bKash Online Payment');

        $receiptPdf = $this->actingAs($student)->get(route('finance.receipt.pdf', $payment));
        $receiptPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $receiptPdf->headers->get('content-type'));

        // Public verification URL (always white theme + Print & Download PDF)
        $verifyResponse = $this->get(route('finance.verify-public', 'RCP-2026-99999'));
        $verifyResponse->assertOk();
        $verifyResponse->assertSee('color-scheme: light');
        $verifyResponse->assertSee('Print Receipt');
        $verifyResponse->assertSee('Download PDF');
        $verifyResponse->assertDontSee('#0B1220');
        $verifyResponse->assertSee('TWIN CAMPUS UNIVERSITY');
        $verifyResponse->assertSee('RCP-2026-99999');
        $verifyResponse->assertSee('Md. Nazmus Sakib');
        $verifyResponse->assertSee('CSE');
        $verifyResponse->assertSee('37,000.00');

        $rcpPdf = $this->get(route('finance.verify-public.pdf', 'RCP-2026-99999'));
        $rcpPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $rcpPdf->headers->get('content-type'));
    }

    public function test_student_payment_information_page_collects_account_number_and_payer_info_for_direct_payment(): void
    {
        $student = User::create([
            'system_id' => 'USR-2027-PAY1',
            'name' => 'Sakib Ali',
            'email' => 'sakibali@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'student',
            'official_id' => '412601010099',
            'department_id' => $this->program->department_id,
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $studentRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student']);
        $student->roles()->attach($studentRole->id);

        $course = \App\Models\Course::create([
            'department_id' => $this->program->department_id,
            'code' => 'CSE1101',
            'title' => 'Structured Programming',
            'credit_hours' => 4.0,
            'lecture_hours' => 4.0,
            'lab_hours' => 0.0,
            'course_type' => 'theory',
        ]);
        $section = \App\Models\Section::create([
            'course_id' => $course->id,
            'semester_id' => $this->semester->id,
            'name' => 'A',
            'capacity' => 40,
            'enrolled_count' => 1,
        ]);
        \App\Models\CourseRegistration::create([
            'student_user_id' => $student->id,
            'course_id' => $course->id,
            'section_id' => $section->id,
            'semester_id' => $this->semester->id,
            'status' => 'registered',
        ]);

        // Visiting Payment Information auto-syncs the 17,000.00 invoice and renders number & note fields
        $this->actingAs($student)
            ->get('/student/payment-information')
            ->assertOk()
            ->assertSee('name="payer_number"', false)
            ->assertSee('name="payment_note"', false)
            ->assertSee('name="transaction_reference"', false);

        $invoice = \App\Models\StudentInvoice::where('student_user_id', $student->id)->firstOrFail();
        $this->assertEquals(17000.00, (float) $invoice->due_amount);

        // Missing payer_number when submitted from online form is rejected cleanly
        $this->actingAs($student)
            ->post(route('finance.pay', $invoice), [
                'require_account_info' => '1',
                'amount' => 5000.00,
                'payment_method' => 'bkash',
            ])
            ->assertSessionHasErrors('payer_number');

        // Submitting valid bKash number & info processes immediate payment and displays on receipt & ledger
        $payRes = $this->actingAs($student)
            ->post(route('finance.pay', $invoice), [
                'require_account_info' => '1',
                'amount' => 5000.00,
                'payment_method' => 'bkash',
                'payer_number' => '01722334455',
                'transaction_reference' => 'BKS-77889900',
                'payment_note' => '1st Installment by Guardian Sakib',
            ]);
        $payRes->assertRedirect();
        $payRes->assertSessionHas('success');

        $payment = \App\Models\Payment::where('transaction_reference', 'BKS-77889900')->firstOrFail();
        $this->assertEquals('01722334455', $payment->gateway_response['payer_number'] ?? null);
        $this->assertEquals('1st Installment by Guardian Sakib', $payment->notes);
        $this->assertEquals(12000.00, (float) $invoice->fresh()->due_amount);

        $this->actingAs($student)
            ->get(route('finance.receipt', $payment))
            ->assertOk()
            ->assertSee('01722334455')
            ->assertSee('1st Installment by Guardian Sakib')
            ->assertSee('BDT 12,000.00');
    }
}
