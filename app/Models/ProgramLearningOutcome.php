<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgramLearningOutcome extends Model
{
    use HasFactory;

    protected $fillable = [
        'program_id',
        'code',
        'title',
        'description',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(CloPloMapping::class, 'plo_id');
    }
}

