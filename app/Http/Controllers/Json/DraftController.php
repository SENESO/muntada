<?php

namespace App\Http\Controllers\Json;

use App\Http\Controllers\Controller;
use App\Models\Draft;
use Illuminate\Http\Request;

class DraftController extends Controller
{
    public function show(Request $request)
    {
        $draft = Draft::where('user_id', $request->user()->id)
            ->where('content_type', $request->input('type'))
            ->where('content_key', $request->input('key'))
            ->first();

        return response()->json(['draft' => $draft]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:thread,post,conversation,conversation_message'],
            'key' => ['required', 'string', 'max:80'],
            'title' => ['nullable', 'string', 'max:150'],
            'message' => ['nullable', 'string', 'max:50000'],
        ]);

        if (trim((string) $validated['message']) === '') {
            Draft::where('user_id', $request->user()->id)
                ->where('content_type', $validated['type'])
                ->where('content_key', $validated['key'])
                ->delete();

            return response()->json(['saved' => false, 'deleted' => true]);
        }

        Draft::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'content_type' => $validated['type'],
                'content_key' => $validated['key'],
            ],
            [
                'title' => $validated['title'] ?? null,
                'message' => $validated['message'],
            ]
        );

        return response()->json(['saved' => true, 'time' => now()->format('H:i')]);
    }

    public function destroy(Request $request)
    {
        Draft::where('user_id', $request->user()->id)
            ->where('content_type', $request->input('type'))
            ->where('content_key', $request->input('key'))
            ->delete();

        return response()->json(['deleted' => true]);
    }
}
