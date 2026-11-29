<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'full_legal_name',
        'date_of_birth',
        'gender',
        'blood_group',
        'national_id',
        'phone',
        'present_address',
        'permanent_address',
        'avatar_url',
        'designation_id',
        'department_id',
        'employment_type',
        'joining_date',
        'emergency_contact',
        'duties_description',
        'education_qualifications',
        'shift',
        'office_desk',
        'is_locked',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'joining_date' => 'date',
        'education_qualifications' => 'array',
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

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}

