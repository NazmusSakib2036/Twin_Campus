<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Consent Tracking (Mandatory before enrollment)
        Schema::create('face_auth_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('consent_given')->default(false);
            $table->longText('consent_text');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        // 2. Encrypted Face Templates
        Schema::create('face_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->longText('encrypted_embedding'); // Encrypted vector/descriptor representation
            $table->string('template_version', 20)->default('v1.0');
            $table->decimal('liveness_score_at_enrollment', 4, 3)->default(0.95);
            $table->decimal('quality_score', 4, 3)->default(0.90);
            $table->string('status', 20)->default('active'); // active, inactive, revoked
            $table->timestamp('enrolled_at')->useCurrent();
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamps();
        });

        // 3. Face Verification Logs & Security Audit
        Schema::create('face_verification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('attempt_type', 30); // enrollment, login, verification, removal
            $table->decimal('similarity_score', 4, 3)->nullable();
            $table->decimal('threshold_used', 4, 3)->nullable();
            $table->decimal('liveness_score', 4, 3)->nullable();
            $table->boolean('is_match')->default(false);
            $table->string('failure_reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
            
            $table->index(['user_id', 'attempt_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('face_verification_logs');
        Schema::dropIfExists('face_templates');
        Schema::dropIfExists('face_auth_consents');
    }
};

