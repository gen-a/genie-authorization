<?php

declare(strict_types=1);

namespace Genie\Authorization\Support;

use Illuminate\Support\Facades\Cache;

class AuthorizationCache
{
    private const VERSION_KEY = 'genie-authorization:cache:version';

    public static function enabled(): bool
    {
        return (bool) config('authorization.cache.enabled', true);
    }

    public static function version(): int
    {
        Cache::add(self::VERSION_KEY, 0, now()->addYears(10));

        return (int) Cache::get(self::VERSION_KEY, 0);
    }

    public static function key(string $model, int|string $id): string
    {
        return sprintf('genie-authorization:permissions:%s:%s:v%s', $model, $id, self::version());
    }

    /**
     * Invalidate all cached authorization data after a relationship changes.
     *
     * A shared version avoids having to discover every user affected by a
     * role-permission change and works with cache stores that do not support tags.
     */
    public static function invalidate(): void
    {
        Cache::add(self::VERSION_KEY, 0, now()->addYears(10));
        Cache::increment(self::VERSION_KEY);
    }
}
