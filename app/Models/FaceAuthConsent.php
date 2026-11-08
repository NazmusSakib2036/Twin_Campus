<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaceAuthConsent extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'consent_given',
        'consent_text',
        'ip_address',
        'consented_at',
        'revoked_at',
    ];

    protected $casts = [
        'consent_given' => 'boolean',
        'consented_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

