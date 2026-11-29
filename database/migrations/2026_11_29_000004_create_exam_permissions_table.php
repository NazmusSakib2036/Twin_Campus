<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('exam_permissions')) {
            Schema::create('exam_permissions', function (Blueprint $table) {
                $table->id();
                $table->string('short_code', 12)->nullable()->unique();
                $table->string('qr_secret_token', 64)->nullable()->unique();
                $table->foreignId('student_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
                $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
                $table->foreignId('course_registration_id')->nullable()->constrained('course_registrations')->nullOnDelete();
                $table->foreignId('student_invoice_id')->nullable()->constrained('student_invoices')->nullOnDelete();
                $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
                $table->string('exam_type', 20); // midterm | final
                $table->date('exam_date');
                $table->string('submission_mode', 32); // online_demo_partial | manual_prepaid_review
                $table->string('payment_channel', 40);
                $table->string('sender_phone', 30)->nullable();
                $table->string('transaction_id', 100)->nullable();
                $table->decimal('paid_amount', 10, 2)->default(0);
                $table->string('status', 20)->default('pending'); // pending | approved | rejected
                $table->text('student_note')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();

                $table->index(['student_user_id', 'semester_id', 'exam_type'], 'ep_student_sem_exam_idx');
                $table->index(['course_id', 'exam_date'], 'ep_course_date_idx');
                $table->index('status', 'ep_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_permissions');
    }
};
