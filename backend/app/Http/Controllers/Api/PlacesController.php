<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\GoogleBudget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Google Places proxy (keeps the key on the server).
 * Bill protection: same question → answered from memory (cache); per-visitor limits on the routes;
 * and a daily cap for the whole site (GoogleBudget).
 */
class PlacesController extends Controller
{
    /** Address suggestions while the customer types. */
    public function autocomplete(Request $request): JsonResponse
    {
        $query = mb_substr(trim((string) $request->query('query', '')), 0, 120);
        if (mb_strlen($query) < 3) {
            return response()->json(['predictions' => []]);
        }

        $cacheKey = 'places:ac:' . sha1(mb_strtolower(preg_replace('/\s+/', ' ', $query)));
        if ($hit = Cache::get($cacheKey)) {
            return response()->json($hit);
        }
        if (! GoogleBudget::allow('autocomplete')) {
            return response()->json(['status' => 'OVER_DAILY_LIMIT', 'predictions' => []]);
        }

        $data = Http::timeout(6)->get('https://maps.googleapis.com/maps/api/place/autocomplete/json', [
            'input'      => $query,
            'components' => 'country:in',
            'language'   => 'en',
            'key'        => GoogleBudget::key(),
        ])->json() ?? [];

        if (($data['status'] ?? '') === 'OK' || ($data['status'] ?? '') === 'ZERO_RESULTS') {
            Cache::put($cacheKey, $data, now()->addHour());
        }
        return response()->json($data);
    }

    /** place_id → lat/lng + address parts. */
    public function geocode(Request $request): JsonResponse
    {
        $placeId = trim((string) $request->query('place_id', ''));
        if ($placeId === '' || strlen($placeId) > 300 || ! preg_match('/^[A-Za-z0-9_\-]+$/', $placeId)) {
            return response()->json(['status' => 'INVALID_REQUEST', 'results' => []]);
        }

        $cacheKey = 'places:geo:' . sha1($placeId);
        if ($hit = Cache::get($cacheKey)) {
            return response()->json($hit);
        }
        if (! GoogleBudget::allow('geocode')) {
            return response()->json(['status' => 'OVER_DAILY_LIMIT', 'results' => []]);
        }

        $data = Http::timeout(6)->get('https://maps.googleapis.com/maps/api/geocode/json', [
            'place_id' => $placeId,
            'language' => 'en',
            'key'      => GoogleBudget::key(),
        ])->json() ?? [];

        if (($data['status'] ?? '') === 'OK') {
            Cache::put($cacheKey, $data, now()->addDays(7));
        }
        return response()->json($data);
    }

    /** Map pin (lat/lng) → readable address. */
    public function reverse(Request $request): JsonResponse
    {
        $lat = $request->query('lat');
        $lng = $request->query('lng');
        if (! is_numeric($lat) || ! is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
            return response()->json(['status' => 'INVALID_REQUEST', 'results' => []]);
        }
        // ~10 m precision: nearby pins share one answer
        $lat = round((float) $lat, 4);
        $lng = round((float) $lng, 4);

        $cacheKey = "places:rev:{$lat},{$lng}";
        if ($hit = Cache::get($cacheKey)) {
            return response()->json($hit);
        }
        if (! GoogleBudget::allow('reverse')) {
            return response()->json(['status' => 'OVER_DAILY_LIMIT', 'results' => []]);
        }

        $data = Http::timeout(6)->get('https://maps.googleapis.com/maps/api/geocode/json', [
            'latlng'   => "{$lat},{$lng}",
            'language' => 'en',
            'region'   => 'IN',
            'key'      => GoogleBudget::key(),
        ])->json() ?? [];

        if (($data['status'] ?? '') === 'OK') {
            Cache::put($cacheKey, $data, now()->addDays(7));
        }
        return response()->json($data);
    }
}
