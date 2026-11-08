<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Student Profiles
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            
            // Personal Information
            $table->string('full_legal_name');
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('blood_group', 10)->nullable();
            $table->string('nationality', 50)->default('Bangladeshi');
            $table->text('present_address')->nullable();
            $table->text('permanent_address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('emergency_contact', 50)->nullable();
            $table->string('avatar_url')->nullable();
            
            // Academic Information
            $table->foreignId('faculty_id')->nullable()->constrained('faculties')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->string('degree_level', 30)->default('undergraduate');
            $table->foreignId('admission_semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->foreignId('academic_session_id')->nullable()->constrained('academic_sessions')->nullOnDelete();
            $table->string('batch', 30)->nullable();
            $table->string('section', 20)->nullable();
            $table->date('enrollment_date')->nullable();
            $table->string('student_category', 30)->default('regular'); // regular, transfer, international
            
            // Guardian Information
            $table->string('father_name')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_phone', 30)->nullable();
            $table->string('guardian_email')->nullable();
            $table->string('guardian_relationship', 30)->nullable();
            
            // Academic Standing & Progress
            $table->decimal('current_cgpa', 3, 2)->default(0.00);
            $table->decimal('completed_credits', 5, 1)->default(0.0);
            $table->decimal('remaining_credits', 5, 1)->default(140.0);
            $table->string('academic_status', 30)->default('good_standing'); // good_standing, probation, graduated, suspended
            
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
        });

        // 2. Faculty Profiles
        Schema::create('faculty_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('full_legal_name');
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('blood_group', 10)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('present_address')->nullable();
            $table->string('avatar_url')->nullable();
            
            $table->foreignId('designation_id')->nullable()->constrained('designations')->nullOnDelete();
            $table->foreignId('faculty_id')->nullable()->constrained('faculties')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('employment_type', 30)->default('full_time'); // full_time, part_time, adjunct, visiting
            $table->date('joining_date')->nullable();
            $table->string('academic_qualification')->nullable(); // PhD, M.Sc, etc.
            $table->string('specialization')->nullable();
            $table->unsignedInteger('experience_years')->default(0);
            $table->string('room_number', 50)->nullable();
            $table->text('office_hours')->nullable();
            
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
        });

        // 3. Staff Profiles
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('full_legal_name');
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('present_address')->nullable();
            $table->string('avatar_url')->nullable();
            
            $table->foreignId('designation_id')->nullable()->constrained('designations')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('employment_type', 30)->default('full_time');
            $table->date('joining_date')->nullable();
            $table->string('emergency_contact', 50)->nullable();
            $table->text('duties_description')->nullable();
            
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
        });

        // 4. Guardian Profiles
        Schema::create('guardian_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('full_legal_name');
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('organization', 150)->nullable();
            $table->string('national_id', 50)->nullable();
            $table->string('student_relationship', 30)->nullable();
            $table->foreignId('linked_student_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 5. Alumni Profiles
        Schema::create('alumni_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('graduation_year')->nullable();
            $table->string('degree_obtained', 100)->nullable();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->string('current_organization', 150)->nullable();
            $table->string('current_designation', 100)->nullable();
            $table->string('contact_email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->timestamps();
        });

        // 6. Profile Submissions (Strict Review & Workflow)
        Schema::create('profile_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('profile_type', 30); // student, faculty, staff, guardian, alumni
            $table->unsignedInteger('submission_number')->default(1);
            $table->string('status', 30)->default('submitted'); 
            // draft, submitted, under_review, approved, correction_required, rejected, locked
            $table->json('submitted_data')->nullable(); // Snapshot of user submission
            $table->text('review_notes')->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedInteger('correction_count')->default(0); // Tracks corrections used
            $table->timestamps();
            
            $table->index(['user_id', 'status']);
        });

        // 7. Profile Correction Requests (Single or configured cycle)
        Schema::create('profile_correction_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_submission_id')->constrained('profile_submissions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->json('fields_to_correct'); // list of fields flagged
            $table->text('correction_instruction'); // instructions for user
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // 8. Profile Documents
        Schema::create('profile_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('profile_submission_id')->nullable()->constrained('profile_submissions')->nullOnDelete();
            $table->string('document_type', 40); // photo, certificate, transcript, nid_passport, admission_doc, experience_cert
            $table->string('document_name');
            $table->string('file_path');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('mime_type', 100)->nullable();
            $table->string('verification_status', 30)->default('pending'); // pending, verified, rejected
            $table->text('verification_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'document_type']);
        });

        // 9. Profile Audit Logs (Immutable)
        Schema::create('profile_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 50); 
            // created, draft_saved, submitted, review_started, correction_requested, resubmitted, approved, rejected, unlocked, locked
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            
            $table->index(['user_id', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_audit_logs');
        Schema::dropIfExists('profile_documents');
        Schema::dropIfExists('profile_correction_requests');
        Schema::dropIfExists('profile_submissions');
        Schema::dropIfExists('alumni_profiles');
        Schema::dropIfExists('guardian_profiles');
        Schema::dropIfExists('staff_profiles');
        Schema::dropIfExists('faculty_profiles');
        Schema::dropIfExists('student_profiles');
    }
};

