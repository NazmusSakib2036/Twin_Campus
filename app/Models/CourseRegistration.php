<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseRegistration extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_user_id',
        'section_id',
        'course_id',
        'semester_id',
        'status',
        'advisor_approved',
        'advisor_approved_at',
        'advisor_user_id',
        'grade_point',
        'letter_grade',
        'ter_filled_at',
        'ter_rating',
        'ter_comments',
    ];

    protected $casts = [
        'advisor_approved' => 'boolean',
        'advisor_approved_at' => 'datetime',
        'grade_point' => 'decimal:2',
        'ter_filled_at' => 'datetime',
        'ter_rating' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function advisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'advisor_user_id');
    }
}

