<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_id',
        'requested_by_user_id',
        'event_title',
        'event_type',
        'booking_date',
        'start_time',
        'end_time',
        'status',
        'approved_by',
        'purpose',
        'conflict_checked',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'conflict_checked' => 'boolean',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

