<?php

namespace App\Http\Controllers;

use App\Stats\VisitStats;
use Illuminate\Contracts\View\View;

class StatsController extends Controller
{
    public function index(VisitStats $stats): View
    {
        return view('stats.index', [
            'totals' => $stats->totals(),
            'hourly' => $stats->hourlyUniqueVisits(),
            'cities' => $stats->cityBreakdown(),
        ]);
    }
}
