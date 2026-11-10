<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'token',
        'last_used_at',
        'expires_at',
    ];

    protected $casts = [
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Generate and store a new secure token for a user.
     */
    public static function createForUser(User $user, string $name = 'mobile_app', ?int $daysValid = 60): self
    {
        return self::create([
            'user_id' => $user->id,
            'name' => $name,
            'token' => Str::random(64),
            'last_used_at' => now(),
            'expires_at' => $daysValid ? now()->addDays($daysValid) : null,
        ]);
    }

    /**
     * Check if token is still valid.
     */
    public function isValid(): bool
    {
        return $this->expires_at === null || $this->expires_at->isFuture();
    }
}
