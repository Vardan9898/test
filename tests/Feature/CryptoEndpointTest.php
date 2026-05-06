<?php

namespace Tests\Feature;

use App\Models\CryptoPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CryptoEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_resource_collection_sorted_desc(): void
    {
        $older = CryptoPrice::factory()->create(['recorded_at' => now()->subHour()]);
        $newer = CryptoPrice::factory()->create(['recorded_at' => now()]);

        $response = $this->getJson('/api/crypto-prices');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'coin_id', 'symbol', 'name', 'current_price', 'recorded_at']],
                'links',
                'meta' => ['current_page', 'per_page', 'total'],
            ]);

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertSame([$newer->id, $older->id], $ids);
    }

    public function test_index_filters_by_coin(): void
    {
        CryptoPrice::factory()->create(['coin_id' => 'bitcoin']);
        CryptoPrice::factory()->create(['coin_id' => 'ethereum']);

        $response = $this->getJson('/api/crypto-prices?coin=bitcoin');

        $response->assertOk();
        $this->assertSame(1, $response->json('meta.total'));
        $this->assertSame('bitcoin', $response->json('data.0.coin_id'));
    }

    public function test_per_page_is_capped(): void
    {
        CryptoPrice::factory()->count(3)->create();

        $response = $this->getJson('/api/crypto-prices?per_page=99999');

        $response->assertOk();
        $this->assertLessThanOrEqual(200, $response->json('meta.per_page'));
    }
}
