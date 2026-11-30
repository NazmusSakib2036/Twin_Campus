<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Faculty;
use App\Models\FacultyProfile;
use App\Models\Program;
use App\Models\Role;
use App\Models\StudentProfile;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ProfileApprovalService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $studentUser;
    protected Department $dept;
    protected Program $prog;

    protected function setUp(): void
    {
        parent::setUp();

        SystemSetting::firstOrCreate(['key' => 'profile_correction_limit'], ['value' => '1', 'group' => 'profile_workflow']);
        SystemSetting::firstOrCreate(['key' => 'university_code'], ['value' => 'TC', 'group' => 'general']);
        SystemSetting::firstOrCreate(['key' => 'current_academic_year'], ['value' => '2027', 'group' => 'general']);

        $adminRole = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Administrator', 'is_system' => true]);
        $studentRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student', 'is_system' => true]);

        $faculty = Faculty::create(['name' => 'Faculty of Engineering', 'code' => 'ENG']);
        $this->dept = Department::create(['faculty_id' => $faculty->id, 'name' => 'Computer Science', 'code' => 'CSE']);
        $this->prog = Program::create(['department_id' => $this->dept->id, 'name' => 'BSc in CSE', 'code' => 'BCSE', 'degree_level' => 'undergraduate', 'total_credits_required' => 140]);

        $this->adminUser = User::create([
            'system_id' => 'USR-2027-ADM1',
            'name' => 'Admin Controller',
            'email' => 'admin@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'admin',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $this->adminUser->roles()->sync([$adminRole->id]);

        $this->studentUser = User::create([
            'system_id' => 'USR-2027-STU1',
            'name' => 'Tariq Al-Bari',
            'email' => 'tariq@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'student',
            'status' => 'active',
            'profile_completion_status' => 'uninitiated',
            'verification_status' => 'unverified',
            'department_id' => $this->dept->id,
        ]);
        $this->studentUser->roles()->sync([$studentRole->id]);
    }

    /**
     * Initial profile submission transitions status to 'submitted'.
     */
    public function test_initial_profile_submission_transitions_status_to_submitted(): void
    {
        $service = app(ProfileApprovalService::class);

        $profileData = [
            'department_id' => $this->dept->id,
            'program_id' => $this->prog->id,
            'father_name' => 'Abdul Bari',
            'mother_name' => 'Fatema Begum',
            'present_address' => 'House 12, Road 4, Dhanmondi, Dhaka',
            'permanent_address' => 'House 12, Road 4, Dhanmondi, Dhaka',
            'date_of_birth' => '2004-05-15',
            'blood_group' => 'B+',
            'emergency_contact' => '+8801711000000',
        ];

        $submission = $service->submitProfile($this->studentUser, $profileData);

        $this->assertEquals('submitted', $submission->status);
        $this->assertEquals(1, $submission->submission_number);
        $this->assertEquals(0, $submission->correction_count);

        $this->studentUser->refresh();
        $this->assertEquals('submitted', $this->studentUser->profile_completion_status);
        $this->assertEquals('pending', $this->studentUser->verification_status);

        // Official ID must NOT be assigned yet
        $this->assertNull($this->studentUser->official_id);
    }

    /**
     * Resubmission is strictly blocked while profile is under review.
     */
    public function test_resubmission_is_blocked_while_submission_is_under_review(): void
    {
        $service = app(ProfileApprovalService::class);

        $profileData = [
            'department_id' => $this->dept->id,
            'program_id' => $this->prog->id,
            'father_name' => 'Abdul Bari',
            'mother_name' => 'Fatema Begum',
        ];

        $service->submitProfile($this->studentUser, $profileData);

        // Attempting to submit again while pending must throw an Exception
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('You already have a profile submission under review.');

        $service->submitProfile($this->studentUser, $profileData);
    }

    /**
     * Correction request updates status to 'correction_required' and increments count.
     */
    public function test_correction_request_updates_status_and_enforces_limit(): void
    {
        $service = app(ProfileApprovalService::class);

        $profileData = [
            'department_id' => $this->dept->id,
            'program_id' => $this->prog->id,
            'father_name' => 'Abdul Bari',
        ];

        $submission = $service->submitProfile($this->studentUser, $profileData);

        // Admin requests correction
        $correction = $service->requestCorrection(
            $submission,
            $this->adminUser,
            ['father_name' => 'Provide full legal name on certificate'],
            'Please update father legal name as shown on HSC transcript.'
        );

        $this->assertNotNull($correction);
        $this->assertNull($correction->resolved_at);
        $this->assertEquals('correction_required', $submission->fresh()->status);

        $this->studentUser->refresh();
        $this->assertEquals('correction_required', $this->studentUser->profile_completion_status);

        // Student resubmits with correction
        $correctedData = array_merge($profileData, ['father_name' => 'Abdul Bari Chowdhury']);
        $newSubmission = $service->submitProfile($this->studentUser, $correctedData);

        $this->assertEquals(2, $newSubmission->submission_number);
        $this->assertEquals(1, $newSubmission->correction_count);

        // Now max correction limit (1) has been utilized. Admin attempting another correction must fail!
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('User has already utilized all (1) permitted correction cycles.');

        $service->requestCorrection(
            $newSubmission,
            $this->adminUser,
            ['father_name' => 'Still incomplete'],
            'Second correction attempt not permitted by institutional policy.'
        );
    }

    /**
     * Profile approval permanently locks the profile and generates official identity.
     */
    public function test_profile_approval_permanently_locks_profile(): void
    {
        $service = app(ProfileApprovalService::class);

        $profileData = [
            'department_id' => $this->dept->id,
            'program_id' => $this->prog->id,
            'father_name' => 'Abdul Bari',
            'mother_name' => 'Fatema Begum',
        ];

        $submission = $service->submitProfile($this->studentUser, $profileData);

        // Admin approves profile
        $identityRecord = $service->approveProfile($submission, $this->adminUser, 'All credentials verified.');

        $this->studentUser->refresh();
        $this->assertEquals('approved', $this->studentUser->profile_completion_status);
        $this->assertEquals('verified', $this->studentUser->verification_status);
        $this->assertNotNull($this->studentUser->official_id);
        $this->assertEquals($identityRecord->official_id, $this->studentUser->official_id);

        // Active profile is locked
        $activeProfile = $this->studentUser->active_profile;
        $this->assertTrue((bool) $activeProfile->is_locked);

        // Any attempt to resubmit or edit after approval must be rejected
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Profile is permanently locked and verified.');

        $service->submitProfile($this->studentUser, $profileData);
    }

    /**
     * Clicking topbar popup notifications works cleanly across all roles and marks them read without broken root paths.
     */
    public function test_popup_notifications_route_through_notifications_open_for_all_roles(): void
    {
        $approvedNotif = \App\Models\Notification::create([
            'user_id' => $this->studentUser->id,
            'title' => 'Profile Approved & Official ID Issued!',
            'message' => 'Your Digital ID Card is now active.',
            'link' => '/digital-id',
            'type' => 'success',
            'is_read' => false,
        ]);

        $submittedNotif = \App\Models\Notification::create([
            'user_id' => $this->adminUser->id,
            'title' => 'Profile Submitted for Verification',
            'message' => 'Queued for review.',
            'link' => '/profile',
            'type' => 'info',
            'is_read' => false,
        ]);

        // Topbar renders notifications.open route instead of raw root-relative '/digital-id'
        $this->actingAs($this->studentUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('notifications.open', $approvedNotif), false)
            ->assertDontSee('href="/digital-id"', false);

        // Clicking notification marks it read and redirects cleanly to digital-id
        $this->actingAs($this->studentUser)
            ->get(route('notifications.open', $approvedNotif))
            ->assertRedirect(url('digital-id'));

        $this->assertTrue((bool) $approvedNotif->fresh()->is_read);
        $this->assertNotNull($approvedNotif->fresh()->read_at);

        // Admin / other roles clicking their own notification redirect cleanly to profile
        $this->actingAs($this->adminUser)
            ->get(route('notifications.open', $submittedNotif))
            ->assertRedirect(url('profile'));

        // Cross-user access to another user's notification is forbidden
        $this->actingAs($this->adminUser)
            ->get(route('notifications.open', $approvedNotif))
            ->assertForbidden();
    }
}
