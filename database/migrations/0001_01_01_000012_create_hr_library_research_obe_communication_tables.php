<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Admissions
        Schema::create('admissions', function (Blueprint $table) {
            $table->id();
            $table->string('application_number', 50)->unique(); // ADM-2027-0001
            $table->string('applicant_name');
            $table->string('email');
            $table->string('phone', 30);
            $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->decimal('ssc_gpa', 3, 2)->nullable();
            $table->decimal('hsc_gpa', 3, 2)->nullable();
            $table->decimal('test_score', 5, 2)->nullable();
            $table->unsignedInteger('merit_rank')->nullable();
            $table->json('documents')->nullable();
            $table->string('status', 30)->default('applied'); // applied, test_scheduled, selected, approved, enrolled, rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('enrolled_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 2. HR Leave Requests
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('leave_type', 30); // casual, sick, earned, maternity, study
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('total_days')->default(1);
            $table->text('reason');
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        // 3. HR Payrolls
        Schema::create('employee_payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('month_year', 20); // e.g. 2027-01
            $table->decimal('basic_salary', 10, 2);
            $table->decimal('house_rent', 10, 2)->default(0.00);
            $table->decimal('medical_allowance', 10, 2)->default(0.00);
            $table->decimal('other_allowances', 10, 2)->default(0.00);
            $table->decimal('deductions', 10, 2)->default(0.00);
            $table->decimal('net_salary', 10, 2);
            $table->string('payment_status', 30)->default('generated'); // generated, approved, paid
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method', 30)->default('bank_transfer');
            $table->timestamps();
            
            $table->unique(['user_id', 'month_year']);
        });

        // 4. Library Books
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('author');
            $table->string('isbn', 30)->unique()->nullable();
            $table->string('edition', 30)->nullable();
            $table->string('publisher')->nullable();
            $table->unsignedInteger('publish_year')->nullable();
            $table->string('category', 50)->default('General');
            $table->string('call_number', 50)->nullable();
            $table->unsignedInteger('total_copies')->default(1);
            $table->unsignedInteger('available_copies')->default(1);
            $table->foreignId('location_room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->timestamps();
        });

        // 5. Library Book Issues & Returns
        Schema::create('book_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('issue_date');
            $table->date('due_date');
            $table->date('return_date')->nullable();
            $table->string('status', 20)->default('issued'); // issued, returned, overdue, lost
            $table->decimal('fine_amount', 8, 2)->default(0.00);
            $table->boolean('fine_paid')->default(false);
            $table->timestamps();
        });

        // 6. Research & Thesis
        Schema::create('research_projects', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('abstract')->nullable();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('research_type', 40)->default('undergrad_thesis'); // undergrad_thesis, masters_thesis, faculty_research
            $table->foreignId('supervisor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('proposal'); // proposal, in_progress, under_review, defense_scheduled, approved, completed
            $table->date('submission_date')->nullable();
            $table->string('grade', 10)->nullable();
            $table->timestamps();
        });

        Schema::create('research_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('research_project_id')->constrained('research_projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 30)->default('member'); // leader, member
            $table->timestamps();
            $table->unique(['research_project_id', 'user_id']);
        });

        // 7. OBE & Accreditation
        Schema::create('program_learning_outcomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
            $table->string('code', 20); // PLO-01, PLO-02
            $table->string('title');
            $table->text('description');
            $table->timestamps();
            $table->unique(['program_id', 'code']);
        });

        Schema::create('course_learning_outcomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('code', 20); // CLO-01, CLO-02
            $table->text('description');
            $table->string('bloom_taxonomy_level', 20)->default('C3'); // C1-C6
            $table->timestamps();
            $table->unique(['course_id', 'code']);
        });

        Schema::create('clo_plo_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clo_id')->constrained('course_learning_outcomes')->cascadeOnDelete();
            $table->foreignId('plo_id')->constrained('program_learning_outcomes')->cascadeOnDelete();
            $table->string('correlation_level', 10)->default('high'); // low, medium, high
            $table->timestamps();
            $table->unique(['clo_id', 'plo_id']);
        });

        // 8. Communication (Notices & Notifications)
        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('content');
            $table->string('target_audience', 30)->default('all'); // all, students, teachers, staff, department
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_emergency')->default(false);
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->useCurrent();
            $table->date('expiry_date')->nullable();
            $table->json('attachments')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('message');
            $table->string('link')->nullable();
            $table->string('icon', 40)->default('bell');
            $table->string('type', 20)->default('info'); // info, success, warning, danger
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'is_read']);
        });

        // 9. Student Services: Support Tickets & Grievances
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 50)->unique(); // TKT-2027-0001
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 40)->default('academic'); // academic, accounts, it_support, hostel, library
            $table->string('subject');
            $table->text('description');
            $table->string('priority', 20)->default('medium'); // low, medium, high
            $table->string('status', 20)->default('open'); // open, in_progress, resolved, closed
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('grievances', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_code', 50)->unique(); // GRV-2027-0001
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // Nullable for anonymous
            $table->boolean('is_anonymous')->default(false);
            $table->string('category', 40)->default('general');
            $table->string('subject');
            $table->text('description');
            $table->string('status', 30)->default('submitted'); // submitted, under_investigation, resolved, closed
            $table->text('resolution_statement')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // 10. System Settings (Centralized administration)
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->string('group', 40)->default('general'); // general, identity, profile, security, finance, academic, email
            $table->string('type', 20)->default('string'); // string, text, boolean, integer, json
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 11. Activity Logs & Login Logs (Immutable audit tracking)
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100);
            $table->string('module', 50)->default('system');
            $table->text('description');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('properties')->nullable();
            $table->timestamp('created_at')->useCurrent();
            
            $table->index(['user_id', 'module']);
        });

        Schema::create('login_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email_attempted');
            $table->string('login_method', 30)->default('password'); // password, face, 2fa
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('status', 20)->default('success'); // success, failed, locked
            $table->string('failure_reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
            
            $table->index(['email_attempted', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_logs');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('grievances');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('notices');
        Schema::dropIfExists('clo_plo_mappings');
        Schema::dropIfExists('course_learning_outcomes');
        Schema::dropIfExists('program_learning_outcomes');
        Schema::dropIfExists('research_members');
        Schema::dropIfExists('research_projects');
        Schema::dropIfExists('book_issues');
        Schema::dropIfExists('books');
        Schema::dropIfExists('employee_payrolls');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('admissions');
    }
};

