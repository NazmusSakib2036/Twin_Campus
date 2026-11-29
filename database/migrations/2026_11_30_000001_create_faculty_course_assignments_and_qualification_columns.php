<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('faculty_course_assignments')) {
            Schema::create('faculty_course_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('faculty_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
                $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
                $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
                $table->string('section_label', 20)->nullable();
                $table->string('role_type', 30)->default('primary');
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['faculty_user_id', 'course_id', 'semester_id'], 'fca_fac_course_sem_unique');
            });
        }

        if (Schema::hasTable('faculty_profiles')) {
            Schema::table('faculty_profiles', function (Blueprint $table) {
                if (!Schema::hasColumn('faculty_profiles', 'bsc_degree')) {
                    $table->string('bsc_degree', 150)->nullable()->after('academic_qualification');
                }
                if (!Schema::hasColumn('faculty_profiles', 'bsc_university')) {
                    $table->string('bsc_university', 180)->nullable()->after('bsc_degree');
                }
                if (!Schema::hasColumn('faculty_profiles', 'bsc_passing_year')) {
                    $table->string('bsc_passing_year', 10)->nullable()->after('bsc_university');
                }
                if (!Schema::hasColumn('faculty_profiles', 'bsc_cgpa')) {
                    $table->string('bsc_cgpa', 20)->nullable()->after('bsc_passing_year');
                }
                if (!Schema::hasColumn('faculty_profiles', 'msc_degree')) {
                    $table->string('msc_degree', 150)->nullable()->after('bsc_cgpa');
                }
                if (!Schema::hasColumn('faculty_profiles', 'msc_university')) {
                    $table->string('msc_university', 180)->nullable()->after('msc_degree');
                }
                if (!Schema::hasColumn('faculty_profiles', 'msc_passing_year')) {
                    $table->string('msc_passing_year', 10)->nullable()->after('msc_university');
                }
                if (!Schema::hasColumn('faculty_profiles', 'msc_cgpa')) {
                    $table->string('msc_cgpa', 20)->nullable()->after('msc_passing_year');
                }
                if (!Schema::hasColumn('faculty_profiles', 'phd_degree')) {
                    $table->string('phd_degree', 180)->nullable()->after('msc_cgpa');
                }
                if (!Schema::hasColumn('faculty_profiles', 'phd_university')) {
                    $table->string('phd_university', 180)->nullable()->after('phd_degree');
                }
                if (!Schema::hasColumn('faculty_profiles', 'phd_passing_year')) {
                    $table->string('phd_passing_year', 10)->nullable()->after('phd_university');
                }
                if (!Schema::hasColumn('faculty_profiles', 'phd_status')) {
                    $table->string('phd_status', 40)->nullable()->after('phd_passing_year');
                }
                if (!Schema::hasColumn('faculty_profiles', 'extra_qualifications')) {
                    $table->json('extra_qualifications')->nullable()->after('phd_status');
                }
                if (!Schema::hasColumn('faculty_profiles', 'publications_count')) {
                    $table->unsignedSmallInteger('publications_count')->nullable()->after('extra_qualifications');
                }
            });
        }

        if (Schema::hasTable('staff_profiles')) {
            Schema::table('staff_profiles', function (Blueprint $table) {
                if (!Schema::hasColumn('staff_profiles', 'education_qualifications')) {
                    $table->json('education_qualifications')->nullable()->after('duties_description');
                }
                if (!Schema::hasColumn('staff_profiles', 'shift')) {
                    $table->string('shift', 60)->nullable()->after('education_qualifications');
                }
                if (!Schema::hasColumn('staff_profiles', 'office_desk')) {
                    $table->string('office_desk', 80)->nullable()->after('shift');
                }
            });
        }

        if (Schema::hasTable('student_profiles')) {
            Schema::table('student_profiles', function (Blueprint $table) {
                if (!Schema::hasColumn('student_profiles', 'education_qualifications')) {
                    $table->json('education_qualifications')->nullable()->after('academic_status');
                }
            });
        }

        // Remove obsolete roles: auditor, librarian, alumni, university-administrator, hr-manager
        if (Schema::hasTable('roles')) {
            $obsoleteSlugs = ['auditor', 'librarian', 'alumni', 'university-administrator', 'hr-manager'];
            $roleIds = DB::table('roles')->whereIn('slug', $obsoleteSlugs)->pluck('id')->all();

            if (!empty($roleIds)) {
                if (Schema::hasTable('role_user')) {
                    DB::table('role_user')->whereIn('role_id', $roleIds)->delete();
                }
                if (Schema::hasTable('permission_role')) {
                    DB::table('permission_role')->whereIn('role_id', $roleIds)->delete();
                }
                DB::table('roles')->whereIn('id', $roleIds)->delete();
            }
        }

        if (Schema::hasTable('users')) {
            DB::table('users')->where('account_type', 'alumni')->update(['account_type' => 'student']);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('faculty_course_assignments');

        if (Schema::hasTable('faculty_profiles')) {
            Schema::table('faculty_profiles', function (Blueprint $table) {
                $cols = [
                    'bsc_degree', 'bsc_university', 'bsc_passing_year', 'bsc_cgpa',
                    'msc_degree', 'msc_university', 'msc_passing_year', 'msc_cgpa',
                    'phd_degree', 'phd_university', 'phd_passing_year', 'phd_status',
                    'extra_qualifications', 'publications_count',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('faculty_profiles', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('staff_profiles')) {
            Schema::table('staff_profiles', function (Blueprint $table) {
                foreach (['education_qualifications', 'shift', 'office_desk'] as $col) {
                    if (Schema::hasColumn('staff_profiles', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('student_profiles')) {
            Schema::table('student_profiles', function (Blueprint $table) {
                if (Schema::hasColumn('student_profiles', 'education_qualifications')) {
                    $table->dropColumn('education_qualifications');
                }
            });
        }
    }
};
