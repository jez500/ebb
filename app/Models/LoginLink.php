<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A one-time sign-in link. Only a hash of the token is stored.
 */
class LoginLink extends Model
{
    use MassPrunable;

    public const LIFETIME_MINUTES = 15;

    protected $fillable = ['token_hash', 'expires_at', 'used_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Creates a link for the user and returns the plain token for the email. */
    public static function issue(User $user): string
    {
        $token = Str::random(64);

        $user->loginLinks()->create([
            'token_hash' => self::hash($token),
            'expires_at' => now()->addMinutes(self::LIFETIME_MINUTES),
        ]);

        return $token;
    }

    public static function findUsable(string $token): ?self
    {
        return self::where('token_hash', self::hash($token))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    /** @return Builder<self> */
    public function prunable(): Builder
    {
        return static::where('expires_at', '<', now()->subDay());
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
