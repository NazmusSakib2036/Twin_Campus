<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('student_semester_registrations')) {
            Schema::create('student_semester_registrations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
                $table->boolean('is_locked')->default(true);
                $table->timestamp('submitted_at')->nullable();
                $table->foreignId('unlocked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('unlocked_at')->nullable();
                $table->timestamps();
                $table->unique(['student_user_id', 'semester_id'], 'ssr_student_sem_unique');
            });
        }

        // Ensure an active open semester whose start_date is upcoming still has an active registration window starting today
        if (Schema::hasTable('semesters')) {
            $today = now()->toDateString();
            DB::table('semesters')
                ->where('is_current', true)
                ->where('registration_open', true)
                ->whereNotNull('registration_start_date')
                ->where('registration_start_date', '>', $today)
                ->update([
                    'registration_start_date' => $today,
                ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_semester_registrations');
    }
};
