<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusMapElement extends Model
{
    use HasFactory;

    protected $fillable = [
        'campus_id',
        'element_type',
        'name',
        'coordinates_data',
        'fill_color',
        'stroke_color',
    ];

    protected $casts = [
        'coordinates_data' => 'array',
    ];

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }
}

