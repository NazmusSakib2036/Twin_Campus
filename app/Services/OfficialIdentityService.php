<?php

namespace App\Services;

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
    /**
     * Generate an official, immutable university ID for a user inside an atomic transaction.
     * Prevents race conditions and duplicate IDs.
     */
    public function generateOfficialId(User $user, ?User $issuer = null): OfficialIdentityRecord
    {
        return DB::transaction(function () use ($user, $issuer) {
            // If user already has an official ID, return existing
            if ($user->officialIdentityRecord()->exists()) {
                return $user->officialIdentityRecord;
            }

            $currentYear = (int) SystemSetting::get('academic_year', date('Y'));
            $category = match ($user->account_type) {
                'student' => 'STU',
                'faculty' => 'TCH',
                'staff' => 'STF',
                'admin' => 'ADM',
                default => 'EMP',
            };

            // Department Code
            $deptCode = 'HQ';
            if ($user->account_type === 'student' && $user->studentProfile?->department) {
                $deptCode = strtoupper($user->studentProfile->department->code);
            } elseif ($user->account_type === 'faculty' && $user->facultyProfile?->department) {
                $deptCode = strtoupper($user->facultyProfile->department->code);
            } elseif ($user->account_type === 'staff' && $user->staffProfile?->department) {
                $deptCode = strtoupper($user->staffProfile->department->code);
            } elseif ($user->department) {
                $deptCode = strtoupper($user->department->code);
            } elseif ($user->account_type === 'admin') {
                $deptCode = 'HQ';
            }

            // Lock sequence record for update to guarantee strictly sequential non-duplicate numbering
            $sequence = IdentitySequence::lockForUpdate()->firstOrCreate(
                [
                    'category' => $category,
                    'year' => $currentYear,
                    'department_code' => $deptCode,
                ],
                [
                    'current_number' => 0,
                ]
            );

            $sequence->current_number += 1;
            $sequence->save();

            $sequenceNumber = $sequence->current_number;
            $sequencePadded = str_pad((string) $sequenceNumber, 4, '0', STR_PAD_LEFT);

            // Standard Format: TC-CAT-YYYY-DEPT-XXXX (or TC-EMP-YYYY-XXXX)
            $officialId = "TC-{$category}-{$currentYear}-{$deptCode}-{$sequencePadded}";

            // Ensure uniqueness across the entire system
            while (OfficialIdentityRecord::where('official_id', $officialId)->exists() || User::where('official_id', $officialId)->exists()) {
                $sequence->current_number += 1;
                $sequence->save();
                $sequenceNumber = $sequence->current_number;
                $sequencePadded = str_pad((string) $sequenceNumber, 4, '0', STR_PAD_LEFT);
                $officialId = "TC-{$category}-{$currentYear}-{$deptCode}-{$sequencePadded}";
            }

            // Create Official Identity Record
            $record = OfficialIdentityRecord::create([
                'user_id' => $user->id,
                'official_id' => $officialId,
                'category' => $category,
                'year' => $currentYear,
                'department_code' => $deptCode,
                'sequence_number' => $sequenceNumber,
                'issued_at' => now(),
                'issued_by' => $issuer?->id,
                'is_active' => true,
                'status' => 'active',
            ]);

            // Update user record
            $user->update([
                'official_id' => $officialId,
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

