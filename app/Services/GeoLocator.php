<?php

namespace App\Services;

use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\Cache;
use Throwable;

class GeoLocator
{
    public function __construct(private readonly Http $http) {}

    /**
     * @return array{city: ?string, country: ?string}
     */
    public function lookup(string $ip): array
    {
        if ($this->isLocal($ip)) {
            return ['city' => null, 'country' => null];
        }

        return Cache::remember("geo:{$ip}", now()->addDay(), function () use ($ip) {
            try {
                $response = $this->http
                    ->timeout(3)
                    ->get("http://ip-api.com/json/{$ip}", ['fields' => 'status,country,city']);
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
        });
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
