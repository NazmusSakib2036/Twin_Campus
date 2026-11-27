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
            'father_name' => 'Anwarul Chowdhury',
            'mother_name' => 'Salma Begum',
            'guardian_name' => 'Anwarul Chowdhury',
            'guardian_phone' => '+8801711009988',
            'guardian_relationship' => 'Father',
            'blood_group' => 'O+',
            'national_id' => '19991234567890',
            'present_address' => 'Road 9, Uttara, Dhaka',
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
        $prog = Program::where('code', 'BSCSE')->firstOrFail();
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
        $this->assertNotNull(User::where('email', 'legacy.unique@example.com')->first());
    }
}
