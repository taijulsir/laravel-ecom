<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Catalog entries are namespaced by a version counter, so a single increment
 * after commit makes every cached listing, product and category unreachable.
 */
class CatalogCache
{
    private const VERSION_KEY = 'catalog:version';

    private const DASHBOARD_KEY = 'dashboard:stats';

    public static function remember(string $resource, array $parameters, Closure $callback): array
    {
        ksort($parameters);

        $version = (int) Cache::get(self::VERSION_KEY, 0);
        $hash = md5(json_encode($parameters));
        $key = "catalog:{$version}:{$resource}:{$hash}";

        return Cache::remember($key, config('shop.cache.catalog_ttl'), $callback);
    }

    public static function rememberDashboard(Closure $callback): array
    {
        return Cache::remember(self::DASHBOARD_KEY, config('shop.cache.dashboard_ttl'), $callback);
    }

    public static function invalidate(): void
    {
        DB::afterCommit(function () {
            Cache::add(self::VERSION_KEY, 0);
            Cache::increment(self::VERSION_KEY);
            Cache::forget(self::DASHBOARD_KEY);
        });
    }

    public static function invalidateDashboard(): void
    {
        DB::afterCommit(fn () => Cache::forget(self::DASHBOARD_KEY));
    }
}
