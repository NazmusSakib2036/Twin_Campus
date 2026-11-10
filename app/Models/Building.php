<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Building extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'campus_id',
        'name',
        'code',
        'total_floors',
        'primary_use',
        'description',
        'svg_x',
        'svg_y',
        'svg_width',
        'svg_height',
        'svg_shape',
        'svg_polygon_points',
        'svg_color',
        'accent_color',
        'icon_name',
        'status',
    ];

    protected $casts = [
        'total_floors' => 'integer',
        'svg_x' => 'decimal:2',
        'svg_y' => 'decimal:2',
        'svg_width' => 'decimal:2',
        'svg_height' => 'decimal:2',
    ];

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function floors(): HasMany
    {
        return $this->hasMany(Floor::class)->orderBy('floor_number');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }
}

