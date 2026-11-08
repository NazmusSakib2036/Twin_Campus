<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'year',
        'is_current',
        'status',
    ];

    protected $casts = [
        'is_current' => 'boolean',
        'year' => 'integer',
    ];

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class);
    }
}

