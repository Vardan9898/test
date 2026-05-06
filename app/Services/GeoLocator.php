<?php

namespace App\Services;

use App\Support\GeoResult;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\Cache;
use Throwable;

class GeoLocator
{
    public function __construct(
        private readonly Http $http,
        private readonly string $baseUrl,
        private readonly int $timeout,
        private readonly int $cacheTtl,
    ) {}

    public function lookup(string $ip): GeoResult
    {
        if ($this->isLocal($ip)) {
            return GeoResult::unknown();
        }

        $cached = Cache::remember(
            "geo:{$ip}",
            $this->cacheTtl,
            fn () => $this->fetch($ip),
        );

        return new GeoResult($cached['city'] ?? null, $cached['country'] ?? null);
    }

    /**
     * @return array{city: ?string, country: ?string}
     */
    private function fetch(string $ip): array
    {
        try {
            $response = $this->http
                ->acceptJson()
                ->timeout($this->timeout)
                ->get("{$this->baseUrl}/json/{$ip}", ['fields' => 'status,country,city']);
        } catch (Throwable) {
            return ['city' => null, 'country' => null];
        }

        $body = $response->json();
        if (! is_array($body) || ($body['status'] ?? null) !== 'success') {
            return ['city' => null, 'country' => null];
        }

        return [
            'city' => $body['city'] ?? null,
            'country' => $body['country'] ?? null,
        ];
    }

    private function isLocal(string $ip): bool
    {
        return $ip === '127.0.0.1'
            || $ip === '::1'
            || str_starts_with($ip, '192.168.')
            || str_starts_with($ip, '10.')
            || str_starts_with($ip, '172.16.');
    }
}
