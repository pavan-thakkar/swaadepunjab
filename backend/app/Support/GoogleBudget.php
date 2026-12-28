<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Daily safety cap on paid Google Maps calls for the WHOLE website.
 * Even if bots attack from many addresses, Google is called at most this many times per day;
 * after that the site falls back (no suggestions / straight-line distance) instead of running up the bill.
 */
class GoogleBudget
{
    /** Max paid Google calls per day, per kind. A busy restaurant day uses far less. */
    public const LIMITS = [
        'autocomplete' => 1500,
        'geocode'      => 800,
        'reverse'      => 800,
        'distance'     => 800,
    ];

    public static function allow(string $kind): bool
    {
        $limit = self::LIMITS[$kind] ?? 500;
        $key = 'gbudget:' . $kind . ':' . now()->format('Y-m-d');
        Cache::add($key, 0, now()->endOfDay());
        $used = Cache::increment($key);
        if ($used === $limit + 1) {
            Log::warning("Google Maps daily safety cap reached for {$kind} ({$limit}/day). Calls stopped until midnight — check for bot traffic.");
        }
        return $used <= $limit;
    }

    /** Key used for server-side Google calls: the one saved in admin, else .env, else the old built-in key. */
    public static function key(): string
    {
        $saved = \App\Models\ReceiptSetting::getSettings()->google_maps_api_key ?? null;
        return $saved ?: (config('services.google_maps.key') ?: 'AIzaSyAPYRCJO5CNfxInjk-CHgmqI2J8ibhbCns');
    }
}
