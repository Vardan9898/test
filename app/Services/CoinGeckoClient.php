<?php

namespace App\Services;

use Illuminate\Http\Client\Factory as Http;
use RuntimeException;

class CoinGeckoClient
{
    private const BASE = 'https://api.coingecko.com/api/v3';

    public function __construct(private readonly Http $http) {}

    /**
     * Top markets by market cap. Returns the raw decoded array as documented:
     * https://docs.coingecko.com/v3.0.1/reference/coins-markets
     *
     * @return array<int, array<string, mixed>>
     */
    public function topMarkets(int $perPage = 20, string $vsCurrency = 'usd'): array
    {
        $response = $this->http
            ->withHeaders(['User-Agent' => 'crypto-tracker/1.0'])
            ->timeout(8)
            ->retry(1, 500, throw: false)
            ->get(self::BASE.'/coins/markets', [
                'vs_currency' => $vsCurrency,
                'order' => 'market_cap_desc',
                'per_page' => $perPage,
                'page' => 1,
                'sparkline' => 'false',
            ]);

        if (! $response->ok()) {
            throw new RuntimeException("CoinGecko returned HTTP {$response->status()}");
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new RuntimeException('CoinGecko response is not an array');
        }

        return $payload;
    }
}
