<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Role;
use App\Models\Semester;
use App\Models\StudentProfile;
use App\Models\StudentWaiver;
use App\Models\User;
use Database\Seeders\AcademicAndCampusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdmissionIntakeAndRoleRemovalTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(AcademicAndCampusSeeder::class);

        $superAdminRole = Role::where('slug', 'super-admin')->firstOrFail();

        $this->adminUser = User::create([
            'system_id' => 'USR-2027-ADM99',
            'name' => 'Dr. Admission Director',
            'email' => 'admissions.admin@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'admin',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $this->adminUser->roles()->sync([$superAdminRole->id]);
    }

    public function test_guardian_role_is_removed_from_rbac_and_ui_and_user_validation(): void
    {
        $this->assertNull(Role::where('slug', 'guardian')->first());

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('guardian@twincampus.edu')
            ->assertDontSee('>Guardian</button>', false);

        $this->actingAs($this->adminUser)->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('Guardians &amp; Alumni', false)
            ->assertDontSee('<option value="guardian">Guardian</option>', false);

        $this->actingAs($this->adminUser)->get(route('admin.profile-approvals.index'))
            ->assertOk()
            ->assertDontSee('role=guardian');

        $studentRole = Role::where('slug', 'student')->firstOrFail();
        $response = $this->actingAs($this->adminUser)->post(route('admin.users.store'), [
            'name' => 'Invalid Guardian Role Test',
            'email' => 'invalid.guardian@twincampus.edu',
            'password' => 'Password@123',
            'account_type' => 'guardian',
            'role_id' => $studentRole->id,
        ]);

        $response->assertSessionHasErrors('account_type');
    }

    public function test_merit_waiver_tiers_match_institutional_ssc_and_hsc_policy(): void
    {
        $this->assertEquals(50.0, Admission::calculateMeritWaiver(5.00, 5.00));
        $this->assertEquals(30.0, Admission::calculateMeritWaiver(4.80, 4.99));
        $this->assertEquals(30.0, Admission::calculateMeritWaiver(5.00, 4.85));
        $this->assertEquals(20.0, Admission::calculateMeritWaiver(4.50, 4.79));
        $this->assertEquals(10.0, Admission::calculateMeritWaiver(4.00, 4.49));
        $this->assertEquals(5.0, Admission::calculateMeritWaiver(3.50, 3.99));
        $this->assertEquals(0.0, Admission::calculateMeritWaiver(3.49, 5.00));
        $this->assertEquals(0.0, Admission::calculateMeritWaiver(3.20, 3.10));
    }

    public function test_new_admission_dedicated_page_renders_programs_auto_batch_and_session(): void
    {
        $this->actingAs($this->adminUser)->get(route('admin.admissions.index'))
            ->assertOk()
            ->assertSee(route('admin.admissions.create'))
            ->assertDontSee('openCandidateModal');

        $this->actingAs($this->adminUser)->get(route('admin.admissions.create'))
            ->assertOk()
            ->assertSee('New Student Admission Registration')
            ->assertSee('CSE')
            ->assertSee('ECSE')
            ->assertSee('EEE')
            ->assertSee('BTEX')
            ->assertSee('ENG')
            ->assertSee('BBA')
            ->assertSee('LLB')
            ->assertSee('Batch 60')
            ->assertSee('Spring 2027')
            ->assertSee('Summer 2027')
            ->assertSee('Fall 2027');
    }

    public function test_admission_auto_waiver_and_manual_override_sync_to_student_profile_and_waiver_on_approval(): void
    {
        $ecse = Program::where('code', 'ECSE')->firstOrFail();
        $fall = Semester::where('name', 'Fall 2027')->firstOrFail();
        $campus = Campus::where('is_main', true)->firstOrFail();

        // Case 0: Submitting without required personal/family/address details fails validation
        $this->actingAs($this->adminUser)->post(route('admin.admissions.store'), [
            'applicant_name' => 'Incomplete Candidate',
            'email' => 'incomplete.test@example.com',
            'phone' => '+8801711112200',
            'program_id' => $ecse->id,
            'semester_id' => $fall->id,
            'ssc_gpa' => 4.85,
            'hsc_gpa' => 4.92,
        ])->assertSessionHasErrors([
            'date_of_birth', 'gender', 'blood_group', 'religion', 'nationality',
            'national_id', 'father_name', 'mother_name', 'guardian_name',
            'guardian_phone', 'guardian_relationship', 'present_address', 'permanent_address',
        ]);

        // Case 1: Auto-calculated waiver (4.85 & 4.92 -> 30%) without submitting manual override
        $autoResp = $this->actingAs($this->adminUser)->post(route('admin.admissions.store'), [
            'applicant_name' => 'Tasnimul Hasan',
            'email' => 'tasnimul.auto@example.com',
            'phone' => '+8801711112233',
            'program_id' => $ecse->id,
            'semester_id' => $fall->id,
            'campus_id' => $campus->id,
            'ssc_gpa' => 4.85,
            'hsc_gpa' => 4.92,
            'shift' => 'evening',
            'student_category' => 'diploma_transfer',
            'date_of_birth' => '2004-05-15',
            'gender' => 'male',
            'blood_group' => 'A+',
            'religion' => 'Islam',
            'nationality' => 'Bangladeshi',
            'national_id' => '19981234567890',
            'father_name' => 'Mahmudul Hasan',
            'mother_name' => 'Nasima Akter',
            'guardian_name' => 'Mahmudul Hasan',
            'guardian_phone' => '+8801711000011',
            'guardian_relationship' => 'Father',
            'present_address' => 'Mirpur 10, Dhaka',
            'permanent_address' => 'Cumilla Sadar, Cumilla',
        ]);
        $autoResp->assertRedirect(route('admin.admissions.index'));

        $autoAdm = Admission::where('email', 'tasnimul.auto@example.com')->firstOrFail();
        $this->assertEquals(30.00, (float) $autoAdm->waiver_percentage);
        $this->assertFalse($autoAdm->is_waiver_manual);
        $this->assertEquals('fall', $autoAdm->admission_session);
        $this->assertEquals('Batch 60', $autoAdm->batch);

        // Case 2: Editable manual override (5.00 & 4.85 auto=30%, manually edited to 60%) with full profile details
        $btex = Program::where('code', 'BTEX')->firstOrFail();
        $customResp = $this->actingAs($this->adminUser)->post(route('admin.admissions.store'), [
            'applicant_name' => 'Samira Chowdhury',
            'email' => 'samira.btex@example.com',
            'phone' => '+8801811223344',
            'program_id' => $btex->id,
            'semester_id' => $fall->id,
            'campus_id' => $campus->id,
            'admission_session' => 'fall',
            'batch' => 'Batch 60',
            'section' => 'B',
            'shift' => 'day',
            'student_category' => 'regular',
            'quota_type' => 'sibling',
            'ssc_gpa' => 5.00,
            'hsc_gpa' => 4.85,
            'waiver_percentage' => 60.00,
            'is_waiver_manual' => 1,
            'date_of_birth' => '2005-03-10',
            'gender' => 'female',
            'religion' => 'Islam',
            'nationality' => 'Bangladeshi',
            'father_name' => 'Anwarul Chowdhury',
            'mother_name' => 'Salma Begum',
            'guardian_name' => 'Anwarul Chowdhury',
            'guardian_phone' => '+8801711009988',
            'guardian_relationship' => 'Father',
            'blood_group' => 'O+',
            'national_id' => '19991234567890',
            'present_address' => 'Road 9, Uttara, Dhaka',
            'permanent_address' => 'Road 9, Uttara, Dhaka',
            'documents_checklist' => ['ssc_certificate', 'hsc_certificate'],
        ]);
        $customResp->assertRedirect(route('admin.admissions.index'));

        $customAdm = Admission::where('email', 'samira.btex@example.com')->firstOrFail();
        $this->assertEquals(60.00, (float) $customAdm->waiver_percentage);
        $this->assertTrue($customAdm->is_waiver_manual);
        $this->assertEquals('Anwarul Chowdhury', $customAdm->father_name);

        // Approve admission and verify StudentProfile + StudentWaiver creation
        $approveResp = $this->actingAs($this->adminUser)->post(route('admin.admissions.approve', $customAdm));
        $approveResp->assertRedirect();
        $approveResp->assertSessionHas('new_student_access');

        $customAdm->refresh();
        $enrolledStudent = User::findOrFail($customAdm->enrolled_user_id);

        // Verify permanent hyphen-free numeric ID (44=BTEX + YY + 03=Fall + 60=Batch 60 + 0001) & ID login
        $y2 = date('y');
        $this->assertEquals("44{$y2}03600001", $enrolledStudent->official_id);
        $this->assertEquals($enrolledStudent->official_id, $enrolledStudent->system_id);
        $this->assertStringNotContainsString('-', $enrolledStudent->official_id);

        $profile = StudentProfile::where('user_id', $enrolledStudent->id)->first();
        $this->assertNotNull($profile);
        $this->assertEquals($btex->id, $profile->program_id);
        $this->assertEquals('Batch 60', $profile->batch);
        $this->assertEquals('B', $profile->section);
        $this->assertEquals('Anwarul Chowdhury', $profile->father_name);
        $this->assertEquals('Salma Begum', $profile->mother_name);
        $this->assertEquals('19991234567890', $profile->national_id);

        $waiver = StudentWaiver::where('student_user_id', $enrolledStudent->id)
            ->where('semester_id', $fall->id)
            ->first();
        $this->assertNotNull($waiver);
        $this->assertEquals(60.00, (float) $waiver->discount_percentage);
        $this->assertEquals('approved', $waiver->status);
    }

    public function test_duplicate_email_conflict_distinguishes_active_vs_recycle_bin_and_email_can_be_updated(): void
    {
        $prog = Program::where('code', 'CSE')->firstOrFail();
        $sem = Semester::where('is_current', true)->firstOrFail();

        $existingActive = User::create([
            'system_id' => 'USR-2027-DUP1',
            'name' => 'Existing Active Student',
            'email' => 'duplicate.student@example.com',
            'password' => Hash::make('password'),
            'account_type' => 'student',
            'status' => 'active',
        ]);

        // Creating new admission with existing user email fails upfront cleanly
        $this->actingAs($this->adminUser)->post(route('admin.admissions.store'), [
            'applicant_name' => 'Dup Candidate',
            'email' => 'duplicate.student@example.com',
            'phone' => '+8801700000001',
            'program_id' => $prog->id,
            'semester_id' => $sem->id,
            'ssc_gpa' => 4.50,
            'hsc_gpa' => 4.60,
        ])->assertSessionHasErrors('email');

        // Simulate legacy pending admission already having conflicting active user email
        $legacyAdm = Admission::create([
            'application_number' => 'ADM-2026-0099',
            'applicant_name' => 'Legacy Candidate',
            'email' => 'duplicate.student@example.com',
            'phone' => '+8801700000002',
            'program_id' => $prog->id,
            'semester_id' => $sem->id,
            'ssc_gpa' => 4.80,
            'hsc_gpa' => 4.90,
            'waiver_percentage' => 30.00,
            'status' => 'applied',
        ]);

        $approveConflict = $this->actingAs($this->adminUser)->post(route('admin.admissions.approve', $legacyAdm));
        $approveConflict->assertRedirect();
        $approveConflict->assertSessionHas('error');
        $approveConflict->assertSessionHas('admission_conflict', fn ($c) => $c['is_trashed'] === false && $c['user_id'] === $existingActive->id);

        // Update email on pending admission and approve cleanly
        $this->actingAs($this->adminUser)->patch(route('admin.admissions.update-email', $legacyAdm), [
            'email' => 'legacy.unique@example.com',
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($this->adminUser)->post(route('admin.admissions.approve', $legacyAdm))
            ->assertRedirect()
            ->assertSessionHas('new_student_access');

        $this->assertEquals('approved', $legacyAdm->fresh()->status);
        $enrolledLegacy = User::where('email', 'legacy.unique@example.com')->first();
        $this->assertNotNull($enrolledLegacy);
        $this->assertNotNull($enrolledLegacy->official_id);
        $this->assertStringNotContainsString('-', $enrolledLegacy->official_id);

        // Enrolled student logs in with issued numeric ID + initial password, NOT email
        auth()->logout();
        $this->post('/login', ['login_id' => $enrolledLegacy->email, 'password' => 'Student@2027'])
            ->assertSessionHasErrors('login_id');
        $this->post('/login', ['login_id' => $enrolledLegacy->official_id, 'password' => 'Student@2027'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($enrolledLegacy);
    }

    public function test_public_online_admission_with_photo_displays_pending_office_notice_and_contact(): void
    {
        $prog = Program::where('code', 'CSE')->firstOrFail();
        $sem = Semester::where('is_current', true)->firstOrFail();

        $this->get(route('public.admission.create'))
            ->assertOk()
            ->assertSee('Online Student Admission Registration')
            ->assertSee('Admission Office Desk');

        $photo = UploadedFile::fake()->image('candidate_portrait.jpg', 300, 360);

        $postResp = $this->post(route('public.admission.store'), [
            'applicant_name' => 'Rafiul Islam',
            'email' => 'rafiul.online@example.com',
            'phone' => '+8801712345678',
            'photo' => $photo,
            'program_id' => $prog->id,
            'semester_id' => $sem->id,
            'ssc_gpa' => 5.00,
            'hsc_gpa' => 4.88,
            'date_of_birth' => '2005-07-12',
            'gender' => 'male',
            'blood_group' => 'B+',
            'religion' => 'Islam',
            'nationality' => 'Bangladeshi',
            'national_id' => '20051234567890',
            'father_name' => 'Kamrul Islam',
            'mother_name' => 'Roksana Begum',
            'guardian_name' => 'Kamrul Islam',
            'guardian_phone' => '+8801712345600',
            'guardian_relationship' => 'Father',
            'present_address' => 'Dhanmondi 27, Dhaka',
            'permanent_address' => 'Sylhet Sadar, Sylhet',
        ]);

        $admission = Admission::where('email', 'rafiul.online@example.com')->firstOrFail();
        $postResp->assertRedirect(route('public.admission.status', $admission->application_number));

        $this->assertEquals('online', $admission->submission_source);
        $this->assertEquals(30.00, (float) $admission->waiver_percentage);
        $this->assertNotNull($admission->photo_path);
        $this->assertFileExists(public_path($admission->photo_path));

        $this->get(route('public.admission.status', $admission->application_number))
            ->assertOk()
            ->assertSee('Your registration is currently Pending. Please bring all of your original academic and identity documents and visit our Admission Office as soon as possible')
            ->assertSee('+880-1711-000100');

        @unlink(public_path($admission->photo_path));
    }

    public function test_admin_see_details_modify_resubmit_reject_and_approve_flows(): void
    {
        $prog = Program::where('code', 'EEE')->firstOrFail();
        $sem = Semester::where('is_current', true)->firstOrFail();
        $photo = UploadedFile::fake()->image('applicant_modify.png', 280, 320);

        $this->post(route('public.admission.store'), [
            'applicant_name' => 'Nadia Sultana',
            'email' => 'nadia.online@example.com',
            'phone' => '+8801812345678',
            'photo' => $photo,
            'program_id' => $prog->id,
            'semester_id' => $sem->id,
            'ssc_gpa' => 4.60,
            'hsc_gpa' => 4.70,
            'date_of_birth' => '2005-09-20',
            'gender' => 'female',
            'blood_group' => 'AB+',
            'religion' => 'Islam',
            'nationality' => 'Bangladeshi',
            'national_id' => '20059876543210',
            'father_name' => 'Mizanur Rahman',
            'mother_name' => 'Taslima Khatun',
            'guardian_name' => 'Mizanur Rahman',
            'guardian_phone' => '+8801812345000',
            'guardian_relationship' => 'Father',
            'present_address' => 'Banani, Dhaka',
            'permanent_address' => 'Rajshahi Sadar, Rajshahi',
        ]);

        $admission = Admission::where('email', 'nadia.online@example.com')->firstOrFail();

        // Admin index shows See Details before approval
        $this->actingAs($this->adminUser)->get(route('admin.admissions.index'))
            ->assertOk()
            ->assertSee(route('admin.admissions.show', $admission))
            ->assertSee('See Details');

        // Admin See Details page renders submitted dossier + actions
        $this->actingAs($this->adminUser)->get(route('admin.admissions.show', $admission))
            ->assertOk()
            ->assertSee('Nadia Sultana')
            ->assertSee('Approve & Enroll Student')
            ->assertSee('Send Modification Message')
            ->assertSee('Reject Application');

        // 1. Reject with modification message
        $this->actingAs($this->adminUser)->post(route('admin.admissions.modify', $admission), [
            'review_notes' => 'Please update your father name and upload a clearer photo.',
        ])->assertRedirect(route('admin.admissions.show', $admission));

        $admission->refresh();
        $this->assertEquals('modification_required', $admission->status);
        $this->assertEquals('Please update your father name and upload a clearer photo.', $admission->review_notes);

        // 2. Public tracker redirects & allows resubmission
        $this->get(route('public.admission.track', ['app_no' => $admission->application_number]))
            ->assertRedirect(route('public.admission.status', $admission->application_number));

        $this->get(route('public.admission.status', $admission->application_number))
            ->assertOk()
            ->assertSee('Please update your father name and upload a clearer photo.')
            ->assertSee('Resubmit Updated Application');

        $this->put(route('public.admission.resubmit', $admission->application_number), [
            'applicant_name' => 'Nadia Sultana',
            'phone' => '+8801812345678',
            'program_id' => $prog->id,
            'semester_id' => $sem->id,
            'ssc_gpa' => 4.60,
            'hsc_gpa' => 4.70,
            'father_name' => 'Mizanur Rahman',
        ])->assertRedirect(route('public.admission.status', $admission->application_number));

        $this->assertEquals('applied', $admission->fresh()->status);

        // 3. Approve & verify photo syncs to StudentProfile avatar_url
        $this->actingAs($this->adminUser)->post(route('admin.admissions.approve', $admission))
            ->assertRedirect(route('admin.admissions.index'))
            ->assertSessionHas('new_student_access');

        $admission->refresh();
        $profile = StudentProfile::where('user_id', $admission->enrolled_user_id)->firstOrFail();
        $this->assertEquals($admission->photo_path, $profile->avatar_url);

        if ($admission->photo_path && file_exists(public_path($admission->photo_path))) {
            @unlink(public_path($admission->photo_path));
        }

        // 4. Separate application rejection flow
        $rejectedAdm = Admission::create([
            'application_number' => Admission::generateUniqueApplicationNumber(),
            'submission_source' => 'online',
            'applicant_name' => 'Rejected Applicant',
            'email' => 'rejected.applicant@example.com',
            'phone' => '+8801900000001',
            'program_id' => $prog->id,
            'semester_id' => $sem->id,
            'ssc_gpa' => 3.10,
            'hsc_gpa' => 3.00,
            'status' => 'applied',
        ]);

        $this->actingAs($this->adminUser)->post(route('admin.admissions.reject', $rejectedAdm), [
            'review_notes' => 'Minimum GPA requirement not satisfied for Engineering.',
        ])->assertRedirect(route('admin.admissions.index'));

        $this->assertEquals('rejected', $rejectedAdm->fresh()->status);
        $this->get(route('public.admission.status', $rejectedAdm->application_number))
            ->assertOk()
            ->assertSee('Application Rejected')
            ->assertSee('Minimum GPA requirement not satisfied for Engineering.');
    }

    public function test_new_student_and_new_user_use_dob_ddmmyyyy_password_and_show_credentials_popup(): void
    {
        $prog = Program::where('code', 'CSE')->firstOrFail();
        $sem = Semester::where('is_current', true)->firstOrFail();
        $dept = Department::first();
        $facultyRole = Role::where('slug', 'teacher-faculty')->first() ?? Role::where('slug', 'student')->firstOrFail();

        // 1. New Student via Admission with DOB 2 Dec 2005 -> password '02122005'
        $adm = Admission::create([
            'application_number' => Admission::generateUniqueApplicationNumber(),
            'applicant_name' => 'Tanvir DOB Student',
            'email' => 'tanvir.dob@example.com',
            'phone' => '+8801712000111',
            'date_of_birth' => '2005-12-02',
            'program_id' => $prog->id,
            'semester_id' => $sem->id,
            'admission_session' => 'spring',
            'batch' => 'Batch 60',
            'ssc_gpa' => 5.00,
            'hsc_gpa' => 5.00,
            'waiver_percentage' => 50.00,
            'status' => 'applied',
        ]);

        $admResp = $this->actingAs($this->adminUser)->post(route('admin.admissions.approve', $adm));
        $admResp->assertRedirect(route('admin.admissions.index'));
        $admResp->assertSessionHas('new_student_access', fn ($data) =>
            $data['password'] === '02122005' && $data['phone'] === '+8801712000111'
        );

        $adm->refresh();
        $studentUser = User::findOrFail($adm->enrolled_user_id);
        $this->assertTrue(Hash::check('02122005', $studentUser->password));

        $facultyRole = Role::where('slug', 'teacher-faculty')->first() ?? Role::first();
        $desig = \App\Models\Designation::where('type', 'faculty')->first()
            ?? \App\Models\Designation::create(['title' => 'Lecturer', 'code' => 'LECT', 'type' => 'faculty', 'rank_order' => 5]);

        // 2. New User (any role, e.g. faculty) with DOB 2 Dec 2005 -> password '02122005' & popup session data with mobile
        $userResp = $this->actingAs($this->adminUser)->post(route('admin.users.store'), [
            'name' => 'Dr. DOB Faculty',
            'email' => 'dob.faculty@example.com',
            'phone' => '+8801812999888',
            'date_of_birth' => '2005-12-02',
            'account_type' => 'faculty',
            'role_id' => $facultyRole->id,
            'department_id' => $dept?->id,
            'designation_id' => $desig->id,
            'bsc_degree' => 'B.Sc. in CSE',
            'bsc_university' => 'University of Dhaka',
            'bsc_passing_year' => '2020',
            'bsc_cgpa' => '3.90',
        ]);

        $userResp->assertRedirect();
        $userResp->assertSessionHas('new_user_access', fn ($data) =>
            $data['password'] === '02122005'
            && $data['phone'] === '+8801812999888'
            && !str_contains($data['login_id'], '-')
        );

        $newFaculty = User::where('email', 'dob.faculty@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('02122005', $newFaculty->password));

        // 3. New faculty signs in immediately using hyphen-free login_id + DOB password '02122005'
        auth()->logout();
        $this->post('/login', [
            'login_id' => $newFaculty->system_id,
            'password' => '02122005',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($newFaculty);
    }
}
