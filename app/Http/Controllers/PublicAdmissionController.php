<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Campus;
use App\Models\Program;
use App\Models\Semester;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Request;

class PublicAdmissionController extends Controller
{
    protected function getOfficeContact(): array
    {
        return [
            'university_name' => SystemSetting::get('university_name', 'Twin Campus International University'),
            'university_code' => SystemSetting::get('university_code', 'TCIU'),
            'phone' => SystemSetting::get('admission_office_phone', '+880-1711-000100, +880-2-9887711 (Ext. 101)'),
            'email' => SystemSetting::get('admission_office_email', 'admissions@twincampus.edu'),
            'address' => Campus::where('is_main', true)->value('address') ?? 'Plot 14, Knowledge City Avenue, Dhaka 1229',
            'hours' => 'Sunday – Thursday, 9:00 AM – 5:00 PM',
        ];
    }

    protected function getIntakeFormOptions(): array
    {
        $preferredOrder = ['BSCSE' => 1, 'ECSE' => 2, 'EEE' => 3, 'BTEX' => 4, 'ENG' => 5, 'BBA' => 6, 'LLB' => 7];
        $programs = Program::with('department.faculty')
            ->where('status', 'active')
            ->get()
            ->sortBy(fn ($prog) => $preferredOrder[$prog->code] ?? 99)
            ->values();

        $semesters = Semester::with('academicSession')
            ->orderByDesc('is_current')
            ->orderBy('start_date')
            ->get();

        $campuses = Campus::where('status', 'active')
            ->orderByDesc('is_main')
            ->get();

        $defaultSemester = $semesters->firstWhere('is_current', true) ?? $semesters->first();

        return [
            'programs' => $programs,
            'semesters' => $semesters,
            'campuses' => $campuses,
            'defaultSemester' => $defaultSemester,
            'defaultSession' => Admission::suggestIntakeSession($defaultSemester),
            'defaultBatch' => Admission::suggestNextBatch($defaultSemester),
            'defaultCampus' => $campuses->first(),
            'officeContact' => $this->getOfficeContact(),
        ];
    }

    protected function storeUploadedPhoto(Request $request, string $appNumber): ?string
    {
        if (!$request->hasFile('photo')) {
            return null;
        }

        $uploadDir = public_path('uploads/admissions');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $file = $request->file('photo');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = strtolower($appNumber) . '_' . time() . '_' . uniqid() . '.' . $ext;
        $file->move($uploadDir, $filename);

        return 'uploads/admissions/' . $filename;
    }

