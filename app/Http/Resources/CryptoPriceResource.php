<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\CryptoPrice */
class CryptoPriceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'coin_id' => $this->coin_id,
            'symbol' => $this->symbol,
            'name' => $this->name,
            'current_price' => (float) $this->current_price,
            'market_cap' => $this->market_cap !== null ? (float) $this->market_cap : null,
            'total_volume' => $this->total_volume !== null ? (float) $this->total_volume : null,
            'price_change_percentage_24h' => $this->price_change_percentage_24h !== null
                ? (float) $this->price_change_percentage_24h
                : null,
            'recorded_at' => $this->recorded_at->toIso8601String(),
        ];
    }
}
