<?php

namespace App\Console\Commands;

use App\Models\CryptoPrice;
use App\Services\CoinGeckoClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('crypto:fetch {--per-page=20}')]
#[Description('Snapshot top-N coins from CoinGecko into the database')]
class FetchCryptoPrices extends Command
{
    public function handle(CoinGeckoClient $client): int
    {
        $perPage = (int) $this->option('per-page');

        try {
            $markets = $client->topMarkets($perPage);
        } catch (Throwable $e) {
            Log::warning('crypto:fetch failed', ['error' => $e->getMessage()]);
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $now = now();
        $rows = [];

        foreach ($markets as $coin) {
            // market_cap can be null for newly listed coins — that's fine.
            $rows[] = [
                'coin_id' => $coin['id'],
                'symbol' => $coin['symbol'],
                'name' => $coin['name'],
                'current_price' => $coin['current_price'] ?? 0,
                'market_cap' => $coin['market_cap'] ?? null,
                'total_volume' => $coin['total_volume'] ?? null,
                'price_change_percentage_24h' => $coin['price_change_percentage_24h'] ?? null,
                'recorded_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows === []) {
            $this->warn('CoinGecko returned an empty list');

            return self::SUCCESS;
        }

        // TODO: move to a queue if volume grows — at 20 rows / 5 min, sync is fine
        CryptoPrice::insert($rows);

        Log::info('crypto:fetch ok', ['count' => count($rows)]);
        $this->info(sprintf('Saved %d coins', count($rows)));

        return self::SUCCESS;
    }
}
