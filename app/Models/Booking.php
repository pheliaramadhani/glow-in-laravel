<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'postinger_id', 'schedule_id', 'status', 'payment_status',
        'price_amount', 'platform_fee_rate_bps', 'platform_fee_amount',
        'total_amount', 'specialist_response_deadline', 'payment_deadline',
        'notes',
    ];

    protected $casts = [
        'price_amount' => 'integer',
        'platform_fee_rate_bps' => 'integer',
        'platform_fee_amount' => 'integer',
        'total_amount' => 'integer',
        'specialist_response_deadline' => 'datetime',
        'payment_deadline' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function postinger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'postinger_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
}
