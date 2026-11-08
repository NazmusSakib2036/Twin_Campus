<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Link heads to users
        Schema::table('faculties', function (Blueprint $table) {
            $table->foreign('dean_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreign('head_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50); // e.g. 2026-2027
            $table->integer('year');
            $table->boolean('is_current')->default(false);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->string('name', 50); // e.g. Spring 2027, Summer 2027, Fall 2027
            $table->string('term', 20); // spring, summer, fall
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_current')->default(false);
            $table->boolean('registration_open')->default(false);
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('name'); // e.g. Bachelor of Science in Computer Science & Engineering
            $table->string('code', 20)->unique(); // e.g. BSCSE, BBA, BSEE, LLB
            $table->string('degree_level', 30)->default('undergraduate'); // undergraduate, graduate, postgraduate, diploma
            $table->decimal('total_credits', 5, 1)->default(140.0);
            $table->integer('duration_semesters')->default(8);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('code', 20)->unique(); // e.g. CSE101, CSE211, MAT101
            $table->string('title');
            $table->decimal('credit_hours', 3, 1)->default(3.0);
            $table->decimal('lecture_hours', 3, 1)->default(3.0);
            $table->decimal('lab_hours', 3, 1)->default(0.0);
            $table->string('course_type', 30)->default('theory'); // theory, lab, project, thesis, internship
            $table->text('syllabus')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('course_prerequisites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('prerequisite_course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('minimum_grade', 5)->default('D');
            $table->timestamps();
            $table->unique(['course_id', 'prerequisite_course_id']);
        });

        Schema::create('curricula', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->unsignedTinyInteger('semester_level')->default(1); // 1 to 8/12
            $table->boolean('is_core')->default(true);
            $table->timestamps();
            $table->unique(['program_id', 'course_id']);
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->string('name', 20); // A, B, C, Sec-1
            $table->unsignedInteger('capacity')->default(40);
            $table->unsignedInteger('enrolled_count')->default(0);
            $table->foreignId('faculty_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('room_id')->nullable(); // linked later to rooms table
            $table->timestamps();
            $table->unique(['course_id', 'semester_id', 'name']);
        });

        Schema::create('course_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->string('status', 30)->default('registered'); // registered, approved, dropped, withdrawn
            $table->boolean('advisor_approved')->default(false);
            $table->timestamp('advisor_approved_at')->nullable();
            $table->foreignId('advisor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('grade_point', 3, 2)->nullable();
            $table->string('letter_grade', 5)->nullable();
            $table->timestamps();
            $table->unique(['student_user_id', 'course_id', 'semester_id'], 'uq_cr_stu_course_sem');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_registrations');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('curricula');
        Schema::dropIfExists('course_prerequisites');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('academic_sessions');

        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign(['head_user_id']);
        });
        Schema::table('faculties', function (Blueprint $table) {
            $table->dropForeign(['dean_user_id']);
        });
    }
};
