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
        'midterm_marks',
        'final_marks',
        'attendance_marks',
        'class_test_marks',
        'assignment_marks',
        'presentation_marks',
        'total_marks',
        'letter_grade',
        'grade_point',
        'credits_earned',
        'is_final',
        'status',
        'published_at',
        'published_by',
    ];

    protected $casts = [
        'midterm_marks' => 'decimal:2',
        'final_marks' => 'decimal:2',
        'attendance_marks' => 'decimal:2',
        'class_test_marks' => 'decimal:2',
        'assignment_marks' => 'decimal:2',
        'presentation_marks' => 'decimal:2',
        'total_marks' => 'decimal:2',
        'grade_point' => 'decimal:2',
        'credits_earned' => 'decimal:1',
        'is_final' => 'boolean',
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

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function getTgpAttribute(): float
    {
        $credits = (float) ($this->course?->credit_hours ?? $this->credits_earned ?? 3.0);
        return round((float) $this->grade_point * $credits, 2);
    }
}

