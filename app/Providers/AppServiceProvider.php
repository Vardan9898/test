<?php

namespace App\Providers;

use App\Services\CoinGeckoClient;
use App\Services\GeoLocator;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CoinGeckoClient::class, fn ($app) => new CoinGeckoClient(
            $app->make(Http::class),
            (string) config('services.coingecko.base_url'),
            (string) config('services.coingecko.user_agent'),
            (int) config('services.coingecko.timeout'),
            (int) config('services.coingecko.retries'),
        ));

        $this->app->singleton(GeoLocator::class, fn ($app) => new GeoLocator(
            $app->make(Http::class),
            (string) config('services.geo.base_url'),
            (int) config('services.geo.timeout'),
            (int) config('services.geo.cache_ttl'),
        ));
    }

    public function boot(): void
    {
        //
    }
}
