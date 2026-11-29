<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\ProfileSubmission;
use App\Models\RecycleBinEntry;
use App\Models\Role;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\OfficialIdentityService;
use App\Services\RecycleBinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecycleBinAndGovernanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $uniAdmin;
    protected User $student;
    protected User $faculty;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->superAdmin = User::whereHas('roles', fn ($q) => $q->where('slug', 'super-admin'))->first();
        $this->uniAdmin = User::whereHas('roles', fn ($q) => $q->where('slug', 'registrar'))->first()
            ?? User::whereHas('roles', fn ($q) => $q->where('slug', 'department-head'))->first();
        $this->student = User::where('account_type', 'student')->where('verification_status', 'verified')->first();
        $this->faculty = User::where('account_type', 'faculty')->where('verification_status', 'verified')->first();
    }

    public function test_deleting_user_moves_to_recycle_bin_and_halts_operations(): void
    {
        // Ensure student has an active digital card
        if (!$this->student->digitalIdCard) {
            app(OfficialIdentityService::class)->generateOfficialId($this->student, $this->superAdmin);
            $this->student->refresh();
        }
        $cardToken = $this->student->digitalIdCard->qr_token;

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('admin.users.destroy', $this->student), ['reason' => 'Test quarantine']);

        $response->assertRedirect(route('admin.users.index'));

        $this->student->refresh();
        $this->assertTrue($this->student->trashed());
        $this->assertEquals('deleted', $this->student->status);
        $this->assertFalse((bool) $this->student->digitalIdCard->is_active);

        $this->assertDatabaseHas('recycle_bin_entries', [
            'model_class' => User::class,
            'item_id' => $this->student->id,
            'category' => 'users',
        ]);

        // Public ID checker must report invalid while user is in Recycle Bin
        $verifyRes = $this->get(route('digital-id.verify-public', $cardToken));
        $verifyRes->assertStatus(200);
        $verifyRes->assertSee('could not be validated');

        // Deleted user cannot keep browsing active dashboard
        $dashRes = $this->actingAs($this->student)->get(route('dashboard'));
        $dashRes->assertRedirect(route('login'));
    }

    public function test_user_can_be_restored_and_permanently_deleted_from_recycle_bin(): void
    {
        $binService = app(RecycleBinService::class);
        if (!$this->faculty->digitalIdCard) {
            app(OfficialIdentityService::class)->generateOfficialId($this->faculty, $this->superAdmin);
            $this->faculty->refresh();
        }

        $entry = $binService->moveToRecycleBin($this->faculty, $this->superAdmin, 'Temporary removal');

        // Restore via controller
        $restoreRes = $this->actingAs($this->superAdmin)
            ->post(route('admin.recycle-bin.restore', $entry));
        $restoreRes->assertRedirect();

        $this->faculty->refresh();
        $this->assertFalse($this->faculty->trashed());
        $this->assertEquals('active', $this->faculty->status);
        $this->assertTrue((bool) $this->faculty->digitalIdCard->is_active);
        $this->assertDatabaseMissing('recycle_bin_entries', ['id' => $entry->id]);

        // Move again & permanently delete
        $entry2 = $binService->moveToRecycleBin($this->faculty, $this->superAdmin, 'Permanent removal test');
        $permRes = $this->actingAs($this->superAdmin)
            ->delete(route('admin.recycle-bin.destroy', $entry2));
        $permRes->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $this->faculty->id]);
        $this->assertDatabaseMissing('recycle_bin_entries', ['id' => $entry2->id]);
    }

    public function test_super_admin_retention_setting_and_auto_purge_command(): void
    {
        // Non-super-admin cannot alter retention policy
        $forbiddenRes = $this->actingAs($this->uniAdmin)
            ->post(route('admin.recycle-bin.retention'), ['retention_days' => 7]);
        $forbiddenRes->assertStatus(403);

        // Super admin configures 10-day retention
        $okRes = $this->actingAs($this->superAdmin)
            ->post(route('admin.recycle-bin.retention'), ['retention_days' => 10]);
        $okRes->assertRedirect();
        $this->assertEquals(10, app(RecycleBinService::class)->getRetentionDays());

        // Create two binned items: one expired (15 days old), one fresh (2 days old)
        $dept = Department::first();
        $expiredCourse = Course::create([
            'department_id' => $dept->id,
            'code' => 'OLD-999',
            'title' => 'Expired Course',
            'credit_hours' => 3.0,
            'status' => 'active',
        ]);
        $freshCourse = Course::create([
            'department_id' => $dept->id,
            'code' => 'NEW-101',
            'title' => 'Fresh Course',
            'credit_hours' => 3.0,
            'status' => 'active',
        ]);

        $binService = app(RecycleBinService::class);
        $expiredEntry = $binService->moveToRecycleBin($expiredCourse, $this->superAdmin);
        $expiredEntry->update([
            'deleted_at' => now()->subDays(15),
            'purge_after_at' => now()->subDays(5),
        ]);

        $freshEntry = $binService->moveToRecycleBin($freshCourse, $this->superAdmin);

        $this->artisan('recycle-bin:purge')->assertExitCode(0);

        $this->assertDatabaseMissing('courses', ['id' => $expiredCourse->id]);
        $this->assertDatabaseMissing('recycle_bin_entries', ['id' => $expiredEntry->id]);

        $this->assertDatabaseHas('recycle_bin_entries', ['id' => $freshEntry->id]);
    }

    public function test_all_roles_profile_edit_request_and_approval_flow(): void
    {
        // Verified faculty member requests a profile modification
        $editRes = $this->actingAs($this->faculty)
            ->post(route('profile.edit-request.submit'), [
                'edit_reason' => 'Updated office hours and contact phone number',
                'full_legal_name' => $this->faculty->name,
                'phone' => '+880-1799-887766',
                'present_address' => 'New Faculty Quarters, Tech Park',
                'room_number' => 'ENG-505',
            ]);

        $editRes->assertRedirect(route('profile.index'));

        $submission = ProfileSubmission::where('user_id', $this->faculty->id)
            ->where('submission_type', 'edit_request')
            ->latest()
            ->first();

        $this->assertNotNull($submission);
        $this->assertEquals('submitted', $submission->status);
        $this->assertEquals('faculty', $submission->profile_type);

        // Admin inspects and approves edit request
        $approveRes = $this->actingAs($this->superAdmin)
            ->post(route('admin.profile-approvals.approve', $submission), [
                'notes' => 'Verified new contact details',
            ]);

        $approveRes->assertRedirect(route('admin.profile-approvals.index'));

        $submission->refresh();
        $this->faculty->refresh();
        $this->assertEquals('approved', $submission->status);
        $this->assertEquals('+880-1799-887766', $this->faculty->phone);
        $this->assertEquals('ENG-505', $this->faculty->facultyProfile->room_number);
    }

    public function test_user_360_inspector_and_profile_approvals_all_roles_views_render(): void
    {
        $resUser = $this->actingAs($this->superAdmin)
            ->get(route('admin.users.show', $this->student));
        $resUser->assertStatus(200);
        $resUser->assertSee($this->student->name);
        $resUser->assertSee('Fee Invoices');
        $resUser->assertSee('Published Exam Results');

        $resApprovals = $this->actingAs($this->superAdmin)
            ->get(route('admin.profile-approvals.index', ['status' => 'accounts_overview']));
        $resApprovals->assertStatus(200);
        $resApprovals->assertSee($this->faculty->name);
        $resApprovals->assertSee($this->student->name);

        $resBin = $this->actingAs($this->superAdmin)
            ->get(route('admin.recycle-bin.index'));
        $resBin->assertStatus(200);
        $resBin->assertSee('Centralized Recycle Bin');
    }

    public function test_store_user_generates_unique_system_id_without_collision(): void
    {
        // Seed an existing user with numeric 12-digit sequence (even soft-deleted)
        $facultyRole = Role::where('slug', 'teacher-faculty')->first() ?? Role::first();
        $dept = Department::first();
        $desig = \App\Models\Designation::where('type', 'faculty')->first()
            ?? \App\Models\Designation::create(['title' => 'Lecturer', 'code' => 'LECT', 'type' => 'faculty', 'rank_order' => 5]);

        $y2 = date('y');
        $seededExistingId = "99{$y2}00000010";

        User::create([
            'system_id' => $seededExistingId,
            'name' => 'Existing User 10',
            'email' => 'existing10@example.com',
            'password' => bcrypt('password123'),
            'account_type' => 'faculty',
            'status' => 'active',
            'profile_completion_status' => 'uninitiated',
            'verification_status' => 'unverified',
            'department_id' => $dept?->id,
            'email_verified_at' => now(),
        ]);

        // Attempt to create a new user via storeUser
        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.users.store'), [
                'name' => 'Jannati Sagol',
                'email' => 'admin@jannat.com',
                'phone' => '01313186577',
                'date_of_birth' => '1994-06-15',
                'password' => 'Password123!',
                'account_type' => 'faculty',
                'role_id' => $facultyRole->id,
                'department_id' => $dept?->id,
                'designation_id' => $desig->id,
                'bsc_degree' => 'B.Sc. in CSE',
                'bsc_university' => 'Twin Campus University',
                'bsc_passing_year' => '2017',
                'bsc_cgpa' => '3.82',
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        // Must have created user without unique constraint violation and with hyphen-free numeric ID
        $createdUser = User::where('email', 'admin@jannat.com')->first();
        $this->assertNotNull($createdUser);
        $this->assertNotEquals($seededExistingId, $createdUser->system_id);
        $this->assertStringNotContainsString('-', $createdUser->system_id);
        $this->assertMatchesRegularExpression('/^\d{12}$/', $createdUser->system_id);
    }
}


