<?php

namespace App\Http\Controllers\Json;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function count(Request $request)
    {
        $count = Alert::where('user_id', $request->user()->id)->whereNull('read_at')->count();
        $latest = Alert::where('user_id', $request->user()->id)->whereNull('read_at')
            ->with('from')
            ->latest()
            ->limit(8)
            ->get();

        return response()->json([
            'count' => $count,
            'latest' => $latest->map(fn ($a) => [
                'id' => $a->id,
                'text' => app(\App\Http\Controllers\AccountAlertController::class)->describe($a),
                'url' => app(\App\Http\Controllers\AccountAlertController::class)->url($a),
            ]),
        ]);
    }
}
