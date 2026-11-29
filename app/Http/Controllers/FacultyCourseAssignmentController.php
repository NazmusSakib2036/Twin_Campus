<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Department;
use App\Models\FacultyCourseAssignment;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FacultyCourseAssignmentController extends Controller
{
    /**
     * Resolve scoped department ID for Department Heads (null means unrestricted for Super Admin).
     */
    protected function resolveScopedDepartmentId(User $actor): ?int
    {
        if ($actor->hasRole('super-admin')) {
            return null;
        }

        if ($actor->hasRole('department-head')) {
            return $actor->department_id
                ?: Department::where('head_user_id', $actor->id)->value('id');
        }

        abort(403, 'Only Super Administrators and Department Heads can manage Faculty Course Allocations.');
    }

    /**
     * Display the Faculty Course Allocation Center.
     */
    public function index(Request $request)
    {
        $actor = Auth::user();
        $scopedDeptId = $this->resolveScopedDepartmentId($actor);

        $semesters = Semester::orderByDesc('is_current')->orderByDesc('start_date')->get();
        $selectedSemesterId = $request->integer('semester_id')
            ?: ($semesters->firstWhere('is_current', true)?->id ?? $semesters->first()?->id);
        $semester = $semesters->firstWhere('id', $selectedSemesterId) ?? $semesters->first();

        $departmentId = $scopedDeptId ?? ($request->filled('department_id') ? $request->integer('department_id') : null);
        $facultyFilterId = $request->filled('faculty_id') ? $request->integer('faculty_id') : null;
        $search = trim((string) $request->query('search', ''));

        $departments = Department::when($scopedDeptId, fn ($q) => $q->where('id', $scopedDeptId))
            ->orderBy('name')
            ->get();

        $facultyMembers = User::where('account_type', 'faculty')
            ->where('status', 'active')
            ->with(['department', 'facultyProfile.designation'])
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
            ->orderBy('name')
            ->get();

        $courses = Course::with('department')
            ->where('status', 'active')
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
            ->orderBy('code')
            ->get();

        $assignmentsQuery = FacultyCourseAssignment::with([
            'faculty.department',
            'faculty.facultyProfile.designation',
            'course.department',
            'semester',
            'section.room',
            'assigner',
        ])
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
            ->when($departmentId, function ($q) use ($departmentId) {
                $q->where(function ($sub) use ($departmentId) {
                    $sub->whereHas('course', fn ($cq) => $cq->where('department_id', $departmentId))
                        ->orWhereHas('faculty', fn ($fq) => $fq->where('department_id', $departmentId));
                });
            })
            ->when($facultyFilterId, fn ($q) => $q->where('faculty_user_id', $facultyFilterId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->whereHas('faculty', fn ($fq) => $fq->where('name', 'like', "%{$search}%")
                        ->orWhere('official_id', 'like', "%{$search}%")
                        ->orWhere('system_id', 'like', "%{$search}%"))
                        ->orWhereHas('course', fn ($cq) => $cq->where('code', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%"));
                });
            })
            ->latest();

        $assignments = $assignmentsQuery->get();

        // Compute per-faculty credit load summary for the active semester
        $allSemesterAssignments = FacultyCourseAssignment::with('course')
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
            ->where('is_active', true)
            ->get()
            ->groupBy('faculty_user_id');

        $facultyLoads = $facultyMembers->map(function ($fac) use ($allSemesterAssignments) {
            $facItems = $allSemesterAssignments->get($fac->id, collect());
            return [
                'faculty' => $fac,
                'course_count' => $facItems->count(),
                'total_credits' => (float) $facItems->sum(fn ($item) => (float) ($item->course?->credit_hours ?? 0)),
                'codes' => $facItems->map(fn ($i) => $i->course?->code)->filter()->values()->all(),
            ];
        });

        return view('admin.faculty-courses.index', compact(
            'semesters',
            'semester',
            'departments',
            'departmentId',
            'facultyFilterId',
            'search',
            'facultyMembers',
            'courses',
            'assignments',
            'facultyLoads',
            'scopedDeptId'
        ));
    }

    /**
     * Assign a single course to a Faculty member for the target semester.
     */
    public function store(Request $request)
    {
        $actor = Auth::user();
        $scopedDeptId = $this->resolveScopedDepartmentId($actor);

        $data = $request->validate([
            'faculty_user_id' => ['required', 'integer', 'exists:users,id'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'section_label' => ['nullable', 'string', 'max:20'],
            'role_type' => ['required', 'string', 'in:primary,co-instructor,lab-instructor'],
            'notes' => ['nullable', 'string', 'max:500'],
            'sync_section' => ['nullable', 'boolean'],
        ]);

        $faculty = User::with('department')->where('account_type', 'faculty')->where('status', 'active')->findOrFail($data['faculty_user_id']);
        $course = Course::with('department')->findOrFail($data['course_id']);
        $semester = Semester::findOrFail($data['semester_id']);

        if (empty($faculty->department_id) || empty($course->department_id) || (int) $faculty->department_id !== (int) $course->department_id) {
            $facDeptCode = $faculty->department?->code ?? 'Unassigned';
            $courseDeptCode = $course->department?->code ?? 'Unassigned';
            return back()->with('error', "Strict Department Policy: {$faculty->name} ({$facDeptCode}) can only be assigned courses belonging to the {$facDeptCode} department ({$course->code} is in {$courseDeptCode}).");
        }

        if ($scopedDeptId !== null && ((int) $course->department_id !== (int) $scopedDeptId || (int) $faculty->department_id !== (int) $scopedDeptId)) {
            return back()->with('error', 'Department Heads can only allocate courses and faculty belonging to their own department.');
        }

        $sectionLabel = trim((string) ($data['section_label'] ?? ''));
        $sectionLabel = $sectionLabel !== '' ? strtoupper($sectionLabel) : null;

        DB::transaction(function () use ($actor, $faculty, $course, $semester, $sectionLabel, $data, $request) {
            $linkedSection = null;
            if ($request->boolean('sync_section', true)) {
                $sectionName = $sectionLabel ?: 'A';
                $linkedSection = Section::where('course_id', $course->id)
                    ->where('semester_id', $semester->id)
                    ->where('name', $sectionName)
                    ->first();

                if (!$linkedSection) {
                    $linkedSection = Section::create([
                        'course_id' => $course->id,
                        'semester_id' => $semester->id,
                        'name' => $sectionName,
                        'capacity' => 45,
                        'enrolled_count' => 0,
                        'faculty_user_id' => $faculty->id,
                    ]);
                } elseif ($data['role_type'] === 'primary') {
                    $linkedSection->update(['faculty_user_id' => $faculty->id]);
                }
            }

            FacultyCourseAssignment::updateOrCreate(
                [
                    'faculty_user_id' => $faculty->id,
                    'course_id' => $course->id,
                    'semester_id' => $semester->id,
                ],
                [
                    'section_id' => $linkedSection?->id,
                    'section_label' => $sectionLabel ?? $linkedSection?->name,
                    'role_type' => $data['role_type'],
                    'assigned_by' => $actor->id,
                    'notes' => $data['notes'] ?? null,
                    'is_active' => true,
                ]
            );

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'faculty_course_assigned',
                'module' => 'Faculty Course Allocation',
                'description' => "Assigned {$course->code} ({$course->title}) to {$faculty->name} for {$semester->name}.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', "Course {$course->code} allocated to {$faculty->name} for {$semester->name}.");
    }

    /**
     * Bulk-assign multiple courses to a Faculty member in one submission.
     */
    public function storeBulk(Request $request)
    {
        $actor = Auth::user();
        $scopedDeptId = $this->resolveScopedDepartmentId($actor);

        $data = $request->validate([
            'faculty_user_id' => ['required', 'integer', 'exists:users,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'course_ids' => ['required', 'array', 'min:1'],
            'course_ids.*' => ['integer', 'exists:courses,id'],
            'section_label' => ['nullable', 'string', 'max:20'],
            'role_type' => ['required', 'string', 'in:primary,co-instructor,lab-instructor'],
            'sync_section' => ['nullable', 'boolean'],
        ]);

        $faculty = User::with('department')->where('account_type', 'faculty')->where('status', 'active')->findOrFail($data['faculty_user_id']);
        $semester = Semester::findOrFail($data['semester_id']);
        $courses = Course::with('department')->whereIn('id', $data['course_ids'])->get();
        $sectionLabel = trim((string) ($data['section_label'] ?? ''));
        $sectionLabel = $sectionLabel !== '' ? strtoupper($sectionLabel) : null;

        if (empty($faculty->department_id)) {
            return back()->with('error', "Faculty {$faculty->name} has no assigned department and cannot receive course allocations.");
        }

        foreach ($courses as $c) {
            if ((int) $c->department_id !== (int) $faculty->department_id) {
                $facDeptCode = $faculty->department?->code ?? 'N/A';
                $courseDeptCode = $c->department?->code ?? 'N/A';
                return back()->with('error', "Strict Department Policy: {$faculty->name} ({$facDeptCode}) cannot take {$c->code} ({$courseDeptCode}). Faculty can only take courses of their own department.");
            }
            if ($scopedDeptId !== null && ((int) $c->department_id !== (int) $scopedDeptId || (int) $faculty->department_id !== (int) $scopedDeptId)) {
                return back()->with('error', "Unauthorized department course selection: {$c->code}.");
            }
        }

        $count = 0;
        DB::transaction(function () use ($actor, $faculty, $semester, $courses, $sectionLabel, $data, $request, &$count) {
            foreach ($courses as $course) {
                $linkedSection = null;
                if ($request->boolean('sync_section', true)) {
                    $sectionName = $sectionLabel ?: 'A';
                    $linkedSection = Section::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('name', $sectionName)
                        ->first();

                    if (!$linkedSection) {
                        $linkedSection = Section::create([
                            'course_id' => $course->id,
                            'semester_id' => $semester->id,
                            'name' => $sectionName,
                            'capacity' => 45,
                            'enrolled_count' => 0,
                            'faculty_user_id' => $faculty->id,
                        ]);
                    } elseif ($data['role_type'] === 'primary') {
                        $linkedSection->update(['faculty_user_id' => $faculty->id]);
                    }
                }

                FacultyCourseAssignment::updateOrCreate(
                    [
                        'faculty_user_id' => $faculty->id,
                        'course_id' => $course->id,
                        'semester_id' => $semester->id,
                    ],
                    [
                        'section_id' => $linkedSection?->id,
                        'section_label' => $sectionLabel ?? $linkedSection?->name,
                        'role_type' => $data['role_type'],
                        'assigned_by' => $actor->id,
                        'is_active' => true,
                    ]
                );
                $count++;
            }

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'faculty_bulk_courses_assigned',
                'module' => 'Faculty Course Allocation',
                'description' => "Bulk-allocated {$count} course(s) to {$faculty->name} for {$semester->name}.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', "Allocated {$count} course(s) to {$faculty->name} for {$semester->name}.");
    }

    /**
     * Pause or resume an allocation.
     */
    public function toggle(FacultyCourseAssignment $assignment)
    {
        $actor = Auth::user();
        $scopedDeptId = $this->resolveScopedDepartmentId($actor);

        if ($scopedDeptId !== null) {
            $assignment->loadMissing(['course', 'faculty']);
            if ((int) $assignment->course?->department_id !== (int) $scopedDeptId && (int) $assignment->faculty?->department_id !== (int) $scopedDeptId) {
                abort(403, 'Out of department scope.');
            }
        }

        $assignment->update(['is_active' => !$assignment->is_active]);
        $state = $assignment->is_active ? 'Activated' : 'Paused';

        return back()->with('success', "{$state} course allocation successfully.");
    }

    /**
     * Remove a faculty course allocation.
     */
    public function destroy(Request $request, FacultyCourseAssignment $assignment)
    {
        $actor = Auth::user();
        $scopedDeptId = $this->resolveScopedDepartmentId($actor);

        $assignment->loadMissing(['course', 'faculty']);
        if ($scopedDeptId !== null && (int) $assignment->course?->department_id !== (int) $scopedDeptId && (int) $assignment->faculty?->department_id !== (int) $scopedDeptId) {
            abort(403, 'Out of department scope.');
        }

        $courseCode = $assignment->course?->code ?? 'Course';
        $facName = $assignment->faculty?->name ?? 'Faculty';
        $assignment->delete();

        ActivityLog::create([
            'user_id' => $actor->id,
            'action' => 'faculty_course_removed',
            'module' => 'Faculty Course Allocation',
            'description' => "Removed {$courseCode} assignment from {$facName}.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "Removed {$courseCode} from {$facName}'s teaching allocation.");
    }
}
