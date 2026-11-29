<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_number',
        'student_invoice_id',
        'student_user_id',
        'amount',
        'payment_method',
        'transaction_reference',
        'payment_gateway',
        'gateway_response',
        'payment_date',
        'status',
        'verified_by',
        'verified_at',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'gateway_response' => 'array',
        'payment_date' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(StudentInvoice::class, 'student_invoice_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Generate a guaranteed-unique payment number (PAY-YYYY-XXXXX).
     */
    public static function generateUniquePaymentNumber(?string $year = null): string
    {
        $year = $year ?: date('Y');
        $prefix = "PAY-{$year}-";

        $existing = self::where('payment_number', 'like', "{$prefix}%")
            ->pluck('payment_number');

        $maxSeq = 0;
        foreach ($existing as $payNum) {
            if (preg_match('/^PAY-\d{4}-(\d+)$/', $payNum, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 5, '0', STR_PAD_LEFT);
            $exists = self::where('payment_number', $candidate)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return $candidate;
    }

    /**
     * Get or generate a clean institutional receipt number.
     * Maps 'PAY-2026-00003' -> 'RCP-2026-00003'
     */
    public function getReceiptNumberAttribute(): string
    {
        if (!empty($this->payment_number)) {
            return str_starts_with($this->payment_number, 'PAY-')
                ? str_replace('PAY-', 'RCP-', $this->payment_number)
                : $this->payment_number;
        }
        return 'RCP-' . date('Y') . '-' . str_pad($this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Clean readable format for payment methods.
     */
    public function getFormattedPaymentMethodAttribute(): string
    {
        $method = strtolower($this->payment_method ?? 'online');
        return match ($method) {
            'bkash' => 'bKash Online Payment',
            'nagad' => 'Nagad Online Payment',
            'rocket' => 'Rocket Mobile Banking',
            'upay' => 'Upay Payment',
            'bank_transfer', 'bank' => 'Central Bank Transfer',
            'cash' => 'Campus Treasury Cash Counter',
            'card', 'credit_card', 'debit_card', 'demo_card' => 'Debit / Credit Card',
            'demo_sslcommerz' => 'SSLCommerz Online Gateway',
            'demo_bkash' => 'bKash Online Checkout',
            'demo_nagad' => 'Nagad Online Checkout',
            default => ucfirst(str_replace('_', ' ', $method)) . ' (Online)',
        };
    }

    /**
     * Converts numeric amount into formal words.
     */
    public function getAmountInWordsAttribute(): string
    {
        return self::convertNumberToWords((float)$this->amount);
    }

    /**
     * Formal converter for Bangladeshi Taka amounts.
     */
    public static function convertNumberToWords(float $number): string
    {
        $integer = (int) floor($number);
        $fraction = (int) round(($number - $integer) * 100);

        $words = self::convertIntegerToWords($integer);
        $result = $words . ' Taka';

        if ($fraction > 0) {
            $fractionWords = self::convertIntegerToWords($fraction);
            $result .= ' and ' . $fractionWords . ' Poisha';
        }

        return $result . ' Only';
    }

    private static function convertIntegerToWords(int $num): string
    {
        if ($num === 0) return 'Zero';

        $ones = [
            1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
            6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
            11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen',
            15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen',
            19 => 'Nineteen'
        ];

        $tens = [
            2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty',
            6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety'
        ];

        $scales = [
            10000000 => 'Crore',
            100000 => 'Lakh',
            1000 => 'Thousand',
            100 => 'Hundred'
        ];

        $result = '';

        foreach ($scales as $unit => $text) {
            if ($num >= $unit) {
                $count = (int) floor($num / $unit);
                $result .= self::convertIntegerToWords($count) . ' ' . $text . ' ';
                $num %= $unit;
            }
        }

        if ($num >= 20) {
            $tenIndex = (int) floor($num / 10);
            $result .= ($tens[$tenIndex] ?? '') . ' ';
            $num %= 10;
        }

        if ($num > 0) {
            $result .= ($ones[$num] ?? '') . ' ';
        }

        return trim($result);
    }
}

