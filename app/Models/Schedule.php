<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'spesialis_id', 'available_date', 'start_time', 'end_time',
        'price_amount', 'status',
    ];

    protected $casts = [
        'available_date' => 'date',
        'price_amount' => 'integer',
        'created_at' => 'datetime',
    ];

    public function spesialis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'spesialis_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'schedule_id');
    }
}
