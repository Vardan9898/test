<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TrackRequest;
use App\Models\Visit;
use App\Services\GeoLocator;
use App\Services\Ua;
use Illuminate\Http\Response;

class TrackController extends Controller
{
    public function __invoke(TrackRequest $request, GeoLocator $geo, Ua $ua): Response
    {
        $ip = $request->ip();
        $geoData = $geo->lookup($ip);
        $uaData = $ua->parse((string) $request->userAgent());

        Visit::create([
            'ip' => $ip,
            'city' => $geoData['city'],
            'country' => $geoData['country'],
            'device' => $uaData['device'],
            'browser' => $uaData['browser'],
            'os' => $uaData['os'],
            'page_url' => $request->string('page_url'),
            'referrer' => $request->string('referrer')->toString() ?: null,
            'language' => $request->string('language')->toString() ?: null,
            'screen' => $request->string('screen')->toString() ?: null,
            'visited_at' => now(),
        ]);

        // Возвращаем 204, чтобы sendBeacon/keepalive не тащил тело ответа.
        return response()->noContent();
    }
}
