<?php

use App\Models\DigitalIdCard;
use App\Models\IdentitySequence;
use App\Models\OfficialIdentityRecord;
use App\Models\User;
use App\Services\OfficialIdentityService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users') || DB::table('users')->count() === 0) {
            return;
        }

        // Rebuild hyphen-free numeric IDs cleanly for existing live database users
        DB::table('identity_sequences')->delete();

        $users = User::withTrashed()
            ->with(['studentProfile.program', 'studentProfile.department', 'studentProfile.admissionSemester', 'facultyProfile.department', 'staffProfile.department', 'department'])
            ->orderBy('id')
            ->get();

        $year2 = date('y');
        $fullYear = (int) date('Y');
        $counters = [];

        foreach ($users as $user) {
            $category = match ($user->account_type) {
                'student' => 'STU',
                'faculty' => 'TCH',
                'staff' => 'STF',
                'admin' => 'ADM',
                'alumni' => 'ALM',
                default => 'EMP',
            };

            $prefix2 = OfficialIdentityService::resolveCodePrefix($user);

            if ($user->account_type === 'student') {
                $term = strtolower((string) ($user->studentProfile?->admissionSemester?->term ?? 'spring'));
                $seg1 = match ($term) {
                    'spring' => '01',
                    'summer' => '02',
                    'fall' => '03',
                    default => '01',
                };
                $batchRaw = (string) ($user->studentProfile?->batch ?? '01');
                preg_match('/(\d+)/', $batchRaw, $bm);
                $seg2 = str_pad(substr((string) ($bm[1] ?? '01'), -2), 2, '0', STR_PAD_LEFT);
            } else {
                $deptAlpha = strtoupper((string) (
                    $user->facultyProfile?->department?->code
                    ?? $user->staffProfile?->department?->code
                    ?? $user->department?->code
                    ?? ''
                ));
                $seg1 = OfficialIdentityService::CODE_PREFIX_MAP[$deptAlpha] ?? '00';
                $seg2 = '00';
            }

            $scopeKey = $prefix2 . $seg1 . $seg2;
            $seqBucket = "{$category}|{$fullYear}|{$scopeKey}";
            $counters[$seqBucket] = ($counters[$seqBucket] ?? 0) + 1;
            $seq = $counters[$seqBucket];

            $newId = $prefix2 . $year2 . $seg1 . $seg2 . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            while (User::withTrashed()->where('id', '!=', $user->id)->where(fn($q) => $q->where('system_id', $newId)->orWhere('official_id', $newId))->exists()) {
                $counters[$seqBucket]++;
                $seq = $counters[$seqBucket];
                $newId = $prefix2 . $year2 . $seg1 . $seg2 . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            }

            $hadOfficial = !empty($user->official_id) || OfficialIdentityRecord::where('user_id', $user->id)->exists();

            DB::table('users')->where('id', $user->id)->update([
                'system_id' => $newId,
                'official_id' => $hadOfficial ? $newId : null,
            ]);

            if ($hadOfficial) {
                OfficialIdentityRecord::where('user_id', $user->id)->update([
                    'official_id' => $newId,
                    'category' => $category,
                    'year' => $fullYear,
                    'department_code' => $scopeKey,
                    'sequence_number' => $seq,
                ]);
                DigitalIdCard::where('user_id', $user->id)->update([
                    'official_id' => $newId,
                ]);
            }
        }

        foreach ($counters as $bucket => $count) {
            [$cat, $yr, $scope] = explode('|', $bucket);
            IdentitySequence::updateOrCreate(
                ['category' => $cat, 'year' => (int) $yr, 'department_code' => $scope],
                ['current_number' => $count]
            );
        }
    }

    public function down(): void
    {
        // Forward-only ID normalization migration
    }
};
