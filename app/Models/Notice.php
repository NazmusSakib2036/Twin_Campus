<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Notice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'target_audience',
        'department_id',
        'published_by',
        'is_emergency',
        'is_published',
        'published_at',
        'expiry_date',
        'attachments',
    ];

    protected $casts = [
        'is_emergency' => 'boolean',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'expiry_date' => 'date',
        'attachments' => 'array',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}

