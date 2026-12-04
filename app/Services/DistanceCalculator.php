<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DistanceCalculator
{
    public static function calculateKm(string $fromAddress, string $toAddress, bool $isRoundTrip = true): ?float
    {
        $fromCoords = self::geocode($fromAddress);
        $toCoords = self::geocode($toAddress);

        if (!$fromCoords || !$toCoords) {
            return null;
        }

        $osrmBase = 'https://' . 'router.project-osrm.org' . '/route/v1/driving/';
        $routeUrl = $osrmBase
            . $fromCoords['lon'] . ',' . $fromCoords['lat'] . ';'
            . $toCoords['lon'] . ',' . $toCoords['lat']
            . '?overview=false';

        try {
            $response = Http::withoutVerifying()->timeout(10)->get($routeUrl);
            $data = $response->json();

            if ($response->successful() && !empty($data['routes'][0]['distance'])) {
                $oneWayKm = $data['routes'][0]['distance'] / 1000;
                $totalKm = $isRoundTrip ? ($oneWayKm * 2) : $oneWayKm;

                return round($totalKm, 2);
            }

            Log::warning('OSRM failed', ['status' => $response->status(), 'url' => $routeUrl]);
        } catch (\Throwable $e) {
            Log::error('OSRM exception: ' . $e->getMessage());
        }

        return null;
    }

    protected static function geocode(string $address): ?array
    {
        $clean = str_replace(',', ' ', trim($address));
        $clean = preg_replace('/\b([1-9][0-9]{3})\s*([A-Za-z]{2})\b/', '$1 $2', $clean);
        $clean = preg_replace('/\s+/', ' ', $clean);

        $cacheKey = 'pdok_v2_' . md5(strtolower($clean));
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $endpoint = 'https://' . 'api.pdok.nl' . '/bzk/locatieserver/search/v3_1/free';

        try {
            $response = Http::withoutVerifying()
                ->timeout(8)
                ->get($endpoint, [
                    'q'    => $clean,
                    'rows' => 1,
                ]);

            $data = $response->json();
            $point = $data['response']['docs'][0]['centroide_ll'] ?? null;

            if ($point && preg_match('/POINT\(([0-9\.\-]+)\s+([0-9\.\-]+)\)/', $point, $m)) {
                $coords = ['lon' => $m[1], 'lat' => $m[2]];
                Cache::put($cacheKey, $coords, now()->addDays(30));
                return $coords;
            }

            Log::warning('PDOK empty', ['q' => $clean, 'status' => $response->status(), 'url' => (string) $response->effectiveUri()]);
        } catch (\Throwable $e) {
            Log::error('PDOK exception: ' . $e->getMessage());
        }

        return null;
    }
}
