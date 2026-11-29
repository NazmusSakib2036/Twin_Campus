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
        'bsc_degree',
        'bsc_university',
        'bsc_passing_year',
        'bsc_cgpa',
        'msc_degree',
        'msc_university',
        'msc_passing_year',
        'msc_cgpa',
        'phd_degree',
        'phd_university',
        'phd_passing_year',
        'phd_status',
        'extra_qualifications',
        'publications_count',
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
        'publications_count' => 'integer',
        'extra_qualifications' => 'array',
        'is_locked' => 'boolean',
    ];

    /**
     * Build a readable academic qualification summary from structured degrees.
     */
    public static function composeQualificationSummary(array $input): ?string
    {
        $parts = [];
        if (!empty($input['phd_university']) || !empty($input['phd_degree'])) {
            $label = trim((string) ($input['phd_degree'] ?? 'Ph.D.'));
            $meta = array_filter([
                $input['phd_university'] ?? null,
                $input['phd_passing_year'] ?? ($input['phd_status'] ?? null),
            ]);
            $parts[] = $label . (!empty($meta) ? ' (' . implode(', ', $meta) . ')' : '');
        }
        if (!empty($input['msc_university']) || !empty($input['msc_degree'])) {
            $label = trim((string) ($input['msc_degree'] ?? 'M.Sc.'));
            $meta = array_filter([
                $input['msc_university'] ?? null,
                $input['msc_passing_year'] ?? null,
                !empty($input['msc_cgpa']) ? 'CGPA ' . $input['msc_cgpa'] : null,
            ]);
            $parts[] = $label . (!empty($meta) ? ' (' . implode(', ', $meta) . ')' : '');
        }
        if (!empty($input['bsc_university']) || !empty($input['bsc_degree'])) {
            $label = trim((string) ($input['bsc_degree'] ?? 'B.Sc.'));
            $meta = array_filter([
                $input['bsc_university'] ?? null,
                $input['bsc_passing_year'] ?? null,
                !empty($input['bsc_cgpa']) ? 'CGPA ' . $input['bsc_cgpa'] : null,
            ]);
            $parts[] = $label . (!empty($meta) ? ' (' . implode(', ', $meta) . ')' : '');
        }

        return !empty($parts) ? implode(' | ', $parts) : ($input['academic_qualification'] ?? null);
    }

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

