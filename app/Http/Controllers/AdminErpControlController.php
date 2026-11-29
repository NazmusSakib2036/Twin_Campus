<?php

namespace App\Http\Controllers;

use App\Models\CostPackage;
use App\Models\Course;
use App\Models\Curriculum;
use App\Models\Program;
use App\Models\Room;
use App\Models\Scholarship;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StudentProfile;
use App\Models\StudentSemesterRegistration;
use App\Models\StudentWaiver;
use App\Models\User;
use App\Services\FinanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminErpControlController extends Controller
{
    public function __construct(
        protected FinanceService $financeService
    ) {}

    /**
     * Super Admin Student ERP Master Control Center (/admin/erp-controls)
     */
    public function index(Request $request)
    {
        $semesters = Semester::orderByDesc('start_date')->get();
        $selectedSemesterId = $request->integer('semester_id')
            ?: ($semesters->firstWhere('is_current', true)?->id ?? $semesters->first()?->id);
        $selectedSemester = $semesters->firstWhere('id', $selectedSemesterId) ?? $semesters->first();

        $costPackages = CostPackage::with(['program', 'rates'])->orderBy('package_code')->get();
        $programs = Program::orderBy('code')->get();
        $scholarships = Scholarship::orderBy('waiver_percentage', 'desc')->get();

        $students = User::where('account_type', 'student')
            ->with(['studentProfile.program', 'studentProfile.costPackage'])
            ->orderBy('name')
            ->limit(100)
            ->get();

        $waivers = StudentWaiver::with(['student', 'scholarship', 'semester', 'approver'])
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $courses = Course::where('status', 'active')->orderBy('code')->get();
        $facultyMembers = User::where('account_type', 'faculty')->orderBy('name')->get();
        $rooms = Room::orderBy('room_number')->get();
        $offeredSectionsCount = $selectedSemester
            ? Section::where('semester_id', $selectedSemester->id)->count()
            : 0;

        $resultLockSections = Section::with(['course.department', 'semester', 'faculty', 'resultSubmitter', 'reopenGranter'])
            ->where(function ($q) {
                $q->where('result_locked', true)
                  ->orWhereNotNull('edit_requested_at')
                  ->orWhere('reopen_granted', true);
            })
            ->when($selectedSemester, fn ($q) => $q->where('semester_id', $selectedSemester->id))
            ->orderByDesc('edit_requested_at')
            ->orderByDesc('result_submitted_at')
            ->get();

        $lockedStudentRegs = StudentSemesterRegistration::with(['student', 'semester', 'unlocker'])
            ->when($selectedSemester, fn ($q) => $q->where('semester_id', $selectedSemester->id))
            ->where('is_locked', true)
            ->orderByDesc('submitted_at')
            ->limit(50)
            ->get();

        return view('admin.erp-controls.index', compact(
            'semesters', 'selectedSemester', 'costPackages',
            'programs', 'scholarships', 'students', 'waivers',
            'courses', 'facultyMembers', 'rooms', 'offeredSectionsCount',
            'resultLockSections', 'lockedStudentRegs'
        ));
    }

    /**
     * Toggle Semester Course Registration OPEN / CLOSED globally for a semester.
     */
    public function toggleRegistration(Request $request, Semester $semester)
    {
        $newState = $request->has('registration_open')
            ? $request->boolean('registration_open')
            : !$semester->registration_open;

        $semester->update(['registration_open' => $newState]);

        $label = $newState ? 'OPEN' : 'CLOSED';
        return back()->with('success', "Course & Semester Registration for {$semester->name} is now {$label} for students.");
    }

    /**
     * Switch the institution's active current semester.
     */
    public function setCurrentSemester(Semester $semester)
    {
        DB::transaction(function () use ($semester) {
            Semester::query()->update(['is_current' => false]);
            $semester->update(['is_current' => true]);
        });

        return back()->with('success', "{$semester->name} has been set as the Active Current Semester.");
    }

    /**
     * Save all 14 institutional Semester Schedule & Installment dates.
     */
    public function saveSemesterSchedule(Request $request, Semester $semester)
    {
        $validated = $request->validate([
            'registration_start_date' => ['nullable', 'date'],
            'registration_end_date' => ['nullable', 'date'],
            'class_start_date' => ['nullable', 'date'],
            'class_end_date' => ['nullable', 'date'],
            'first_installment_last_date' => ['nullable', 'date'],
            'second_installment_last_date' => ['nullable', 'date'],
            'third_installment_last_date' => ['nullable', 'date'],
            'semester_drop_last_date' => ['nullable', 'date'],
            'add_drop_start_date' => ['nullable', 'date'],
            'add_drop_end_date' => ['nullable', 'date'],
            'midterm_start_date' => ['nullable', 'date'],
            'midterm_end_date' => ['nullable', 'date'],
            'final_exam_start_date' => ['nullable', 'date'],
            'final_exam_end_date' => ['nullable', 'date'],
        ]);

        $semester->update($validated);

        return redirect()
            ->route('admin.erp-controls.index', ['semester_id' => $semester->id])
            ->with('success', "Semester Schedule dates updated for {$semester->name}.");
    }

    /**
     * Create or update a Cost Package with its 5 institutional cost rates.
     */
    public function storeCostPackage(Request $request)
    {
        $validated = $request->validate([
            'package_code' => ['required', 'string', 'max:30'],
            'package_name' => ['required', 'string', 'max:120'],
            'serial_number' => ['nullable', 'string', 'max:30'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'currency' => ['required', 'string', 'max:30'],
            'per_credit_fee' => ['required', 'numeric', 'min:0'],
            'semester_fee' => ['required', 'numeric', 'min:0'],
            'admission_fee' => ['required', 'numeric', 'min:0'],
            'lab_library_fee' => ['required', 'numeric', 'min:0'],
            'foundation_course_fee' => ['required', 'numeric', 'min:0'],
        ]);

        $package = DB::transaction(function () use ($validated, $request) {
            $pkg = CostPackage::updateOrCreate(
                ['package_code' => $validated['package_code']],
                [
                    'package_name' => $validated['package_name'],
                    'serial_number' => $validated['serial_number'] ?: ltrim($validated['package_code'], '0') ?: $validated['package_code'],
                    'program_id' => $validated['program_id'] ?? null,
                    'currency' => $validated['currency'],
                    'per_credit_fee' => $validated['per_credit_fee'],
                    'semester_fee' => $validated['semester_fee'],
                    'admission_fee' => $validated['admission_fee'],
                    'lab_library_fee' => $validated['lab_library_fee'],
                    'foundation_course_fee' => $validated['foundation_course_fee'],
                    'is_active' => $request->boolean('is_active', true),
                ]
            );

            $pkg->rates()->delete();
            $rates = [
                ['cost_head' => 'Foundation Course Fee', 'cost_amount' => $validated['foundation_course_fee'], 'frequency_type' => 'Per Non-Credit', 'sort_order' => 1],
                ['cost_head' => 'Semester Fee', 'cost_amount' => $validated['semester_fee'], 'frequency_type' => 'Per Semester', 'sort_order' => 2],
                ['cost_head' => 'Admission Fee', 'cost_amount' => $validated['admission_fee'], 'frequency_type' => 'One Time', 'sort_order' => 3],
                ['cost_head' => 'Computer Lab & Library Fee', 'cost_amount' => $validated['lab_library_fee'], 'frequency_type' => 'One Time', 'sort_order' => 4],
                ['cost_head' => 'Per Credit Fee', 'cost_amount' => $validated['per_credit_fee'], 'frequency_type' => 'Per Credit', 'sort_order' => 5],
            ];
            foreach ($rates as $rate) {
                $pkg->rates()->create($rate);
            }

            return $pkg;
        });

        return back()->with('success', "Cost Package '{$package->package_code}' saved successfully.");
    }

    /**
     * Assign a Cost Package to a student profile.
     */
    public function assignStudentPackage(Request $request)
    {
        $validated = $request->validate([
            'student_user_id' => ['required', 'exists:users,id'],
            'cost_package_id' => ['required', 'exists:cost_packages,id'],
        ]);

        $student = User::where('account_type', 'student')->findOrFail($validated['student_user_id']);
        $package = CostPackage::findOrFail($validated['cost_package_id']);

        StudentProfile::updateOrCreate(
            ['user_id' => $student->id],
            ['cost_package_id' => $package->id]
        );

        return back()->with('success', "Assigned Cost Package {$package->package_code} to {$student->name}.");
    }

    /**
     * Grant or update a Student Tuition Waiver for a semester.
     */
    public function grantWaiver(Request $request)
    {
        $validated = $request->validate([
            'student_user_id' => ['required', 'exists:users,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'scholarship_id' => ['nullable', 'exists:scholarships,id'],
            'discount_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $student = User::where('account_type', 'student')->findOrFail($validated['student_user_id']);
        $scholarshipId = $validated['scholarship_id']
            ?: Scholarship::first()?->id
            ?: Scholarship::create(['name' => 'Institutional Merit Waiver', 'code' => 'MERIT-CUSTOM', 'waiver_percentage' => $validated['discount_percentage']])->id;

        StudentWaiver::updateOrCreate(
            ['student_user_id' => $student->id, 'semester_id' => $validated['semester_id']],
            [
                'scholarship_id' => $scholarshipId,
                'discount_percentage' => $validated['discount_percentage'],
                'approved_by' => Auth::id(),
                'status' => 'approved',
            ]
        );

        return back()->with('success', "Approved {$validated['discount_percentage']}% tuition waiver for {$student->name}.");
    }

    /**
     * Revoke a student's waiver record.
     */
    public function revokeWaiver(StudentWaiver $waiver)
    {
        $waiver->delete();
        return back()->with('success', 'Student waiver entry has been removed.');
    }

    /**
     * Generate a semester invoice for a specific student using their active Cost Package & Waiver.
     */
    public function generateStudentInvoice(Request $request)
    {
        $validated = $request->validate([
            'student_user_id' => ['required', 'exists:users,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
        ]);

        $student = User::where('account_type', 'student')->findOrFail($validated['student_user_id']);
        $semester = Semester::findOrFail($validated['semester_id']);

        $invoice = $this->financeService->generateSemesterInvoice($student, $semester);

        return back()->with('success', "Invoice {$invoice->invoice_number} ready for {$student->name} ({$semester->name}).");
    }

    /**
     * Open a single course section or bulk-open curriculum courses for a semester.
     */
    public function offerSection(Request $request)
    {
        $validated = $request->validate([
            'semester_id' => ['required', 'exists:semesters,id'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'max_semester_level' => ['nullable', 'integer', 'min:1', 'max:12'],
            'section_name' => ['nullable', 'string', 'max:20'],
            'capacity' => ['nullable', 'integer', 'min:5', 'max:200'],
            'faculty_user_id' => ['nullable', 'exists:users,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
        ]);

        $semester = Semester::findOrFail($validated['semester_id']);
        $secName = !empty($validated['section_name']) ? $validated['section_name'] : 'A';
        $capacity = !empty($validated['capacity']) ? (int) $validated['capacity'] : 45;
        $defaultRoomId = $validated['room_id'] ?? Room::orderBy('id')->value('id');
        $defaultFacultyId = $validated['faculty_user_id'] ?? User::where('account_type', 'faculty')->orderBy('id')->value('id');

        if (!empty($validated['course_id'])) {
            $course = Course::findOrFail($validated['course_id']);
            Section::updateOrCreate(
                ['course_id' => $course->id, 'semester_id' => $semester->id, 'name' => $secName],
                ['capacity' => $capacity, 'faculty_user_id' => $defaultFacultyId, 'room_id' => $defaultRoomId]
            );
            return back()->with('success', "Section {$secName} opened for {$course->code} in {$semester->name}.");
        }

        $maxLevel = $validated['max_semester_level'] ?? 12;
        $courseIds = Curriculum::when(!empty($validated['program_id']), fn ($q) => $q->where('program_id', $validated['program_id']))
            ->where('semester_level', '<=', $maxLevel)
            ->pluck('course_id')
            ->unique();

        $created = 0;
        foreach (Course::whereIn('id', $courseIds)->get() as $course) {
            $sec = Section::firstOrCreate(
                ['course_id' => $course->id, 'semester_id' => $semester->id, 'name' => $secName],
                ['capacity' => $capacity, 'enrolled_count' => 0, 'faculty_user_id' => $defaultFacultyId, 'room_id' => $defaultRoomId]
            );
            if ($sec->wasRecentlyCreated) {
                $created++;
            }
        }

        return back()->with('success', "Opened {$created} new Section {$secName} offerings for {$semester->name}.");
    }

    /**
     * Configure Faculty Result Publishing Window (OPEN/CLOSED + Start/End Dates) per semester.
     */
    public function saveResultWindow(Request $request, Semester $semester)
    {
        $validated = $request->validate([
            'result_publish_open' => ['nullable', 'boolean'],
            'result_publish_start_date' => ['nullable', 'date'],
            'result_publish_end_date' => ['nullable', 'date', 'after_or_equal:result_publish_start_date'],
        ]);

        $isOpen = $request->boolean('result_publish_open');
        $semester->update([
            'result_publish_open' => $isOpen,
            'result_publish_start_date' => $validated['result_publish_start_date'] ?? null,
            'result_publish_end_date' => $validated['result_publish_end_date'] ?? null,
        ]);

        $statusLabel = $isOpen ? 'OPEN' : 'CLOSED';
        return back()->with('success', "Faculty Result Publishing window for {$semester->name} updated to {$statusLabel}.");
    }

    /**
     * Grant Faculty One-Time Edit Permission for a locked section.
     */
    public function grantSectionReopen(Section $section)
    {
        $section->update([
            'result_locked' => false,
            'reopen_granted' => true,
            'reopen_granted_by' => Auth::id(),
            'reopen_granted_at' => now(),
            'edit_requested_at' => null,
        ]);

        return back()->with('success', "One-Time Edit Permission granted for {$section->course?->code} (Section {$section->name}). It will automatically lock after faculty's next publish.");
    }

    /**
     * Force-lock a section's gradebook against further faculty edits.
     */
    public function lockSectionResults(Section $section)
    {
        $section->update([
            'result_locked' => true,
            'reopen_granted' => false,
            'edit_requested_at' => null,
        ]);

        return back()->with('success', "Section {$section->course?->code} (Sec {$section->name}) results have been LOCKED.");
    }

    /**
     * Unlock a student's completed semester registration so they can adjust courses once again.
     */
    public function unlockStudentRegistration(StudentSemesterRegistration $lock)
    {
        $lock->update([
            'is_locked' => false,
            'unlocked_by' => Auth::id(),
            'unlocked_at' => now(),
        ]);

        $studentName = $lock->student?->name ?? "Student #{$lock->student_user_id}";
        $semesterName = $lock->semester?->name ?? "Semester #{$lock->semester_id}";

        return back()->with('success', "Unlocked semester registration for {$studentName} ({$semesterName}).");
    }
}
