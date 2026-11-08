<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CloPloMapping extends Model
{
    use HasFactory;

    protected $fillable = [
        'clo_id',
        'plo_id',
        'correlation_level',
    ];

    public function clo(): BelongsTo
    {
        return $this->belongsTo(CourseLearningOutcome::class, 'clo_id');
    }

    public function plo(): BelongsTo
    {
        return $this->belongsTo(ProgramLearningOutcome::class, 'plo_id');
    }
}

