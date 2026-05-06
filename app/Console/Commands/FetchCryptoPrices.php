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
#[Description('Снимок топ-N монет с CoinGecko в БД')]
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
            // CoinGecko может вернуть null для market_cap у новых монет — терпимо.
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
            $this->warn('CoinGecko вернул пустой список');

            return self::SUCCESS;
        }

        // TODO: вынести в очередь, если объём вырастет — сейчас 20 строк раз в 5 минут, sync ок
        CryptoPrice::insert($rows);

        Log::info('crypto:fetch ok', ['count' => count($rows)]);
        $this->info(sprintf('Сохранено %d монет', count($rows)));

        return self::SUCCESS;
    }
}
