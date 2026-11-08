<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Identity Sequences (atomic sequential generation per category/year/dept)
        Schema::create('identity_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('category', 10); // STU, TCH, STF, EMP
            $table->unsignedInteger('year'); // 2026, 2027
            $table->string('department_code', 20)->default('GEN'); // CSE, EEE, BBA, ADM, GEN
            $table->unsignedInteger('current_number')->default(0);
            $table->timestamps();
            $table->unique(['category', 'year', 'department_code']);
        });

        // 2. Official Identity Records (generated ONLY upon profile approval inside DB transaction)
        Schema::create('official_identity_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('official_id', 64)->unique(); // TC-STU-2027-CSE-0001
            $table->string('category', 10); // STU, TCH, STF, EMP
            $table->unsignedInteger('year');
            $table->string('department_code', 20);
            $table->unsignedInteger('sequence_number');
            $table->timestamp('issued_at')->useCurrent();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->string('status', 20)->default('active'); // active, reissued, revoked
            $table->text('reissue_reason')->nullable();
            $table->timestamps();
        });

        // 3. Digital ID Cards
        Schema::create('digital_id_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('official_id', 64)->index();
            $table->uuid('card_uuid')->unique();
            $table->string('qr_token', 80)->unique();
            $table->date('issue_date');
            $table->date('expiry_date')->nullable();
            $table->string('card_type', 30)->default('student'); // student, faculty, staff, employee
            $table->boolean('is_active')->default(true);
            $table->string('template_version', 20)->default('v1.0');
            $table->timestamps();
        });

        // 4. Public Identity Verification Tokens
        Schema::create('identity_verification_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token', 80)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('digital_id_card_id')->constrained('digital_id_cards')->cascadeOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity_verification_tokens');
        Schema::dropIfExists('digital_id_cards');
        Schema::dropIfExists('official_identity_records');
        Schema::dropIfExists('identity_sequences');
    }
};

