<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Building;
use App\Models\Campus;
use App\Models\CampusMapElement;
use App\Models\CostPackage;
use App\Models\Course;
use App\Models\Curriculum;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Faculty;
use App\Models\FeeStructure;
use App\Models\Floor;
use App\Models\GradingScale;
use App\Models\Program;
use App\Models\Room;
use App\Models\Scholarship;
use App\Models\Semester;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AcademicAndCampusSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Campuses
        $mainCampus = Campus::updateOrCreate(
            ['code' => 'MAIN'],
            [
                'name' => 'Twin Campus - Central Academic Valley',
                'address' => 'Plot 14, Knowledge City Avenue, Dhaka 1229',
                'contact_email' => 'maincampus@twincampus.edu',
                'contact_phone' => '+880-2-9887711',
                'is_main' => true,
                'status' => 'active',
            ]
        );

        $cityCampus = Campus::updateOrCreate(
            ['code' => 'CITY'],
            [
                'name' => 'Twin Campus - Innovation & Executive Hub',
                'address' => 'Road 27, Dhanmondi, Dhaka 1209',
                'contact_email' => 'citycampus@twincampus.edu',
                'contact_phone' => '+880-2-9112233',
                'is_main' => false,
                'status' => 'active',
            ]
        );

        // 2. Faculties
        $fse = Faculty::updateOrCreate(
            ['code' => 'FSE'],
            ['name' => 'Faculty of Science & Engineering', 'description' => 'Computing, electrical, and scientific disciplines']
        );

        $fba = Faculty::updateOrCreate(
            ['code' => 'FBA'],
            ['name' => 'Faculty of Business Administration', 'description' => 'Business, finance, management and analytics']
        );

        $fass = Faculty::updateOrCreate(
            ['code' => 'FASS'],
            ['name' => 'Faculty of Arts & Social Sciences', 'description' => 'Languages, media and liberal arts']
        );

        $fol = Faculty::updateOrCreate(
            ['code' => 'FOL'],
            ['name' => 'Faculty of Law', 'description' => 'Jurisprudence, constitutional and international law']
        );

        // 3. Departments
        $deptCse = Department::updateOrCreate(
            ['code' => 'CSE'],
            [
                'faculty_id' => $fse->id,
                'name' => 'Department of Computer Science & Engineering',
                'contact_email' => 'cse@twincampus.edu',
                'contact_phone' => '+880-2-9887711-201',
            ]
        );

        $deptEee = Department::updateOrCreate(
            ['code' => 'EEE'],
            [
                'faculty_id' => $fse->id,
                'name' => 'Department of Electrical & Electronic Engineering',
                'contact_email' => 'eee@twincampus.edu',
                'contact_phone' => '+880-2-9887711-202',
            ]
        );

        $deptBba = Department::updateOrCreate(
            ['code' => 'BBA'],
            [
                'faculty_id' => $fba->id,
                'name' => 'Department of Business Administration',
                'contact_email' => 'bba@twincampus.edu',
                'contact_phone' => '+880-2-9887711-203',
            ]
        );

        $deptEng = Department::updateOrCreate(
            ['code' => 'ENG'],
            [
                'faculty_id' => $fass->id,
                'name' => 'Department of English & Modern Languages',
                'contact_email' => 'english@twincampus.edu',
                'contact_phone' => '+880-2-9887711-204',
            ]
        );

        $deptLaw = Department::updateOrCreate(
            ['code' => 'LAW'],
            [
                'faculty_id' => $fol->id,
                'name' => 'Department of Law & Human Rights',
                'contact_email' => 'law@twincampus.edu',
                'contact_phone' => '+880-2-9887711-205',
            ]
        );

        $deptBtex = Department::updateOrCreate(
            ['code' => 'BTEX'],
            [
                'faculty_id' => $fse->id,
                'name' => 'Department of Textile Engineering',
                'contact_email' => 'textile@twincampus.edu',
                'contact_phone' => '+880-2-9887711-206',
            ]
        );

        // 4. Designations
        $designations = [
            ['title' => 'Professor', 'code' => 'PROF', 'rank_order' => 1, 'type' => 'faculty'],
            ['title' => 'Associate Professor', 'code' => 'ASSOC_PROF', 'rank_order' => 2, 'type' => 'faculty'],
            ['title' => 'Assistant Professor', 'code' => 'ASST_PROF', 'rank_order' => 3, 'type' => 'faculty'],
            ['title' => 'Senior Lecturer', 'code' => 'SR_LECT', 'rank_order' => 4, 'type' => 'faculty'],
            ['title' => 'Lecturer', 'code' => 'LECT', 'rank_order' => 5, 'type' => 'faculty'],
            ['title' => 'Registrar', 'code' => 'REGISTRAR', 'rank_order' => 1, 'type' => 'admin'],
            ['title' => 'Controller of Examinations', 'code' => 'EXAM_CTRL', 'rank_order' => 2, 'type' => 'admin'],
            ['title' => 'Chief Accounts Officer', 'code' => 'ACCOUNTS_OFFICER', 'rank_order' => 3, 'type' => 'staff'],
            ['title' => 'Admission Director', 'code' => 'ADM_DIR', 'rank_order' => 4, 'type' => 'staff'],
            ['title' => 'Senior Executive Officer', 'code' => 'SR_EXEC', 'rank_order' => 10, 'type' => 'staff'],
            ['title' => 'Laboratory Technologist', 'code' => 'LAB_TECH', 'rank_order' => 12, 'type' => 'staff'],
        ];

        foreach ($designations as $d) {
            Designation::updateOrCreate(['code' => $d['code']], $d);
        }

        // 5. Academic Sessions & Semesters
        $session2027 = AcademicSession::updateOrCreate(
            ['name' => '2026-2027'],
            ['year' => 2027, 'is_current' => true, 'status' => 'active']
        );

        $spring2027 = Semester::updateOrCreate(
            ['name' => 'Spring 2027'],
            [
                'academic_session_id' => $session2027->id,
                'term' => 'spring',
                'start_date' => Carbon::parse('2027-01-15'),
                'end_date' => Carbon::parse('2027-05-30'),
                'is_current' => true,
                'registration_open' => true,
                'registration_start_date' => Carbon::parse('2026-12-15'),
                'registration_end_date' => Carbon::parse('2027-01-12'),
                'class_start_date' => Carbon::parse('2027-01-15'),
                'class_end_date' => Carbon::parse('2027-05-15'),
                'first_installment_last_date' => Carbon::parse('2027-02-15'),
                'second_installment_last_date' => Carbon::parse('2027-03-20'),
                'third_installment_last_date' => Carbon::parse('2027-05-10'),
                'semester_drop_last_date' => Carbon::parse('2027-02-20'),
                'add_drop_start_date' => Carbon::parse('2027-01-15'),
                'add_drop_end_date' => Carbon::parse('2027-01-25'),
                'midterm_start_date' => Carbon::parse('2027-03-05'),
                'midterm_end_date' => Carbon::parse('2027-03-14'),
                'final_exam_start_date' => Carbon::parse('2027-05-18'),
                'final_exam_end_date' => Carbon::parse('2027-05-30'),
            ]
        );

        $summer2027 = Semester::updateOrCreate(
            ['name' => 'Summer 2027'],
            [
                'academic_session_id' => $session2027->id,
                'term' => 'summer',
                'start_date' => Carbon::parse('2027-06-15'),
                'end_date' => Carbon::parse('2027-09-15'),
                'is_current' => false,
                'registration_open' => false,
            ]
        );

        $fall2027 = Semester::updateOrCreate(
            ['name' => 'Fall 2027'],
            [
                'academic_session_id' => $session2027->id,
                'term' => 'fall',
                'start_date' => Carbon::parse('2027-09-20'),
                'end_date' => Carbon::parse('2027-12-30'),
                'is_current' => false,
                'registration_open' => false,
            ]
        );

        // 6. Programs
        $progCse = Program::updateOrCreate(
            ['code' => 'BSCSE'],
            [
                'department_id' => $deptCse->id,
                'name' => 'Bachelor of Science in Computer Science & Engineering (CSE)',
                'degree_level' => 'undergraduate',
                'total_credits' => 140.0,
                'duration_semesters' => 8,
            ]
        );

        $progEcse = Program::updateOrCreate(
            ['code' => 'ECSE'],
            [
                'department_id' => $deptCse->id,
                'name' => 'B.Sc. in Computer Science & Engineering (Evening / Diploma Holders)',
                'degree_level' => 'undergraduate',
                'total_credits' => 116.0,
                'duration_semesters' => 6,
            ]
        );

        $progEee = Program::updateOrCreate(
            ['code' => 'EEE'],
            [
                'department_id' => $deptEee->id,
                'name' => 'Bachelor of Science in Electrical & Electronic Engineering (EEE)',
                'degree_level' => 'undergraduate',
                'total_credits' => 142.0,
                'duration_semesters' => 8,
            ]
        );

        $progBtex = Program::updateOrCreate(
            ['code' => 'BTEX'],
            [
                'department_id' => $deptBtex->id,
                'name' => 'Bachelor of Science in Textile Engineering (BTEX)',
                'degree_level' => 'undergraduate',
                'total_credits' => 160.0,
                'duration_semesters' => 8,
            ]
        );

        $progEng = Program::updateOrCreate(
            ['code' => 'ENG'],
            [
                'department_id' => $deptEng->id,
                'name' => 'Bachelor of Arts (Hons) in English',
                'degree_level' => 'undergraduate',
                'total_credits' => 124.0,
                'duration_semesters' => 8,
            ]
        );

        $progBba = Program::updateOrCreate(
            ['code' => 'BBA'],
            [
                'department_id' => $deptBba->id,
                'name' => 'Bachelor of Business Administration (BBA)',
                'degree_level' => 'undergraduate',
                'total_credits' => 126.0,
                'duration_semesters' => 8,
            ]
        );

        $progLlb = Program::updateOrCreate(
            ['code' => 'LLB'],
            [
                'department_id' => $deptLaw->id,
                'name' => 'Bachelor of Laws (LL.B. Hons)',
                'degree_level' => 'undergraduate',
                'total_credits' => 132.0,
                'duration_semesters' => 8,
            ]
        );

        // 7. Courses
        $courses = [
            ['code' => 'CSE101', 'title' => 'Structured Programming Language', 'credit_hours' => 3.0, 'lecture_hours' => 3.0, 'lab_hours' => 0.0, 'course_type' => 'theory', 'department_id' => $deptCse->id],
            ['code' => 'CSE102', 'title' => 'Structured Programming Lab', 'credit_hours' => 1.5, 'lecture_hours' => 0.0, 'lab_hours' => 3.0, 'course_type' => 'lab', 'department_id' => $deptCse->id],
            ['code' => 'CSE211', 'title' => 'Object Oriented Programming', 'credit_hours' => 3.0, 'lecture_hours' => 3.0, 'lab_hours' => 0.0, 'course_type' => 'theory', 'department_id' => $deptCse->id],
            ['code' => 'CSE212', 'title' => 'Object Oriented Programming Lab', 'credit_hours' => 1.5, 'lecture_hours' => 0.0, 'lab_hours' => 3.0, 'course_type' => 'lab', 'department_id' => $deptCse->id],
            ['code' => 'CSE301', 'title' => 'Database Management Systems', 'credit_hours' => 3.0, 'lecture_hours' => 3.0, 'lab_hours' => 0.0, 'course_type' => 'theory', 'department_id' => $deptCse->id],
            ['code' => 'CSE302', 'title' => 'Database Management Systems Lab', 'credit_hours' => 1.5, 'lecture_hours' => 0.0, 'lab_hours' => 3.0, 'course_type' => 'lab', 'department_id' => $deptCse->id],
            ['code' => 'CSE315', 'title' => 'Data Communication & Computer Networks', 'credit_hours' => 3.0, 'lecture_hours' => 3.0, 'lab_hours' => 0.0, 'course_type' => 'theory', 'department_id' => $deptCse->id],
            ['code' => 'MAT101', 'title' => 'Differential & Integral Calculus', 'credit_hours' => 3.0, 'lecture_hours' => 3.0, 'lab_hours' => 0.0, 'course_type' => 'theory', 'department_id' => $deptCse->id],
            ['code' => 'ENG101', 'title' => 'Basic Functional English', 'credit_hours' => 3.0, 'lecture_hours' => 3.0, 'lab_hours' => 0.0, 'course_type' => 'theory', 'department_id' => $deptEng->id],
            ['code' => 'ACT101', 'title' => 'Principles of Accounting', 'credit_hours' => 3.0, 'lecture_hours' => 3.0, 'lab_hours' => 0.0, 'course_type' => 'theory', 'department_id' => $deptBba->id],
        ];

        $courseModels = [];
        foreach ($courses as $c) {
            $courseModels[$c['code']] = Course::updateOrCreate(['code' => $c['code']], $c);
        }

        // Curricula mappings for BSCSE
        foreach ($courseModels as $idx => $cm) {
            if ($cm->department_id === $deptCse->id || $cm->code === 'ENG101') {
                Curriculum::updateOrCreate(
                    ['program_id' => $progCse->id, 'course_id' => $cm->id],
                    ['semester_level' => 1, 'is_core' => true]
                );
            }
        }

        // 8. Grading Scale (UGC Standard)
        $grades = [
            ['letter_grade' => 'A+', 'min_percentage' => 80.00, 'max_percentage' => 100.00, 'grade_point' => 4.00, 'remarks' => 'Outstanding'],
            ['letter_grade' => 'A',  'min_percentage' => 75.00, 'max_percentage' => 79.99,  'grade_point' => 3.75, 'remarks' => 'Excellent'],
            ['letter_grade' => 'A-', 'min_percentage' => 70.00, 'max_percentage' => 74.99,  'grade_point' => 3.50, 'remarks' => 'Very Good'],
            ['letter_grade' => 'B+', 'min_percentage' => 65.00, 'max_percentage' => 69.99,  'grade_point' => 3.25, 'remarks' => 'Good'],
            ['letter_grade' => 'B',  'min_percentage' => 60.00, 'max_percentage' => 64.99,  'grade_point' => 3.00, 'remarks' => 'Satisfactory'],
            ['letter_grade' => 'B-', 'min_percentage' => 55.00, 'max_percentage' => 59.99,  'grade_point' => 2.75, 'remarks' => 'Above Average'],
            ['letter_grade' => 'C+', 'min_percentage' => 50.00, 'max_percentage' => 54.99,  'grade_point' => 2.50, 'remarks' => 'Average'],
            ['letter_grade' => 'C',  'min_percentage' => 45.00, 'max_percentage' => 49.99,  'grade_point' => 2.25, 'remarks' => 'Below Average'],
            ['letter_grade' => 'D',  'min_percentage' => 40.00, 'max_percentage' => 44.99,  'grade_point' => 2.00, 'remarks' => 'Pass'],
            ['letter_grade' => 'F',  'min_percentage' => 0.00,  'max_percentage' => 39.99,  'grade_point' => 0.00, 'remarks' => 'Fail'],
        ];

        foreach ($grades as $g) {
            GradingScale::updateOrCreate(['letter_grade' => $g['letter_grade']], $g);
        }

        // 9. Fee Structures
        $feeStructures = [
            ['program_id' => $progCse->id, 'name' => 'CSE Tuition Fee per Credit', 'fee_type' => 'tuition', 'amount' => 2500.00, 'is_per_credit' => true],
            ['program_id' => $progCse->id, 'name' => 'Engineering Lab & Cloud Sandbox Access', 'fee_type' => 'lab', 'amount' => 2500.00, 'is_per_credit' => false],
            ['program_id' => null, 'name' => 'Semester Activity & Student Welfare Fee', 'fee_type' => 'semester', 'amount' => 3500.00, 'is_per_credit' => false],
            ['program_id' => null, 'name' => 'Central Digital Library Access', 'fee_type' => 'library', 'amount' => 1000.00, 'is_per_credit' => false],
        ];

        foreach ($feeStructures as $fs) {
            FeeStructure::updateOrCreate(['name' => $fs['name']], $fs);
        }

        // Standard Institutional Cost Package (0677) & Line Rates
        $pkg0677 = CostPackage::updateOrCreate(
            ['package_code' => '0677'],
            [
                'program_id' => $progCse->id,
                'package_name' => '0677',
                'serial_number' => '677',
                'currency' => 'Taka',
                'per_credit_fee' => 3000.00,
                'semester_fee' => 5500.00,
                'admission_fee' => 13000.00,
                'lab_library_fee' => 5000.00,
                'foundation_course_fee' => 5000.00,
                'is_active' => true,
            ]
        );
        $pkg0677->rates()->delete();
        foreach ([
            ['cost_head' => 'Foundation Course Fee', 'cost_amount' => 5000.00, 'frequency_type' => 'Per Non-Credit', 'sort_order' => 1],
            ['cost_head' => 'Semester Fee', 'cost_amount' => 5500.00, 'frequency_type' => 'Per Semester', 'sort_order' => 2],
            ['cost_head' => 'Admission Fee', 'cost_amount' => 13000.00, 'frequency_type' => 'One Time', 'sort_order' => 3],
            ['cost_head' => 'Computer Lab & Library Fee', 'cost_amount' => 5000.00, 'frequency_type' => 'One Time', 'sort_order' => 4],
            ['cost_head' => 'Per Credit Fee', 'cost_amount' => 3000.00, 'frequency_type' => 'Per Credit', 'sort_order' => 5],
        ] as $rate) {
            $pkg0677->rates()->create($rate);
        }

        // Scholarships
        ScholarshipsSeeder:
        Scholarship::updateOrCreate(
            ['code' => 'MERIT-100'],
            ['name' => 'Chancellor\'s Merit Excellence Waiver', 'waiver_percentage' => 100.00, 'description' => '100% tuition waiver for semester GPA 4.00']
        );
        Scholarship::updateOrCreate(
            ['code' => 'MERIT-50'],
            ['name' => 'SSC & HSC Merit Waiver - 50% (GPA 5.00 in both)', 'waiver_percentage' => 50.00, 'description' => '50% tuition waiver for achieving GPA 5.00 in both SSC and HSC']
        );
        Scholarship::updateOrCreate(
            ['code' => 'MERIT-30'],
            ['name' => 'SSC & HSC Merit Waiver - 30% (GPA 4.80 - 4.99)', 'waiver_percentage' => 30.00, 'description' => '30% tuition waiver for achieving GPA 4.80 - 4.99 in both SSC and HSC']
        );
        Scholarship::updateOrCreate(
            ['code' => 'MERIT-20'],
            ['name' => 'SSC & HSC Merit Waiver - 20% (GPA 4.50 - 4.79)', 'waiver_percentage' => 20.00, 'description' => '20% tuition waiver for achieving GPA 4.50 - 4.79 in both SSC and HSC']
        );
        Scholarship::updateOrCreate(
            ['code' => 'MERIT-10'],
            ['name' => 'SSC & HSC Merit Waiver - 10% (GPA 4.00 - 4.49)', 'waiver_percentage' => 10.00, 'description' => '10% tuition waiver for achieving GPA 4.00 - 4.49 in both SSC and HSC']
        );
        Scholarship::updateOrCreate(
            ['code' => 'MERIT-05'],
            ['name' => 'SSC & HSC Merit Waiver - 5% (GPA 3.50 - 3.99)', 'waiver_percentage' => 5.00, 'description' => '5% tuition waiver for achieving GPA 3.50 - 3.99 in both SSC and HSC']
        );
        Scholarship::updateOrCreate(
            ['code' => 'MERIT-CUSTOM'],
            ['name' => 'Admission Merit / Special Approved Waiver', 'waiver_percentage' => 0.00, 'description' => 'Custom admission waiver approved by Admissions Committee']
        );
        Scholarship::updateOrCreate(
            ['code' => 'AID-25'],
            ['name' => 'Need-Based Educational Financial Aid', 'waiver_percentage' => 25.00, 'description' => '25% financial assistance upon committee review']
        );

        // 10. Digital Twin 2D Campus: Buildings, Floors, Rooms, and Map Elements
        // Interactive 2D SVG Building Coordinates on the Campus Canvas (800x600 viewBox)
        $bldEng = Building::updateOrCreate(
            ['code' => 'BLD-ENG'],
            [
                'campus_id' => $mainCampus->id,
                'name' => 'Engineering & Computing Complex (Building 1)',
                'total_floors' => 5,
                'primary_use' => 'academic',
                'description' => 'Houses CSE, EEE departments, AI Research Labs, and Smart Classrooms',
                'svg_x' => 80.00,
                'svg_y' => 120.00,
                'svg_width' => 190.00,
                'svg_height' => 140.00,
                'svg_shape' => 'rect',
                'svg_color' => '#2563EB',
                'accent_color' => '#1D4ED8',
                'icon_name' => 'cpu',
                'status' => 'operational',
            ]
        );

        $bldAdmin = Building::updateOrCreate(
            ['code' => 'BLD-ADM'],
            [
                'campus_id' => $mainCampus->id,
                'name' => 'Twin Campus Administrative Secretariat (Building 2)',
                'total_floors' => 4,
                'primary_use' => 'administration',
                'description' => 'Office of the Vice Chancellor, Registrar, Admissions, and Finance',
                'svg_x' => 330.00,
                'svg_y' => 90.00,
                'svg_width' => 160.00,
                'svg_height' => 120.00,
                'svg_shape' => 'rect',
                'svg_color' => '#101C3A',
                'accent_color' => '#1E293B',
                'icon_name' => 'landmark',
                'status' => 'operational',
            ]
        );

        $bldSci = Building::updateOrCreate(
            ['code' => 'BLD-SCI'],
            [
                'campus_id' => $mainCampus->id,
                'name' => 'Science & Innovation Labs (Building 3)',
                'total_floors' => 4,
                'primary_use' => 'lab',
                'description' => 'Microprocessor, telecommunication, and robotics experimental laboratories',
                'svg_x' => 550.00,
                'svg_y' => 130.00,
                'svg_width' => 180.00,
                'svg_height' => 130.00,
                'svg_shape' => 'rect',
                'svg_color' => '#0D9488',
                'accent_color' => '#0F766E',
                'icon_name' => 'flask-conical',
                'status' => 'operational',
            ]
        );

        $bldLib = Building::updateOrCreate(
            ['code' => 'BLD-LIB'],
            [
                'campus_id' => $mainCampus->id,
                'name' => 'Central Digital Library & Research Archive (Building 4)',
                'total_floors' => 3,
                'primary_use' => 'library',
                'description' => 'Multi-tier quiet study zones, 24/7 digital archive terminals and thesis depository',
                'svg_x' => 120.00,
                'svg_y' => 340.00,
                'svg_width' => 160.00,
                'svg_height' => 130.00,
                'svg_shape' => 'rect',
                'svg_color' => '#7C3AED',
                'accent_color' => '#6D28D9',
                'icon_name' => 'book-open',
                'status' => 'operational',
            ]
        );

        $bldAud = Building::updateOrCreate(
            ['code' => 'BLD-AUD'],
            [
                'campus_id' => $mainCampus->id,
                'name' => 'Grand University Auditorium & Convention Hall (Building 5)',
                'total_floors' => 2,
                'primary_use' => 'auditorium',
                'description' => '1,200 capacity state-of-the-art auditorium for convocations and symposiums',
                'svg_x' => 530.00,
                'svg_y' => 330.00,
                'svg_width' => 190.00,
                'svg_height' => 150.00,
                'svg_shape' => 'rect',
                'svg_color' => '#D97706',
                'accent_color' => '#B45309',
                'icon_name' => 'mic',
                'status' => 'operational',
            ]
        );

        // Floors for Engineering Building
        $f1 = Floor::updateOrCreate(
            ['building_id' => $bldEng->id, 'floor_number' => 1],
            ['floor_name' => 'Level 1: General Classrooms & Student Lounge']
        );
        $f2 = Floor::updateOrCreate(
            ['building_id' => $bldEng->id, 'floor_number' => 2],
            ['floor_name' => 'Level 2: Software Engineering & Data Science Labs']
        );
        $f3 = Floor::updateOrCreate(
            ['building_id' => $bldEng->id, 'floor_number' => 3],
            ['floor_name' => 'Level 3: Advanced Computing & Seminar Halls']
        );

        // Rooms for Engineering Building
        $r101 = Room::updateOrCreate(
            ['building_id' => $bldEng->id, 'room_number' => '101'],
            [
                'floor_id' => $f1->id,
                'name' => 'Smart Classroom 101',
                'room_type' => 'classroom',
                'capacity' => 60,
                'current_occupancy_estimate' => 38,
                'facilities' => ['Interactive Touch Display', 'Dual 4K Projectors', 'Air Conditioned', 'Microphone Array', 'Wi-Fi 6'],
                'status' => 'available',
            ]
        );

        $r102 = Room::updateOrCreate(
            ['building_id' => $bldEng->id, 'room_number' => '102'],
            [
                'floor_id' => $f1->id,
                'name' => 'Lecture Gallery 102',
                'room_type' => 'classroom',
                'capacity' => 80,
                'current_occupancy_estimate' => 65,
                'facilities' => ['Tiered Seating', 'Surround Acoustics', 'Dual Projectors', 'AC', 'Live Streaming Rig'],
                'status' => 'occupied',
            ]
        );

        $r201 = Room::updateOrCreate(
            ['building_id' => $bldEng->id, 'room_number' => 'LAB-201'],
            [
                'floor_id' => $f2->id,
                'name' => 'AI & Neural Systems Laboratory',
                'room_type' => 'lab',
                'capacity' => 45,
                'current_occupancy_estimate' => 28,
                'facilities' => ['45 High-Performance GPU Workstations', 'Dual Gigabit Ethernet', 'Dual Projector', 'Central UPS'],
                'status' => 'available',
            ]
        );

        $r202 = Room::updateOrCreate(
            ['building_id' => $bldEng->id, 'room_number' => 'LAB-202'],
            [
                'floor_id' => $f2->id,
                'name' => 'Database & Cloud Systems Lab',
                'room_type' => 'lab',
                'capacity' => 40,
                'current_occupancy_estimate' => 40,
                'facilities' => ['40 Workstations', 'Local Linux Cloud Server Cluster', 'Projector', 'Air Conditioned'],
                'status' => 'occupied',
            ]
        );

        $r301 = Room::updateOrCreate(
            ['building_id' => $bldEng->id, 'room_number' => 'SEM-301'],
            [
                'floor_id' => $f3->id,
                'name' => 'Turing Memorial Seminar Hall',
                'room_type' => 'auditorium',
                'capacity' => 120,
                'current_occupancy_estimate' => 0,
                'facilities' => ['Audio-Visual Podia', 'Motorized Screen', 'Stage Lighting', 'Teleconferencing Suite'],
                'status' => 'available',
            ]
        );

        // Floors & Rooms for Admin Building
        $fAdm1 = Floor::updateOrCreate(
            ['building_id' => $bldAdmin->id, 'floor_number' => 1],
            ['floor_name' => 'Level 1: Admission & Student Financial Services']
        );
        Room::updateOrCreate(
            ['building_id' => $bldAdmin->id, 'room_number' => 'ADM-101'],
            [
                'floor_id' => $fAdm1->id,
                'name' => 'Central Admission Information Bureau',
                'room_type' => 'office',
                'capacity' => 30,
                'current_occupancy_estimate' => 12,
                'facilities' => ['Helpdesk Counters', 'Waiting Area', 'Document Scanner', 'Queue Management Display'],
                'status' => 'available',
            ]
        );

        // Campus Map Elements (Walkways, Gates, Gardens, Amenities for 2D Interactive Digital Twin)
        CampusMapElement::updateOrCreate(
            ['name' => 'Ceremonial Main Gate (Gate 1)'],
            [
                'campus_id' => $mainCampus->id,
                'element_type' => 'gate',
                'coordinates_data' => ['x' => 360, 'y' => 540, 'width' => 90, 'height' => 30],
                'fill_color' => '#101C3A',
                'stroke_color' => '#2563EB',
            ]
        );

        CampusMapElement::updateOrCreate(
            ['name' => 'Central Academic Promenade'],
            [
                'campus_id' => $mainCampus->id,
                'element_type' => 'walkway',
                'coordinates_data' => ['x' => 380, 'y' => 220, 'width' => 50, 'height' => 310],
                'fill_color' => '#E2E8F0',
                'stroke_color' => '#CBD5E1',
            ]
        );

        CampusMapElement::updateOrCreate(
            ['name' => 'Central Innovation Fountain & Plaza'],
            [
                'campus_id' => $mainCampus->id,
                'element_type' => 'garden',
                'coordinates_data' => ['cx' => 405, 'cy' => 270, 'r' => 45],
                'fill_color' => '#38BDF8',
                'stroke_color' => '#0284C7',
            ]
        );

        CampusMapElement::updateOrCreate(
            ['name' => 'North Green Lawn & Botanical Grove'],
            [
                'campus_id' => $mainCampus->id,
                'element_type' => 'garden',
                'coordinates_data' => ['x' => 80, 'y' => 20, 'width' => 650, 'height' => 50],
                'fill_color' => '#86EFAC',
                'stroke_color' => '#22C55E',
            ]
        );
    }
}

