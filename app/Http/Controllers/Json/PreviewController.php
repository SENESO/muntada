<?php

namespace App\Http\Controllers\Json;

use App\Http\Controllers\Controller;
use App\Services\BbCodeParser;
use Illuminate\Http\Request;

class PreviewController extends Controller
{
    public function show(Request $request, BbCodeParser $parser)
    {
        $validated = $request->validate(['message' => ['required', 'string', 'max:50000']]);

        return response()->json(['html' => $parser->render($validated['message'])]);
    }
}
