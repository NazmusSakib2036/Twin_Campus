<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuardianProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'full_legal_name',
        'phone',
        'address',
        'occupation',
        'organization',
        'national_id',
        'student_relationship',
        'linked_student_user_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function linkedStudent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linked_student_user_id');
    }
}

