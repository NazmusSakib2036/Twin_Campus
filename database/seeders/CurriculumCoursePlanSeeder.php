<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Curriculum;
use App\Models\Department;
use App\Models\Program;
use App\Models\Room;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Seeder;

class CurriculumCoursePlanSeeder extends Seeder
{
    public function run(): void
    {
        $departments = Department::all()->keyBy('code');
        $programs = Program::all()->keyBy('code');

        $deptCse  = $departments->get('CSE');
        $deptEee  = $departments->get('EEE');
        $deptBtex = $departments->get('BTEX');
        $deptEng  = $departments->get('ENG');
        $deptBba  = $departments->get('BBA');
        $deptLaw  = $departments->get('LAW');

        if (!$deptCse || $programs->isEmpty()) {
            return;
        }

        // Update official program total credits & tri-semester durations (12 semesters = 4 years)
        $programMeta = [
            'BSCSE' => ['total_credits' => 152.0, 'duration_semesters' => 12],
            'ECSE'  => ['total_credits' => 118.0, 'duration_semesters' => 9],
            'EEE'   => ['total_credits' => 150.0, 'duration_semesters' => 12],
            'BTEX'  => ['total_credits' => 156.0, 'duration_semesters' => 12],
            'BBA'   => ['total_credits' => 126.0, 'duration_semesters' => 12],
            'ENG'   => ['total_credits' => 124.0, 'duration_semesters' => 12],
            'LLB'   => ['total_credits' => 132.0, 'duration_semesters' => 12],
        ];
        foreach ($programMeta as $code => $meta) {
            if ($prog = $programs->get($code)) {
                $prog->update($meta);
            }
        }

        // Helper to resolve department ID safely with CSE fallback
        $deptId = fn (string $code) => ($departments->get($code) ?? $deptCse)->id;

        // 1. Master Course Catalog across ALL Departments (Unique codes)
        $catalog = [
            // --- Shared General Education / Science / Math / English / Humanities ---
            ['ENG 1102', 'Reading and Writing', 3.0, 'theory', 'ENG'],
            ['ENG 1204', 'English-II (Advanced)', 3.0, 'theory', 'ENG'],
            ['GED 2208', 'Socio Economics Study of Bangladesh', 3.0, 'theory', 'ENG'],
            ['GED 2107', 'World History and Civilization', 3.0, 'theory', 'ENG'],
            ['HUM 1301', 'Economics', 2.0, 'theory', 'BBA'],
            ['HUM 3302', 'Financial and Managerial Accounting', 2.0, 'theory', 'BBA'],
            ['IPE 4101', 'Industrial Management', 2.0, 'theory', 'BBA'],
            ['MATH 1101', 'Mathematics I (Differential Calculus & Integral Calculus)', 3.0, 'theory', 'CSE'],
            ['MATH 1302', 'Mathematics II (Differential Equation & Fourier Analysis)', 2.0, 'theory', 'CSE'],
            ['MATH 2103', 'Mathematics III (Matrices, Vectors & Coordinate Geometry)', 3.0, 'theory', 'CSE'],
            ['MATH 2204', 'Mathematics IV (Complex Variable & Laplace Transformation)', 2.0, 'theory', 'CSE'],
            ['MATH 2305', 'Mathematics V (Statistics and Probability)', 2.0, 'theory', 'CSE'],
            ['PHY 1203', 'Physics-I (Heat and Thermodynamics, Properties of Matters, Waves and Oscillations)', 3.0, 'theory', 'EEE'],
            ['PHY 1304', 'Physics II (Electromagnetism, Optics and Modern Physics)', 3.0, 'theory', 'EEE'],
            ['PHY 1305', 'Physics Lab Work', 1.0, 'lab', 'EEE'],

            // --- Official CSE 4-Year / 12-Semester Courses (Matched strictly to Syllabus) ---
            ['CSE 1101', 'Introduction to Computers', 2.0, 'theory', 'CSE'],
            ['CSE 1102', 'Structured Programming Language', 3.0, 'theory', 'CSE'],
            ['CSE 1157', 'Structured Programming Language Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 1258', 'Discrete Mathematics', 3.0, 'theory', 'CSE'],
            ['CSE 1205', 'Electrical Engineering and Circuit Analysis', 3.0, 'theory', 'CSE'],
            ['CSE 1259', 'Electrical Engineering and Circuit Analysis Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 1290', 'Software Development I (C Programming)', 1.0, 'lab', 'CSE'],
            ['CSE 2109', 'Electronic Engineering', 3.0, 'theory', 'CSE'],
            ['CSE 2161', 'Electronic Engineering Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 2111', 'Data Structure', 3.0, 'theory', 'CSE'],
            ['CSE 2162', 'Data Structure Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 1307', 'Object-Oriented Programming I (C++)', 3.0, 'theory', 'CSE'],
            ['CSE 1360', 'Object-Oriented Programming Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 2263', 'Algorithms Design & Analysis', 3.0, 'theory', 'CSE'],
            ['CSE 2264', 'Algorithms Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 2215', 'Digital Logic Design', 3.0, 'theory', 'CSE'],
            ['CSE 2265', 'Digital Logic Design Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 2317', 'Digital Electronics & Pulse Technique', 3.0, 'theory', 'CSE'],
            ['CSE 2366', 'Digital Electronics & Pulse Technique Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 2319', 'Database Management System', 3.0, 'theory', 'CSE'],
            ['CSE 2367', 'Database Management System Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 2291', 'Software Development II (Database Programming)', 1.0, 'lab', 'CSE'],
            ['CSE 3227', 'Data Communication', 3.0, 'theory', 'CSE'],
            ['CSE 3168', 'Numerical Methods', 3.0, 'theory', 'CSE'],
            ['CSE 3186', 'Numerical Methods Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 3124', 'Microprocessor and Assembly Language Programming', 3.0, 'theory', 'CSE'],
            ['CSE 3171', 'Microprocessor and Assembly Language Programming Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 3333', 'Object-Oriented Programming II (Java)', 3.0, 'theory', 'CSE'],
            ['CSE 3374', 'Object-Oriented Programming II (Java) Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 3169', 'Theory of Computation', 3.0, 'theory', 'CSE'],
            ['CSE 3170', 'Computer Architecture', 3.0, 'theory', 'CSE'],
            ['CSE 3187', 'Computer Architecture Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 3226', 'Mathematical Analysis for Computer Science', 3.0, 'theory', 'CSE'],
            ['CSE 3292', 'Software Development III (Web Programming)', 1.0, 'lab', 'CSE'],
            ['CSE 3228', 'Compiler Design', 3.0, 'theory', 'CSE'],
            ['CSE 3272', 'Compiler Design Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 3230', 'Software Engineering', 3.0, 'theory', 'CSE'],
            ['CSE 3331', 'Operating System', 3.0, 'theory', 'CSE'],
            ['CSE 3373', 'Operating System Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 3375', 'Communication Engineering', 3.0, 'theory', 'CSE'],
            ['CSE 4136', 'Computer Networks', 3.0, 'theory', 'CSE'],
            ['CSE 4176', 'Computer Networks Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 4138', 'Computer Peripherals and Interfacing', 3.0, 'theory', 'CSE'],
            ['CSE 4177', 'Computer Peripherals and Interfacing Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 4355', 'Artificial Intelligence and Expert Systems', 3.0, 'theory', 'CSE'],
            ['CSE 4385', 'Artificial Intelligence and Expert Systems Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 4278', 'Computer Graphics and Multimedia System Design', 3.0, 'theory', 'CSE'],
            ['CSE 4288', 'Computer Graphics and Multimedia System Design Lab', 1.0, 'lab', 'CSE'],
            ['CSE 4241', 'VLSI Design', 3.0, 'theory', 'CSE'],
            ['CSE 4279', 'VLSI Design Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 4351', 'Image Processing and Computer Vision', 3.0, 'theory', 'CSE'],
            ['CSE 4383', 'Image Processing and Computer Vision Lab Work', 1.0, 'lab', 'CSE'],
            ['CSE 4349', 'Management Information System', 3.0, 'theory', 'CSE'],
            ['CSE 4000', 'Project and Thesis', 4.0, 'project', 'CSE'],
            ['CSE 4389', 'Field Work/Industrial Training', 1.0, 'internship', 'CSE'],

            // --- Department of Electrical & Electronic Engineering (EEE) ---
            ['EEE 1101', 'Electrical Circuits I', 3.0, 'theory', 'EEE'],
            ['EEE 1102', 'Electrical Circuits I Lab Work', 1.0, 'lab', 'EEE'],
            ['EEE 1201', 'Computer Programming for Electrical Engineers', 3.0, 'theory', 'EEE'],
            ['EEE 1202', 'Computer Programming for Electrical Engineers Lab', 1.0, 'lab', 'EEE'],
            ['EEE 1301', 'Electrical Circuits II', 3.0, 'theory', 'EEE'],
            ['EEE 1302', 'Electrical Circuits II Lab Work', 1.0, 'lab', 'EEE'],
            ['EEE 2101', 'Electronics I (Analog Devices & Circuits)', 3.0, 'theory', 'EEE'],
            ['EEE 2102', 'Electronics I Lab Work', 1.0, 'lab', 'EEE'],
            ['EEE 2105', 'Energy Conversion & Electrical Machines I', 3.0, 'theory', 'EEE'],
            ['EEE 2106', 'Electrical Machines I Lab Work', 1.0, 'lab', 'EEE'],
            ['EEE 2201', 'Electronics II (Operational Amplifiers & Integrated Circuits)', 3.0, 'theory', 'EEE'],
            ['EEE 2202', 'Electronics II Lab Work', 1.0, 'lab', 'EEE'],
            ['EEE 2205', 'Energy Conversion & Electrical Machines II', 3.0, 'theory', 'EEE'],
            ['EEE 2206', 'Electrical Machines II Lab Work', 1.0, 'lab', 'EEE'],
            ['EEE 2301', 'Signals and Linear Systems', 3.0, 'theory', 'EEE'],
            ['EEE 2303', 'Digital Electronics & Logic Circuits', 3.0, 'theory', 'EEE'],
            ['EEE 2304', 'Digital Electronics Lab Work', 1.0, 'lab', 'EEE'],
            ['EEE 2307', 'Electromagnetic Fields and Waves', 3.0, 'theory', 'EEE'],
            ['EEE 3101', 'Communication Systems Engineering', 3.0, 'theory', 'EEE'],
            ['EEE 3102', 'Communication Systems Engineering Lab', 1.0, 'lab', 'EEE'],
            ['EEE 3105', 'Microprocessor and Embedded Interfacing', 3.0, 'theory', 'EEE'],
            ['EEE 3106', 'Microprocessor & Interfacing Lab Work', 1.0, 'lab', 'EEE'],
            ['EEE 3201', 'Power System Engineering I', 3.0, 'theory', 'EEE'],
            ['EEE 3202', 'Power System Simulation Lab Work', 1.0, 'lab', 'EEE'],
            ['EEE 3203', 'Digital Signal Processing', 3.0, 'theory', 'EEE'],
            ['EEE 3204', 'Digital Signal Processing Lab Work', 1.0, 'lab', 'EEE'],
            ['EEE 3301', 'Control Systems Engineering', 3.0, 'theory', 'EEE'],
            ['EEE 3302', 'Control Systems Lab Work', 1.0, 'lab', 'EEE'],
            ['EEE 3305', 'Solid State & Semiconductor Physics', 3.0, 'theory', 'EEE'],
            ['EEE 4101', 'Power Electronics and Industrial Drives', 3.0, 'theory', 'EEE'],
            ['EEE 4102', 'Power Electronics Lab Work', 1.0, 'lab', 'EEE'],
            ['EEE 4105', 'Power System Protection and Switchgear', 3.0, 'theory', 'EEE'],
            ['EEE 4201', 'VLSI Circuit Architecture & Design', 3.0, 'theory', 'EEE'],
            ['EEE 4202', 'VLSI Design Simulation Lab', 1.0, 'lab', 'EEE'],
            ['EEE 4205', 'Renewable Energy & Smart Grid Systems', 3.0, 'theory', 'EEE'],
            ['EEE 4301', 'IoT Systems and Power Automation', 3.0, 'theory', 'EEE'],
            ['EEE 4000', 'EEE Capstone Project and Thesis', 4.0, 'project', 'EEE'],
            ['EEE 4389', 'Industrial Attachment & Seminar', 1.0, 'internship', 'EEE'],

            // --- Department of Textile Engineering (BTEX) ---
            ['TEX 1101', 'Chemistry for Textile Engineers', 3.0, 'theory', 'BTEX'],
            ['TEX 1102', 'Textile Chemistry Lab Work', 1.0, 'lab', 'BTEX'],
            ['TEX 1201', 'Natural & Man-Made Textile Fibers', 3.0, 'theory', 'BTEX'],
            ['TEX 1203', 'Engineering Mechanics & Machine Drawing', 3.0, 'theory', 'BTEX'],
            ['TEX 1204', 'Machine Drawing & CAD Lab', 1.0, 'lab', 'BTEX'],
            ['TEX 1301', 'Yarn Manufacturing Engineering I (Blowroom & Carding)', 3.0, 'theory', 'BTEX'],
            ['TEX 1302', 'Yarn Manufacturing I Lab Work', 1.0, 'lab', 'BTEX'],
            ['TEX 2101', 'Fabric Manufacturing Engineering I (Weaving)', 3.0, 'theory', 'BTEX'],
            ['TEX 2102', 'Weaving Preparatory & Loom Lab', 1.0, 'lab', 'BTEX'],
            ['TEX 2105', 'Textile Physics and Testing I', 3.0, 'theory', 'BTEX'],
            ['TEX 2106', 'Textile Physics & Testing I Lab', 1.0, 'lab', 'BTEX'],
            ['TEX 2201', 'Yarn Manufacturing Engineering II (Spinning)', 3.0, 'theory', 'BTEX'],
            ['TEX 2202', 'Yarn Manufacturing II Lab Work', 1.0, 'lab', 'BTEX'],
            ['TEX 2301', 'Fabric Manufacturing Engineering II (Knitting)', 3.0, 'theory', 'BTEX'],
            ['TEX 2302', 'Knitting Technology Lab Work', 1.0, 'lab', 'BTEX'],
            ['TEX 2305', 'Wet Processing Engineering I (Pretreatment)', 3.0, 'theory', 'BTEX'],
            ['TEX 2306', 'Wet Processing I Lab Work', 1.0, 'lab', 'BTEX'],
            ['TEX 3101', 'Wet Processing Engineering II (Dyeing)', 3.0, 'theory', 'BTEX'],
            ['TEX 3102', 'Textile Dyeing Lab Work', 1.0, 'lab', 'BTEX'],
            ['TEX 3105', 'Apparel Manufacturing Engineering I', 3.0, 'theory', 'BTEX'],
            ['TEX 3106', 'Apparel Engineering Lab Work', 1.0, 'lab', 'BTEX'],
            ['TEX 3201', 'Wet Processing Engineering III (Printing & Finishing)', 3.0, 'theory', 'BTEX'],
            ['TEX 3202', 'Printing & Finishing Lab Work', 1.0, 'lab', 'BTEX'],
            ['TEX 3205', 'Textile Quality Control & Physical Testing II', 3.0, 'theory', 'BTEX'],
            ['TEX 3206', 'Quality Control Lab Work', 1.0, 'lab', 'BTEX'],
            ['TEX 3301', 'Apparel Manufacturing II & Fashion Merchandising', 3.0, 'theory', 'BTEX'],
            ['TEX 3303', 'Polymer Science and Color Chemistry', 3.0, 'theory', 'BTEX'],
            ['TEX 4101', 'Technical and Smart Textiles', 3.0, 'theory', 'BTEX'],
            ['TEX 4103', 'Textile CAD/CAM & Garment Pattern Automation', 3.0, 'theory', 'BTEX'],
            ['TEX 4104', 'Textile CAD/CAM Lab Work', 1.0, 'lab', 'BTEX'],
            ['TEX 4201', 'Textile Production Planning & Industrial Engineering', 3.0, 'theory', 'BTEX'],
            ['TEX 4203', 'Sustainable Effluent Treatment & Compliance', 3.0, 'theory', 'BTEX'],
            ['TEX 4301', 'Apparel Costing & Global Supply Chain Management', 3.0, 'theory', 'BTEX'],
            ['TEX 4000', 'Textile Research Project and Thesis', 4.0, 'project', 'BTEX'],
            ['TEX 4389', 'Industrial Textile Mill Attachment', 2.0, 'internship', 'BTEX'],

            // --- Department of Business Administration (BBA) ---
            ['BUS 1101', 'Introduction to Business', 3.0, 'theory', 'BBA'],
            ['MGT 1102', 'Principles of Management', 3.0, 'theory', 'BBA'],
            ['ACT 1201', 'Financial Accounting I', 3.0, 'theory', 'BBA'],
            ['ECO 1201', 'Microeconomics', 3.0, 'theory', 'BBA'],
            ['BUS 1203', 'Business Mathematics', 3.0, 'theory', 'BBA'],
            ['MKT 1301', 'Principles of Marketing', 3.0, 'theory', 'BBA'],
            ['ECO 1302', 'Macroeconomics', 3.0, 'theory', 'BBA'],
            ['ACT 1302', 'Financial Accounting II', 3.0, 'theory', 'BBA'],
            ['BUS 2101', 'Business Statistics & Quantitative Analysis', 3.0, 'theory', 'BBA'],
            ['MIS 2102', 'Management Information Systems for Business', 3.0, 'theory', 'BBA'],
            ['MGT 2103', 'Organizational Behavior', 3.0, 'theory', 'BBA'],
            ['FIN 2201', 'Principles of Finance', 3.0, 'theory', 'BBA'],
            ['ACT 2202', 'Cost and Management Accounting', 3.0, 'theory', 'BBA'],
            ['MGT 2204', 'Human Resource Management', 3.0, 'theory', 'BBA'],
            ['BUS 2301', 'Business Communication & Report Writing', 3.0, 'theory', 'BBA'],
            ['BUS 2302', 'Business and Commercial Law', 3.0, 'theory', 'BBA'],
            ['FIN 2303', 'Corporate Financial Management', 3.0, 'theory', 'BBA'],
            ['MKT 2304', 'Marketing Management & Strategy', 3.0, 'theory', 'BBA'],
            ['POM 3101', 'Production & Operations Management', 3.0, 'theory', 'BBA'],
            ['FIN 3102', 'Financial Institutions & Capital Markets', 3.0, 'theory', 'BBA'],
            ['BUS 3103', 'Business Research Methodology', 3.0, 'theory', 'BBA'],
            ['MGT 3201', 'Entrepreneurship & Venture Development', 3.0, 'theory', 'BBA'],
            ['SCM 3202', 'Global Supply Chain & Logistics Management', 3.0, 'theory', 'BBA'],
            ['INB 3203', 'International Business & Trade', 3.0, 'theory', 'BBA'],
            ['FIN 3301', 'Investment Analysis and Portfolio Management', 3.0, 'theory', 'BBA'],
            ['MKT 3302', 'Consumer Behavior & Digital Marketing', 3.0, 'theory', 'BBA'],
            ['MGT 3303', 'Strategic Management & Policy', 3.0, 'theory', 'BBA'],
            ['ACT 4101', 'Corporate Taxation and Auditing', 3.0, 'theory', 'BBA'],
            ['FIN 4102', 'Commercial Bank Management', 3.0, 'theory', 'BBA'],
            ['HRM 4103', 'Compensation & Labor Relations', 3.0, 'theory', 'BBA'],
            ['MKT 4201', 'Integrated Brand Management', 3.0, 'theory', 'BBA'],
            ['BUS 4202', 'Project Management & Feasibility Analysis', 3.0, 'theory', 'BBA'],
            ['BUS 4301', 'Business Ethics & Corporate Governance', 3.0, 'theory', 'BBA'],
            ['BUS 4000', 'BBA Internship & Capstone Defense', 3.0, 'internship', 'BBA'],

            // --- Department of English & Modern Languages (ENG) ---
            ['ENG 1105', 'Introduction to Poetry', 3.0, 'theory', 'ENG'],
            ['ENG 1206', 'Introduction to Drama', 3.0, 'theory', 'ENG'],
            ['ENG 1207', 'History of English Literature I', 3.0, 'theory', 'ENG'],
            ['ENG 1301', 'Introduction to Prose & Fiction', 3.0, 'theory', 'ENG'],
            ['ENG 1302', 'Classical Mythology & Greek Drama', 3.0, 'theory', 'ENG'],
            ['ENG 1303', 'Phonetics and Phonology', 3.0, 'theory', 'ENG'],
            ['ENG 2101', 'Elizabethan & Jacobean Drama', 3.0, 'theory', 'ENG'],
            ['ENG 2102', '17th Century English Poetry', 3.0, 'theory', 'ENG'],
            ['ENG 2103', 'Introduction to General Linguistics', 3.0, 'theory', 'ENG'],
            ['ENG 2201', 'Romantic Poetry and Aesthetics', 3.0, 'theory', 'ENG'],
            ['ENG 2202', 'Restoration & 18th Century Literature', 3.0, 'theory', 'ENG'],
            ['ENG 2203', 'Sociolinguistics & Psycholinguistics', 3.0, 'theory', 'ENG'],
            ['ENG 2301', 'Victorian Poetry & Novel', 3.0, 'theory', 'ENG'],
            ['ENG 2302', 'Shakespeare I: Comedies & Histories', 3.0, 'theory', 'ENG'],
            ['ENG 2303', 'Syntax and Morphology', 3.0, 'theory', 'ENG'],
            ['ENG 3101', 'Shakespeare II: Tragedies', 3.0, 'theory', 'ENG'],
            ['ENG 3102', 'American Literature I (19th Century)', 3.0, 'theory', 'ENG'],
            ['ENG 3103', 'Methods and Approaches in ELT', 3.0, 'theory', 'ENG'],
            ['ENG 3201', '20th Century Modernist Poetry & Fiction', 3.0, 'theory', 'ENG'],
            ['ENG 3202', 'American Literature II (Modern)', 3.0, 'theory', 'ENG'],
            ['ENG 3203', 'Second Language Acquisition (SLA)', 3.0, 'theory', 'ENG'],
            ['ENG 3301', 'Literary Theory & Criticism I', 3.0, 'theory', 'ENG'],
            ['ENG 3302', 'Postcolonial Literature in English', 3.0, 'theory', 'ENG'],
            ['ENG 3303', 'Discourse Analysis and Pragmatics', 3.0, 'theory', 'ENG'],
            ['ENG 4101', 'Literary Theory & Criticism II', 3.0, 'theory', 'ENG'],
            ['ENG 4102', 'Continental & Comparative Literature', 3.0, 'theory', 'ENG'],
            ['ENG 4103', 'ELT Syllabus Design & Language Testing', 3.0, 'theory', 'ENG'],
            ['ENG 4201', 'South Asian Writing in English', 3.0, 'theory', 'ENG'],
            ['ENG 4202', 'Translation Studies & Practice', 3.0, 'theory', 'ENG'],
            ['ENG 4203', 'Research Methodology in Literature & ELT', 3.0, 'theory', 'ENG'],
            ['ENG 4301', 'Contemporary Global Fiction & Media', 3.0, 'theory', 'ENG'],
            ['ENG 4000', 'Senior Honours Research Dissertation', 4.0, 'thesis', 'ENG'],

            // --- Department of Law & Human Rights (LAW / LLB) ---
            ['LAW 1101', 'Legal System of Bangladesh & Constitutional History', 3.0, 'theory', 'LAW'],
            ['LAW 1102', 'Jurisprudence and Legal Theory', 3.0, 'theory', 'LAW'],
            ['LAW 1201', 'Constitutional Law of Bangladesh', 3.0, 'theory', 'LAW'],
            ['LAW 1202', 'Law of Contract', 3.0, 'theory', 'LAW'],
            ['LAW 1301', 'Law of Torts and Consumer Protection', 3.0, 'theory', 'LAW'],
            ['LAW 1302', 'Muslim Family Law & Law of Succession', 3.0, 'theory', 'LAW'],
            ['LAW 1303', 'Law of Equity, Trust and Specific Relief', 3.0, 'theory', 'LAW'],
            ['LAW 2101', 'Hindu, Christian & Comparative Family Law', 3.0, 'theory', 'LAW'],
            ['LAW 2102', 'Law of Transfer of Property', 3.0, 'theory', 'LAW'],
            ['LAW 2103', 'Criminology and Penology', 3.0, 'theory', 'LAW'],
            ['LAW 2201', 'Penal Code and Criminal Law I', 3.0, 'theory', 'LAW'],
            ['LAW 2202', 'Law of Registration, Limitation & PDR', 3.0, 'theory', 'LAW'],
            ['LAW 2203', 'Land Laws and Tenancy Regulation of Bangladesh', 3.0, 'theory', 'LAW'],
            ['LAW 2301', 'Administrative Law', 3.0, 'theory', 'LAW'],
            ['LAW 2302', 'Company and Corporate Law', 3.0, 'theory', 'LAW'],
            ['LAW 2303', 'Penal Code and Criminal Law II', 3.0, 'theory', 'LAW'],
            ['LAW 3101', 'Code of Civil Procedure (CPC) I', 3.0, 'theory', 'LAW'],
            ['LAW 3102', 'Code of Criminal Procedure (CrPC) I', 3.0, 'theory', 'LAW'],
            ['LAW 3103', 'Public International Law', 3.0, 'theory', 'LAW'],
            ['LAW 3201', 'Code of Civil Procedure (CPC) II', 3.0, 'theory', 'LAW'],
            ['LAW 3202', 'Code of Criminal Procedure (CrPC) II', 3.0, 'theory', 'LAW'],
            ['LAW 3203', 'Banking, Insurance & Mercantile Law', 3.0, 'theory', 'LAW'],
            ['LAW 3301', 'Law of Evidence', 3.0, 'theory', 'LAW'],
            ['LAW 3302', 'Labour and Industrial Law', 3.0, 'theory', 'LAW'],
            ['LAW 3303', 'Intellectual Property Law', 3.0, 'theory', 'LAW'],
            ['LAW 4101', 'Fiscal and Taxation Law of Bangladesh', 3.0, 'theory', 'LAW'],
            ['LAW 4102', 'International Human Rights & Humanitarian Law', 3.0, 'theory', 'LAW'],
            ['LAW 4103', 'Environmental and Maritime Law', 3.0, 'theory', 'LAW'],
            ['LAW 4201', 'Alternative Dispute Resolution (ADR) & Mediation', 3.0, 'theory', 'LAW'],
            ['LAW 4202', 'Conveyancing, Pleading & Legal Drafting', 3.0, 'theory', 'LAW'],
            ['LAW 4203', 'Cyber Law and Digital Commerce Regulation', 3.0, 'theory', 'LAW'],
            ['LAW 4301', 'Interpretation of Statutes & General Clauses', 3.0, 'theory', 'LAW'],
            ['LAW 4302', 'Professional Ethics & Bar Council Advocacy', 3.0, 'theory', 'LAW'],
            ['LAW 4000', 'LL.B. Moot Court, Trial Practice & Monograph', 3.0, 'project', 'LAW'],
        ];

        $courseModels = [];
        foreach ($catalog as [$code, $title, $credits, $type, $dCode]) {
            $lecture = $type === 'lab' ? 0.0 : $credits;
            $lab = $type === 'lab' ? ($credits * 2.0) : 0.0;
            $courseModels[$code] = Course::updateOrCreate(
                ['code' => $code],
                [
                    'department_id' => $deptId($dCode),
                    'title' => $title,
                    'credit_hours' => $credits,
                    'lecture_hours' => $lecture,
                    'lab_hours' => $lab,
                    'course_type' => $type,
                    'status' => 'active',
                ]
            );
        }

        // 2. Mandatory Prerequisites Mapping (strictly matching uploaded CSE syllabus + engineering/department chains)
        $prerequisites = [
            // CSE official prerequisite chain from Images 2-5
            'ENG 1204' => ['ENG 1102'],
            'MATH 1302' => ['MATH 1101'],
            'CSE 1258' => ['CSE 1101'],
            'MATH 2103' => ['MATH 1302'],
            'PHY 1304' => ['PHY 1203'],
            'PHY 1305' => ['PHY 1203'],
            'CSE 2109' => ['CSE 1205'],
            'CSE 2161' => ['CSE 1205'],
            'CSE 2111' => ['CSE 1102'],
            'CSE 2162' => ['CSE 1102'],
            'MATH 2204' => ['MATH 1302'],
            'MATH 2305' => ['MATH 2103'],
            'CSE 1307' => ['CSE 1102', 'CSE 2111'],
            'CSE 1360' => ['CSE 1102', 'CSE 2111'],
            'CSE 2263' => ['CSE 1102', 'CSE 2111'],
            'CSE 2264' => ['CSE 1102', 'CSE 2111'],
            'CSE 2215' => ['CSE 1205'],
            'CSE 2265' => ['CSE 1205'],
            'CSE 2317' => ['CSE 2109'],
            'CSE 2366' => ['CSE 2109'],
            'CSE 2319' => ['CSE 2111', 'CSE 2263'],
            'CSE 2367' => ['CSE 2111', 'CSE 2263'],
            'CSE 3227' => ['MATH 2204', 'CSE 2215'],
            'CSE 3168' => ['CSE 2111', 'CSE 2263'],
            'CSE 3186' => ['CSE 2111', 'CSE 2263'],
            'CSE 3124' => ['CSE 2215'],
            'CSE 3171' => ['CSE 2215'],
            'CSE 3333' => ['CSE 1307'],
            'CSE 3374' => ['CSE 1307'],
            'CSE 3169' => ['CSE 2111', 'CSE 2263'],
            'CSE 3170' => ['CSE 2215'],
            'CSE 3187' => ['CSE 2215'],
            'CSE 3226' => ['CSE 2111', 'MATH 2305'],
            'CSE 3228' => ['CSE 3169'],
            'CSE 3272' => ['CSE 3169'],
            'CSE 3230' => ['CSE 3333'],
            'CSE 3331' => ['CSE 3170'],
            'CSE 3373' => ['CSE 3170'],
            'CSE 3375' => ['CSE 3227'],
            'CSE 4136' => ['CSE 3227', 'CSE 3375'],
            'CSE 4176' => ['CSE 3227', 'CSE 3375'],
            'CSE 4138' => ['CSE 3227', 'CSE 3124'],
            'CSE 4177' => ['CSE 3227', 'CSE 3124'],
            'CSE 4355' => ['CSE 1258', 'CSE 2263'],
            'CSE 4385' => ['CSE 1258', 'CSE 2263'],
            'CSE 4278' => ['CSE 3170', 'CSE 2263'],
            'CSE 4288' => ['CSE 3170', 'CSE 2263'],
            'CSE 4241' => ['CSE 2215', 'CSE 2317'],
            'CSE 4279' => ['CSE 2215', 'CSE 2317'],
            'CSE 4351' => ['CSE 4355'],
            'CSE 4383' => ['CSE 4355'],
            'CSE 4349' => ['CSE 3230'],

            // EEE prerequisite chains
            'EEE 1301' => ['EEE 1101'],
            'EEE 1302' => ['EEE 1101'],
            'EEE 2101' => ['EEE 1301'],
            'EEE 2102' => ['EEE 1301'],
            'EEE 2105' => ['EEE 1301'],
            'EEE 2106' => ['EEE 1301'],
            'EEE 2201' => ['EEE 2101'],
            'EEE 2202' => ['EEE 2101'],
            'EEE 2205' => ['EEE 2105'],
            'EEE 2206' => ['EEE 2105'],
            'EEE 2301' => ['MATH 2204'],
            'EEE 2303' => ['EEE 2101'],
            'EEE 2304' => ['EEE 2101'],
            'EEE 2307' => ['MATH 2103'],
            'EEE 3101' => ['EEE 2301'],
            'EEE 3102' => ['EEE 2301'],
            'EEE 3105' => ['EEE 2303'],
            'EEE 3106' => ['EEE 2303'],
            'EEE 3201' => ['EEE 2205'],
            'EEE 3202' => ['EEE 2205'],
            'EEE 3203' => ['EEE 2301'],
            'EEE 3204' => ['EEE 2301'],
            'EEE 3301' => ['EEE 2301'],
            'EEE 3302' => ['EEE 2301'],
            'EEE 4101' => ['EEE 2201'],
            'EEE 4102' => ['EEE 2201'],
            'EEE 4105' => ['EEE 3201'],
            'EEE 4201' => ['EEE 2303'],
            'EEE 4202' => ['EEE 2303'],
            'EEE 4205' => ['EEE 3201'],
            'EEE 4301' => ['EEE 3105'],

            // BTEX prerequisite chains
            'TEX 2201' => ['TEX 1301'],
            'TEX 2202' => ['TEX 1301'],
            'TEX 2301' => ['TEX 2101'],
            'TEX 2302' => ['TEX 2101'],
            'TEX 3101' => ['TEX 2305'],
            'TEX 3102' => ['TEX 2305'],
            'TEX 3201' => ['TEX 3101'],
            'TEX 3202' => ['TEX 3101'],
            'TEX 3205' => ['TEX 2105'],
            'TEX 3206' => ['TEX 2105'],
            'TEX 3301' => ['TEX 3105'],
            'TEX 4101' => ['TEX 2301'],
            'TEX 4201' => ['IPE 4101'],

            // BBA prerequisite chains
            'ACT 1302' => ['ACT 1201'],
            'ECO 1302' => ['ECO 1201'],
            'FIN 2201' => ['ACT 1201', 'BUS 1203'],
            'ACT 2202' => ['ACT 1302'],
            'FIN 2303' => ['FIN 2201'],
            'MKT 2304' => ['MKT 1301'],
            'FIN 3102' => ['FIN 2201'],
            'FIN 3301' => ['FIN 2303'],
            'MKT 3302' => ['MKT 2304'],
            'MGT 3303' => ['MGT 1102', 'MKT 2304', 'FIN 2303'],
            'ACT 4101' => ['ACT 2202'],

            // ENG prerequisite chains
            'ENG 2201' => ['ENG 1105', 'ENG 1207'],
            'ENG 2302' => ['ENG 2101'],
            'ENG 3101' => ['ENG 2302'],
            'ENG 3201' => ['ENG 2301'],
            'ENG 3203' => ['ENG 3103'],
            'ENG 4101' => ['ENG 3301'],

            // LAW prerequisite chains
            'LAW 2201' => ['LAW 1102'],
            'LAW 2303' => ['LAW 2201'],
            'LAW 3101' => ['LAW 2102'],
            'LAW 3102' => ['LAW 2303'],
            'LAW 3201' => ['LAW 3101'],
            'LAW 3202' => ['LAW 3102'],
            'LAW 3301' => ['LAW 3201', 'LAW 3202'],
            'LAW 4202' => ['LAW 3201', 'LAW 3202'],
        ];

        foreach ($prerequisites as $courseCode => $prereqCodes) {
            if (!isset($courseModels[$courseCode])) {
                continue;
            }
            $prereqIds = [];
            foreach ($prereqCodes as $pCode) {
                if (isset($courseModels[$pCode])) {
                    $prereqIds[$courseModels[$pCode]->id] = ['minimum_grade' => 'D'];
                }
            }
            $courseModels[$courseCode]->prerequisites()->sync($prereqIds);
        }

        // 3. Complete Semester-by-Semester (Level 1..12) Curriculum Maps per Program
        $curriculumPlans = [
            // Exact 12-Semester BSCSE Plan from Uploaded Syllabus Images (152 Credits)
            'BSCSE' => [
                1  => ['ENG 1102', 'CSE 1101', 'GED 2208'], // Yr 1 Sem 1 (8 cr)
                2  => ['ENG 1204', 'MATH 1101', 'PHY 1203', 'GED 2107'], // Yr 1 Sem 2 (12 cr)
                3  => ['MATH 1302', 'CSE 1102', 'CSE 1157', 'CSE 1258', 'CSE 1205', 'CSE 1259', 'CSE 1290'], // Yr 1 Sem 3 (14 cr)
                4  => ['MATH 2103', 'PHY 1304', 'PHY 1305', 'CSE 2109', 'CSE 2161', 'CSE 2111', 'CSE 2162'], // Yr 2 Sem 1 (15 cr)
                5  => ['MATH 2204', 'MATH 2305', 'CSE 1307', 'CSE 1360', 'CSE 2263', 'CSE 2264', 'HUM 1301'], // Yr 2 Sem 2 (14 cr)
                6  => ['CSE 2215', 'CSE 2265', 'CSE 2317', 'CSE 2366', 'CSE 2319', 'CSE 2367', 'CSE 2291'], // Yr 2 Sem 3 (13 cr)
                7  => ['CSE 3227', 'CSE 3168', 'CSE 3186', 'CSE 3124', 'CSE 3171'], // Yr 3 Sem 1 (11 cr)
                8  => ['CSE 3333', 'CSE 3374', 'CSE 3169', 'CSE 3170', 'CSE 3187', 'CSE 3226', 'CSE 3292'], // Yr 3 Sem 2 (15 cr)
                9  => ['CSE 3228', 'CSE 3272', 'CSE 3230', 'CSE 3331', 'CSE 3373', 'CSE 3375'], // Yr 3 Sem 3 (14 cr)
                10 => ['IPE 4101', 'HUM 3302', 'CSE 4136', 'CSE 4176', 'CSE 4138', 'CSE 4177'], // Yr 4 Sem 1 (12 cr)
                11 => ['CSE 4355', 'CSE 4385', 'CSE 4278', 'CSE 4288', 'CSE 4241', 'CSE 4279'], // Yr 4 Sem 2 (12 cr)
                12 => ['CSE 4351', 'CSE 4383', 'CSE 4349', 'CSE 4000', 'CSE 4389'], // Yr 4 Sem 3 (12 cr)
            ],

            // ECSE (Evening / Diploma Holders - 9 Semesters, 118 Credits)
            'ECSE' => [
                1 => ['ENG 1204', 'MATH 1302', 'CSE 1258', 'CSE 1102', 'CSE 1157'],
                2 => ['MATH 2103', 'MATH 2204', 'CSE 2111', 'CSE 2162', 'CSE 2215', 'CSE 2265'],
                3 => ['MATH 2305', 'CSE 1307', 'CSE 1360', 'CSE 2263', 'CSE 2264'],
                4 => ['CSE 2319', 'CSE 2367', 'CSE 2291', 'CSE 3168', 'CSE 3186'],
                5 => ['CSE 3227', 'CSE 3124', 'CSE 3171', 'CSE 3170', 'CSE 3187'],
                6 => ['CSE 3333', 'CSE 3374', 'CSE 3169', 'CSE 3226', 'CSE 3292'],
                7 => ['CSE 3228', 'CSE 3272', 'CSE 3230', 'CSE 3331', 'CSE 3373'],
                8 => ['IPE 4101', 'HUM 3302', 'CSE 4136', 'CSE 4176', 'CSE 4355', 'CSE 4385'],
                9 => ['CSE 4351', 'CSE 4383', 'CSE 4349', 'CSE 4000', 'CSE 4389'],
            ],

            // EEE (12 Semesters, 150 Credits)
            'EEE' => [
                1  => ['ENG 1102', 'MATH 1101', 'EEE 1101', 'EEE 1102', 'GED 2208'],
                2  => ['ENG 1204', 'MATH 1302', 'PHY 1203', 'EEE 1201', 'EEE 1202'],
                3  => ['MATH 2103', 'PHY 1304', 'PHY 1305', 'EEE 1301', 'EEE 1302', 'GED 2107'],
                4  => ['MATH 2204', 'EEE 2101', 'EEE 2102', 'EEE 2105', 'EEE 2106', 'HUM 1301'],
                5  => ['MATH 2305', 'EEE 2201', 'EEE 2202', 'EEE 2205', 'EEE 2206'],
                6  => ['EEE 2301', 'EEE 2303', 'EEE 2304', 'EEE 2307', 'HUM 3302'],
                7  => ['EEE 3101', 'EEE 3102', 'EEE 3105', 'EEE 3106', 'IPE 4101'],
                8  => ['EEE 3201', 'EEE 3202', 'EEE 3203', 'EEE 3204'],
                9  => ['EEE 3301', 'EEE 3302', 'EEE 3305'],
                10 => ['EEE 4101', 'EEE 4102', 'EEE 4105'],
                11 => ['EEE 4201', 'EEE 4202', 'EEE 4205'],
                12 => ['EEE 4301', 'EEE 4000', 'EEE 4389'],
            ],

            // BTEX (12 Semesters, 156 Credits)
            'BTEX' => [
                1  => ['ENG 1102', 'MATH 1101', 'TEX 1101', 'TEX 1102', 'GED 2208'],
                2  => ['ENG 1204', 'PHY 1203', 'TEX 1201', 'TEX 1203', 'TEX 1204'],
                3  => ['MATH 1302', 'PHY 1304', 'PHY 1305', 'TEX 1301', 'TEX 1302', 'GED 2107'],
                4  => ['TEX 2101', 'TEX 2102', 'TEX 2105', 'TEX 2106', 'HUM 1301'],
                5  => ['MATH 2305', 'TEX 2201', 'TEX 2202', 'HUM 3302'],
                6  => ['TEX 2301', 'TEX 2302', 'TEX 2305', 'TEX 2306'],
                7  => ['TEX 3101', 'TEX 3102', 'TEX 3105', 'TEX 3106'],
                8  => ['TEX 3201', 'TEX 3202', 'TEX 3205', 'TEX 3206'],
                9  => ['TEX 3301', 'TEX 3303', 'IPE 4101'],
                10 => ['TEX 4101', 'TEX 4103', 'TEX 4104'],
                11 => ['TEX 4201', 'TEX 4203'],
                12 => ['TEX 4301', 'TEX 4000', 'TEX 4389'],
            ],

            // BBA (12 Semesters, 126 Credits)
            'BBA' => [
                1  => ['ENG 1102', 'BUS 1101', 'MGT 1102', 'GED 2208'],
                2  => ['ENG 1204', 'ACT 1201', 'ECO 1201', 'BUS 1203'],
                3  => ['MKT 1301', 'ECO 1302', 'ACT 1302', 'GED 2107'],
                4  => ['BUS 2101', 'MIS 2102', 'MGT 2103'],
                5  => ['FIN 2201', 'ACT 2202', 'MGT 2204'],
                6  => ['BUS 2301', 'BUS 2302', 'FIN 2303', 'MKT 2304'],
                7  => ['POM 3101', 'FIN 3102', 'BUS 3103'],
                8  => ['MGT 3201', 'SCM 3202', 'INB 3203'],
                9  => ['FIN 3301', 'MKT 3302', 'MGT 3303'],
                10 => ['ACT 4101', 'FIN 4102', 'HRM 4103'],
                11 => ['MKT 4201', 'BUS 4202'],
                12 => ['BUS 4301', 'BUS 4000'],
            ],

            // ENG (12 Semesters, 124 Credits)
            'ENG' => [
                1  => ['ENG 1102', 'ENG 1105', 'GED 2208'],
                2  => ['ENG 1204', 'ENG 1206', 'ENG 1207', 'GED 2107'],
                3  => ['ENG 1301', 'ENG 1302', 'ENG 1303'],
                4  => ['ENG 2101', 'ENG 2102', 'ENG 2103'],
                5  => ['ENG 2201', 'ENG 2202', 'ENG 2203'],
                6  => ['ENG 2301', 'ENG 2302', 'ENG 2303'],
                7  => ['ENG 3101', 'ENG 3102', 'ENG 3103'],
                8  => ['ENG 3201', 'ENG 3202', 'ENG 3203'],
                9  => ['ENG 3301', 'ENG 3302', 'ENG 3303'],
                10 => ['ENG 4101', 'ENG 4102', 'ENG 4103'],
                11 => ['ENG 4201', 'ENG 4202', 'ENG 4203'],
                12 => ['ENG 4301', 'ENG 4000'],
            ],

            // LLB (12 Semesters, 132 Credits)
            'LLB' => [
                1  => ['LAW 1101', 'LAW 1102', 'ENG 1102', 'GED 2208'],
                2  => ['LAW 1201', 'LAW 1202', 'ENG 1204', 'GED 2107'],
                3  => ['LAW 1301', 'LAW 1302', 'LAW 1303'],
                4  => ['LAW 2101', 'LAW 2102', 'LAW 2103'],
                5  => ['LAW 2201', 'LAW 2202', 'LAW 2203'],
                6  => ['LAW 2301', 'LAW 2302', 'LAW 2303'],
                7  => ['LAW 3101', 'LAW 3102', 'LAW 3103'],
                8  => ['LAW 3201', 'LAW 3202', 'LAW 3203'],
                9  => ['LAW 3301', 'LAW 3302', 'LAW 3303'],
                10 => ['LAW 4101', 'LAW 4102', 'LAW 4103'],
                11 => ['LAW 4201', 'LAW 4202', 'LAW 4203'],
                12 => ['LAW 4301', 'LAW 4302', 'LAW 4000'],
            ],
        ];

        foreach ($curriculumPlans as $programCode => $semestersMap) {
            $program = $programs->get($programCode);
            if (!$program) {
                continue;
            }

            $validCourseIds = [];
            foreach ($semestersMap as $semLevel => $courseCodes) {
                foreach ($courseCodes as $cCode) {
                    $course = $courseModels[$cCode] ?? null;
                    if (!$course) {
                        continue;
                    }
                    Curriculum::updateOrCreate(
                        ['program_id' => $program->id, 'course_id' => $course->id],
                        ['semester_level' => $semLevel, 'is_core' => true]
                    );
                    $validCourseIds[] = $course->id;
                }
            }

            // Ensure old placeholder curricula entries for this program don't clutter the official course plan
            if (!empty($validCourseIds)) {
                Curriculum::where('program_id', $program->id)
                    ->whereNotIn('course_id', $validCourseIds)
                    ->delete();
            }

            // Keep program total_credits synced exactly to sum of mapped credits
            $sumCredits = Course::whereIn('id', $validCourseIds)->sum('credit_hours');
            if ($sumCredits > 0) {
                $program->update([
                    'total_credits' => (float) $sumCredits,
                    'duration_semesters' => count($semestersMap),
                ]);
            }
        }

        // 4. Offer Open Course Sections in Active Semester for Year 1 & Year 2 (Levels 1-6) across all Programs
        $activeSemester = Semester::where('is_current', true)->first() ?? Semester::orderBy('id')->first();
        if ($activeSemester) {
            $defaultFacultyId = User::where('account_type', 'faculty')->orderBy('id')->value('id');
            $facultyByDept = User::where('account_type', 'faculty')
                ->whereNotNull('department_id')
                ->pluck('id', 'department_id')
                ->toArray();
            $defaultRoomId = Room::orderBy('id')->value('id');

            $offeredCourseIds = Curriculum::where('semester_level', '<=', 6)
                ->pluck('course_id')
                ->unique()
                ->values();

            $offeredCourses = Course::whereIn('id', $offeredCourseIds)->get();
            foreach ($offeredCourses as $course) {
                $instructorId = $facultyByDept[$course->department_id] ?? $defaultFacultyId;
                Section::firstOrCreate(
                    [
                        'course_id' => $course->id,
                        'semester_id' => $activeSemester->id,
                        'name' => 'A',
                    ],
                    [
                        'capacity' => 45,
                        'enrolled_count' => 0,
                        'faculty_user_id' => $instructorId,
                        'room_id' => $defaultRoomId,
                    ]
                );
            }
        }
    }
}
