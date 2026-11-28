<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\DigitalIdCard;
use App\Models\IdentitySequence;
use App\Models\IdentityVerificationToken;
use App\Models\OfficialIdentityRecord;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OfficialIdentityService
{
    public const CODE_PREFIX_MAP = [
        'BSCSE' => '41',
        'BCSE'  => '41',
        'CSE'   => '41',
        'ECSE'  => '42',
        'EEE'   => '43',
        'BSEE'  => '43',
        'BTEX'  => '44',
        'BBA'   => '45',
        'ENG'   => '46',
        'LLB'   => '47',
        'LAW'   => '47',
    ];

    /**
     * Resolve the 2-digit department/program prefix code (e.g. 41 for CSE, 42 for ECSE).
     */
    public static function resolveCodePrefix(User $user, ?Admission $admission = null): string
    {
        if ($user->account_type === 'student') {
            $programCode = strtoupper((string) ($admission?->program?->code ?? $user->studentProfile?->program?->code ?? ''));
            if ($programCode !== '' && isset(self::CODE_PREFIX_MAP[$programCode])) {
                return self::CODE_PREFIX_MAP[$programCode];
            }

            $deptCode = strtoupper((string) ($user->studentProfile?->department?->code ?? $user->department?->code ?? ''));
            if ($deptCode !== '' && isset(self::CODE_PREFIX_MAP[$deptCode])) {
                return self::CODE_PREFIX_MAP[$deptCode];
            }

            return '41';
        }

        return match ($user->account_type) {
            'admin' => '10',
            'faculty' => '20',
            'staff' => '30',
            'alumni' => '50',
            default => '90',
        };
    }

    /**
     * Generate an official, immutable hyphen-free numeric university ID (e.g. 412601600001).
     * Once issued, Official ID cannot be changed.
     */
    public function generateOfficialId(User $user, ?User $issuer = null, ?Admission $admission = null): OfficialIdentityRecord
    {
        return DB::transaction(function () use ($user, $issuer, $admission) {
            // Immutable guard: return existing record if already issued
            if ($user->officialIdentityRecord()->exists()) {
                return $user->officialIdentityRecord;
            }

            $user->loadMissing(['studentProfile.program', 'studentProfile.department', 'studentProfile.admissionSemester', 'facultyProfile.department', 'staffProfile.department', 'department']);

            $year2 = date('y'); // e.g. '26' for 2026
            $fullYear = (int) date('Y');

            $category = match ($user->account_type) {
                'student' => 'STU',
                'faculty' => 'TCH',
                'staff' => 'STF',
                'admin' => 'ADM',
                'alumni' => 'ALM',
                default => 'EMP',
            };

            $prefix2 = self::resolveCodePrefix($user, $admission);

            if ($user->account_type === 'student') {
                $term = strtolower((string) ($admission?->admission_session ?? $user->studentProfile?->admissionSemester?->term ?? 'spring'));
                $seg1 = match ($term) {
                    'spring' => '01',
                    'summer' => '02',
                    'fall' => '03',
                    default => '01',
                };

                $batchRaw = (string) ($admission?->batch ?? $user->studentProfile?->batch ?? '01');
                preg_match('/(\d+)/', $batchRaw, $bm);
                $seg2 = str_pad(substr((string) ($bm[1] ?? '01'), -2), 2, '0', STR_PAD_LEFT);

                $deptScopeKey = $prefix2 . $seg1 . $seg2;
            } else {
                $deptCodeAlpha = strtoupper((string) (
                    $user->facultyProfile?->department?->code
                    ?? $user->staffProfile?->department?->code
                    ?? $user->department?->code
                    ?? ''
                ));
                $seg1 = self::CODE_PREFIX_MAP[$deptCodeAlpha] ?? '00';
                $seg2 = '00';
                $deptScopeKey = $prefix2 . $seg1 . $seg2;
            }

            // Lock sequence record for update to guarantee strictly sequential non-duplicate numbering
            $sequence = IdentitySequence::lockForUpdate()->firstOrCreate(
                [
                    'category' => $category,
                    'year' => $fullYear,
                    'department_code' => $deptScopeKey,
                ],
                [
                    'current_number' => 0,
                ]
            );

            $sequence->current_number += 1;
            $sequence->save();

            $sequenceNumber = $sequence->current_number;
            $sequencePadded = str_pad((string) $sequenceNumber, 4, '0', STR_PAD_LEFT);

            // Hyphen-free numeric ID: PREFIX(2) + YEAR(2) + SESSION/DEPT(2) + BATCH/TRACK(2) + SEQ(4) = 12 digits
            $officialId = $prefix2 . $year2 . $seg1 . $seg2 . $sequencePadded;

            while (
                OfficialIdentityRecord::where('official_id', $officialId)->exists()
                || User::withTrashed()->where('official_id', $officialId)->orWhere('system_id', $officialId)->exists()
            ) {
                $sequence->current_number += 1;
                $sequence->save();
                $sequenceNumber = $sequence->current_number;
                $sequencePadded = str_pad((string) $sequenceNumber, 4, '0', STR_PAD_LEFT);
                $officialId = $prefix2 . $year2 . $seg1 . $seg2 . $sequencePadded;
            }

            // Create Official Identity Record
            $record = OfficialIdentityRecord::create([
                'user_id' => $user->id,
                'official_id' => $officialId,
                'category' => $category,
                'year' => $fullYear,
                'department_code' => $deptScopeKey,
                'sequence_number' => $sequenceNumber,
                'issued_at' => now(),
                'issued_by' => $issuer?->id,
                'is_active' => true,
                'status' => 'active',
            ]);

            // Sync official_id and hyphen-free system_id so student/staff logs in cleanly with their Official ID
            $user->update([
                'official_id' => $officialId,
                'system_id' => $officialId,
                'verification_status' => 'verified',
            ]);

            // Automatically generate Digital ID Card
            $this->generateDigitalIdCard($user, $record);

            return $record;
        });
    }

    /**
     * Generate or regenerate Digital ID Card for an approved official identity
     */
    public function generateDigitalIdCard(User $user, OfficialIdentityRecord $record): DigitalIdCard
    {
        $cardUuid = (string) Str::uuid();
        $qrToken = hash('sha256', $user->id . '|' . $record->official_id . '|' . Str::random(40));

        $issueDate = Carbon::now();
        $expiryDate = match ($user->account_type) {
            'student' => Carbon::now()->addYears(4),
            'faculty' => Carbon::now()->addYears(5),
            'staff' => Carbon::now()->addYears(3),
            'admin' => Carbon::now()->addYears(5),
            default => Carbon::now()->addYears(2),
        };

        $digitalCard = DigitalIdCard::updateOrCreate(
            ['user_id' => $user->id],
            [
                'official_id' => $record->official_id,
                'card_uuid' => $cardUuid,
                'qr_token' => $qrToken,
                'issue_date' => $issueDate,
                'expiry_date' => $expiryDate,
                'card_type' => $user->account_type,
                'is_active' => true,
                'template_version' => 'v1.0',
            ]
        );

        // Verification token record for public validation
        IdentityVerificationToken::create([
            'token' => $qrToken,
            'user_id' => $user->id,
            'digital_id_card_id' => $digitalCard->id,
            'expires_at' => $expiryDate,
            'created_at' => now(),
        ]);

        return $digitalCard;
    }
}

