<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Scholarship extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'waiver_percentage',
        'eligibility_criteria',
        'status',
    ];

    protected $casts = [
        'waiver_percentage' => 'decimal:2',
    ];

    public function waivers(): HasMany
    {
        return $this->hasMany(StudentWaiver::class);
    }
}

