<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Admission extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'application_number',
        'submission_source',
        'applicant_name',
        'email',
        'phone',
        'photo_path',
        'date_of_birth',
        'gender',
        'blood_group',
        'religion',
        'nationality',
        'national_id',
        'present_address',
        'permanent_address',
        'father_name',
        'mother_name',
        'guardian_name',
        'guardian_phone',
        'guardian_email',
        'guardian_relationship',
        'program_id',
        'semester_id',
        'campus_id',
        'admission_session',
        'batch',
        'section',
        'shift',
        'student_category',
        'quota_type',
        'ssc_gpa',
        'ssc_board',
        'ssc_year',
        'ssc_group',
        'ssc_roll',
        'hsc_gpa',
        'hsc_board',
        'hsc_year',
        'hsc_group',
        'hsc_roll',
        'test_score',
        'waiver_percentage',
        'is_waiver_manual',
        'merit_rank',
        'documents',
        'remarks',
        'review_notes',
        'status',
        'approved_by',
        'approved_at',
        'reviewed_by',
        'reviewed_at',
        'enrolled_user_id',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'ssc_gpa' => 'decimal:2',
        'ssc_year' => 'integer',
        'hsc_gpa' => 'decimal:2',
        'hsc_year' => 'integer',
        'test_score' => 'decimal:2',
        'waiver_percentage' => 'decimal:2',
        'is_waiver_manual' => 'boolean',
        'merit_rank' => 'integer',
        'documents' => 'array',
        'approved_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function enrolledUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enrolled_user_id');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (!$this->photo_path) {
            return null;
        }

        if (str_starts_with($this->photo_path, 'http')) {
            return $this->photo_path;
        }

        return asset(ltrim($this->photo_path, '/'));
    }

    /**
     * Calculate SSC & HSC based institutional merit waiver tier (%).
     * Rules:
     * - Only GPA 5.00 (in both) => 50%
     * - GPA 4.80 - 4.99 (in both) => 30%
     * - GPA 4.50 - 4.79 (in both) => 20%
     * - GPA 4.00 - 4.49 (in both) => 10%
     * - GPA 3.50 - 3.99 (in both) => 05%
     * - GPA below 3.50 (in either/both) => 00%
     */
    public static function calculateMeritWaiver(?float $sscGpa, ?float $hscGpa): float
    {
        if ($sscGpa === null || $hscGpa === null) {
            return 0.00;
        }

        $minGpa = min($sscGpa, $hscGpa);

        if ($sscGpa >= 5.00 && $hscGpa >= 5.00) {
            return 50.00;
        }
        if ($minGpa >= 4.80) {
            return 30.00;
        }
        if ($minGpa >= 4.50) {
            return 20.00;
        }
        if ($minGpa >= 4.00) {
            return 10.00;
        }
        if ($minGpa >= 3.50) {
            return 5.00;
        }

        return 0.00;
    }

    /**
     * Auto-detect the intake session (spring / summer / fall) based on active semester or calendar month.
     */
    public static function suggestIntakeSession(?Semester $semester = null): string
    {
        $term = strtolower((string) ($semester?->term ?? ''));
        if (in_array($term, ['spring', 'summer', 'fall'], true)) {
            return $term;
        }

        $month = (int) date('n');
        return match (true) {
            $month <= 4 => 'spring',
            $month <= 8 => 'summer',
            default => 'fall',
        };
    }

    /**
     * Auto-select the next admission cohort batch (e.g. Batch 60).
     */
    public static function suggestNextBatch(?Semester $semester = null): string
    {
        if ($semester) {
            $existingSemesterBatch = self::where('semester_id', $semester->id)
                ->whereNotNull('batch')
                ->latest('id')
                ->value('batch');

            if ($existingSemesterBatch) {
                return $existingSemesterBatch;
            }
        }

        $batches = StudentProfile::whereNotNull('batch')->pluck('batch')
            ->merge(self::withTrashed()->whereNotNull('batch')->pluck('batch'));

        $maxNum = 0;
        foreach ($batches as $batch) {
            if (preg_match('/(\d+)/', (string) $batch, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $nextNum = $maxNum > 0 ? $maxNum + 1 : 60;
        return 'Batch ' . $nextNum;
    }

    /**
     * Generate a guaranteed-unique application number (ADM-YYYY-XXXX).
     * Inspects ALL admissions (including soft-deleted) to prevent collision.
     */
    public static function generateUniqueApplicationNumber(?string $year = null): string
    {
        $year = $year ?: date('Y');
        $prefix = "ADM-{$year}-";

        $existing = self::withTrashed()
            ->where('application_number', 'like', "{$prefix}%")
            ->pluck('application_number');

        $maxSeq = 0;
        foreach ($existing as $appNum) {
            if (preg_match('/^ADM-\d{4}-(\d+)$/', $appNum, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = self::withTrashed()->where('application_number', $candidate)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return $candidate;
    }
}

