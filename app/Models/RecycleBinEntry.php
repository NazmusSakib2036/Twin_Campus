<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecycleBinEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_type',
        'model_class',
        'item_id',
        'item_title',
        'item_subtitle',
        'category',
        'previous_state',
        'deleted_by',
        'reason',
        'deleted_at',
        'purge_after_at',
    ];

    protected $casts = [
        'previous_state' => 'array',
        'deleted_at' => 'datetime',
        'purge_after_at' => 'datetime',
    ];

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by')->withTrashed();
    }

    /**
     * Resolve the trashed model instance cleanly
     */
    public function resolveModel(): ?Model
    {
        if (!class_exists($this->model_class)) {
            return null;
        }

        return ($this->model_class)::withTrashed()->find($this->item_id);
    }

    /**
     * Days remaining before automatic permanent purge
     */
    public function getDaysRemainingAttribute(): ?int
    {
        if (!$this->purge_after_at) {
            return null; // Manual retention only
        }

        if ($this->purge_after_at->isPast()) {
            return 0;
        }

        return (int) ceil(now()->floatDiffInDays($this->purge_after_at));
    }
}

