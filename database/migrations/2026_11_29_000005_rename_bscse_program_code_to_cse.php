<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('programs')) {
            return;
        }

        $bscse = DB::table('programs')->where('code', 'BSCSE')->first();
        $cse = DB::table('programs')->where('code', 'CSE')->first();

        if ($bscse && !$cse) {
            DB::table('programs')
                ->where('id', $bscse->id)
                ->update([
                    'code' => 'CSE',
                    'name' => 'Bachelor of Science in Computer Science & Engineering',
                    'updated_at' => now(),
                ]);
        } elseif ($bscse && $cse) {
            DB::table('admissions')->where('program_id', $bscse->id)->update(['program_id' => $cse->id]);
            DB::table('student_profiles')->where('program_id', $bscse->id)->update(['program_id' => $cse->id]);
            DB::table('cost_packages')->where('program_id', $bscse->id)->update(['program_id' => $cse->id]);
            if (Schema::hasTable('curricula')) {
                $existingCourseIds = DB::table('curricula')->where('program_id', $cse->id)->pluck('course_id')->all();
                DB::table('curricula')
                    ->where('program_id', $bscse->id)
                    ->whereIn('course_id', $existingCourseIds)
                    ->delete();
                DB::table('curricula')->where('program_id', $bscse->id)->update(['program_id' => $cse->id]);
            }
            DB::table('programs')->where('id', $bscse->id)->delete();
            DB::table('programs')->where('id', $cse->id)->update([
                'name' => 'Bachelor of Science in Computer Science & Engineering',
                'updated_at' => now(),
            ]);
        } elseif ($cse) {
            DB::table('programs')->where('id', $cse->id)->update([
                'name' => 'Bachelor of Science in Computer Science & Engineering',
                'updated_at' => now(),
            ]);
        }

        // Ensure ECSE clearly reflects CSE Diploma Holder program
        DB::table('programs')->where('code', 'ECSE')->update([
            'name' => 'Bachelor of Science in Computer Science & Engineering (Diploma Holder)',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Keep unified CSE / ECSE program codes safely
    }
};
