<?php

namespace App\Actions;

use App\Models\CryptoPrice;
use App\Support\MarketCoin;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class SaveMarketSnapshot
{
    /**
     * Persist a batch of market rows under a single recorded_at timestamp.
     *
     * @param  Collection<int, MarketCoin>  $coins
     * @return int  number of rows written
     */
    public function __invoke(Collection $coins, ?Carbon $at = null): int
    {
        if ($coins->isEmpty()) {
            return 0;
        }

        $at ??= now();

        $rows = $coins->map(fn (MarketCoin $coin) => [
            'coin_id' => $coin->coinId,
            'symbol' => $coin->symbol,
            'name' => $coin->name,
            'current_price' => $coin->currentPrice,
            'market_cap' => $coin->marketCap,
            'total_volume' => $coin->totalVolume,
            'price_change_percentage_24h' => $coin->priceChangePercentage24h,
            'recorded_at' => $at,
            'created_at' => $at,
            'updated_at' => $at,
        ])->all();

        CryptoPrice::insert($rows);

        return count($rows);
    }
}
