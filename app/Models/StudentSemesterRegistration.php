<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentSemesterRegistration extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_user_id',
        'semester_id',
        'is_locked',
        'submitted_at',
        'unlocked_by',
        'unlocked_at',
    ];

    protected $casts = [
        'is_locked' => 'boolean',
        'submitted_at' => 'datetime',
        'unlocked_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function unlocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unlocked_by');
    }
}
