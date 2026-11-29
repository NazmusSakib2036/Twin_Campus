<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ExamPermission extends Model
{
    use HasFactory;

    protected $fillable = [
        'short_code',
        'qr_secret_token',
        'student_user_id',
        'semester_id',
        'course_id',
        'course_registration_id',
        'student_invoice_id',
        'payment_id',
        'exam_type',
        'exam_date',
        'submission_mode',
        'payment_channel',
        'sender_phone',
        'transaction_id',
        'paid_amount',
        'status',
        'student_note',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'approved_at',
    ];

    protected $casts = [
        'exam_date' => 'date',
        'paid_amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function courseRegistration(): BelongsTo
    {
        return $this->belongsTo(CourseRegistration::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(StudentInvoice::class, 'student_invoice_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Generate a guaranteed-unique 6-digit numeric short code for public QR verification.
     */
    public static function generateUniqueShortCode(): string
    {
        do {
            $candidate = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        } while (self::where('short_code', $candidate)->exists());

        return $candidate;
    }

    /**
     * Generate a cryptographic HMAC signature binding code, student, course, and single exam date.
     */
    public function buildSecureSignature(): string
    {
        $payload = "{$this->short_code}|{$this->student_user_id}|{$this->course_id}|{$this->exam_date?->toDateString()}|{$this->qr_secret_token}";
        return substr(hash_hmac('sha256', $payload, (string) config('app.key')), 0, 16);
    }

    /**
     * Assign a fresh 6-digit code and secret token if not yet issued.
     */
    public static function generateSecretToken(): string
    {
        return hash('sha256', 'EP_' . now()->toIso8601String() . '_' . Str::random(32));
    }

    public function getPublicVerifyUrlAttribute(): ?string
    {
        if (empty($this->short_code)) {
            return null;
        }

        return route('exam-permission.verify-public', [
            'code' => $this->short_code,
            'v' => $this->buildSecureSignature(),
        ]);
    }

    public function getShortVerifyUrlAttribute(): ?string
    {
        if (empty($this->short_code)) {
            return null;
        }

        return route('exam-permission.verify-public', [
            'code' => $this->short_code,
        ]);
    }

    public function isExpired(): bool
    {
        if (!$this->exam_date) {
            return true;
        }

        return now()->toDateString() > $this->exam_date->toDateString();
    }

    public function isValidToday(): bool
    {
        return $this->status === 'approved'
            && $this->exam_date !== null
            && now()->toDateString() === $this->exam_date->toDateString();
    }

    public function isUpcoming(): bool
    {
        return $this->status === 'approved'
            && $this->exam_date !== null
            && now()->toDateString() < $this->exam_date->toDateString();
    }

    /**
     * Active scannable QR is strictly available only when approved and the single exam_date has not passed.
     */
    public function canShowActiveQr(): bool
    {
        return $this->status === 'approved'
            && !empty($this->short_code)
            && $this->exam_date !== null
            && !$this->isExpired();
    }

    public function getExamTypeLabelAttribute(): string
    {
        return $this->exam_type === 'final' ? 'Final Examination' : 'Mid Term Examination';
    }

    /**
     * Institutional verification channel label for Exam Hall Gate Pass.
     */
    public function getVerificationLabelAttribute(): string
    {
        return $this->submission_mode === 'online_demo_partial'
            ? 'Institutional Payment Verified'
            : 'Accounts Approved';
    }
}
