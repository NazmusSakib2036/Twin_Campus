<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Campus;
use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Exam;
use App\Models\Faculty;
use App\Models\FacultyProfile;
use App\Models\GuardianProfile;
use App\Models\Mark;
use App\Models\Notice;
use App\Models\Program;
use App\Models\Result;
use App\Models\Role;
use App\Models\Room;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\FaceVerificationServiceInterface;
use App\Services\FinanceService;
use App\Services\OfficialIdentityService;
use App\Services\ProfileApprovalService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UsersAndProfilesSeeder extends Seeder
{
    public function run(): void
    {
        $mainCampus = Campus::where('code', 'MAIN')->first();
        $deptCse = Department::where('code', 'CSE')->first();
        $progCse = Program::where('code', 'BSCSE')->first();
        $semester = Semester::where('is_current', true)->first();
        $academicSession = AcademicSession::where('is_current', true)->first();
        $profDesig = Designation::where('code', 'PROF')->first();
        $assocDesig = Designation::where('code', 'ASSOC_PROF')->first();
        $adminOfficerDesig = Designation::where('code', 'SR_EXEC')->first();
        $room101 = Room::where('room_number', '101')->first();
        $roomLab201 = Room::where('room_number', 'LAB-201')->first();

        $identityService = app(OfficialIdentityService::class);
        $profileApprovalService = app(ProfileApprovalService::class);
        $faceService = app(FaceVerificationServiceInterface::class);
        $financeService = app(FinanceService::class);

        // 1. Super Administrator
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@twincampus.edu'],
            [
                'system_id' => 'USR-2027-0001',
                'name' => 'Dr. Shamsul Alam',
                'phone' => '+880-1711-000001',
                'password' => Hash::make('password'),
                'account_type' => 'admin',
                'status' => 'active',
                'profile_completion_status' => 'approved',
                'verification_status' => 'verified',
                'campus_id' => $mainCampus?->id,
                'email_verified_at' => now(),
            ]
        );
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $superAdmin->roles()->syncWithoutDetaching([$superAdminRole->id]);
        }
        $identityService->generateOfficialId($superAdmin);

        // 2. University Administrator
        $admin = User::updateOrCreate(
            ['email' => 'admin@twincampus.edu'],
            [
                'system_id' => 'USR-2027-0002',
                'name' => 'Mahmudur Rahman',
                'phone' => '+880-1711-000002',
                'password' => Hash::make('password'),
                'account_type' => 'admin',
                'status' => 'active',
                'profile_completion_status' => 'approved',
                'verification_status' => 'verified',
                'campus_id' => $mainCampus?->id,
                'email_verified_at' => now(),
            ]
        );
        $univAdminRole = Role::where('slug', 'university-administrator')->first();
        if ($univAdminRole) {
            $admin->roles()->syncWithoutDetaching([$univAdminRole->id]);
        }
        $identityService->generateOfficialId($admin, $superAdmin);

        // 3. Department Head (CSE) - Dr. Tariq Ahmed
        $deptHead = User::updateOrCreate(
            ['email' => 'head.cse@twincampus.edu'],
            [
                'system_id' => 'USR-2027-0003',
                'name' => 'Prof. Dr. Tariq Ahmed',
                'phone' => '+880-1711-000003',
                'password' => Hash::make('password'),
                'account_type' => 'faculty',
                'status' => 'active',
                'profile_completion_status' => 'approved',
                'verification_status' => 'verified',
                'campus_id' => $mainCampus?->id,
                'department_id' => $deptCse?->id,
                'email_verified_at' => now(),
            ]
        );
        $deptHeadRole = Role::where('slug', 'department-head')->first();
        $facultyRole = Role::where('slug', 'teacher-faculty')->first();
        if ($deptHeadRole) $deptHead->roles()->syncWithoutDetaching([$deptHeadRole->id, $facultyRole?->id]);

        FacultyProfile::updateOrCreate(
            ['user_id' => $deptHead->id],
            [
                'full_legal_name' => 'Dr. Tariq Ahmed',
                'date_of_birth' => '1976-04-12',
                'gender' => 'male',
                'blood_group' => 'A+',
                'phone' => '+880-1711-000003',
                'present_address' => 'House 12, Road 4, Sector 7, Uttara, Dhaka',
                'designation_id' => $profDesig?->id,
                'faculty_id' => $deptCse?->faculty_id,
                'department_id' => $deptCse?->id,
                'employment_type' => 'full_time',
                'joining_date' => '2015-08-01',
                'academic_qualification' => 'Ph.D. in Computer Science (NUS, Singapore)',
                'specialization' => 'Distributed Systems, Cloud Architecture & Machine Learning',
                'experience_years' => 18,
                'room_number' => 'ENG-304',
                'office_hours' => 'Sunday & Tuesday 10:00 AM - 1:00 PM',
                'is_locked' => true,
            ]
        );
        $identityService->generateOfficialId($deptHead, $superAdmin);
        if ($deptCse) {
            $deptCse->update(['head_user_id' => $deptHead->id]);
        }

        // 4. Faculty / Teacher - Dr. Kamal Hossain
        $teacher = User::updateOrCreate(
            ['email' => 'dr.kamal@twincampus.edu'],
            [
                'system_id' => 'USR-2027-0004',
                'name' => 'Dr. Kamal Hossain',
                'phone' => '+880-1711-000004',
                'password' => Hash::make('password'),
                'account_type' => 'faculty',
                'status' => 'active',
                'profile_completion_status' => 'approved',
                'verification_status' => 'verified',
                'campus_id' => $mainCampus?->id,
                'department_id' => $deptCse?->id,
                'email_verified_at' => now(),
            ]
        );
        if ($facultyRole) $teacher->roles()->syncWithoutDetaching([$facultyRole->id]);

        FacultyProfile::updateOrCreate(
            ['user_id' => $teacher->id],
            [
                'full_legal_name' => 'Dr. Kamal Hossain',
                'date_of_birth' => '1982-09-18',
                'gender' => 'male',
                'blood_group' => 'B+',
                'phone' => '+880-1711-000004',
                'present_address' => 'Apartment 4B, Gulshan Lake Vista, Dhaka',
                'designation_id' => $assocDesig?->id,
                'faculty_id' => $deptCse?->faculty_id,
                'department_id' => $deptCse?->id,
                'employment_type' => 'full_time',
                'joining_date' => '2019-01-10',
                'academic_qualification' => 'Ph.D. in Software Engineering (University of Melbourne)',
                'specialization' => 'Software Design Patterns, Automated Verification, Algorithms',
                'experience_years' => 12,
                'room_number' => 'ENG-308',
                'office_hours' => 'Monday & Wednesday 2:00 PM - 4:30 PM',
                'is_locked' => true,
            ]
        );
        $identityService->generateOfficialId($teacher, $superAdmin);

        // 5. Verified Student with Official ID & Digital ID Card
        $studentRole = Role::where('slug', 'student')->first();
        $verifiedStudent = User::updateOrCreate(
            ['email' => 'student.verified@twincampus.edu'],
            [
                'system_id' => 'USR-2027-0005',
                'name' => 'Tanvir Hasan',
                'phone' => '+880-1811-000101',
                'password' => Hash::make('password'),
                'account_type' => 'student',
                'status' => 'active',
                'profile_completion_status' => 'approved',
                'verification_status' => 'verified',
                'campus_id' => $mainCampus?->id,
                'department_id' => $deptCse?->id,
                'email_verified_at' => now(),
            ]
        );
        if ($studentRole) $verifiedStudent->roles()->syncWithoutDetaching([$studentRole->id]);

        StudentProfile::updateOrCreate(
            ['user_id' => $verifiedStudent->id],
            [
                'full_legal_name' => 'Tanvir Hasan',
                'date_of_birth' => '2004-06-25',
                'gender' => 'male',
                'blood_group' => 'O+',
                'nationality' => 'Bangladeshi',
                'present_address' => 'Plot 55, Road 11, Banani, Dhaka',
                'permanent_address' => 'Village: Rasulpur, Upazila: Feni Sadar, Feni',
                'phone' => '+880-1811-000101',
                'emergency_contact' => '+880-1712-998877 (Father)',
                'faculty_id' => $deptCse?->faculty_id,
                'department_id' => $deptCse?->id,
                'program_id' => $progCse?->id,
                'degree_level' => 'undergraduate',
                'admission_semester_id' => $semester?->id,
                'academic_session_id' => $academicSession?->id,
                'batch' => 'Batch 58',
                'section' => 'A',
                'enrollment_date' => '2026-01-10',
                'student_category' => 'regular',
                'father_name' => 'Nurul Hasan',
                'mother_name' => 'Shamsun Nahar',
                'guardian_name' => 'Nurul Hasan',
                'guardian_phone' => '+880-1712-998877',
                'guardian_email' => 'nurul.hasan@example.com',
                'guardian_relationship' => 'Father',
                'current_cgpa' => 3.82,
                'completed_credits' => 42.0,
                'remaining_credits' => 98.0,
                'academic_status' => 'good_standing',
                'is_locked' => true,
            ]
        );
        $identityRecord = $identityService->generateOfficialId($verifiedStudent, $admin);

        // Optional biometric consent & mock enrollment for verified student
        $faceService->recordConsent(
            $verifiedStudent,
            'I hereby grant explicit, voluntary consent to Twin Campus for facial biometric processing for optional identity verification.',
            '127.0.0.1'
        );
        $faceService->enrollFace($verifiedStudent, 'tanvir_hasan_biometric_face_feature_sample_vector', 0.96, 0.92);

        // 6. Student Pending Approval
        $pendingStudent = User::updateOrCreate(
            ['email' => 'student.pending@twincampus.edu'],
            [
                'system_id' => 'USR-2027-0006',
                'name' => 'Nusrat Jahan',
                'phone' => '+880-1811-000102',
                'password' => Hash::make('password'),
                'account_type' => 'student',
                'status' => 'active',
                'profile_completion_status' => 'submitted',
                'verification_status' => 'pending',
                'campus_id' => $mainCampus?->id,
                'department_id' => $deptCse?->id,
                'email_verified_at' => now(),
            ]
        );
        if ($studentRole) $pendingStudent->roles()->syncWithoutDetaching([$studentRole->id]);

        $pendingProfileData = [
            'full_legal_name' => 'Nusrat Jahan',
            'date_of_birth' => '2005-02-14',
            'gender' => 'female',
            'blood_group' => 'A+',
            'nationality' => 'Bangladeshi',
            'present_address' => 'House 42, Road 7, Dhanmondi, Dhaka',
            'permanent_address' => 'House 42, Road 7, Dhanmondi, Dhaka',
            'phone' => '+880-1811-000102',
            'emergency_contact' => '+880-1911-334455 (Mother)',
            'faculty_id' => $deptCse?->faculty_id,
            'department_id' => $deptCse?->id,
            'program_id' => $progCse?->id,
            'degree_level' => 'undergraduate',
            'admission_semester_id' => $semester?->id,
            'academic_session_id' => $academicSession?->id,
            'batch' => 'Batch 59',
            'section' => 'B',
            'enrollment_date' => '2027-01-12',
            'student_category' => 'regular',
            'father_name' => 'Jahangir Alam',
            'mother_name' => 'Farida Yasmin',
            'guardian_name' => 'Jahangir Alam',
            'guardian_phone' => '+880-1911-334455',
            'guardian_relationship' => 'Father',
        ];

        StudentProfile::updateOrCreate(['user_id' => $pendingStudent->id], $pendingProfileData);
        $profileApprovalService->submitProfile($pendingStudent, $pendingProfileData);

        // 7. Student Correction Required
        $correctionStudent = User::updateOrCreate(
            ['email' => 'student.correction@twincampus.edu'],
            [
                'system_id' => 'USR-2027-0007',
                'name' => 'Sabbir Ahmed',
                'phone' => '+880-1811-000103',
                'password' => Hash::make('password'),
                'account_type' => 'student',
                'status' => 'active',
                'profile_completion_status' => 'correction_required',
                'verification_status' => 'pending',
                'campus_id' => $mainCampus?->id,
                'department_id' => $deptCse?->id,
                'email_verified_at' => now(),
            ]
        );
        if ($studentRole) $correctionStudent->roles()->syncWithoutDetaching([$studentRole->id]);

        $correctionProfileData = [
            'full_legal_name' => 'Sabbir Ahmed',
            'date_of_birth' => '2004-11-03',
            'gender' => 'male',
            'blood_group' => 'B+',
            'nationality' => 'Bangladeshi',
            'present_address' => 'Mirpur DOHS, Dhaka',
            'phone' => '+880-1811-000103',
            'faculty_id' => $deptCse?->faculty_id,
            'department_id' => $deptCse?->id,
            'program_id' => $progCse?->id,
        ];
        StudentProfile::updateOrCreate(['user_id' => $correctionStudent->id], $correctionProfileData);
        $sub = $profileApprovalService->submitProfile($correctionStudent, $correctionProfileData);
        $profileApprovalService->requestCorrection(
            $sub,
            $admin,
            ['date_of_birth', 'father_name', 'guardian_phone'],
            'Please verify date of birth according to SSC Certificate and provide valid emergency guardian contact number.'
        );

        // 8. Staff User
        $staffUser = User::updateOrCreate(
            ['email' => 'staff@twincampus.edu'],
            [
                'system_id' => 'USR-2027-0008',
                'name' => 'Kamrul Islam',
                'phone' => '+880-1611-000008',
                'password' => Hash::make('password'),
                'account_type' => 'staff',
                'status' => 'active',
                'profile_completion_status' => 'approved',
                'verification_status' => 'verified',
                'campus_id' => $mainCampus?->id,
                'department_id' => $deptCse?->id,
                'email_verified_at' => now(),
            ]
        );
        $staffRole = Role::where('slug', 'staff')->first();
        if ($staffRole) $staffUser->roles()->syncWithoutDetaching([$staffRole->id]);

        StaffProfile::updateOrCreate(
            ['user_id' => $staffUser->id],
            [
                'full_legal_name' => 'Kamrul Islam',
                'date_of_birth' => '1988-03-21',
                'gender' => 'male',
                'phone' => '+880-1611-000008',
                'present_address' => 'Badda, Dhaka',
                'designation_id' => $adminOfficerDesig?->id,
                'department_id' => $deptCse?->id,
                'employment_type' => 'full_time',
                'joining_date' => '2021-03-01',
                'emergency_contact' => '+880-1711-998811',
                'duties_description' => 'Departmental records management, room allocation coordination, and inventory management.',
                'is_locked' => true,
            ]
        );
        $identityService->generateOfficialId($staffUser, $admin);

        // 9. Guardian User
        $guardianUser = User::updateOrCreate(
            ['email' => 'guardian@twincampus.edu'],
            [
                'system_id' => 'USR-2027-0009',
                'name' => 'Nurul Hasan',
                'phone' => '+880-1712-998877',
                'password' => Hash::make('password'),
                'account_type' => 'guardian',
                'status' => 'active',
                'profile_completion_status' => 'approved',
                'verification_status' => 'verified',
                'campus_id' => $mainCampus?->id,
                'email_verified_at' => now(),
            ]
        );
        $guardianRole = Role::where('slug', 'guardian')->first();
        if ($guardianRole) $guardianUser->roles()->syncWithoutDetaching([$guardianRole->id]);

        GuardianProfile::updateOrCreate(
            ['user_id' => $guardianUser->id],
            [
                'full_legal_name' => 'Nurul Hasan',
                'phone' => '+880-1712-998877',
                'address' => 'Plot 55, Road 11, Banani, Dhaka',
                'occupation' => 'Chief Financial Consultant',
                'organization' => 'Apex Financial Advisory Ltd.',
                'national_id' => '19682691234567890',
                'student_relationship' => 'Father',
                'linked_student_user_id' => $verifiedStudent->id,
            ]
        );

        // 10. Courses Sections, Routines, and Registrations
        $cse101 = Course::where('code', 'CSE101')->first();
        $cse211 = Course::where('code', 'CSE211')->first();
        $cse301 = Course::where('code', 'CSE301')->first();

        if ($cse211 && $semester && $teacher && $room101) {
            $secA = Section::updateOrCreate(
                ['course_id' => $cse211->id, 'semester_id' => $semester->id, 'name' => 'A'],
                ['capacity' => 45, 'enrolled_count' => 32, 'faculty_user_id' => $teacher->id, 'room_id' => $room101->id]
            );

            // Class Schedule Routine
            ClassSchedule::updateOrCreate(
                ['section_id' => $secA->id, 'day_of_week' => 'Sunday'],
                [
                    'semester_id' => $semester->id,
                    'room_id' => $room101->id,
                    'faculty_user_id' => $teacher->id,
                    'start_time' => '10:00:00',
                    'end_time' => '11:30:00',
                    'is_published' => true,
                ]
            );
            ClassSchedule::updateOrCreate(
                ['section_id' => $secA->id, 'day_of_week' => 'Tuesday'],
                [
                    'semester_id' => $semester->id,
                    'room_id' => $room101->id,
                    'faculty_user_id' => $teacher->id,
                    'start_time' => '10:00:00',
                    'end_time' => '11:30:00',
                    'is_published' => true,
                ]
            );

            // Register verified student in course
            CourseRegistration::updateOrCreate(
                ['student_user_id' => $verifiedStudent->id, 'course_id' => $cse211->id, 'semester_id' => $semester->id],
                [
                    'section_id' => $secA->id,
                    'status' => 'approved',
                    'advisor_approved' => true,
                    'advisor_approved_at' => now(),
                    'advisor_user_id' => $deptHead->id,
                ]
            );

            // Create Attendance Session with QR token
            $qrToken = hash('sha256', "SESSION_{$secA->id}_" . now()->toDateString() . '_' . Str::random(20));
            $attSession = AttendanceSession::updateOrCreate(
                ['section_id' => $secA->id, 'session_date' => now()->toDateString()],
                [
                    'faculty_user_id' => $teacher->id,
                    'session_time' => '10:00:00',
                    'topic' => 'Polymorphism and Dynamic Method Dispatch in Modern Architectures',
                    'qr_token' => $qrToken,
                    'token_expires_at' => now()->addHours(2),
                    'is_active' => true,
                    'status' => 'open',
                ]
            );

            AttendanceRecord::updateOrCreate(
                ['attendance_session_id' => $attSession->id, 'student_user_id' => $verifiedStudent->id],
                [
                    'status' => 'present',
                    'verification_method' => 'qr_scan',
                    'check_in_time' => now(),
                    'ip_address' => '127.0.0.1',
                    'notes' => 'Dynamic QR verification checked',
                ]
            );

            // Add previous semester results for student CGPA calculations
            if ($cse101) {
                Result::updateOrCreate(
                    ['student_user_id' => $verifiedStudent->id, 'semester_id' => $semester->id, 'course_id' => $cse101->id],
                    [
                        'section_id' => $secA->id,
                        'total_marks' => 88.50,
                        'letter_grade' => 'A+',
                        'grade_point' => 4.00,
                        'credits_earned' => 3.0,
                        'status' => 'published',
                        'published_at' => now()->subMonths(3),
                    ]
                );
            }

            // Generate Semester Invoice & process payment
            $invoice = $financeService->generateSemesterInvoice($verifiedStudent, $semester);
            $financeService->processPayment($invoice, $invoice->payable_amount, 'bkash', 'BKASH-DEMO-TRX-99881');
        }

        // 11. Official Notices
        Notice::updateOrCreate(
            ['slug' => 'spring-2027-official-commencement-guidelines'],
            [
                'title' => 'Official Commencement Notice for Spring 2027 Academic Session',
                'content' => 'The University Academic Council hereby welcomes all faculty members and students to the Spring 2027 session. Course registrations and biometric profile verifications are currently active across all departments. All students are advised to check class routines on the Twin Campus platform.',
                'target_audience' => 'all',
                'department_id' => null,
                'published_by' => $superAdmin->id,
                'is_emergency' => false,
                'is_published' => true,
                'published_at' => now(),
            ]
        );

        Notice::updateOrCreate(
            ['slug' => 'cse-capstone-project-defense-schedule'],
            [
                'title' => 'Department of CSE: Final Capstone Defense Schedule',
                'content' => 'Final year students enrolled in CSE400 Capstone are required to submit draft reports to supervisor faculty by the end of this month. Defense sessions will take place in the Turing Memorial Seminar Hall (SEM-301).',
                'target_audience' => 'department',
                'department_id' => $deptCse?->id,
                'published_by' => $deptHead->id,
                'is_emergency' => false,
                'is_published' => true,
                'published_at' => now(),
            ]
        );
    }
}

