<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailyStat;

class StatsController extends Controller
{
    public function index()
    {
        $days = DailyStat::where('stat_date', '>=', now()->subDays(30)->toDateString())
            ->orderBy('stat_date')
            ->get()
            ->keyBy('stat_date');

        $series = [];
        foreach (range(29, 0) as $i) {
            $date = now()->subDays($i)->toDateString();
            $series[$date] = $days[$date]->counters ?? [];
        }

        return view('admin.stats.index', ['series' => $series]);
    }
}
