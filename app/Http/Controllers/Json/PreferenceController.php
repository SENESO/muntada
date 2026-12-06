<?php

namespace App\Http\Controllers\Json;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    public function theme(Request $request)
    {
        $validated = $request->validate(['theme' => ['required', 'in:light,dark,system']]);
        $user = $request->user();
        if ($user) {
            $user->update([
                'alert_optouts' => array_merge($user->alert_optouts ?? [], ['theme' => $validated['theme']]),
            ]);
        }

        return response()->json(['theme' => $validated['theme']]);
    }
}
