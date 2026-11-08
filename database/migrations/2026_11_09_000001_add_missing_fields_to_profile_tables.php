<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('student_profiles', 'national_id')) {
                $table->string('national_id', 50)->nullable()->after('nationality');
            }
        });

        Schema::table('faculty_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('faculty_profiles', 'national_id')) {
                $table->string('national_id', 50)->nullable()->after('gender');
            }
            if (!Schema::hasColumn('faculty_profiles', 'permanent_address')) {
                $table->text('permanent_address')->nullable()->after('present_address');
            }
            if (!Schema::hasColumn('faculty_profiles', 'emergency_contact')) {
                $table->string('emergency_contact', 50)->nullable()->after('phone');
            }
        });

        Schema::table('staff_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('staff_profiles', 'national_id')) {
                $table->string('national_id', 50)->nullable()->after('gender');
            }
            if (!Schema::hasColumn('staff_profiles', 'blood_group')) {
                $table->string('blood_group', 10)->nullable()->after('gender');
            }
            if (!Schema::hasColumn('staff_profiles', 'permanent_address')) {
                $table->text('permanent_address')->nullable()->after('present_address');
            }
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn(['national_id']);
        });

        Schema::table('faculty_profiles', function (Blueprint $table) {
            $table->dropColumn(['national_id', 'permanent_address', 'emergency_contact']);
        });

        Schema::table('staff_profiles', function (Blueprint $table) {
            $table->dropColumn(['national_id', 'blood_group', 'permanent_address']);
        });
    }
};

