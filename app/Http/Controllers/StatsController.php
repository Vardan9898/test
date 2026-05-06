<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    public function index(): View
    {
        return view('stats.index', [
            'hourly' => $this->hourlyUniqueVisits(),
            'cities' => $this->cityBreakdown(),
            'totals' => [
                'all_time' => Visit::count(),
                'last_24h' => Visit::where('visited_at', '>=', now()->subDay())->count(),
                'unique_ips_24h' => Visit::where('visited_at', '>=', now()->subDay())
                    ->distinct('ip')->count('ip'),
            ],
        ]);
    }

    /**
     * Возвращает 24 точки — по одной на каждый час из последних суток,
     * включая нулевые. Это удобнее, чем пропускать пустые часы:
     * график должен показывать провалы.
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    private function hourlyUniqueVisits(): array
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
            $key = $hour->format('Y-m-d H');
            $labels[] = $hour->format('H:00');
            $values[] = (int) ($rows[$key] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Топ-8 городов плюс агрегат "Other".
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    private function cityBreakdown(): array
    {
        $rows = Visit::query()
            ->select('city', DB::raw('COUNT(*) as cnt'))
            ->whereNotNull('city')
            ->groupBy('city')
            ->orderByDesc('cnt')
            ->get();

        $top = $rows->take(8);
        $otherCount = (int) $rows->slice(8)->sum('cnt');

        $labels = $top->pluck('city')->all();
        $values = $top->pluck('cnt')->map(fn ($v) => (int) $v)->all();

        if ($otherCount > 0) {
            $labels[] = 'Other';
            $values[] = $otherCount;
        }

        return ['labels' => $labels, 'values' => $values];
    }
}
