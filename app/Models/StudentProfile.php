<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'full_legal_name',
        'date_of_birth',
        'gender',
        'blood_group',
        'nationality',
        'national_id',
        'present_address',
        'permanent_address',
        'phone',
        'emergency_contact',
        'avatar_url',
        'faculty_id',
        'department_id',
        'program_id',
        'cost_package_id',
        'degree_level',
        'admission_semester_id',
        'academic_session_id',
        'batch',
        'section',
        'enrollment_date',
        'student_category',
        'father_name',
        'mother_name',
        'guardian_name',
        'guardian_phone',
        'guardian_email',
        'guardian_relationship',
        'current_cgpa',
        'completed_credits',
        'remaining_credits',
        'academic_status',
        'education_qualifications',
        'is_locked',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'enrollment_date' => 'date',
        'current_cgpa' => 'decimal:2',
        'completed_credits' => 'decimal:1',
        'remaining_credits' => 'decimal:1',
        'education_qualifications' => 'array',
        'is_locked' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function costPackage(): BelongsTo
    {
        return $this->belongsTo(CostPackage::class);
    }

    public function admissionSemester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'admission_semester_id');
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }
}

