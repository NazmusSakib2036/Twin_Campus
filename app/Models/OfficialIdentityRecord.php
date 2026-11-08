<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficialIdentityRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'official_id',
        'category',
        'year',
        'department_code',
        'sequence_number',
        'issued_at',
        'issued_by',
        'is_active',
        'status',
        'reissue_reason',
    ];

    protected $casts = [
        'year' => 'integer',
        'sequence_number' => 'integer',
        'issued_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}

