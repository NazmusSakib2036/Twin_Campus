<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('semesters')) {
            Schema::table('semesters', function (Blueprint $table) {
                if (!Schema::hasColumn('semesters', 'result_publish_open')) {
                    $table->boolean('result_publish_open')->default(false)->after('registration_open');
                }
                if (!Schema::hasColumn('semesters', 'result_publish_start_date')) {
                    $table->date('result_publish_start_date')->nullable()->after('final_exam_end_date');
                }
                if (!Schema::hasColumn('semesters', 'result_publish_end_date')) {
                    $table->date('result_publish_end_date')->nullable()->after('result_publish_start_date');
                }
            });
        }

        if (Schema::hasTable('sections')) {
            Schema::table('sections', function (Blueprint $table) {
                if (!Schema::hasColumn('sections', 'result_locked')) {
                    $table->boolean('result_locked')->default(false)->after('room_id');
                }
                if (!Schema::hasColumn('sections', 'result_submitted_at')) {
                    $table->timestamp('result_submitted_at')->nullable()->after('result_locked');
                }
                if (!Schema::hasColumn('sections', 'result_submitted_by')) {
                    $table->foreignId('result_submitted_by')->nullable()->after('result_submitted_at')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('sections', 'reopen_granted')) {
                    $table->boolean('reopen_granted')->default(false)->after('result_submitted_by');
                }
                if (!Schema::hasColumn('sections', 'reopen_granted_by')) {
                    $table->foreignId('reopen_granted_by')->nullable()->after('reopen_granted')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('sections', 'reopen_granted_at')) {
                    $table->timestamp('reopen_granted_at')->nullable()->after('reopen_granted_by');
                }
                if (!Schema::hasColumn('sections', 'edit_requested_at')) {
                    $table->timestamp('edit_requested_at')->nullable()->after('reopen_granted_at');
                }
                if (!Schema::hasColumn('sections', 'edit_request_reason')) {
                    $table->string('edit_request_reason', 500)->nullable()->after('edit_requested_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sections')) {
            Schema::table('sections', function (Blueprint $table) {
                $cols = [
                    'result_submitted_by', 'reopen_granted_by', 'result_locked',
                    'result_submitted_at', 'reopen_granted', 'reopen_granted_at',
                    'edit_requested_at', 'edit_request_reason',
                ];
                foreach (['result_submitted_by', 'reopen_granted_by'] as $fk) {
                    if (Schema::hasColumn('sections', $fk)) {
                        $table->dropConstrainedForeignId($fk);
                    }
                }
                foreach (['result_locked', 'result_submitted_at', 'reopen_granted', 'reopen_granted_at', 'edit_requested_at', 'edit_request_reason'] as $col) {
                    if (Schema::hasColumn('sections', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('semesters')) {
            Schema::table('semesters', function (Blueprint $table) {
                foreach (['result_publish_open', 'result_publish_start_date', 'result_publish_end_date'] as $col) {
                    if (Schema::hasColumn('semesters', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
