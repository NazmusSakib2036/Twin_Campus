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
            '/admin/admissions/create',
            '/apply',
            '/apply/track',
            '/admin/academics',
            '/admin/settings',
            '/routine',
            '/courses',
            '/examinations',
            '/finance',
            '/search?q=computer',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($this->admin)->get($route);
            $response->assertStatus(200);
        }

        // Verify Super Admin sees institutional oversight views instead of student personal workflows
        $this->actingAs($this->admin)->get('/courses')
            ->assertOk()
            ->assertSee('Student Enrollment Oversight')
            ->assertDontSee('My Registered Courses');

        $this->actingAs($this->admin)->get('/finance')
            ->assertOk()
            ->assertSee('Daily Payment Collection Log')
            ->assertSee('Student Fee Status')
            ->assertDontSee('Student Tuition & Financial Account');

        $this->actingAs($this->admin)->get('/examinations')
            ->assertOk()
            ->assertSee('Student Cumulative Results');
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
            '/courses',
            '/examinations',
            '/finance',
            '/transcript',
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
            '/faculty/results',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($this->faculty)->get($route);
            $response->assertStatus(200);
        }
    }

    /**
     * Test removed sections are no longer accessible or rendered in navigation/dashboards.
     */
    public function test_removed_digital_twin_and_tickets_sections_are_absent(): void
    {
        $this->actingAs($this->admin)->get('/digital-twin')->assertStatus(404);
        $this->actingAs($this->student)->get('/digital-twin')->assertStatus(404);
        $this->actingAs($this->student)->get('/support')->assertStatus(404);
        $this->actingAs($this->admin)->get('/support')->assertStatus(404);
        $this->actingAs($this->admin)->get('/attendance')->assertStatus(404);
        $this->actingAs($this->student)->get('/attendance')->assertStatus(404);
        $this->actingAs($this->faculty)->get('/attendance')->assertStatus(404);
        $this->actingAs($this->admin)->get('/admin/facilities')->assertStatus(404);
        $this->actingAs($this->admin)->get('/admin/intelligence')->assertStatus(404);

        foreach ([$this->admin, $this->student, $this->faculty] as $actor) {
            $dash = $this->actingAs($actor)->get('/dashboard');
            $dash->assertStatus(200);
            $dash->assertDontSee('Digital Twin Campus');
            $dash->assertDontSee('Tickets & Grievances');
            $dash->assertDontSee('2D Digital Twin');
            $dash->assertDontSee('Attendance Portal');
            $dash->assertDontSee('Attendance Manager');
            $dash->assertDontSee('Attendance Monitor');
            $dash->assertDontSee('Campus Facilities');
            $dash->assertDontSee('>Student Intelligence<', false);
            $dash->assertDontSee('admin/facilities');
            $dash->assertDontSee('admin/intelligence');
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
