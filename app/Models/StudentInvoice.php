<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentInvoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'invoice_number',
        'student_user_id',
        'semester_id',
        'total_amount',
        'waiver_amount',
        'payable_amount',
        'paid_amount',
        'due_amount',
        'issue_date',
        'due_date',
        'status',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'waiver_amount' => 'decimal:2',
        'payable_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'issue_date' => 'date',
        'due_date' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /**
     * Generate a guaranteed-unique invoice number (INV-YYYY-XXXXX).
     * Inspects ALL student invoices (including soft-deleted) to prevent collision.
     */
    public static function generateUniqueInvoiceNumber(?string $year = null): string
    {
        $year = $year ?: date('Y');
        $prefix = "INV-{$year}-";

        $existing = self::withTrashed()
            ->where('invoice_number', 'like', "{$prefix}%")
            ->pluck('invoice_number');

        $maxSeq = 0;
        foreach ($existing as $invNum) {
            if (preg_match('/^INV-\d{4}-(\d+)$/', $invNum, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 5, '0', STR_PAD_LEFT);
            $exists = self::withTrashed()->where('invoice_number', $candidate)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return $candidate;
    }
}

