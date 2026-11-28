<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'system_id',
        'official_id',
        'name',
        'email',
        'phone',
        'password',
        'account_type',
        'status',
        'profile_completion_status',
        'verification_status',
        'face_auth_enabled',
        'two_factor_enabled',
        'two_factor_code',
        'two_factor_expires_at',
        'theme_preference',
        'campus_id',
        'department_id',
        'email_verified_at',
        'last_login_at',
        'last_login_ip',
        'lockout_until',
        'login_attempts',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_code',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'lockout_until' => 'datetime',
            'two_factor_expires_at' => 'datetime',
            'password' => 'hashed',
            'face_auth_enabled' => 'boolean',
            'two_factor_enabled' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->system_id)) {
                $user->system_id = self::generateUniqueSystemId();
            }
        });
    }

    /**
     * Generate a guaranteed-unique hyphen-free numeric system ID (e.g. 992600000001).
     * Never contains hyphens (-). Replaced by permanent Official ID on approval/enrollment.
     */
    public static function generateUniqueSystemId(?string $year = null, ?string $prefixCode = null): string
    {
        $year2 = $year ? substr(preg_replace('/\D/', '', $year), -2) : date('y');
        if (strlen($year2) !== 2) {
            $year2 = date('y');
        }

        $deptPrefix = $prefixCode ? str_pad(substr(preg_replace('/\D/', '', $prefixCode), 0, 2), 2, '0', STR_PAD_LEFT) : '99';
        $prefix = $deptPrefix . $year2 . '0000';

        $existing = self::withTrashed()
            ->where('system_id', 'like', "{$prefix}%")
            ->pluck('system_id');

        $maxSeq = 0;
        foreach ($existing as $sysId) {
            if (preg_match('/^\d{8}(\d{4})$/', (string) $sysId, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $nextSeq = $maxSeq + 1;

        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = self::withTrashed()->where('system_id', $candidate)->orWhere('official_id', $candidate)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return $candidate;
    }

    /**
     * Resolve a user strictly by their University Official ID or System ID (email not allowed).
     */
    public static function findByUniversityId(string $identifier): ?self
    {
        $clean = trim($identifier);
        if ($clean === '' || str_contains($clean, '@') || str_contains($clean, '-')) {
            return null;
        }

        return self::where('official_id', $clean)
            ->orWhere('system_id', $clean)
            ->first();
    }

    // Role & Permission Relations
    public function roles(): BelongsToMany
    {
        return $table = $this->belongsToMany(Role::class, 'role_user')->withTimestamps();
    }

    public function userPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions')
            ->withPivot('is_granted')
            ->withTimestamps();
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function campuses(): BelongsToMany
    {
        return $this->belongsToMany(Campus::class, 'user_campuses')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    // Profile Relations
    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function facultyProfile(): HasOne
    {
        return $this->hasOne(FacultyProfile::class);
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    public function alumniProfile(): HasOne
    {
        return $this->hasOne(AlumniProfile::class);
    }

    public function profileSubmissions(): HasMany
    {
        return $this->hasMany(ProfileSubmission::class)->orderBy('submission_number', 'desc');
    }

    public function latestProfileSubmission(): HasOne
    {
        return $this->hasOne(ProfileSubmission::class)->latestOfMany();
    }

    public function profileDocuments(): HasMany
    {
        return $this->hasMany(ProfileDocument::class);
    }

    public function profileAuditLogs(): HasMany
    {
        return $this->hasMany(ProfileAuditLog::class)->orderBy('created_at', 'desc');
    }

    // Official Identity & Cards
    public function officialIdentityRecord(): HasOne
    {
        return $this->hasOne(OfficialIdentityRecord::class);
    }

    public function digitalIdCard(): HasOne
    {
        return $this->hasOne(DigitalIdCard::class);
    }

    // Face Auth
    public function faceAuthConsent(): HasOne
    {
        return $this->hasOne(FaceAuthConsent::class);
    }

    public function faceTemplate(): HasOne
    {
        return $this->hasOne(FaceTemplate::class);
    }

    public function faceLogs(): HasMany
    {
        return $this->hasMany(FaceVerificationLog::class);
    }

    // Academic & Finance Relations
    public function studentWaivers(): HasMany
    {
        return $this->hasMany(StudentWaiver::class, 'student_user_id');
    }

    public function courseRegistrations(): HasMany
    {
        return $this->hasMany(CourseRegistration::class, 'student_user_id');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'student_user_id');
    }

    public function studentInvoices(): HasMany
    {
        return $this->hasMany(StudentInvoice::class, 'student_user_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'student_user_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class, 'student_user_id');
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class, 'student_user_id');
    }

    public function loginLogs(): HasMany
    {
        return $this->hasMany(LoginLog::class)->orderBy('created_at', 'desc');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->orderBy('created_at', 'desc');
    }

    public function taughtSections(): HasMany
    {
        return $this->hasMany(Section::class, 'faculty_user_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class)->orderBy('created_at', 'desc');
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    // Helper Methods
    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;
        return $this->roles->pluck('slug')->intersect($roles)->isNotEmpty();
    }

    public function hasAnyRole(string|array $roles): bool
    {
        return $this->hasRole($roles);
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->hasRole('super-admin')) {
            return true;
        }

        // Direct user permission override
        $directOverride = $this->userPermissions->firstWhere('slug', $permissionSlug);
        if ($directOverride !== null) {
            return (bool) $directOverride->pivot->is_granted;
        }

        // Role permissions
        foreach ($this->roles as $role) {
            if ($role->permissions->contains('slug', $permissionSlug)) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super-admin');
    }

    public function isAdmin(): bool
    {
        return $this->account_type === 'admin' || $this->hasRole(['super-admin', 'university-administrator', 'vice-chancellor', 'pro-vice-chancellor', 'registrar']);
    }

    public function isFaculty(): bool
    {
        return $this->account_type === 'faculty' || $this->hasRole(['teacher-faculty', 'department-head', 'dean']);
    }

    public function isStudent(): bool
    {
        return $this->account_type === 'student' || $this->hasRole('student');
    }

    public function isStaff(): bool
    {
        return $this->account_type === 'staff' || $this->hasRole(['staff', 'hr-manager', 'accounts-officer', 'admission-officer', 'librarian']);
    }

    public function isProfileApproved(): bool
    {
        return $this->profile_completion_status === 'approved' || $this->profile_completion_status === 'locked';
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }

    public function getActiveProfileAttribute()
    {
        return match ($this->account_type) {
            'student' => $this->studentProfile,
            'faculty' => $this->facultyProfile,
            'staff', 'admin' => $this->staffProfile,
            'alumni' => $this->alumniProfile,
            default => $this->staffProfile ?? $this->studentProfile ?? $this->facultyProfile,
        };
    }

    public function getAvatarUrlAttribute(): ?string
    {
        $profile = $this->active_profile;
        if ($profile && !empty($profile->avatar_url)) {
            return $profile->avatar_url;
        }

        $photoDoc = $this->profileDocuments()->where('document_type', 'photo')->latest()->first();
        if ($photoDoc && !empty($photoDoc->file_path)) {
            return $photoDoc->file_path;
        }

        return null;
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name;
    }

    public function getRoleNameAttribute(): string
    {
        return $this->roles->first()?->name ?? ucfirst($this->account_type);
    }
}
