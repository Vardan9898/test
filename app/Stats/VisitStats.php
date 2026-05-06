<?php

namespace App\Stats;

use App\Models\Visit;
use Illuminate\Support\Facades\DB;

final class VisitStats
{
    /**
     * @return array{all_time: int, last_24h: int, unique_ips_24h: int}
     */
    public function totals(): array
    {
        $since = now()->subDay();

        return [
            'all_time' => Visit::count(),
            'last_24h' => Visit::recentlyAfter($since)->count(),
            'unique_ips_24h' => (int) Visit::recentlyAfter($since)->distinct('ip')->count('ip'),
        ];
    }

    /**
     * 24 hourly buckets, including empty hours — dropping zero-count
     * hours would make the chart misleading.
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    public function hourlyUniqueVisits(): array
    {
        $since = now()->subDay()->startOfHour();

        $rows = Visit::query()
            ->selectRaw("strftime('%Y-%m-%d %H', visited_at) as bucket, COUNT(DISTINCT ip) as cnt")
            ->where('visited_at', '>=', $since)
            ->groupBy('bucket')
            ->pluck('cnt', 'bucket');

        $labels = [];
        $values = [];
        for ($i = 0; $i < 24; $i++) {
            $hour = $since->copy()->addHours($i);
            $labels[] = $hour->format('H:00');
            $values[] = (int) ($rows[$hour->format('Y-m-d H')] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Top-N cities plus an "Other" bucket.
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    public function cityBreakdown(int $top = 8): array
    {
        $rows = Visit::query()
            ->select('city', DB::raw('COUNT(*) as cnt'))
            ->whereNotNull('city')
            ->groupBy('city')
            ->orderByDesc('cnt')
            ->get();

        $head = $rows->take($top);
        $tailTotal = (int) $rows->slice($top)->sum('cnt');

        $labels = $head->pluck('city')->all();
        $values = $head->pluck('cnt')->map(fn ($v) => (int) $v)->all();

        if ($tailTotal > 0) {
            $labels[] = 'Other';
            $values[] = $tailTotal;
        }

        return ['labels' => $labels, 'values' => $values];
    }
}
