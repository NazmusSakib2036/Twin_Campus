<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'department_id',
        'code',
        'title',
        'credit_hours',
        'lecture_hours',
        'lab_hours',
        'course_type',
        'syllabus',
        'status',
    ];

    protected $casts = [
        'credit_hours' => 'decimal:1',
        'lecture_hours' => 'decimal:1',
        'lab_hours' => 'decimal:1',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_prerequisites', 'course_id', 'prerequisite_course_id')
            ->withPivot('minimum_grade')
            ->withTimestamps();
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    public function clos(): HasMany
    {
        return $this->hasMany(CourseLearningOutcome::class);
    }

    public function getCreditsAttribute(): float
    {
        return (float) $this->credit_hours;
    }
}

