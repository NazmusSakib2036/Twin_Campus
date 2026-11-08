<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DigitalIdCard extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'official_id',
        'card_uuid',
        'qr_token',
        'issue_date',
        'expiry_date',
        'card_type',
        'is_active',
        'template_version',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'expiry_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verificationTokens(): HasMany
    {
        return $this->hasMany(IdentityVerificationToken::class);
    }

    public function getVerificationUrlAttribute(): string
    {
        return url('/verify-id/' . $this->qr_token);
    }
}

