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
        'applicant_name',
        'email',
        'phone',
        'program_id',
        'semester_id',
        'ssc_gpa',
        'hsc_gpa',
        'test_score',
        'merit_rank',
        'documents',
        'status',
        'approved_by',
        'approved_at',
        'enrolled_user_id',
    ];

    protected $casts = [
        'ssc_gpa' => 'decimal:2',
        'hsc_gpa' => 'decimal:2',
        'test_score' => 'decimal:2',
        'merit_rank' => 'integer',
        'documents' => 'array',
        'approved_at' => 'datetime',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function enrolledUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enrolled_user_id');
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

