<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'follower_id',
    'following_id',
])]
class Follow extends Model
{
    // Tabel follows (PHP Native) hanya punya created_at.
    const UPDATED_AT = null;

    /**
     * The user who follows (pengikut).
     */
    public function follower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'follower_id');
    }

    /**
     * The user being followed (yang diikuti).
     */
    public function following(): BelongsTo
    {
        return $this->belongsTo(User::class, 'following_id');
    }
}
