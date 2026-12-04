<?php

namespace Tests\Unit;

use App\Services\DistanceCalculator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DistanceCalculatorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_calculates_round_trip_and_one_way_distance_accurately(): void
    {
        Http::fake([
            'https://pdok.nl*' => Http::sequence()
                ->push(['response' => ['docs' => [['centroide_ll' => 'POINT(5.5500 52.0250)']]]], 200)
                ->push(['response' => ['docs' => [['centroide_ll' => 'POINT(5.6600 52.0400)']]]], 200),
            'https://project-osrm.org*' => Http::response([
                'routes' => [['distance' => 12340]], // 12,34 km enkele reis
            ], 200),
        ]);

        // Retour (12.34 * 2 = 24.68 km)
        $roundTripKm = DistanceCalculator::calculateKm('Kerkewijk 45, 3901EC Veenendaal', 'Industrieweg 12, Ede', true);
        $this->assertEquals(24.68, $roundTripKm);

        // Enkele reis (gebruikt gecachte PDOK-coördinaten!)
        $oneWayKm = DistanceCalculator::calculateKm('Kerkewijk 45, 3901EC Veenendaal', 'Industrieweg 12, Ede', false);
        $this->assertEquals(12.34, $oneWayKm);
    }

    public function test_returns_null_gracefully_when_geocoding_or_routing_fails(): void
    {
        Http::fake([
            'https://pdok.nl*' => Http::response(['response' => ['docs' => []]], 200),
        ]);

        $result = DistanceCalculator::calculateKm('Onbekend Adres 999', 'Nergenshuizen', true);
        $this->assertNull($result);
    }
}
