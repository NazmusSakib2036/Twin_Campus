<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('course_registrations')) {
            Schema::table('course_registrations', function (Blueprint $table) {
                if (!Schema::hasColumn('course_registrations', 'ter_filled_at')) {
                    $table->timestamp('ter_filled_at')->nullable()->after('letter_grade');
                }
                if (!Schema::hasColumn('course_registrations', 'ter_rating')) {
                    $table->unsignedTinyInteger('ter_rating')->nullable()->after('ter_filled_at');
                }
                if (!Schema::hasColumn('course_registrations', 'ter_comments')) {
                    $table->string('ter_comments', 500)->nullable()->after('ter_rating');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('course_registrations')) {
            Schema::table('course_registrations', function (Blueprint $table) {
                foreach (['ter_filled_at', 'ter_rating', 'ter_comments'] as $col) {
                    if (Schema::hasColumn('course_registrations', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
