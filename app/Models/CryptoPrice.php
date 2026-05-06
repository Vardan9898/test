<?php

namespace App\Models;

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
}
