<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Option;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class StyleController extends Controller
{
    public function index()
    {
        return view('admin.style.index', [
            'accent' => option('accentColor'),
            'width' => (int) option('styleContentWidth'),
            'radius' => (int) option('styleCornerRadius'),
            'headingWeight' => (int) option('styleHeadingWeight'),
            'theme' => option('defaultTheme'),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'accentColor' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'styleContentWidth' => ['required', 'integer', 'min:720', 'max:1600'],
            'styleCornerRadius' => ['required', 'integer', 'min:0', 'max:32'],
            'styleHeadingWeight' => ['required', 'integer', 'min:400', 'max:800'],
            'defaultTheme' => ['required', 'in:system,light,dark'],
        ]);

        Option::put('accentColor', $validated['accentColor']);
        Option::put('styleContentWidth', (int) $validated['styleContentWidth']);
        Option::put('styleCornerRadius', (int) $validated['styleCornerRadius']);
        Option::put('styleHeadingWeight', (int) $validated['styleHeadingWeight']);
        Option::put('defaultTheme', $validated['defaultTheme']);
        Cache::forget('options:all');

        AdminLog::record('style.updated', 'Updated style properties');

        return back()->with('success', 'Style properties saved.');
    }
}
