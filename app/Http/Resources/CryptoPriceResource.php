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
            'market_cap' => $this->floatOrNull($this->market_cap),
            'total_volume' => $this->floatOrNull($this->total_volume),
            'price_change_percentage_24h' => $this->floatOrNull($this->price_change_percentage_24h),
            'recorded_at' => $this->recorded_at->toIso8601String(),
        ];
    }

    private function floatOrNull(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }
}
