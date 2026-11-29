<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Expand admissions table with full student onboarding details, auto batch/session, and editable merit waiver
        Schema::table('admissions', function (Blueprint $table) {
            if (!Schema::hasColumn('admissions', 'campus_id')) {
                $table->foreignId('campus_id')->nullable()->after('semester_id')->constrained('campuses')->nullOnDelete();
            }
            if (!Schema::hasColumn('admissions', 'admission_session')) {
                $table->string('admission_session', 30)->nullable()->after('campus_id');
            }
            if (!Schema::hasColumn('admissions', 'batch')) {
                $table->string('batch', 30)->nullable()->after('admission_session');
            }
            if (!Schema::hasColumn('admissions', 'section')) {
                $table->string('section', 20)->nullable()->after('batch');
            }
            if (!Schema::hasColumn('admissions', 'shift')) {
                $table->string('shift', 20)->nullable()->after('section');
            }
            if (!Schema::hasColumn('admissions', 'student_category')) {
                $table->string('student_category', 30)->default('regular')->after('shift');
            }
            if (!Schema::hasColumn('admissions', 'quota_type')) {
                $table->string('quota_type', 40)->nullable()->after('student_category');
            }
            if (!Schema::hasColumn('admissions', 'waiver_percentage')) {
                $table->decimal('waiver_percentage', 5, 2)->default(0.00)->after('test_score');
            }
            if (!Schema::hasColumn('admissions', 'is_waiver_manual')) {
                $table->boolean('is_waiver_manual')->default(false)->after('waiver_percentage');
            }
            if (!Schema::hasColumn('admissions', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('admissions', 'gender')) {
                $table->string('gender', 20)->nullable()->after('date_of_birth');
            }
            if (!Schema::hasColumn('admissions', 'blood_group')) {
                $table->string('blood_group', 10)->nullable()->after('gender');
            }
            if (!Schema::hasColumn('admissions', 'religion')) {
                $table->string('religion', 30)->nullable()->after('blood_group');
            }
            if (!Schema::hasColumn('admissions', 'nationality')) {
                $table->string('nationality', 50)->default('Bangladeshi')->after('religion');
            }
            if (!Schema::hasColumn('admissions', 'national_id')) {
                $table->string('national_id', 50)->nullable()->after('nationality');
            }
            if (!Schema::hasColumn('admissions', 'present_address')) {
                $table->text('present_address')->nullable()->after('national_id');
            }
            if (!Schema::hasColumn('admissions', 'permanent_address')) {
                $table->text('permanent_address')->nullable()->after('present_address');
            }
            if (!Schema::hasColumn('admissions', 'father_name')) {
                $table->string('father_name')->nullable()->after('permanent_address');
            }
            if (!Schema::hasColumn('admissions', 'mother_name')) {
                $table->string('mother_name')->nullable()->after('father_name');
            }
            if (!Schema::hasColumn('admissions', 'guardian_name')) {
                $table->string('guardian_name')->nullable()->after('mother_name');
            }
            if (!Schema::hasColumn('admissions', 'guardian_phone')) {
                $table->string('guardian_phone', 30)->nullable()->after('guardian_name');
            }
            if (!Schema::hasColumn('admissions', 'guardian_email')) {
                $table->string('guardian_email')->nullable()->after('guardian_phone');
            }
            if (!Schema::hasColumn('admissions', 'guardian_relationship')) {
                $table->string('guardian_relationship', 30)->nullable()->after('guardian_email');
            }
            if (!Schema::hasColumn('admissions', 'ssc_board')) {
                $table->string('ssc_board', 50)->nullable()->after('ssc_gpa');
            }
            if (!Schema::hasColumn('admissions', 'ssc_year')) {
                $table->unsignedSmallInteger('ssc_year')->nullable()->after('ssc_board');
            }
            if (!Schema::hasColumn('admissions', 'ssc_group')) {
                $table->string('ssc_group', 40)->nullable()->after('ssc_year');
            }
            if (!Schema::hasColumn('admissions', 'ssc_roll')) {
                $table->string('ssc_roll', 40)->nullable()->after('ssc_group');
            }
            if (!Schema::hasColumn('admissions', 'hsc_board')) {
                $table->string('hsc_board', 50)->nullable()->after('hsc_gpa');
            }
            if (!Schema::hasColumn('admissions', 'hsc_year')) {
                $table->unsignedSmallInteger('hsc_year')->nullable()->after('hsc_board');
            }
            if (!Schema::hasColumn('admissions', 'hsc_group')) {
                $table->string('hsc_group', 40)->nullable()->after('hsc_year');
            }
            if (!Schema::hasColumn('admissions', 'hsc_roll')) {
                $table->string('hsc_roll', 40)->nullable()->after('hsc_group');
            }
            if (!Schema::hasColumn('admissions', 'remarks')) {
                $table->text('remarks')->nullable()->after('documents');
            }
        });

        // 2. Remove deprecated Guardian role and clean up guardian role mappings if seeded
        if (Schema::hasTable('roles')) {
            $guardianRoleIds = DB::table('roles')->where('slug', 'guardian')->pluck('id');
            if ($guardianRoleIds->isNotEmpty() && Schema::hasTable('role_user')) {
                DB::table('role_user')->whereIn('role_id', $guardianRoleIds)->delete();
            }
            DB::table('roles')->where('slug', 'guardian')->delete();
        }

        if (Schema::hasTable('users')) {
            $guardianUserIds = DB::table('users')->where('account_type', 'guardian')->pluck('id');
            if ($guardianUserIds->isNotEmpty()) {
                if (Schema::hasTable('guardian_profiles')) {
                    DB::table('guardian_profiles')->whereIn('user_id', $guardianUserIds)->delete();
                }
                DB::table('users')->whereIn('id', $guardianUserIds)->delete();
            }
        }

        // 3. Seed newly added Departments, Programs, Fall Semester, and SSC+HSC Waiver Tiers on live DB
        $fse = Schema::hasTable('faculties') ? DB::table('faculties')->where('code', 'FSE')->first() : null;
        if ($fse) {
            $deptCse = DB::table('departments')->where('code', 'CSE')->first();
            $deptEee = DB::table('departments')->where('code', 'EEE')->first();
            $deptEng = DB::table('departments')->where('code', 'ENG')->first();
            $deptLaw = DB::table('departments')->where('code', 'LAW')->first();
            $deptBba = DB::table('departments')->where('code', 'BBA')->first();

            $deptBtex = DB::table('departments')->where('code', 'BTEX')->first();
            if (!$deptBtex) {
                $btexId = DB::table('departments')->insertGetId([
                    'faculty_id' => $fse->id,
                    'code' => 'BTEX',
                    'name' => 'Department of Textile Engineering',
                    'contact_email' => 'textile@twincampus.edu',
                    'contact_phone' => '+880-2-9887711-206',
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $btexId = $deptBtex->id;
            }

            $programsToEnsure = [
                ['code' => 'ECSE', 'department_id' => $deptCse?->id, 'name' => 'Bachelor of Science in Computer Science & Engineering (Diploma Holder)', 'total_credits' => 116.0, 'duration_semesters' => 6],
                ['code' => 'EEE',  'department_id' => $deptEee?->id, 'name' => 'Bachelor of Science in Electrical & Electronic Engineering (EEE)', 'total_credits' => 142.0, 'duration_semesters' => 8],
                ['code' => 'BTEX', 'department_id' => $btexId,      'name' => 'Bachelor of Science in Textile Engineering (BTEX)', 'total_credits' => 160.0, 'duration_semesters' => 8],
                ['code' => 'ENG',  'department_id' => $deptEng?->id, 'name' => 'Bachelor of Arts (Hons) in English', 'total_credits' => 124.0, 'duration_semesters' => 8],
                ['code' => 'LLB',  'department_id' => $deptLaw?->id, 'name' => 'Bachelor of Laws (LL.B. Hons)', 'total_credits' => 132.0, 'duration_semesters' => 8],
                ['code' => 'BBA',  'department_id' => $deptBba?->id, 'name' => 'Bachelor of Business Administration (BBA)', 'total_credits' => 126.0, 'duration_semesters' => 8],
            ];

            foreach ($programsToEnsure as $prog) {
                if ($prog['department_id'] && !DB::table('programs')->where('code', $prog['code'])->exists()) {
                    DB::table('programs')->insert([
                        'department_id' => $prog['department_id'],
                        'code' => $prog['code'],
                        'name' => $prog['name'],
                        'degree_level' => 'undergraduate',
                        'total_credits' => $prog['total_credits'],
                        'duration_semesters' => $prog['duration_semesters'],
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        if (Schema::hasTable('academic_sessions') && Schema::hasTable('semesters')) {
            $session2027 = DB::table('academic_sessions')->where('is_current', true)->first()
                ?? DB::table('academic_sessions')->latest('id')->first();
            if ($session2027 && !DB::table('semesters')->where('name', 'Fall 2027')->exists()) {
                DB::table('semesters')->insert([
                    'academic_session_id' => $session2027->id,
                    'name' => 'Fall 2027',
                    'term' => 'fall',
                    'start_date' => '2027-09-20',
                    'end_date' => '2027-12-30',
                    'is_current' => false,
                    'registration_open' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if (Schema::hasTable('scholarships')) {
            $tiers = [
                ['code' => 'MERIT-30', 'name' => 'SSC & HSC Merit Waiver - 30% (GPA 4.80 - 4.99)', 'waiver_percentage' => 30.00, 'description' => '30% tuition waiver for GPA 4.80 - 4.99 in both SSC and HSC'],
                ['code' => 'MERIT-20', 'name' => 'SSC & HSC Merit Waiver - 20% (GPA 4.50 - 4.79)', 'waiver_percentage' => 20.00, 'description' => '20% tuition waiver for GPA 4.50 - 4.79 in both SSC and HSC'],
                ['code' => 'MERIT-10', 'name' => 'SSC & HSC Merit Waiver - 10% (GPA 4.00 - 4.49)', 'waiver_percentage' => 10.00, 'description' => '10% tuition waiver for GPA 4.00 - 4.49 in both SSC and HSC'],
                ['code' => 'MERIT-05', 'name' => 'SSC & HSC Merit Waiver - 5% (GPA 3.50 - 3.99)', 'waiver_percentage' => 5.00, 'description' => '5% tuition waiver for GPA 3.50 - 3.99 in both SSC and HSC'],
                ['code' => 'MERIT-CUSTOM', 'name' => 'Admission Merit / Special Approved Waiver', 'waiver_percentage' => 0.00, 'description' => 'Custom admission waiver approved by Admissions Committee'],
            ];
            foreach ($tiers as $t) {
                if (!DB::table('scholarships')->where('code', $t['code'])->exists()) {
                    DB::table('scholarships')->insert(array_merge($t, [
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]));
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            if (Schema::hasColumn('admissions', 'campus_id')) {
                $table->dropConstrainedForeignId('campus_id');
            }
            $columns = [
                'admission_session', 'batch', 'section', 'shift', 'student_category', 'quota_type',
                'waiver_percentage', 'is_waiver_manual', 'date_of_birth', 'gender', 'blood_group',
                'religion', 'nationality', 'national_id', 'present_address', 'permanent_address',
                'father_name', 'mother_name', 'guardian_name', 'guardian_phone', 'guardian_email',
                'guardian_relationship', 'ssc_board', 'ssc_year', 'ssc_group', 'ssc_roll',
                'hsc_board', 'hsc_year', 'hsc_group', 'hsc_roll', 'remarks',
            ];
            foreach ($columns as $col) {
                if (Schema::hasColumn('admissions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
