<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transcript extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_user_id',
        'cumulative_gpa',
        'total_credits_earned',
        'academic_standing',
        'issued_at',
        'issued_by',
        'qr_code_token',
        'is_official',
    ];

    protected $casts = [
        'cumulative_gpa' => 'decimal:2',
        'total_credits_earned' => 'decimal:1',
        'issued_at' => 'datetime',
        'is_official' => 'boolean',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}

