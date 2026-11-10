<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfileSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'profile_type',
        'submission_type',
        'submission_number',
        'status',
        'submitted_data',
        'edit_reason',
        'changed_fields',
        'review_notes',
        'reviewer_id',
        'reviewed_at',
        'correction_count',
    ];

    protected $casts = [
        'submission_number' => 'integer',
        'correction_count' => 'integer',
        'submitted_data' => 'array',
        'changed_fields' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function correctionRequests(): HasMany
    {
        return $this->hasMany(ProfileCorrectionRequest::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProfileDocument::class);
    }

    public function isPendingReview(): bool
    {
        return in_array($this->status, ['submitted', 'under_review']);
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isCorrectionRequired(): bool
    {
        return $this->status === 'correction_required';
    }
}

