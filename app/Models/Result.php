<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Result extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_user_id',
        'semester_id',
        'course_id',
        'section_id',
        'total_marks',
        'letter_grade',
        'grade_point',
        'credits_earned',
        'status',
        'published_at',
    ];

    protected $casts = [
        'total_marks' => 'decimal:2',
        'grade_point' => 'decimal:2',
        'credits_earned' => 'decimal:1',
        'published_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }
}

