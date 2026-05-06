<?php

namespace App\Actions;

use App\Models\Visit;
use App\Services\GeoLocator;
use App\Services\Ua;
use Illuminate\Http\Request;

final readonly class RecordVisit
{
    public function __construct(
        private GeoLocator $geo,
        private Ua $ua,
    ) {}

    /**
     * @param  array{
     *     page_url: string,
     *     referrer?: ?string,
     *     language?: ?string,
     *     screen?: ?string,
     * }  $payload
     */
    public function __invoke(Request $request, array $payload): Visit
    {
        $ip = $request->ip() ?? '0.0.0.0';
        $geo = $this->geo->lookup($ip);
        $ua = $this->ua->parse((string) $request->userAgent());

        return Visit::create([
            'ip' => $ip,
            'city' => $geo->city,
            'country' => $geo->country,
            'device' => $ua->device,
            'browser' => $ua->browser,
            'os' => $ua->os,
            'page_url' => $payload['page_url'],
            'referrer' => $payload['referrer'] ?? null,
            'language' => $payload['language'] ?? null,
            'screen' => $payload['screen'] ?? null,
            'visited_at' => now(),
        ]);
    }
}
