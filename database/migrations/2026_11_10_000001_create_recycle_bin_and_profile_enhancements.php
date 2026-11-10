<?php

use App\Models\SystemSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add SoftDeletes (deleted_at) to core operational modules so nothing is hard-deleted directly
        $softDeleteTables = [
            'admissions',
            'faculties',
            'departments',
            'programs',
            'courses',
            'buildings',
            'rooms',
            'notices',
            'student_invoices',
            'support_tickets',
        ];

        foreach ($softDeleteTables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }

        // 2. Centralized Recycle Bin Registry
        if (!Schema::hasTable('recycle_bin_entries')) {
            Schema::create('recycle_bin_entries', function (Blueprint $table) {
                $table->id();
                $table->string('item_type', 100);
                $table->string('model_class', 200);
                $table->unsignedBigInteger('item_id');
                $table->string('item_title');
                $table->string('item_subtitle')->nullable();
                $table->string('category', 50)->default('system');
                $table->json('previous_state')->nullable();
                $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('reason')->nullable();
                $table->timestamp('deleted_at')->useCurrent();
                $table->timestamp('purge_after_at')->nullable();
                $table->timestamps();

                $table->index(['model_class', 'item_id']);
                $table->index(['category', 'purge_after_at']);
            });
        }

        // 3. Enhance profile_submissions for All-Role Edit Requests & Approvals
        if (Schema::hasTable('profile_submissions')) {
            Schema::table('profile_submissions', function (Blueprint $table) {
                if (!Schema::hasColumn('profile_submissions', 'submission_type')) {
                    $table->string('submission_type', 30)->default('initial')->after('profile_type');
                }
                if (!Schema::hasColumn('profile_submissions', 'edit_reason')) {
                    $table->text('edit_reason')->nullable()->after('submitted_data');
                }
                if (!Schema::hasColumn('profile_submissions', 'changed_fields')) {
                    $table->json('changed_fields')->nullable()->after('edit_reason');
                }
            });
        }

        // 4. Super Admin configurable retention period setting (default 30 days)
        if (Schema::hasTable('system_settings')) {
            SystemSetting::updateOrCreate(
                ['key' => 'recycle_bin_retention_days'],
                ['value' => '30', 'group' => 'security']
            );
        }
    }

    public function down(): void
    {
        $softDeleteTables = [
            'admissions',
            'faculties',
            'departments',
            'programs',
            'courses',
            'buildings',
            'rooms',
            'notices',
            'student_invoices',
            'support_tickets',
        ];

        foreach ($softDeleteTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }

        Schema::dropIfExists('recycle_bin_entries');

        if (Schema::hasTable('profile_submissions')) {
            Schema::table('profile_submissions', function (Blueprint $table) {
                $cols = array_filter(['submission_type', 'edit_reason', 'changed_fields'], fn ($c) => Schema::hasColumn('profile_submissions', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};

