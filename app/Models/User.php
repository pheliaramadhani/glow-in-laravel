<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    // Tabel users (PHP Native) hanya punya created_at.
    const UPDATED_AT = null;

    protected $fillable = [
        'username', 'name', 'password',
        'bio', 'location', 'profile_pic', 'header_pic',
        'role', 'specialty_id', 'points', 'api_key',
        'is_anonymous', 'profile_pos', 'header_pos',
    ];

    protected $hidden = ['password', 'remember_token', 'api_key'];

    protected $casts = [
        'password' => 'hashed',
        'is_anonymous' => 'boolean',
        'points' => 'integer',
    ];

    // === Relasi ===

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class, 'specialty_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class);
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'following_id', 'follower_id');
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'following_id');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function receivedMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'spesialis_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'postinger_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function isFollowedBy(?User $user): bool
    {
        return $user !== null && $this->followers()->whereKey($user->id)->exists();
    }

    // === Role helpers ===

    public function isPostinger(): bool
    {
        return $this->role === 'postinger';
    }

    public function isSpesialis(): bool
    {
        return $this->role === 'spesialis';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
