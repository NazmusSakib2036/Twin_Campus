<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileCorrectionRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'profile_submission_id',
        'user_id',
        'reviewer_id',
        'fields_to_correct',
        'correction_instruction',
        'resolved_at',
    ];

    protected $casts = [
        'fields_to_correct' => 'array',
        'resolved_at' => 'datetime',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ProfileSubmission::class, 'profile_submission_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}

