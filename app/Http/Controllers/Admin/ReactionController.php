<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reaction;
use Illuminate\Http\Request;

class ReactionController extends Controller
{
    public function index()
    {
        return view('admin.reactions.index', ['reactions' => Reaction::orderBy('display_order')->get()]);
    }

    public function create()
    {
        return view('admin.reactions.edit', ['reaction' => new Reaction()]);
    }

    public function store(Request $request)
    {
        Reaction::create($this->validateReaction($request));

        return redirect()->route('admin.reactions.index')->with('success', 'Reaction created.');
    }

    public function edit(Reaction $reaction)
    {
        return view('admin.reactions.edit', compact('reaction'));
    }

    public function update(Request $request, Reaction $reaction)
    {
        $reaction->update($this->validateReaction($request));

        return redirect()->route('admin.reactions.index')->with('success', 'Reaction updated.');
    }

    public function destroy(Reaction $reaction)
    {
        $reaction->delete();

        return redirect()->route('admin.reactions.index')->with('success', 'Reaction deleted.');
    }

    protected function validateReaction(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:50'],
            'emoji' => ['required', 'string', 'max:16'],
            'color' => ['required', 'string', 'max:9'],
            'score' => ['required', 'integer', 'min:-10', 'max:10'],
            'display_order' => ['required', 'integer', 'min:0'],
        ]) + ['active' => $request->boolean('active')];
    }
}
