<?php

namespace App\Models;

use App\Enums\TokenScope;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'scope', 'expires_at'])]
#[Hidden(['token_hash'])]
class PersonalAccessToken extends Model
{
    /** Prefix that makes tokens recognisable, for example to secret scanners. */
    public const PREFIX = 'tdt_';

    /** The expiry choices offered in the interface, in days. */
    public const EXPIRY_OPTIONS_IN_DAYS = [7, 30, 60, 90, 180, 365];

    public const DEFAULT_EXPIRY_IN_DAYS = 30;

    public const MAX_ACTIVE_PER_USER = 25;

    /** Last use is only written when it is older than this, to avoid a write per request. */
    private const LAST_USED_RESOLUTION_MINUTES = 5;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope' => TokenScope::class,
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<PersonalAccessToken>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('expires_at', '>', now());
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Finds the token that belongs to a plain-text token, unless it has expired.
     */
    public static function findActive(string $plainTextToken): ?self
    {
        return static::query()
            ->active()
            ->with('user')
            ->where('token_hash', self::hash($plainTextToken))
            ->first();
    }

    public function isExpired(?CarbonInterface $at = null): bool
    {
        return $this->expires_at->lte($at ?? now());
    }

    public function canWrite(): bool
    {
        return $this->scope === TokenScope::Write;
    }

    public function recordUse(): void
    {
        $lastUsed = $this->last_used_at;

        if ($lastUsed !== null && $lastUsed->gt(now()->subMinutes(self::LAST_USED_RESOLUTION_MINUTES))) {
            return;
        }

        $this->last_used_at = now();

        // A plain update, so updated_at keeps meaning "changed by the user".
        static::query()->whereKey($this->getKey())->toBase()->update(['last_used_at' => $this->last_used_at]);
        $this->syncOriginalAttribute('last_used_at');
    }
}
