<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grievance extends Model
{
    use HasFactory;

    protected $fillable = [
        'tracking_code',
        'user_id',
        'is_anonymous',
        'category',
        'subject',
        'description',
        'status',
        'resolution_statement',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'is_anonymous' => 'boolean',
        'resolved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * Generate a guaranteed-unique tracking code (GRV-YYYY-XXXXX).
     */
    public static function generateUniqueTrackingCode(?string $year = null): string
    {
        $year = $year ?: date('Y');
        $prefix = "GRV-{$year}-";

        $existing = self::where('tracking_code', 'like', "{$prefix}%")
            ->pluck('tracking_code');

        $maxSeq = 0;
        foreach ($existing as $numStr) {
            if (preg_match('/^GRV-\d{4}-(\d+)$/', $numStr, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 5, '0', STR_PAD_LEFT);
            $exists = self::where('tracking_code', $candidate)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return $candidate;
    }
}

