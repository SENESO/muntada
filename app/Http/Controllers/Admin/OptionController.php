<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Option;
use App\Support\OptionRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class OptionController extends Controller
{
    public function index()
    {
        return view('admin.options.index', [
            'options' => OptionRepository::DEFAULTS,
            'current' => collect(OptionRepository::DEFAULTS)->mapWithKeys(fn ($default, $key) => [$key => option($key)]),
        ]);
    }

    public function update(Request $request)
    {
        $input = $request->except(['_token', '_method']);
        $values = [];
        foreach (OptionRepository::DEFAULTS as $key => $default) {
            if (is_bool($default)) {
                $values[$key] = $request->boolean($key);
            } elseif (is_int($default)) {
                $values[$key] = (int) $request->input($key, $default);
            } else {
                $values[$key] = (string) $request->input($key, $default);
            }
        }
        Option::upsert(
            collect($values)->map(fn ($v, $k) => ['option_key' => $k, 'option_value' => json_encode($v), 'created_at' => now(), 'updated_at' => now()])->values()->all(),
            ['option_key'],
            ['option_value', 'updated_at']
        );
        Cache::forget('options:all');

        return back()->with('success', 'Options saved.');
    }
}
