<?php

namespace App\Console\Commands;

use App\Actions\SaveMarketSnapshot;
use App\Exceptions\CoinGeckoUnavailableException;
use App\Services\CoinGeckoClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('crypto:fetch {--per-page=20}')]
#[Description('Snapshot top-N coins from CoinGecko into the database')]
class FetchCryptoPrices extends Command
{
    public function handle(CoinGeckoClient $client, SaveMarketSnapshot $save): int
    {
        $perPage = (int) $this->option('per-page');

        try {
            $coins = $client->topMarkets($perPage);
        } catch (CoinGeckoUnavailableException $e) {
            Log::warning('crypto:fetch failed', ['error' => $e->getMessage()]);
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $written = $save($coins);

        Log::info('crypto:fetch ok', ['count' => $written]);
        $this->info($written === 0
            ? 'CoinGecko returned an empty list'
            : sprintf('Saved %d coins', $written));

        return self::SUCCESS;
    }
}
