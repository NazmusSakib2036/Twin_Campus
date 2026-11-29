<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Cost Packages & Line Rates
        if (!Schema::hasTable('cost_packages')) {
            Schema::create('cost_packages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
                $table->string('package_code', 30)->unique();
                $table->string('package_name', 120);
                $table->string('serial_number', 30)->nullable();
                $table->string('currency', 30)->default('Taka');
                $table->decimal('per_credit_fee', 10, 2)->default(3000.00);
                $table->decimal('semester_fee', 10, 2)->default(5500.00);
                $table->decimal('admission_fee', 10, 2)->default(13000.00);
                $table->decimal('lab_library_fee', 10, 2)->default(5000.00);
                $table->decimal('foundation_course_fee', 10, 2)->default(5000.00);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cost_package_rates')) {
            Schema::create('cost_package_rates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cost_package_id')->constrained('cost_packages')->cascadeOnDelete();
                $table->string('cost_head', 120);
                $table->decimal('cost_amount', 10, 2);
                $table->string('frequency_type', 60);
                $table->unsignedInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        // 2. Assign optional Cost Package to student_profiles
        if (Schema::hasTable('student_profiles') && !Schema::hasColumn('student_profiles', 'cost_package_id')) {
            Schema::table('student_profiles', function (Blueprint $table) {
                $table->foreignId('cost_package_id')->nullable()->after('program_id')->constrained('cost_packages')->nullOnDelete();
            });
        }

        // 3. Full Semester Academic & Installment Schedule dates
        if (Schema::hasTable('semesters')) {
            Schema::table('semesters', function (Blueprint $table) {
                $dateCols = [
                    'registration_start_date',
                    'registration_end_date',
                    'class_start_date',
                    'class_end_date',
                    'first_installment_last_date',
                    'second_installment_last_date',
                    'third_installment_last_date',
                    'semester_drop_last_date',
                    'add_drop_start_date',
                    'add_drop_end_date',
                    'midterm_start_date',
                    'midterm_end_date',
                    'final_exam_start_date',
                    'final_exam_end_date',
                ];
                foreach ($dateCols as $col) {
                    if (!Schema::hasColumn('semesters', $col)) {
                        $table->date($col)->nullable();
                    }
                }
            });
        }

        // 4. Full 100-mark assessment breakdown on results (Midterm 30 + Final 40 + Attendance 10 + CT 5 + Assign 5 + Pres 10 = 100)
        if (Schema::hasTable('results')) {
            Schema::table('results', function (Blueprint $table) {
                if (!Schema::hasColumn('results', 'midterm_marks')) {
                    $table->decimal('midterm_marks', 5, 2)->default(0.00)->after('section_id');
                }
                if (!Schema::hasColumn('results', 'final_marks')) {
                    $table->decimal('final_marks', 5, 2)->default(0.00)->after('midterm_marks');
                }
                if (!Schema::hasColumn('results', 'attendance_marks')) {
                    $table->decimal('attendance_marks', 5, 2)->default(0.00)->after('final_marks');
                }
                if (!Schema::hasColumn('results', 'class_test_marks')) {
                    $table->decimal('class_test_marks', 5, 2)->default(0.00)->after('attendance_marks');
                }
                if (!Schema::hasColumn('results', 'assignment_marks')) {
                    $table->decimal('assignment_marks', 5, 2)->default(0.00)->after('class_test_marks');
                }
                if (!Schema::hasColumn('results', 'presentation_marks')) {
                    $table->decimal('presentation_marks', 5, 2)->default(0.00)->after('assignment_marks');
                }
                if (!Schema::hasColumn('results', 'is_final')) {
                    $table->boolean('is_final')->default(true)->after('credits_earned');
                }
                if (!Schema::hasColumn('results', 'published_by')) {
                    $table->foreignId('published_by')->nullable()->after('published_at')->constrained('users')->nullOnDelete();
                }
            });
        }

        // 5. Seed initial Cost Package (0677) and Semester Schedule dates on existing live DB
        if (Schema::hasTable('programs') && DB::table('programs')->exists() && DB::table('cost_packages')->count() === 0) {
            $cseProgram = DB::table('programs')->whereIn('code', ['CSE', 'BSCSE'])->first();
            $pkgId = DB::table('cost_packages')->insertGetId([
                'program_id' => $cseProgram?->id,
                'package_code' => '0677',
                'package_name' => '0677',
                'serial_number' => '677',
                'currency' => 'Taka',
                'per_credit_fee' => 3000.00,
                'semester_fee' => 5500.00,
                'admission_fee' => 13000.00,
                'lab_library_fee' => 5000.00,
                'foundation_course_fee' => 5000.00,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $rates = [
                ['cost_head' => 'Foundation Course Fee', 'cost_amount' => 5000.00, 'frequency_type' => 'Per Non-Credit', 'sort_order' => 1],
                ['cost_head' => 'Semester Fee', 'cost_amount' => 5500.00, 'frequency_type' => 'Per Semester', 'sort_order' => 2],
                ['cost_head' => 'Admission Fee', 'cost_amount' => 13000.00, 'frequency_type' => 'One Time', 'sort_order' => 3],
                ['cost_head' => 'Computer Lab & Library Fee', 'cost_amount' => 5000.00, 'frequency_type' => 'One Time', 'sort_order' => 4],
                ['cost_head' => 'Per Credit Fee', 'cost_amount' => 3000.00, 'frequency_type' => 'Per Credit', 'sort_order' => 5],
            ];
            foreach ($rates as $r) {
                DB::table('cost_package_rates')->insert(array_merge($r, [
                    'cost_package_id' => $pkgId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        if (Schema::hasTable('semesters') && DB::table('semesters')->exists()) {
            $semesters = DB::table('semesters')->get();
            foreach ($semesters as $sem) {
                if (!$sem->registration_start_date && $sem->start_date) {
                    $start = \Carbon\Carbon::parse($sem->start_date);
                    $end = $sem->end_date ? \Carbon\Carbon::parse($sem->end_date) : $start->copy()->addMonths(4);
                    DB::table('semesters')->where('id', $sem->id)->update([
                        'registration_start_date' => $start->copy()->subDays(25)->toDateString(),
                        'registration_end_date' => $start->copy()->subDays(2)->toDateString(),
                        'class_start_date' => $start->toDateString(),
                        'class_end_date' => $end->copy()->subDays(12)->toDateString(),
                        'first_installment_last_date' => $start->copy()->addDays(25)->toDateString(),
                        'second_installment_last_date' => $start->copy()->addDays(45)->toDateString(),
                        'third_installment_last_date' => $end->copy()->subDays(15)->toDateString(),
                        'semester_drop_last_date' => $start->copy()->addDays(25)->toDateString(),
                        'add_drop_start_date' => $start->toDateString(),
                        'add_drop_end_date' => $start->copy()->addDays(8)->toDateString(),
                        'midterm_start_date' => $start->copy()->addDays(48)->toDateString(),
                        'midterm_end_date' => $start->copy()->addDays(57)->toDateString(),
                        'final_exam_start_date' => $end->copy()->subDays(11)->toDateString(),
                        'final_exam_end_date' => $end->toDateString(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('student_profiles') && Schema::hasColumn('student_profiles', 'cost_package_id')) {
            Schema::table('student_profiles', function (Blueprint $table) {
                $table->dropConstrainedForeignId('cost_package_id');
            });
        }
        Schema::dropIfExists('cost_package_rates');
        Schema::dropIfExists('cost_packages');
    }
};
