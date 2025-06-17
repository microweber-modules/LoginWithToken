<?php

namespace Modules\LoginWithToken\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MicroweberPackages\User\Models\User;
use Carbon\Carbon;

class UserTempLoginToken extends Model
{
    protected $table = 'users_temp_login_tokens';

    protected $fillable = [
        'user_id',
        'token',
        'server_ip',
        'login_ip',
        'login_at',
    ];

    protected $casts = [
        'login_at' => 'datetime',
    ];

    /**
     * Get the user that owns the token
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if the token is expired (30 minutes)
     */
    public function isExpired(): bool
    {
        return $this->created_at->diffInMinutes(Carbon::now()) >= 30;
    }

    /**
     * Scope to get non-expired tokens
     */
    public function scopeNotExpired($query)
    {
        $expiredAt = Carbon::now()->subMinutes(30);
        return $query->where('created_at', '>=', $expiredAt);
    }

    /**
     * Scope to get expired tokens
     */
    public function scopeExpired($query)
    {
        $expiredAt = Carbon::now()->subMinutes(30);
        return $query->where('created_at', '<', $expiredAt);
    }

    /**
     * Generate a unique token
     */
    public static function generateUniqueToken(): string
    {
        do {
            $token = bin2hex(random_bytes(64));
        } while (self::where('token', $token)->exists());

        return $token;
    }

    /**
     * Create a new token for a user
     */
    public static function createForUser(int $userId, string $serverIp = null): self
    {
        return self::create([
            'user_id' => $userId,
            'token' => self::generateUniqueToken(),
            'server_ip' => $serverIp ?? request()->ip(),
        ]);
    }

    /**
     * Clean up expired tokens
     */
    public static function cleanupExpired(): int
    {
        return self::expired()->delete();
    }
}
