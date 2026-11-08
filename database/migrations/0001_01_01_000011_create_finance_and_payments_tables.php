<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Fee Structures
        Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->string('name'); // e.g. Tuition Fee per Credit, Semester Activity Fee, Lab Facility Fee
            $table->string('fee_type', 40); // tuition, admission, semester, lab, library, exam, id_card, facility
            $table->decimal('amount', 10, 2);
            $table->boolean('is_per_credit')->default(false);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        // 2. Scholarships & Waivers definitions
        Schema::create('scholarships', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. Merit Scholarship, Need-based Financial Aid, Freedom Fighter Ward Waiver
            $table->string('code', 20)->unique();
            $table->text('description')->nullable();
            $table->decimal('waiver_percentage', 5, 2)->default(25.00);
            $table->text('eligibility_criteria')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        // 3. Student Waivers applied
        Schema::create('student_waivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('scholarship_id')->constrained('scholarships')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->decimal('discount_percentage', 5, 2);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('approved'); // pending, approved, revoked
            $table->timestamps();
        });

        // 4. Student Invoices
        Schema::create('student_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique(); // INV-2027-0001
            $table->foreignId('student_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->decimal('total_amount', 10, 2);
            $table->decimal('waiver_amount', 10, 2)->default(0.00);
            $table->decimal('payable_amount', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0.00);
            $table->decimal('due_amount', 10, 2)->default(0.00);
            $table->date('issue_date');
            $table->date('due_date');
            $table->string('status', 30)->default('unpaid'); // unpaid, partially_paid, paid, overdue, cancelled
            $table->timestamps();
            
            $table->index(['student_user_id', 'status']);
        });

        // 5. Invoice Line Items
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_invoice_id')->constrained('student_invoices')->cascadeOnDelete();
            $table->string('fee_type', 40);
            $table->string('description');
            $table->decimal('amount', 10, 2);
            $table->timestamps();
        });

        // 6. Payments & Transactions (bKash, Nagad, Bank, Cash, Card)
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number', 50)->unique(); // PAY-2027-0001
            $table->foreignId('student_invoice_id')->constrained('student_invoices')->cascadeOnDelete();
            $table->foreignId('student_user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('payment_method', 30)->default('bkash'); // bkash, nagad, bank, cash, card
            $table->string('transaction_reference', 100)->nullable();
            $table->string('payment_gateway', 40)->default('bkash');
            $table->json('gateway_response')->nullable();
            $table->timestamp('payment_date')->useCurrent();
            $table->string('status', 30)->default('completed'); // pending, completed, failed, refunded
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['student_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('student_invoices');
        Schema::dropIfExists('student_waivers');
        Schema::dropIfExists('scholarships');
        Schema::dropIfExists('fee_structures');
    }
};

