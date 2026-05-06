<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    use HasFactory;

    protected $fillable = [
        'ip', 'city', 'country', 'device', 'browser', 'os',
        'page_url', 'referrer', 'language', 'screen', 'visited_at',
    ];

    protected $casts = [
        'visited_at' => 'datetime',
    ];

    /** @param  Builder<self>  $query */
    public function scopeRecentlyAfter(Builder $query, DateTimeInterface $since): Builder
    {
        return $query->where('visited_at', '>=', $since);
    }
}
