<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResearchProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'abstract',
        'department_id',
        'research_type',
        'supervisor_user_id',
        'status',
        'submission_date',
        'grade',
    ];

    protected $casts = [
        'submission_date' => 'date',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ResearchMember::class);
    }
}

