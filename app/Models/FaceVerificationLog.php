<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaceVerificationLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'attempt_type',
        'similarity_score',
        'threshold_used',
        'liveness_score',
        'is_match',
        'failure_reason',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'similarity_score' => 'decimal:3',
        'threshold_used' => 'decimal:3',
        'liveness_score' => 'decimal:3',
        'is_match' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

