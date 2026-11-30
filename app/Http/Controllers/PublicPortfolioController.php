<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\GradingScale;
use App\Models\Notice;
use App\Models\Program;
use App\Models\Room;
use App\Models\Scholarship;
use App\Models\Semester;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PublicPortfolioController extends Controller
{
    /**
     * Render the public University Portfolio homepage.
     */
    public function index()
    {
        $university = [
            'name' => 'Twin Campus International University',
            'short_name' => 'Twin Campus',
            'code' => 'TCIU',
            'academic_year' => date('Y'),
            'academic_semester' => 'Spring 2027',
            'contact_email' => 'info@twincampus.edu',
        ];

        $currentSemester = null;
        $faculties = collect();
        $departments = collect();
        $programs = collect();
        $facultyMembers = collect();
        $leadership = collect();
        $campuses = collect();
        $buildings = collect();
        $scholarships = collect();
        $gradingScales = collect();
        $notices = collect();

        $stats = [
            'faculties_count' => 0,
            'departments_count' => 0,
            'programs_count' => 0,
            'faculty_members_count' => 0,
            'students_count' => 0,
            'courses_count' => 0,
            'campuses_count' => 0,
            'buildings_count' => 0,
            'rooms_count' => 0,
        ];

        try {
            if (Schema::hasTable('system_settings')) {
                $university = [
                    'name' => SystemSetting::get('university_name', 'Twin Campus International University'),
                    'short_name' => SystemSetting::get('university_short_name', 'Twin Campus'),
                    'code' => SystemSetting::get('university_code', 'TCIU'),
                    'academic_year' => SystemSetting::get('academic_year', date('Y')),
                    'academic_semester' => SystemSetting::get('academic_semester', 'Spring 2027'),
                    'contact_email' => SystemSetting::get('contact_email', 'info@twincampus.edu'),
                ];
            }

            if (Schema::hasTable('semesters')) {
                $currentSemester = Semester::where('is_current', true)->with('academicSession')->first();
            }

            if (Schema::hasTable('faculties') && Schema::hasTable('departments')) {
                $faculties = Faculty::where('status', 'active')
                    ->with([
                        'dean.facultyProfile.designation',
                        'departments' => fn ($q) => $q->where('status', 'active')->with([
                            'head.facultyProfile.designation',
                            'programs' => fn ($pq) => $pq->where('status', 'active'),
                            'courses' => fn ($cq) => $cq->where('status', 'active'),
                        ]),
                    ])
                    ->orderBy('id')
                    ->get();

                $departments = $faculties->flatMap->departments;
            }

            if (Schema::hasTable('programs')) {
                $programs = Program::where('status', 'active')
                    ->with(['department.faculty', 'curricula.course'])
                    ->orderBy('id')
                    ->get();
            }

            if (Schema::hasTable('users')) {
                $facultyMembers = User::where('account_type', 'faculty')
                    ->where('status', 'active')
                    ->with([
                        'facultyProfile.designation',
                        'facultyProfile.faculty',
                        'facultyProfile.department',
                        'department.faculty',
                        'roles',
                        'profileDocuments',
                        'taughtSections.course',
                    ])
                    ->orderBy('id')
                    ->get();

                $leadership = User::where('status', 'active')
                    ->whereHas('roles', fn ($q) => $q->whereIn('slug', [
                        'super-admin',
                        'vice-chancellor',
                        'pro-vice-chancellor',
                        'registrar',
                        'dean',
                        'department-head',
                    ]))
                    ->with([
                        'roles',
                        'department',
                        'facultyProfile.designation',
                        'staffProfile.designation',
                        'profileDocuments',
                    ])
                    ->orderBy('id')
                    ->take(6)
                    ->get();
            }

            if (Schema::hasTable('campuses')) {
                $campuses = Campus::where('status', 'active')
                    ->with([
                        'buildings' => fn ($q) => $q->where('status', 'operational')->withCount('rooms'),
                    ])
                    ->orderByDesc('is_main')
                    ->orderBy('id')
                    ->get();

                $buildings = $campuses->flatMap->buildings;
            }

            if (Schema::hasTable('scholarships')) {
                $scholarships = Scholarship::where('status', 'active')
                    ->orderByDesc('waiver_percentage')
                    ->get();
            }

            if (Schema::hasTable('grading_scales')) {
                $gradingScales = GradingScale::orderByDesc('grade_point')->get();
            }

            if (Schema::hasTable('notices')) {
                $notices = Notice::where('is_published', true)
                    ->whereIn('target_audience', ['all', 'students'])
                    ->with(['publisher', 'department'])
                    ->latest('published_at')
                    ->take(4)
                    ->get();
            }

            $stats = [
                'faculties_count' => $faculties->count(),
                'departments_count' => $departments->count(),
                'programs_count' => $programs->count(),
                'faculty_members_count' => $facultyMembers->count(),
                'students_count' => Schema::hasTable('users') ? User::where('account_type', 'student')->where('status', 'active')->count() : 0,
                'courses_count' => Schema::hasTable('courses') ? Course::where('status', 'active')->count() : 0,
                'campuses_count' => $campuses->count(),
                'buildings_count' => $buildings->count(),
                'rooms_count' => Schema::hasTable('rooms') ? Room::where('status', '!=', 'closed')->count() : 0,
            ];
        } catch (Throwable $e) {
            report($e);
        }

        // Format public-safe faculty directory data for filtering & modal inspection
        $facultyCards = $facultyMembers->map(function (User $member) {
            $fp = $member->facultyProfile;
            $dept = $fp?->department ?? $member->department;
            $faculty = $fp?->faculty ?? $dept?->faculty;
            $designation = $fp?->designation?->title ?? 'Faculty Member';

            $rawSpec = trim((string) ($fp?->specialization ?? ''));
            $specializations = collect(preg_split('/[,;&]/', $rawSpec) ?: [])
                ->map(fn ($s) => trim($s))
                ->filter(fn ($s) => strlen($s) >= 2)
                ->values()
                ->all();

            $qualificationLines = $this->extractQualificationLines($fp);
            $qualification = implode("\n", $qualificationLines);
            $avatarUrl = $member->avatar_url && file_exists(public_path($member->avatar_url))
                ? asset($member->avatar_url)
                : null;

            $words = preg_split('/\s+/', trim($member->name));
            $initials = count($words) >= 2
                ? strtoupper(substr($words[0], 0, 1) . substr(end($words), 0, 1))
                : strtoupper(substr($member->name, 0, 2));

            $taughtCourses = $member->taughtSections
                ->map(fn ($sec) => $sec->course ? [
                    'code' => $sec->course->code,
                    'title' => $sec->course->title,
                    'section' => $sec->name,
                ] : null)
                ->filter()
                ->unique('code')
                ->values()
                ->all();

            return [
                'id' => $member->id,
                'name' => $member->name,
                'initials' => $initials,
                'avatar_url' => $avatarUrl,
                'designation' => $designation,
                'is_head' => $member->hasRole('department-head') || $member->hasRole('dean'),
                'role_badge' => $member->hasRole('dean') ? 'Faculty Dean' : ($member->hasRole('department-head') ? 'Department Head' : null),
                'department_code' => $dept?->code ?? 'GEN',
                'department_name' => $dept?->name ?? 'University Faculty',
                'faculty_code' => $faculty?->code ?? 'UNIV',
                'faculty_name' => $faculty?->name ?? 'Academic Division',
                'qualification' => $qualification,
                'qualification_lines' => $qualificationLines,
                'specializations' => $specializations,
                'experience_years' => $fp?->experience_years ?? 0,
                'employment_type' => ucfirst(str_replace('_', ' ', $fp?->employment_type ?? 'full_time')),
                'room_number' => $fp?->room_number,
                'office_hours' => $fp?->office_hours,
                'email' => $member->email,
                'taught_courses' => $taughtCourses,
                'profile_url' => route('public.faculty.show', $member),
            ];
        })->values();

        $trusteeIndex = 0;
        $leadershipCards = $leadership->map(function (User $leader) use (&$trusteeIndex) {
            $lPhoto = $leader->avatar_url && file_exists(public_path($leader->avatar_url))
                ? asset($leader->avatar_url)
                : null;
            $lWords = preg_split('/\s+/', trim($leader->name));
            $lInitials = count($lWords) >= 2
                ? strtoupper(substr($lWords[0], 0, 1) . substr(end($lWords), 0, 1))
                : strtoupper(substr($leader->name, 0, 2));

            $primaryRole = $leader->roles->first();
            $slug = $primaryRole?->slug ?? '';

            if ($slug === 'super-admin') {
                $trusteeIndex++;
                $roleLabel = $trusteeIndex === 1 ? 'Chairman, Board of Trustees' : 'Member, Board of Trustees';
                $unitLabel = 'University Board of Trustees';
            } else {
                $roleLabel = $primaryRole?->name ?? ucfirst($leader->account_type);
                $unitLabel = $leader->department?->name ?? 'Central Administration';
            }

            return [
                'id' => $leader->id,
                'name' => $leader->name,
                'photo' => $lPhoto,
                'initials' => $lInitials,
                'role' => $roleLabel,
                'unit' => $unitLabel,
            ];
        })->values();

        $noticeCards = $notices->map(function (Notice $notice) {
            return [
                'id' => $notice->id,
                'title' => $notice->title,
                'content' => strip_tags((string) $notice->content),
                'audience' => strtoupper($notice->target_audience ?? 'ALL'),
                'department' => $notice->department?->name ?? 'University Wide',
                'publisher' => $notice->publisher?->name ?? 'Office of the Registrar',
                'is_emergency' => (bool) $notice->is_emergency,
                'published_at' => ($notice->published_at ?? $notice->created_at)?->format('M d, Y'),
            ];
        })->values();

        return view('welcome', compact(
            'university',
            'currentSemester',
            'faculties',
            'departments',
            'programs',
            'facultyCards',
            'leadership',
            'leadershipCards',
            'campuses',
            'buildings',
            'scholarships',
            'gradingScales',
            'noticeCards',
            'stats'
        ));
    }

    /**
     * Render dedicated Faculty Member Academic & Personal Info page.
     */
    public function showFaculty(User $user)
    {
        if ($user->account_type !== 'faculty' || $user->status !== 'active') {
            abort(404);
        }

        $user->load([
            'facultyProfile.designation',
            'facultyProfile.faculty',
            'facultyProfile.department',
            'department.faculty',
            'roles',
            'taughtSections.course',
        ]);

        $university = [
            'name' => Schema::hasTable('system_settings')
                ? SystemSetting::get('university_name', 'Twin Campus International University')
                : 'Twin Campus International University',
            'short_name' => Schema::hasTable('system_settings')
                ? SystemSetting::get('university_short_name', 'Twin Campus')
                : 'Twin Campus',
            'code' => Schema::hasTable('system_settings')
                ? SystemSetting::get('university_code', 'TCIU')
                : 'TCIU',
        ];

        $fp = $user->facultyProfile;
        $dept = $fp?->department ?? $user->department;
        $faculty = $fp?->faculty ?? $dept?->faculty;
        $designation = $fp?->designation?->title ?? 'Faculty Member';

        $roleBadge = $user->hasRole('dean')
            ? 'Faculty Dean'
            : ($user->hasRole('department-head') ? 'Department Head' : null);

        $avatarUrl = $user->avatar_url && file_exists(public_path($user->avatar_url))
            ? asset($user->avatar_url)
            : null;
        $words = preg_split('/\s+/', trim($user->name));
        $initials = count($words) >= 2
            ? strtoupper(substr($words[0], 0, 1) . substr(end($words), 0, 1))
            : strtoupper(substr($user->name, 0, 2));

        $specializations = collect(preg_split('/[,;&]/', trim((string) ($fp?->specialization ?? ''))) ?: [])
            ->map(fn ($s) => trim($s))
            ->filter(fn ($s) => strlen($s) >= 2)
            ->values()
            ->all();

        $taughtCourses = $user->taughtSections
            ->map(fn ($sec) => $sec->course ? [
                'code' => $sec->course->code,
                'title' => $sec->course->title,
                'section' => $sec->name,
            ] : null)
            ->filter()
            ->unique('code')
            ->values()
            ->all();

        $degrees = $this->extractCleanDegrees($fp);
        $qualificationLines = $this->extractQualificationLines($fp);

        $departments = Schema::hasTable('departments')
            ? Department::where('status', 'active')->orderBy('code')->get()
            : collect();

        $colleagues = User::where('account_type', 'faculty')
            ->where('status', 'active')
            ->where('id', '!=', $user->id)
            ->when($dept, fn ($q) => $q->where(function ($sub) use ($dept) {
                $sub->where('department_id', $dept->id)
                    ->orWhereHas('facultyProfile', fn ($fpq) => $fpq->where('department_id', $dept->id));
            }))
            ->with('facultyProfile.designation')
            ->orderBy('id')
            ->take(5)
            ->get();

        return view('public.faculty.show', compact(
            'university',
            'user',
            'fp',
            'dept',
            'faculty',
            'designation',
            'roleBadge',
            'avatarUrl',
            'initials',
            'specializations',
            'taughtCourses',
            'degrees',
            'qualificationLines',
            'departments',
            'colleagues'
        ));
    }

    /**
     * Extract structured academic degrees without passing year or CGPA/result details.
     */
    protected function extractCleanDegrees(?\App\Models\FacultyProfile $fp): \Illuminate\Support\Collection
    {
        $degrees = collect();
        if (!$fp) {
            return $degrees;
        }

        if (!empty($fp->phd_degree) || !empty($fp->phd_university)) {
            $degrees->push([
                'level' => 'Doctorate (Ph.D.)',
                'degree' => $fp->phd_degree ?: 'Ph.D.',
                'institution' => $fp->phd_university,
            ]);
        }
        if (!empty($fp->msc_degree) || !empty($fp->msc_university)) {
            $degrees->push([
                'level' => 'Master\'s Degree',
                'degree' => $fp->msc_degree ?: 'Master of Science',
                'institution' => $fp->msc_university,
            ]);
        }
        if (!empty($fp->bsc_degree) || !empty($fp->bsc_university)) {
            $degrees->push([
                'level' => 'Bachelor\'s Degree',
                'degree' => $fp->bsc_degree ?: 'Bachelor of Science',
                'institution' => $fp->bsc_university,
            ]);
        }
        if (is_array($fp->extra_qualifications)) {
            foreach ($fp->extra_qualifications as $extra) {
                if (is_array($extra) && (!empty($extra['degree']) || !empty($extra['title']))) {
                    $degrees->push([
                        'level' => $extra['level'] ?? 'Additional Qualification',
                        'degree' => $extra['degree'] ?? ($extra['title'] ?? ''),
                        'institution' => $extra['institution'] ?? ($extra['university'] ?? null),
                    ]);
                } elseif (is_string($extra) && trim($extra) !== '') {
                    $degrees->push([
                        'level' => 'Additional Qualification',
                        'degree' => trim($extra),
                        'institution' => null,
                    ]);
                }
            }
        }

        return $degrees;
    }

    /**
     * Format each academic degree onto its own line, stripping years and GPA/results.
     */
    protected function extractQualificationLines(?\App\Models\FacultyProfile $fp): array
    {
        $degrees = $this->extractCleanDegrees($fp);
        if ($degrees->isNotEmpty()) {
            return $degrees->map(function (array $d) {
                $deg = trim((string) ($d['degree'] ?? ''));
                $inst = trim((string) ($d['institution'] ?? ''));
                return $inst !== '' ? "{$deg} ({$inst})" : $deg;
            })->filter()->values()->all();
        }

        $raw = trim((string) ($fp?->academic_qualification ?? ''));
        if ($raw === '') {
            return ['Advanced Academic Scholar'];
        }

        $lines = collect(preg_split('/\r?\n|\s*\|\s*|\s*;\s*/', $raw) ?: [])
            ->map(function ($line) {
                $clean = preg_replace('/,?\s*\b(?:CGPA|GPA|Result|Score)\b\s*[:\-]?\s*\d+(?:\.\d+)?/i', '', (string) $line);
                $clean = preg_replace('/,?\s*\b(?:19|20)\d{2}\b/', '', (string) $clean);
                $clean = preg_replace('/\(\s*,\s*/', '(', (string) $clean);
                $clean = preg_replace('/\s*,\s*\)/', ')', (string) $clean);
                $clean = preg_replace('/\(\s*\)/', '', (string) $clean);
                return trim(preg_replace('/\s{2,}/', ' ', (string) $clean));
            })
            ->filter()
            ->values()
            ->all();

        return !empty($lines) ? $lines : ['Advanced Academic Scholar'];
    }
}
