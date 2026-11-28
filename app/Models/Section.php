<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'semester_id',
        'name',
        'capacity',
        'enrolled_count',
        'faculty_user_id',
        'room_id',
        'result_locked',
        'result_submitted_at',
        'result_submitted_by',
        'reopen_granted',
        'reopen_granted_by',
        'reopen_granted_at',
        'edit_requested_at',
        'edit_request_reason',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'enrolled_count' => 'integer',
        'result_locked' => 'boolean',
        'result_submitted_at' => 'datetime',
        'reopen_granted' => 'boolean',
        'reopen_granted_at' => 'datetime',
        'edit_requested_at' => 'datetime',
    ];

    public function resultSubmitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'result_submitted_by');
    }

    public function reopenGranter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopen_granted_by');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(User::class, 'faculty_user_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(CourseRegistration::class);
    }

    public function classSchedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class);
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class);
    }
}

