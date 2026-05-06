<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CryptoPriceResource;
use App\Models\CryptoPrice;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Throwable;

class CryptoController extends Controller
{
    private const PER_PAGE_DEFAULT = 50;

    private const PER_PAGE_MAX = 200;

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = CryptoPrice::query()
            ->orderByDesc('recorded_at')
            ->when($request->query('coin'), fn ($q, $coin) => $q->forCoin((string) $coin))
            ->recordedBetween(
                $this->parseDate($request->query('from')),
                $this->parseDate($request->query('to')),
            );

        $perPage = (int) $request->query('per_page', self::PER_PAGE_DEFAULT);
        $perPage = max(1, min($perPage, self::PER_PAGE_MAX));

        return CryptoPriceResource::collection($query->paginate($perPage));
    }

    private function parseDate(mixed $value): ?DateTimeInterface
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (Throwable) {
            return null;
        }
    }
}
