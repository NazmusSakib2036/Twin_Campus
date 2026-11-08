<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Grading Scale Table
        Schema::create('grading_scales', function (Blueprint $table) {
            $table->id();
            $table->string('letter_grade', 5)->unique(); // A+, A, A-, B+, B, B-, C+, C, D, F
            $table->decimal('min_percentage', 5, 2);
            $table->decimal('max_percentage', 5, 2);
            $table->decimal('grade_point', 3, 2); // 4.00, 3.75, 3.50, 3.25, 3.00, 2.75, 2.50, 2.25, 2.00, 0.00
            $table->string('remarks', 50); // Outstanding, Excellent, Very Good, Good, etc.
            $table->timestamps();
        });

        // 2. Exams
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->string('title'); // Midterm Examination, Final Examination
            $table->string('exam_type', 30)->default('midterm'); // midterm, final, quiz, assignment, presentation
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('weightage', 5, 2)->default(30.00); // 30% midterm, 40% final, etc.
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        // 3. Exam Marks Entry
        Schema::create('marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('student_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('faculty_user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('marks_obtained', 5, 2);
            $table->decimal('max_marks', 5, 2)->default(100.00);
            $table->string('letter_grade', 5)->nullable();
            $table->decimal('grade_point', 3, 2)->nullable();
            $table->boolean('is_locked')->default(false);
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
            
            $table->unique(['exam_id', 'student_user_id', 'course_id']);
        });

        // 4. Semester Results (Consolidated course outcome per student per semester)
        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->decimal('total_marks', 5, 2);
            $table->string('letter_grade', 5);
            $table->decimal('grade_point', 3, 2);
            $table->decimal('credits_earned', 3, 1)->default(3.0);
            $table->string('status', 20)->default('published'); // draft, published, withheld
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            
            $table->unique(['student_user_id', 'semester_id', 'course_id']);
        });

        // 5. Official Academic Transcripts
        Schema::create('transcripts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('cumulative_gpa', 3, 2);
            $table->decimal('total_credits_earned', 5, 1);
            $table->string('academic_standing', 50)->default('Good Standing');
            $table->timestamp('issued_at')->useCurrent();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('qr_code_token', 80)->unique();
            $table->boolean('is_official')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transcripts');
        Schema::dropIfExists('results');
        Schema::dropIfExists('marks');
        Schema::dropIfExists('exams');
        Schema::dropIfExists('grading_scales');
    }
};

