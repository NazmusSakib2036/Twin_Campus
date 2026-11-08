<?php

namespace Tests\Feature;

use App\Models\DigitalIdCard;
use App\Models\OfficialIdentityRecord;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RouteSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $student;
    protected User $faculty;
    protected DigitalIdCard $digitalCard;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Administrator', 'is_system' => true]);
        $studentRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student', 'is_system' => true]);
        $facultyRole = Role::firstOrCreate(['slug' => 'faculty'], ['name' => 'Faculty', 'is_system' => true]);

        $campus = \App\Models\Campus::create(['name' => 'Main Campus', 'code' => 'MAIN', 'is_main' => true]);
        $session = \App\Models\AcademicSession::create(['name' => '2026-2027', 'year' => 2027, 'is_current' => true]);
        $semester = \App\Models\Semester::create([
            'academic_session_id' => $session->id,
            'name' => 'Spring 2027',
            'term' => 'spring',
            'is_current' => true,
            'start_date' => '2027-01-01',
            'end_date' => '2027-06-30',
        ]);

        $this->admin = User::create([
            'system_id' => 'USR-2027-ADM0',
            'name' => 'System SuperAdmin',
            'email' => 'superadmin.smoke@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'admin',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $this->admin->roles()->sync([$adminRole->id]);

        $this->student = User::create([
            'system_id' => 'USR-2027-STU0',
            'name' => 'Verified Student Persona',
            'email' => 'student.smoke@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'student',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
            'official_id' => 'TC-STU-2027-CSE-0001',
        ]);
        $this->student->roles()->sync([$studentRole->id]);

        $this->faculty = User::create([
            'system_id' => 'USR-2027-FAC0',
            'name' => 'Faculty Professor Persona',
            'email' => 'faculty.smoke@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'faculty',
            'status' => 'active',
            'profile_completion_status' => 'approved',
            'verification_status' => 'verified',
            'official_id' => 'TC-TCH-2027-CSE-0001',
        ]);
        $this->faculty->roles()->sync([$facultyRole->id]);

        $this->digitalCard = DigitalIdCard::create([
            'user_id' => $this->student->id,
            'official_id' => 'TC-STU-2027-CSE-0001',
            'card_uuid' => 'smoke-test-uuid',
            'qr_token' => 'smoke-test-token-12345',
            'issue_date' => now(),
            'expiry_date' => now()->addYears(4),
            'card_type' => 'student',
            'is_active' => true,
        ]);
    }

    /**
     * Test Admin views render HTTP 200.
     */
    public function test_admin_dashboard_and_modules_render_ok(): void
    {
        $routes = [
            '/dashboard',
            '/admin/profile-approvals',
            '/admin/users',
            '/admin/admissions',
            '/admin/academics',
            '/admin/facilities',
            '/admin/intelligence',
            '/admin/settings',
            '/search?q=computer',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($this->admin)->get($route);
            $response->assertStatus(200);
        }
    }

    /**
     * Test Student views render HTTP 200.
     */
    public function test_student_dashboard_and_modules_render_ok(): void
    {
        $routes = [
            '/dashboard',
            '/profile',
            '/digital-id',
            '/face-auth',
            '/routine',
            '/attendance',
            '/courses',
            '/examinations',
            '/finance',
            '/transcript',
            '/digital-twin',
            '/support',
            '/notices',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($this->student)->get($route);
            $response->assertStatus(200);
        }
    }

    /**
     * Test Faculty views render HTTP 200.
     */
    public function test_faculty_views_render_ok(): void
    {
        $routes = [
            '/dashboard',
            '/routine',
            '/attendance',
            '/digital-twin',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($this->faculty)->get($route);
            $response->assertStatus(200);
        }
    }

    /**
     * Test unauthenticated access is protected.
     */
    public function test_protected_routes_redirect_unauthenticated_guests(): void
    {
        $protectedRoutes = [
            '/dashboard',
            '/admin/users',
            '/profile',
            '/digital-id',
            '/finance',
        ];

        foreach ($protectedRoutes as $route) {
            $response = $this->get($route);
            $response->assertRedirect('/login');
        }
    }
}
