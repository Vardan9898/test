<?php

namespace App\Services;

use App\Exceptions\CoinGeckoUnavailableException;
use App\Support\MarketCoin;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Collection;

class CoinGeckoClient
{
    public function __construct(
        private readonly Http $http,
        private readonly string $baseUrl,
        private readonly string $userAgent,
        private readonly int $timeout,
        private readonly int $retries,
    ) {}

    /**
     * Top markets by market cap.
     *
     * @return Collection<int, MarketCoin>
     *
     * @throws CoinGeckoUnavailableException
     */
    public function topMarkets(int $perPage = 20, string $vsCurrency = 'usd'): Collection
    {
        $response = $this->http
            ->withHeaders(['User-Agent' => $this->userAgent])
            ->acceptJson()
            ->timeout($this->timeout)
            ->retry($this->retries, 500, throw: false)
            ->get("{$this->baseUrl}/coins/markets", [
                'vs_currency' => $vsCurrency,
                'order' => 'market_cap_desc',
                'per_page' => $perPage,
                'page' => 1,
                'sparkline' => 'false',
            ]);

        if (! $response->ok()) {
            throw CoinGeckoUnavailableException::status($response->status());
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw CoinGeckoUnavailableException::malformed();
        }

        return collect($payload)->map(fn (array $row) => MarketCoin::fromCoinGecko($row))->values();
    }
}
