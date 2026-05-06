<?php

namespace App\Http\Controllers\Api;

use App\Actions\RecordVisit;
use App\Http\Controllers\Controller;
use App\Http\Requests\TrackRequest;
use Illuminate\Http\Response;

class TrackController extends Controller
{
    public function __invoke(TrackRequest $request, RecordVisit $record): Response
    {
        $record($request, $request->validated());

        // 204 keeps sendBeacon/keepalive responses lean — no body needed.
        return response()->noContent();
    }
}
