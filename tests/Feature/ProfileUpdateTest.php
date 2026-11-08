<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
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

        $faculty = Faculty::create(['name' => 'Faculty of Engineering', 'code' => 'ENG', 'status' => 'active']);
        $this->dept = Department::create(['faculty_id' => $faculty->id, 'name' => 'Computer Science', 'code' => 'CSE', 'status' => 'active']);
        $this->prog = Program::create(['department_id' => $this->dept->id, 'name' => 'BSc in CSE', 'code' => 'BCSE', 'degree_level' => 'undergraduate', 'total_credits_required' => 140, 'status' => 'active']);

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

        $this->studentUser = User::create([
            'system_id' => 'USR-2027-STU1',
            'name' => 'Nusrat Jahan',
            'email' => 'student.pending@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'student',
            'status' => 'active',
            'profile_completion_status' => 'draft',
            'verification_status' => 'unverified',
        ]);
        $this->studentUser->roles()->attach($studentRole);
    }

    public function test_admin_can_update_profile_with_nid_dob_and_documents_directly(): void
    {
        $photo = UploadedFile::fake()->image('avatar.jpg', 200, 200);

        $response = $this->actingAs($this->adminUser)->post(route('profile.submit'), [
            'full_legal_name' => 'Dr. Shamsul Alam Updated',
            'date_of_birth' => '1975-08-15',
            'gender' => 'male',
            'blood_group' => 'O+',
            'national_id' => '19752691234567890',
            'phone' => '+880-1711-000001',
            'emergency_contact' => '+880-1711-990011',
            'present_address' => 'Plot 12, Road 5, Dhanmondi R/A, Dhaka',
            'permanent_address' => 'Village: Joypur, Upazila: Feni Sadar, Feni',
            'duties_description' => 'Chief Executive & System Administration',
            'photo_document' => $photo,
        ]);

        $response->assertRedirect(route('profile.index'));
        $response->assertSessionHas('success');

        $this->adminUser->refresh();
        $this->assertEquals('Dr. Shamsul Alam Updated', $this->adminUser->name);
        $this->assertNotNull($this->adminUser->staffProfile);
        $this->assertEquals('19752691234567890', $this->adminUser->staffProfile->national_id);
        $this->assertEquals('O+', $this->adminUser->staffProfile->blood_group);
        $this->assertEquals('1975-08-15', $this->adminUser->staffProfile->date_of_birth->format('Y-m-d'));
        $this->assertNotNull($this->adminUser->avatar_url);

        // Verify profile view renders the NID and DOB
        $viewResponse = $this->actingAs($this->adminUser)->get(route('profile.index'));
        $viewResponse->assertOk();
        $viewResponse->assertSee('19752691234567890');
        $viewResponse->assertSee('August 15, 1975');
        $viewResponse->assertSee('O+');
        $viewResponse->assertSee('Plot 12, Road 5, Dhanmondi R/A, Dhaka');
    }

    public function test_student_submits_profile_with_nid_and_guardian_details(): void
    {
        $response = $this->actingAs($this->studentUser)->post(route('profile.submit'), [
            'full_legal_name' => 'Nusrat Jahan Testing',
            'date_of_birth' => '2005-02-14',
            'gender' => 'female',
            'blood_group' => 'A+',
            'national_id' => '20052691234567896',
            'phone' => '+880-1811-000102',
            'emergency_contact' => '+880-1911-334455',
            'present_address' => 'House 42, Road 7, Dhanmondi, Dhaka',
            'permanent_address' => 'Village: Sonapur, Noakhali',
            'department_id' => $this->dept->id,
            'program_id' => $this->prog->id,
            'guardian_name' => 'Jahangir Alam',
            'guardian_phone' => '+880-1911-334455',
            'guardian_relationship' => 'Father',
            'student_category' => 'regular',
            'father_name' => 'Jahangir Alam',
            'mother_name' => 'Farida Yasmin',
        ]);

        $response->assertRedirect(route('profile.index'));
        $this->studentUser->refresh();

        $this->assertEquals('Nusrat Jahan Testing', $this->studentUser->name);
        $this->assertNotNull($this->studentUser->studentProfile);
        $this->assertEquals('20052691234567896', $this->studentUser->studentProfile->national_id);
        $this->assertEquals('Jahangir Alam', $this->studentUser->studentProfile->guardian_name);
        $this->assertEquals('Farida Yasmin', $this->studentUser->studentProfile->mother_name);
        $this->assertEquals('2005-02-14', $this->studentUser->studentProfile->date_of_birth->format('Y-m-d'));
    }
}
