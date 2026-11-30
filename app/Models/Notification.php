<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'link',
        'icon',
        'type',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Resolve notification target link cleanly against the application's base URL (e.g. /Twin_Campus subdirectory).
     */
    public function getResolvedLinkAttribute(): string
    {
        $raw = trim((string) ($this->link ?? ''));
        if ($raw === '' || $raw === '#') {
            return route('dashboard');
        }

        if (preg_match('/^https?:\/\//i', $raw)) {
            return $raw;
        }

        $basePath = trim(request()->getBaseUrl(), '/');
        $path = ltrim($raw, '/');
        if ($basePath !== '' && str_starts_with(strtolower($path), strtolower($basePath . '/'))) {
            $path = substr($path, strlen($basePath) + 1);
        }

        return url($path);
    }
}

