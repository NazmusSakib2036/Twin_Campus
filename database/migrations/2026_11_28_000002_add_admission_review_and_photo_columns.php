<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            if (!Schema::hasColumn('admissions', 'submission_source')) {
                $table->string('submission_source', 20)->default('admin')->after('application_number');
            }
            if (!Schema::hasColumn('admissions', 'photo_path')) {
                $table->string('photo_path')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('admissions', 'review_notes')) {
                $table->text('review_notes')->nullable()->after('remarks');
            }
            if (!Schema::hasColumn('admissions', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()->after('approved_by')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('admissions', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('approved_at');
            }
        });

        if (Schema::hasTable('system_settings')) {
            $defaults = [
                [
                    'key' => 'admission_office_phone',
                    'value' => '+880-1711-000100, +880-2-9887711 (Ext. 101)',
                    'group' => 'general',
                    'type' => 'string',
                    'description' => 'Official Admission Office Helpline Number',
                ],
                [
                    'key' => 'admission_office_email',
                    'value' => 'admissions@twincampus.edu',
                    'group' => 'general',
                    'type' => 'string',
                    'description' => 'Official Admission Office Email',
                ],
            ];

            foreach ($defaults as $setting) {
                if (!DB::table('system_settings')->where('key', $setting['key'])->exists()) {
                    DB::table('system_settings')->insert(array_merge($setting, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]));
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            if (Schema::hasColumn('admissions', 'reviewed_by')) {
                $table->dropConstrainedForeignId('reviewed_by');
            }
            foreach (['submission_source', 'photo_path', 'review_notes', 'reviewed_at'] as $col) {
                if (Schema::hasColumn('admissions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
