<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaceTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'encrypted_embedding',
        'template_version',
        'liveness_score_at_enrollment',
        'quality_score',
        'status',
        'enrolled_at',
        'last_verified_at',
    ];

    protected $casts = [
        'liveness_score_at_enrollment' => 'decimal:3',
        'quality_score' => 'decimal:3',
        'enrolled_at' => 'datetime',
        'last_verified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

