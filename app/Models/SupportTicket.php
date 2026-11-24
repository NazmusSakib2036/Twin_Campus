<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupportTicket extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'ticket_number',
        'user_id',
        'category',
        'subject',
        'description',
        'priority',
        'status',
        'assigned_to_user_id',
        'resolution_notes',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    /**
     * Generate a guaranteed-unique ticket number (TKT-YYYY-XXXXX).
     * Inspects ALL support tickets (including soft-deleted) to prevent collision.
     */
    public static function generateUniqueTicketNumber(?string $year = null): string
    {
        $year = $year ?: date('Y');
        $prefix = "TKT-{$year}-";

        $existing = self::withTrashed()
            ->where('ticket_number', 'like', "{$prefix}%")
            ->pluck('ticket_number');

        $maxSeq = 0;
        foreach ($existing as $numStr) {
            if (preg_match('/^TKT-\d{4}-(\d+)$/', $numStr, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 5, '0', STR_PAD_LEFT);
            $exists = self::withTrashed()->where('ticket_number', $candidate)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return $candidate;
    }
}

