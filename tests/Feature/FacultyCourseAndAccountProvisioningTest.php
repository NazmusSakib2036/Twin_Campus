<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Faculty;
use App\Models\FacultyCourseAssignment;
use App\Models\Role;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FacultyCourseAndAccountProvisioningTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $deptHead;
    protected User $faculty;
    protected User $otherDeptFaculty;
    protected User $student;
    protected Department $cseDept;
    protected Department $eeeDept;
    protected Semester $semester;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->superAdmin = User::whereHas('roles', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
        $this->deptHead = User::whereHas('roles', fn ($q) => $q->where('slug', 'department-head'))->firstOrFail();
        $this->faculty = User::where('email', 'dr.kamal@twincampus.edu')->first()
            ?? User::where('account_type', 'faculty')->where('id', '!=', $this->deptHead->id)->firstOrFail();
        $this->student = User::where('account_type', 'student')->firstOrFail();
        $this->cseDept = Department::where('code', 'CSE')->first() ?? Department::firstOrFail();
        $this->semester = Semester::where('is_current', true)->firstOrFail();

        $facultyGroup = Faculty::first() ?? Faculty::create(['name' => 'Engineering', 'code' => 'ENG']);
        $this->eeeDept = Department::firstOrCreate(
            ['code' => 'EEE'],
            ['name' => 'Electrical & Electronic Engineering', 'faculty_id' => $facultyGroup->id]
        );

        $facRole = Role::where('slug', 'teacher-faculty')->firstOrFail();
        $this->otherDeptFaculty = User::create([
            'system_id' => User::generateUniqueSystemId(null, '20'),
            'name' => 'Dr. EEE Scholar',
            'email' => 'eee.faculty@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'faculty',
            'status' => 'active',
            'department_id' => $this->eeeDept->id,
            'email_verified_at' => now(),
        ]);
        $this->otherDeptFaculty->roles()->sync([$facRole->id]);
    }

    public function test_obsolete_roles_and_alumni_account_type_are_removed_everywhere(): void
    {
        $obsolete = ['auditor', 'librarian', 'alumni', 'university-administrator', 'hr-manager'];
        foreach ($obsolete as $slug) {
            $this->assertNull(Role::where('slug', $slug)->first(), "Obsolete role '{$slug}' should not exist.");
        }

        $this->actingAs($this->superAdmin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('Alumni Network')
            ->assertDontSee('Auditor')
            ->assertDontSee('Librarian')
            ->assertDontSee('HR Manager')
            ->assertDontSee('University Administrator')
            ->assertSee(route('admin.users.create'));

        $this->actingAs($this->superAdmin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertDontSee('University Administrator')
            ->assertDontSee('HR Manager')
            ->assertDontSee('Librarian')
            ->assertDontSee('Auditor')
            ->assertDontSee('Initial Course Allocation')
            ->assertDontSee('<option value="alumni"', false);

        $studentRole = Role::where('slug', 'student')->firstOrFail();
        $this->actingAs($this->superAdmin)
            ->post(route('admin.users.store'), [
                'name' => 'Old Alumni',
                'email' => 'old.alumni@twincampus.edu',
                'account_type' => 'alumni',
                'role_id' => $studentRole->id,
            ])
            ->assertSessionHasErrors('account_type');
    }

    public function test_faculty_account_provisioning_requires_bsc_and_auto_sets_dob_password(): void
    {
        $facRole = Role::where('slug', 'teacher-faculty')->firstOrFail();
        $desig = Designation::where('type', 'faculty')->firstOrFail();
        $course = Course::where('department_id', $this->cseDept->id)->firstOrFail();

        // Missing B.Sc. university, passing year, CGPA, designation, and DOB must fail validation
        $this->actingAs($this->superAdmin)
            ->post(route('admin.users.store'), [
                'provisioning_form' => '1',
                'name' => 'Dr. Incomplete Faculty',
                'email' => 'incomplete.fac@twincampus.edu',
                'phone' => '01711223344',
                'account_type' => 'faculty',
                'role_id' => $facRole->id,
                'department_id' => $this->cseDept->id,
            ])
            ->assertSessionHasErrors([
                'date_of_birth',
                'designation_id',
                'bsc_university',
                'bsc_passing_year',
                'bsc_cgpa',
            ]);

        // Valid Faculty submission with required B.Sc., optional M.Sc./Ph.D., and initial course
        $res = $this->actingAs($this->superAdmin)
            ->post(route('admin.users.store'), [
                'provisioning_form' => '1',
                'auto_dob_password' => '1',
                'name' => 'Dr. Nusrat Jahan',
                'email' => 'nusrat.jahan@twincampus.edu',
                'phone' => '+8801755667788',
                'date_of_birth' => '1991-08-23',
                'account_type' => 'faculty',
                'role_id' => $facRole->id,
                'department_id' => $this->cseDept->id,
                'designation_id' => $desig->id,
                'specialization' => 'Natural Language Processing',
                'experience_years' => 6,
                'publications_count' => 14,
                'room_number' => 'ENG-410',
                'office_hours' => 'Sun & Tue 10:00 AM - 12:00 PM',
                'bsc_degree' => 'B.Sc. in CSE',
                'bsc_university' => 'BUET',
                'bsc_passing_year' => '2014',
                'bsc_cgpa' => '3.91',
                'msc_degree' => 'M.Sc. in Computer Science',
                'msc_university' => 'University of Dhaka',
                'msc_passing_year' => '2017',
                'msc_cgpa' => '3.95',
                'phd_degree' => 'Ph.D. in AI',
                'phd_university' => 'National University of Singapore',
                'phd_passing_year' => '2022',
                'phd_status' => 'Awarded',
            ]);

        $res->assertRedirect(route('admin.users.index'));
        $res->assertSessionHas('new_user_access', fn ($data) =>
            $data['password'] === '23081991'
            && $data['name'] === 'Dr. Nusrat Jahan'
        );

        $created = User::where('email', 'nusrat.jahan@twincampus.edu')->firstOrFail();
        $this->assertTrue(Hash::check('23081991', $created->password));
        $this->assertNotNull($created->facultyProfile);
        $this->assertEquals('BUET', $created->facultyProfile->bsc_university);
        $this->assertEquals('2014', $created->facultyProfile->bsc_passing_year);
        $this->assertEquals('3.91', $created->facultyProfile->bsc_cgpa);
        $this->assertEquals('University of Dhaka', $created->facultyProfile->msc_university);
        $this->assertEquals('National University of Singapore', $created->facultyProfile->phd_university);

        // Verify structured qualifications render on Inspector show page
        $this->actingAs($this->superAdmin)
            ->get(route('admin.users.show', $created))
            ->assertOk()
            ->assertSee('BUET')
            ->assertSee('University of Dhaka')
            ->assertSee('National University of Singapore');
    }

    public function test_staff_and_admin_provisioning_store_optional_qualifications_and_dob_password(): void
    {
        $staffRole = Role::where('slug', 'staff')->firstOrFail();
        $staffDesig = Designation::where('type', 'staff')->firstOrFail();

        $res = $this->actingAs($this->superAdmin)
            ->post(route('admin.users.store'), [
                'provisioning_form' => '1',
                'auto_dob_password' => '1',
                'name' => 'Rakib Hasan Staff',
                'email' => 'rakib.staff@twincampus.edu',
                'phone' => '+8801911002233',
                'date_of_birth' => '1996-03-09',
                'account_type' => 'staff',
                'role_id' => $staffRole->id,
                'designation_id' => $staffDesig->id,
                'shift' => 'Day (08:30 AM - 05:00 PM)',
                'office_desk' => 'Accounts Counter 1',
                'staff_ssc_board' => 'Dhaka Board',
                'staff_ssc_year' => '2012',
                'staff_ssc_gpa' => '4.88',
                'staff_hsc_board' => 'BTEB Diploma',
                'staff_hsc_year' => '2016',
                'staff_hsc_gpa' => '3.75',
                'staff_skills' => 'Tally ERP, Payroll Systems',
            ]);

        $res->assertRedirect(route('admin.users.index'));
        $staffUser = User::where('email', 'rakib.staff@twincampus.edu')->firstOrFail();
        $this->assertTrue(Hash::check('09031996', $staffUser->password));
        $this->assertEquals('Dhaka Board', $staffUser->staffProfile->education_qualifications['ssc']['board_or_school']);
        $this->assertEquals('BTEB Diploma', $staffUser->staffProfile->education_qualifications['hsc_or_diploma']['board_or_institute']);
    }

    public function test_faculty_course_allocation_is_restricted_to_super_admin_and_department_head(): void
    {
        $course = Course::where('department_id', $this->cseDept->id)->firstOrFail();

        // Unauthorized roles must get 403
        $this->actingAs($this->faculty)
            ->get(route('admin.faculty-courses.index'))
            ->assertForbidden();

        $this->actingAs($this->student)
            ->get(route('admin.faculty-courses.index'))
            ->assertForbidden();

        $this->actingAs($this->faculty)
            ->post(route('admin.faculty-courses.store'), [
                'faculty_user_id' => $this->faculty->id,
                'course_id' => $course->id,
                'semester_id' => $this->semester->id,
                'role_type' => 'primary',
            ])
            ->assertForbidden();

        // Department Head can assign CSE courses to CSE faculty
        $dhRes = $this->actingAs($this->deptHead)
            ->post(route('admin.faculty-courses.store'), [
                'faculty_user_id' => $this->faculty->id,
                'course_id' => $course->id,
                'semester_id' => $this->semester->id,
                'section_label' => 'B',
                'role_type' => 'primary',
                'sync_section' => '1',
            ]);

        $dhRes->assertRedirect();
        $dhRes->assertSessionHas('success');

        $assignment = FacultyCourseAssignment::where('faculty_user_id', $this->faculty->id)
            ->where('course_id', $course->id)
            ->where('semester_id', $this->semester->id)
            ->firstOrFail();
        $this->assertEquals('B', $assignment->section_label);

        // Department Head CANNOT assign another department's course to another department's faculty
        $otherCourse = Course::where('department_id', $this->eeeDept->id)->first()
            ?? Course::create([
                'department_id' => $this->eeeDept->id,
                'code' => 'EEE 9901',
                'title' => 'Advanced Circuit Theory',
                'credit_hours' => 3.0,
                'lecture_hours' => 3.0,
                'lab_hours' => 0.0,
                'course_type' => 'core',
                'status' => 'active',
            ]);

        $this->actingAs($this->deptHead)
            ->post(route('admin.faculty-courses.store'), [
                'faculty_user_id' => $this->otherDeptFaculty->id,
                'course_id' => $otherCourse->id,
                'semester_id' => $this->semester->id,
                'role_type' => 'primary',
            ])
            ->assertSessionHas('error');

        // Super Admin CANNOT assign another department's course to CSE faculty (Strict Same-Department Policy)
        $this->actingAs($this->superAdmin)
            ->post(route('admin.faculty-courses.store'), [
                'faculty_user_id' => $this->faculty->id,
                'course_id' => $otherCourse->id,
                'semester_id' => $this->semester->id,
                'role_type' => 'primary',
            ])
            ->assertSessionHas('error');

        $this->actingAs($this->superAdmin)
            ->post(route('admin.faculty-courses.store-bulk'), [
                'faculty_user_id' => $this->faculty->id,
                'semester_id' => $this->semester->id,
                'course_ids' => [$otherCourse->id],
                'role_type' => 'primary',
            ])
            ->assertSessionHas('error');

        // Super Admin CAN assign EEE course to EEE faculty (matching department)
        $this->actingAs($this->superAdmin)
            ->post(route('admin.faculty-courses.store-bulk'), [
                'faculty_user_id' => $this->otherDeptFaculty->id,
                'semester_id' => $this->semester->id,
                'course_ids' => [$otherCourse->id],
                'section_label' => 'A',
                'role_type' => 'primary',
                'sync_section' => '1',
            ])
            ->assertSessionHas('success');

        // Verify Faculty Course Allocation page renders Step 1 Dept Filter, Course & Dept Faculty selectors
        $this->actingAs($this->superAdmin)
            ->get(route('admin.faculty-courses.index'))
            ->assertOk()
            ->assertSee('Step 1: Filter by Department')
            ->assertSee('Select Course')
            ->assertSee('Select Department Faculty');

        $this->assertDatabaseHas('faculty_course_assignments', [
            'faculty_user_id' => $this->otherDeptFaculty->id,
            'course_id' => $otherCourse->id,
        ]);

        // Assigned Faculty sees their assigned course on Assigned Courses page and Gradebook
        $this->actingAs($this->faculty)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('Department &amp; Admin Allocated Courses', false)
            ->assertSee($course->code)
            ->assertSee($this->deptHead->name);

        $this->actingAs($this->faculty)
            ->get(route('faculty.results.index'))
            ->assertOk()
            ->assertSee($course->code);
    }
}
