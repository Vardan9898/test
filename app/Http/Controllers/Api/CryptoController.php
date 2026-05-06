<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CryptoPriceResource;
use App\Models\CryptoPrice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CryptoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = CryptoPrice::query()->orderByDesc('recorded_at');

        if ($coin = $request->query('coin')) {
            $query->where('coin_id', $coin);
        }
        if ($from = $request->query('from')) {
            $query->where('recorded_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->where('recorded_at', '<=', $to);
        }

        $perPage = (int) $request->query('per_page', 50);
        $perPage = max(1, min($perPage, 200));

        return CryptoPriceResource::collection($query->paginate($perPage));
    }
}
