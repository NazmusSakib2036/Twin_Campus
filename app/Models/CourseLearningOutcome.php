<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseLearningOutcome extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'code',
        'description',
        'bloom_taxonomy_level',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(CloPloMapping::class, 'clo_id');
    }
}

