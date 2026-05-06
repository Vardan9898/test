<?php

namespace Tests\Feature;

use App\Models\CryptoPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FetchCryptoPricesTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_persists_top_markets_with_shared_recorded_at(): void
    {
        Http::fake([
            'api.coingecko.com/*' => Http::response($this->markets(3), 200),
        ]);

        $this->artisan('crypto:fetch', ['--per-page' => 3])->assertSuccessful();

        $this->assertSame(3, CryptoPrice::count());

        $btc = CryptoPrice::where('coin_id', 'bitcoin')->firstOrFail();
        $this->assertSame('btc', $btc->symbol);
        $this->assertEquals(81000.0, (float) $btc->current_price);

        // Snapshot semantics: every row in the batch shares one recorded_at.
        $this->assertCount(1, CryptoPrice::query()->distinct('recorded_at')->pluck('recorded_at'));
    }

    public function test_command_warns_and_returns_failure_on_http_error(): void
    {
        Http::fake([
            'api.coingecko.com/*' => Http::response('', 500),
        ]);

        $this->artisan('crypto:fetch')->assertFailed();
        $this->assertSame(0, CryptoPrice::count());
    }

    public function test_two_runs_produce_a_time_series_not_an_upsert(): void
    {
        Http::fake([
            'api.coingecko.com/*' => Http::sequence()
                ->push($this->markets(2), 200)
                ->push($this->markets(2), 200),
        ]);

        $this->artisan('crypto:fetch', ['--per-page' => 2])->assertSuccessful();
        $this->travel(6)->minutes();
        $this->artisan('crypto:fetch', ['--per-page' => 2])->assertSuccessful();

        $this->assertSame(4, CryptoPrice::count());
        $this->assertSame(2, CryptoPrice::where('coin_id', 'bitcoin')->count());
    }

    /** @return array<int, array<string, mixed>> */
    private function markets(int $n): array
    {
        $coins = [
            ['id' => 'bitcoin', 'symbol' => 'btc', 'name' => 'Bitcoin', 'current_price' => 81000, 'market_cap' => 1_600_000_000_000, 'total_volume' => 40_000_000_000, 'price_change_percentage_24h' => 0.5],
            ['id' => 'ethereum', 'symbol' => 'eth', 'name' => 'Ethereum', 'current_price' => 3200, 'market_cap' => 380_000_000_000, 'total_volume' => 18_000_000_000, 'price_change_percentage_24h' => 1.2],
            ['id' => 'solana', 'symbol' => 'sol', 'name' => 'Solana', 'current_price' => 145, 'market_cap' => 70_000_000_000, 'total_volume' => 3_500_000_000, 'price_change_percentage_24h' => -2.1],
        ];

        return array_slice($coins, 0, $n);
    }
}
