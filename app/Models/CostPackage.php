<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CostPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'program_id',
        'package_code',
        'package_name',
        'serial_number',
        'currency',
        'per_credit_fee',
        'semester_fee',
        'admission_fee',
        'lab_library_fee',
        'foundation_course_fee',
        'is_active',
    ];

    protected $casts = [
        'per_credit_fee' => 'decimal:2',
        'semester_fee' => 'decimal:2',
        'admission_fee' => 'decimal:2',
        'lab_library_fee' => 'decimal:2',
        'foundation_course_fee' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(CostPackageRate::class)->orderBy('sort_order');
    }
}
