<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacultyProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'full_legal_name',
        'date_of_birth',
        'gender',
        'blood_group',
        'phone',
        'emergency_contact',
        'national_id',
        'present_address',
        'permanent_address',
        'avatar_url',
        'designation_id',
        'faculty_id',
        'department_id',
        'employment_type',
        'joining_date',
        'academic_qualification',
        'specialization',
        'experience_years',
        'room_number',
        'office_hours',
        'is_locked',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'joining_date' => 'date',
        'experience_years' => 'integer',
        'is_locked' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}

