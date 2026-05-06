<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CryptoPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'coin_id',
        'symbol',
        'name',
        'current_price',
        'market_cap',
        'total_volume',
        'price_change_percentage_24h',
        'recorded_at',
    ];

    protected $casts = [
        'current_price' => 'decimal:8',
        'market_cap' => 'decimal:2',
        'total_volume' => 'decimal:2',
        'price_change_percentage_24h' => 'decimal:4',
        'recorded_at' => 'datetime',
    ];

    /** @param  Builder<self>  $query */
    public function scopeForCoin(Builder $query, string $coinId): Builder
    {
        return $query->where('coin_id', $coinId);
    }

    /** @param  Builder<self>  $query */
    public function scopeRecordedBetween(Builder $query, ?DateTimeInterface $from, ?DateTimeInterface $to): Builder
    {
        return $query
            ->when($from, fn ($q, $f) => $q->where('recorded_at', '>=', $f))
            ->when($to, fn ($q, $t) => $q->where('recorded_at', '<=', $t));
    }
}
