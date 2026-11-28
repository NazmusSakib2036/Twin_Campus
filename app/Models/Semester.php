<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_session_id',
        'name',
        'term',
        'start_date',
        'end_date',
        'is_current',
        'registration_open',
        'result_publish_open',
        'registration_start_date',
        'registration_end_date',
        'class_start_date',
        'class_end_date',
        'first_installment_last_date',
        'second_installment_last_date',
        'third_installment_last_date',
        'semester_drop_last_date',
        'add_drop_start_date',
        'add_drop_end_date',
        'midterm_start_date',
        'midterm_end_date',
        'final_exam_start_date',
        'final_exam_end_date',
        'result_publish_start_date',
        'result_publish_end_date',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_current' => 'boolean',
        'registration_open' => 'boolean',
        'result_publish_open' => 'boolean',
        'registration_start_date' => 'date',
        'registration_end_date' => 'date',
        'class_start_date' => 'date',
        'class_end_date' => 'date',
        'first_installment_last_date' => 'date',
        'second_installment_last_date' => 'date',
        'third_installment_last_date' => 'date',
        'semester_drop_last_date' => 'date',
        'add_drop_start_date' => 'date',
        'add_drop_end_date' => 'date',
        'midterm_start_date' => 'date',
        'midterm_end_date' => 'date',
        'final_exam_start_date' => 'date',
        'final_exam_end_date' => 'date',
        'result_publish_start_date' => 'date',
        'result_publish_end_date' => 'date',
    ];

    /**
     * Determine whether Faculty are currently allowed to enter/publish results for this semester.
     */
    public function isResultPublishingOpenForFaculty(): bool
    {
        if (!$this->result_publish_open) {
            return false;
        }

        $today = now()->toDateString();
        if ($this->result_publish_start_date && $today < $this->result_publish_start_date->toDateString()) {
            return false;
        }
        if ($this->result_publish_end_date && $today > $this->result_publish_end_date->toDateString()) {
            return false;
        }

        return true;
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    public function courseRegistrations(): HasMany
    {
        return $this->hasMany(CourseRegistration::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}

