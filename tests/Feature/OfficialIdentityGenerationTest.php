<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\DigitalIdCard;
use App\Models\Faculty;
use App\Models\IdentityVerificationToken;
use App\Models\OfficialIdentityRecord;
use App\Models\Program;
use App\Models\Role;
use App\Models\StudentProfile;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\OfficialIdentityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OfficialIdentityGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected Department $dept;
    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        SystemSetting::firstOrCreate(['key' => 'academic_year'], ['value' => '2027', 'group' => 'general']);
        SystemSetting::firstOrCreate(['key' => 'university_code'], ['value' => 'TC', 'group' => 'general']);

        Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student', 'is_system' => true]);
        Role::firstOrCreate(['slug' => 'faculty'], ['name' => 'Faculty', 'is_system' => true]);

        $faculty = Faculty::create(['name' => 'Faculty of Science & Engineering', 'code' => 'FSE']);
        $this->dept = Department::create(['faculty_id' => $faculty->id, 'name' => 'Computer Science & Engineering', 'code' => 'CSE']);

        $this->adminUser = User::create([
            'system_id' => 'USR-2027-ADM9',
            'name' => 'Registrar Officer',
            'email' => 'registrar@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'admin',
            'status' => 'active',
        ]);
    }

    /**
     * Official ID is strictly NOT assigned to unapproved accounts.
     */
    public function test_official_id_is_not_generated_before_approval(): void
    {
        $student = User::create([
            'system_id' => 'USR-2027-STU9',
            'name' => 'Unapproved Student',
            'email' => 'unapproved@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'student',
            'status' => 'active',
            'profile_completion_status' => 'uninitiated',
            'verification_status' => 'unverified',
        ]);

        $this->assertNull($student->official_id);
        $this->assertNull($student->officialIdentityRecord);
        $this->assertNull($student->digitalIdCard);
    }

    /**
     * Sequential generation follows standard pattern TC-STU-YYYY-DEPT-XXXX without gaps or duplicates.
     */
    public function test_official_id_generation_is_strictly_sequential_and_unique(): void
    {
        $service = app(OfficialIdentityService::class);

        $student1 = User::create([
            'system_id' => 'USR-2027-STU10',
            'name' => 'Student Ten',
            'email' => 'stu10@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'student',
            'status' => 'active',
            'department_id' => $this->dept->id,
        ]);
        StudentProfile::create([
            'user_id' => $student1->id,
            'full_legal_name' => 'Student Ten Legal',
            'department_id' => $this->dept->id,
        ]);

        $student2 = User::create([
            'system_id' => 'USR-2027-STU11',
            'name' => 'Student Eleven',
            'email' => 'stu11@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'student',
            'status' => 'active',
            'department_id' => $this->dept->id,
        ]);
        StudentProfile::create([
            'user_id' => $student2->id,
            'full_legal_name' => 'Student Eleven Legal',
            'department_id' => $this->dept->id,
        ]);

        $idRecord1 = $service->generateOfficialId($student1, $this->adminUser);
        $idRecord2 = $service->generateOfficialId($student2, $this->adminUser);

        $y2 = date('y');
        $this->assertEquals("41{$y2}01010001", $idRecord1->official_id);
        $this->assertEquals("41{$y2}01010002", $idRecord2->official_id);
        $this->assertStringNotContainsString('-', $idRecord1->official_id);
        $this->assertMatchesRegularExpression('/^\d{12}$/', $idRecord1->official_id);

        // Verify immutability: calling generateOfficialId again returns identical record
        $recheck = $service->generateOfficialId($student1->fresh(), $this->adminUser);
        $this->assertEquals($idRecord1->official_id, $recheck->official_id);

        $student1->refresh();
        $student2->refresh();
        $this->assertEquals("41{$y2}01010001", $student1->official_id);
        $this->assertEquals("41{$y2}01010002", $student2->official_id);
        $this->assertEquals($student1->official_id, $student1->system_id);
    }

    /**
     * Digital ID card and QR verification token are automatically generated on approval.
     */
    public function test_digital_id_card_and_qr_token_are_generated(): void
    {
        $service = app(OfficialIdentityService::class);

        $student = User::create([
            'system_id' => 'USR-2027-STU12',
            'name' => 'Digital Card Student',
            'email' => 'digital@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'student',
            'status' => 'active',
            'department_id' => $this->dept->id,
        ]);
        StudentProfile::create([
            'user_id' => $student->id,
            'full_legal_name' => 'Digital Card Legal',
            'department_id' => $this->dept->id,
        ]);

        $idRecord = $service->generateOfficialId($student, $this->adminUser);

        $digitalCard = DigitalIdCard::where('user_id', $student->id)->first();
        $this->assertNotNull($digitalCard);
        $this->assertEquals($idRecord->official_id, $digitalCard->official_id);
        $this->assertTrue((bool) $digitalCard->is_active);
        $this->assertNotEmpty($digitalCard->qr_token);

        // Verification token must exist
        $tokenRecord = IdentityVerificationToken::where('token', $digitalCard->qr_token)->first();
        $this->assertNotNull($tokenRecord);
        $this->assertEquals($student->id, $tokenRecord->user_id);

        // Test public verification route
        $response = $this->get('/verify-id/' . $digitalCard->qr_token);
        $response->assertStatus(200);
        $response->assertSee($idRecord->official_id);
        $response->assertSee($student->name);
    }
}

