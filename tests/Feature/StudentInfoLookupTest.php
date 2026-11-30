<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Payment;
use App\Models\Program;
use App\Models\Result;
use App\Models\Role;
use App\Models\Room;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentInfoLookupTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $cseFaculty;
    protected User $cseStudent;
    protected User $eeeStudent;
    protected Department $cseDept;
    protected Department $eeeDept;
    protected Semester $semester;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->superAdmin = User::whereHas('roles', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
        $this->cseFaculty = User::where('email', 'dr.kamal@twincampus.edu')->first()
            ?? User::where('account_type', 'faculty')->firstOrFail();
        $this->cseStudent = User::where('account_type', 'student')->firstOrFail();
        $this->cseDept = Department::where('code', 'CSE')->first() ?? Department::firstOrFail();
        $this->semester = Semester::where('is_current', true)->firstOrFail();

        $facultyGroup = Faculty::first() ?? Faculty::create(['name' => 'Engineering', 'code' => 'ENG']);
        $this->eeeDept = Department::firstOrCreate(
            ['code' => 'EEE'],
            ['name' => 'Electrical & Electronic Engineering', 'faculty_id' => $facultyGroup->id]
        );
        $eeeProg = Program::firstOrCreate(
            ['code' => 'EEE'],
            [
                'department_id' => $this->eeeDept->id,
                'name' => 'Bachelor of Science in EEE',
                'degree_level' => 'undergraduate',
                'duration_years' => 4,
                'total_credits' => 140,
                'status' => 'active',
            ]
        );

        $studentRole = Role::where('slug', 'student')->firstOrFail();
        $this->eeeStudent = User::create([
            'system_id' => '422601600099',
            'official_id' => '422601600099',
            'name' => 'Nabil EEE Scholar',
            'email' => 'nabil.eee@twincampus.edu',
            'password' => Hash::make('password'),
            'account_type' => 'student',
            'status' => 'active',
            'department_id' => $this->eeeDept->id,
            'email_verified_at' => now(),
        ]);
        $this->eeeStudent->roles()->sync([$studentRole->id]);

        StudentProfile::create([
            'user_id' => $this->eeeStudent->id,
            'full_legal_name' => 'Nabil EEE Scholar',
            'department_id' => $this->eeeDept->id,
            'faculty_id' => $facultyGroup->id,
            'program_id' => $eeeProg->id,
            'student_category' => 'diploma',
            'academic_status' => 'regular',
            'batch' => 'Spring-2027',
            'section' => 'B',
        ]);
    }

    public function test_students_cannot_access_student_info_module(): void
    {
        $this->actingAs($this->cseStudent)
            ->get(route('student-info.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_search_all_departments_and_inspect_complete_student_info(): void
    {
        // Setup: published completed result (for CGPA & Completed Credits) + active registration + schedule + partial payment
        $course = Course::where('department_id', $this->cseDept->id)->firstOrFail();
        $section = Section::where('course_id', $course->id)->where('semester_id', $this->semester->id)->first()
            ?? Section::create([
                'course_id' => $course->id,
                'semester_id' => $this->semester->id,
                'name' => 'A',
                'capacity' => 40,
                'enrolled_count' => 1,
                'faculty_user_id' => $this->cseFaculty->id,
            ]);

        Result::create([
            'student_user_id' => $this->cseStudent->id,
            'course_id' => $course->id,
            'section_id' => $section->id,
            'semester_id' => $this->semester->id,
            'total_marks' => 84,
            'grade_point' => 4.00,
            'letter_grade' => 'A+',
            'status' => 'published',
            'published_at' => now(),
        ]);

        CourseRegistration::firstOrCreate(
            [
                'student_user_id' => $this->cseStudent->id,
                'course_id' => $course->id,
                'semester_id' => $this->semester->id,
            ],
            [
                'section_id' => $section->id,
                'status' => 'registered',
                'advisor_approved' => true,
            ]
        );

        $building = Building::first() ?? Building::create(['campus_id' => 1, 'name' => 'Academic Building', 'code' => 'AB', 'status' => 'operational']);
        $room = Room::first() ?? Room::create(['building_id' => $building->id, 'room_number' => '401', 'floor' => 4, 'capacity' => 45, 'room_type' => 'classroom']);
        ClassSchedule::firstOrCreate(
            [
                'section_id' => $section->id,
                'semester_id' => $this->semester->id,
                'day_of_week' => 'Sunday',
                'start_time' => '09:00:00',
            ],
            [
                'end_time' => '10:30:00',
                'room_id' => $room->id,
                'faculty_user_id' => $this->cseFaculty->id,
                'slot_type' => 'lecture',
            ]
        );

        $invoice = app(FinanceService::class)->syncSemesterInvoiceFromRegistrations($this->cseStudent, $this->semester);
        Payment::create([
            'payment_number' => 'PAY-TEST-INFO-01',
            'student_invoice_id' => $invoice->id,
            'student_user_id' => $this->cseStudent->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_reference' => 'TXN-INFO-01',
            'status' => 'completed',
            'payment_date' => now(),
        ]);
        $invoice->update([
            'paid_amount' => 1000.00,
            'due_amount' => max(0, (float) $invoice->payable_amount - 1000.00),
        ]);

        $lookupId = $this->cseStudent->official_id ?? $this->cseStudent->system_id;

        // Bare landing page without search params must render cleanly
        $this->actingAs($this->superAdmin)
            ->get(route('student-info.index'))
            ->assertOk()
            ->assertSee('Enter a Student ID or Name Above');

        $res = $this->actingAs($this->superAdmin)
            ->get(route('student-info.index', ['q' => $lookupId]));

        $res->assertOk()
            ->assertSee('All Departments Access')
            ->assertSee($this->cseStudent->name)
            ->assertSee($lookupId)
            ->assertSee('Total Complete Credit')
            ->assertSee('Total CGPA')
            ->assertSee('Running Semester &amp; Section', false)
            ->assertSee('Running Due / Total Payment')
            ->assertSee('Before Midterm Requirement')
            ->assertSee('Before Final Exam Requirement')
            ->assertSee($course->code)
            ->assertSee('Sunday');

        // Super Admin portal retains interactive dropdown suggestions & flexible partial search
        $this->actingAs($this->superAdmin)
            ->get(route('student-info.index'))
            ->assertOk()
            ->assertSee('tc-si-menu')
            ->assertSee($this->cseStudent->name);

        // Super Admin can ALSO search and view EEE student (Other/Diploma track) via partial or exact query
        $this->actingAs($this->superAdmin)
            ->get(route('student-info.index', ['q' => 'Nabil EEE']))
            ->assertOk()
            ->assertSee('Nabil EEE Scholar')
            ->assertSee('Other (Diploma)');
    }

    public function test_faculty_department_is_locked_and_cross_department_students_are_blocked(): void
    {
        $cseLookupId = $this->cseStudent->official_id ?? $this->cseStudent->system_id;

        // Faculty portal NEVER renders autocomplete dropdown or preloads student list
        $this->actingAs($this->cseFaculty)
            ->get(route('student-info.index'))
            ->assertOk()
            ->assertDontSee('tc-si-menu')
            ->assertDontSee($this->cseStudent->name);

        // Faculty searching by partial name or partial ID gets NO result
        $partialName = substr($this->cseStudent->name, 0, max(3, strlen($this->cseStudent->name) - 3));
        $this->actingAs($this->cseFaculty)
            ->get(route('student-info.index', ['q' => $partialName]))
            ->assertOk()
            ->assertSee('exact ID or full name')
            ->assertDontSee($cseLookupId);

        $partialId = substr((string) $cseLookupId, 0, 5);
        $this->actingAs($this->cseFaculty)
            ->get(route('student-info.index', ['q' => $partialId]))
            ->assertOk()
            ->assertSee('exact ID or full name')
            ->assertDontSee($this->cseStudent->name);

        // Faculty sees fixed department & can inspect own department student by exact ID OR exact full Name
        $res = $this->actingAs($this->cseFaculty)
            ->get(route('student-info.index', ['q' => $cseLookupId]));

        $res->assertOk()
            ->assertSee('Department Locked:')
            ->assertSee('Fixed — Not Changeable')
            ->assertSee($this->cseStudent->name);

        $this->actingAs($this->cseFaculty)
            ->get(route('student-info.index', ['q' => strtolower($this->cseStudent->name)]))
            ->assertOk()
            ->assertSee($cseLookupId);

        // Faculty searching another department student ID gets no match / restriction notice
        $this->actingAs($this->cseFaculty)
            ->get(route('student-info.index', ['q' => '422601600099']))
            ->assertOk()
            ->assertSee('was found in your department')
            ->assertDontSee('Nabil EEE Scholar');

        // Direct cross-department student_id tampering returns 403 Forbidden
        $this->actingAs($this->cseFaculty)
            ->get(route('student-info.index', ['student_id' => $this->eeeStudent->id]))
            ->assertForbidden();
    }
}