    public function create()
    {
        return view('public.admission.create', $this->getIntakeFormOptions());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'applicant_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                function ($attribute, $value, $fail) {
                    if (User::withTrashed()->where('email', $value)->exists()) {
                        $fail("An institutional account with email '{$value}' already exists. Please use a different email or contact the Admission Office.");
                        return;
                    }
                    $openAdmission = Admission::where('email', $value)
                        ->whereIn('status', ['applied', 'modification_required'])
                        ->first();
                    if ($openAdmission) {
                        $fail("An application ({$openAdmission->application_number}) with email '{$value}' is already pending review. Use Track Application to view or update it.");
                    }
                },
            ],
            'phone' => ['required', 'string', 'max:30'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'program_id' => ['required', 'exists:programs,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'ssc_gpa' => ['required', 'numeric', 'min:0', 'max:5'],
            'hsc_gpa' => ['required', 'numeric', 'min:0', 'max:5'],
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'admission_session' => ['nullable', 'string', 'in:spring,summer,fall'],
            'batch' => ['nullable', 'string', 'max:30'],
            'shift' => ['nullable', 'string', 'in:day,evening'],
            'student_category' => ['nullable', 'string', 'in:regular,diploma_transfer,credit_transfer,international'],
            'quota_type' => ['nullable', 'string', 'max:40'],
            'date_of_birth' => ['required', 'date'],
            'gender' => ['required', 'string', 'in:male,female,other'],
            'blood_group' => ['required', 'string', 'max:10'],
            'religion' => ['required', 'string', 'max:30'],
            'nationality' => ['required', 'string', 'max:50'],
            'national_id' => ['required', 'string', 'max:50'],
            'present_address' => ['required', 'string', 'max:500'],
            'permanent_address' => ['required', 'string', 'max:500'],
            'father_name' => ['required', 'string', 'max:100'],
            'mother_name' => ['required', 'string', 'max:100'],
            'guardian_name' => ['required', 'string', 'max:100'],
            'guardian_phone' => ['required', 'string', 'max:30'],
            'guardian_email' => ['nullable', 'email', 'max:100'],
            'guardian_relationship' => ['required', 'string', 'max:30'],
            'ssc_board' => ['nullable', 'string', 'max:50'],
            'ssc_year' => ['nullable', 'integer', 'min:1990', 'max:2035'],
            'ssc_group' => ['nullable', 'string', 'max:40'],
            'ssc_roll' => ['nullable', 'string', 'max:40'],
            'hsc_board' => ['nullable', 'string', 'max:50'],
            'hsc_year' => ['nullable', 'integer', 'min:1990', 'max:2035'],
            'hsc_group' => ['nullable', 'string', 'max:40'],
            'hsc_roll' => ['nullable', 'string', 'max:40'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        unset($data['photo']);

        $semester = Semester::find($data['semester_id']);
        $autoWaiver = Admission::calculateMeritWaiver((float) $data['ssc_gpa'], (float) $data['hsc_gpa']);
        $sessionTerm = $data['admission_session'] ?? Admission::suggestIntakeSession($semester);
        $batch = !empty($data['batch']) ? trim($data['batch']) : Admission::suggestNextBatch($semester);
        $appNumber = Admission::generateUniqueApplicationNumber();
        $photoPath = $this->storeUploadedPhoto($request, $appNumber);

        $admission = Admission::create(array_merge($data, [
            'application_number' => $appNumber,
            'submission_source' => 'online',
            'photo_path' => $photoPath,
            'admission_session' => $sessionTerm,
            'batch' => $batch,
            'section' => 'A',
            'shift' => $data['shift'] ?? 'day',
            'student_category' => $data['student_category'] ?? 'regular',
            'nationality' => $data['nationality'] ?? 'Bangladeshi',
            'waiver_percentage' => $autoWaiver,
            'is_waiver_manual' => false,
            'status' => 'applied',
        ]));

        return redirect()->route('public.admission.status', $admission->application_number)
            ->with('submitted_just_now', true);
    }

    public function status(string $applicationNumber)
    {
        $admission = Admission::with(['program.department', 'semester', 'campus', 'enrolledUser'])
            ->where('application_number', $applicationNumber)
            ->firstOrFail();

        $options = $this->getIntakeFormOptions();

        return view('public.admission.status', array_merge($options, [
            'admission' => $admission,
        ]));
    }

    public function track(Request $request)
    {
        $appNo = trim((string) $request->query('app_no', ''));
        $email = trim((string) $request->query('email', ''));
        $admission = null;
        $notFound = false;

        if ($appNo !== '' || $email !== '') {
            $query = Admission::with(['program.department', 'semester', 'campus', 'enrolledUser']);
            if ($appNo !== '') {
                $query->where('application_number', $appNo);
            }
            if ($email !== '') {
                $query->where('email', $email);
            }
            $admission = $query->latest()->first();

            if ($admission) {
                return redirect()->route('public.admission.status', $admission->application_number);
            }
            $notFound = true;
        }

        return view('public.admission.track', [
            'appNo' => $appNo,
            'email' => $email,
            'notFound' => $notFound,
            'officeContact' => $this->getOfficeContact(),
        ]);
    }

    public function resubmit(Request $request, string $applicationNumber)
    {
        $admission = Admission::where('application_number', $applicationNumber)->firstOrFail();

        if ($admission->status !== 'modification_required') {
            return redirect()->route('public.admission.status', $admission->application_number)
                ->with('error', 'Only applications marked as Modification Required can be edited here.');
        }

        $data = $request->validate([
            'applicant_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'program_id' => ['required', 'exists:programs,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'ssc_gpa' => ['required', 'numeric', 'min:0', 'max:5'],
            'hsc_gpa' => ['required', 'numeric', 'min:0', 'max:5'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'in:male,female,other'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'national_id' => ['nullable', 'string', 'max:50'],
            'present_address' => ['nullable', 'string', 'max:500'],
            'permanent_address' => ['nullable', 'string', 'max:500'],
            'father_name' => ['nullable', 'string', 'max:100'],
            'mother_name' => ['nullable', 'string', 'max:100'],
            'guardian_name' => ['nullable', 'string', 'max:100'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'ssc_board' => ['nullable', 'string', 'max:50'],
            'ssc_year' => ['nullable', 'integer', 'min:1990', 'max:2035'],
            'ssc_roll' => ['nullable', 'string', 'max:40'],
            'hsc_board' => ['nullable', 'string', 'max:50'],
            'hsc_year' => ['nullable', 'integer', 'min:1990', 'max:2035'],
            'hsc_roll' => ['nullable', 'string', 'max:40'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        unset($data['photo']);

        $photoPath = $this->storeUploadedPhoto($request, $admission->application_number) ?? $admission->photo_path;
        $autoWaiver = Admission::calculateMeritWaiver((float) $data['ssc_gpa'], (float) $data['hsc_gpa']);

        $admission->update(array_merge($data, [
            'photo_path' => $photoPath,
            'waiver_percentage' => $autoWaiver,
            'is_waiver_manual' => false,
            'status' => 'applied',
        ]));

        return redirect()->route('public.admission.status', $admission->application_number)
            ->with('resubmitted_just_now', true);
    }
}
