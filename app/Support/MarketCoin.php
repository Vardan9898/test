<?php

namespace App\Support;

final readonly class MarketCoin
{
    public function __construct(
        public string $coinId,
        public string $symbol,
        public string $name,
        public float $currentPrice,
        public ?float $marketCap,
        public ?float $totalVolume,
        public ?float $priceChangePercentage24h,
    ) {}

    /**
     * Build from a single entry of the CoinGecko `/coins/markets` payload.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromCoinGecko(array $row): self
    {
        return new self(
            coinId: (string) $row['id'],
            symbol: (string) $row['symbol'],
            name: (string) $row['name'],
            currentPrice: (float) ($row['current_price'] ?? 0),
            marketCap: self::nullableFloat($row['market_cap'] ?? null),
            totalVolume: self::nullableFloat($row['total_volume'] ?? null),
            priceChangePercentage24h: self::nullableFloat($row['price_change_percentage_24h'] ?? null),
        );
    }

    private static function nullableFloat(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }
}
