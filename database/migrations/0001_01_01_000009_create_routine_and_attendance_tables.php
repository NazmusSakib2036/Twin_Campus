<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Class Routine / Timetables
        Schema::create('class_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('faculty_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('day_of_week', 20); // Sunday, Monday, Tuesday, Wednesday, Thursday, Friday, Saturday
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            
            $table->index(['day_of_week', 'room_id']);
            $table->index(['day_of_week', 'faculty_user_id']);
        });

        // 2. Attendance Sessions (Dynamic QR generated per class session)
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->foreignId('class_schedule_id')->nullable()->constrained('class_schedules')->nullOnDelete();
            $table->foreignId('faculty_user_id')->constrained('users')->cascadeOnDelete();
            $table->date('session_date');
            $table->time('session_time');
            $table->string('topic')->nullable();
            $table->string('qr_token', 80)->unique();
            $table->timestamp('token_expires_at');
            $table->boolean('is_active')->default(true);
            $table->string('status', 20)->default('open'); // open, closed
            $table->timestamps();
        });

        // 3. Attendance Records
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_session_id')->constrained('attendance_sessions')->cascadeOnDelete();
            $table->foreignId('student_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('present'); // present, late, absent, excused
            $table->string('verification_method', 30)->default('qr_scan'); // qr_scan, manual_faculty, face
            $table->timestamp('check_in_time')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->unique(['attendance_session_id', 'student_user_id'], 'uq_att_session_user');
        });

        // 4. Attendance Correction Requests
        Schema::create('attendance_correction_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_record_id')->constrained('attendance_records')->cascadeOnDelete();
            $table->foreignId('student_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('requested_status', 20)->default('present'); // present, excused
            $table->text('reason');
            $table->foreignId('faculty_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->text('faculty_remarks')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_correction_requests');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_sessions');
        Schema::dropIfExists('class_schedules');
    }
};
