<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CostPackageRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'cost_package_id',
        'cost_head',
        'cost_amount',
        'frequency_type',
        'sort_order',
    ];

    protected $casts = [
        'cost_amount' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function costPackage(): BelongsTo
    {
        return $this->belongsTo(CostPackage::class);
    }
}
