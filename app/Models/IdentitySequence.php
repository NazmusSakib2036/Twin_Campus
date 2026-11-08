<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IdentitySequence extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'year',
        'department_code',
        'current_number',
    ];

    protected $casts = [
        'year' => 'integer',
        'current_number' => 'integer',
    ];
}

