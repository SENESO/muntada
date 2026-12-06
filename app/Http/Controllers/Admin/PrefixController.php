<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ThreadPrefix;
use Illuminate\Http\Request;

class PrefixController extends Controller
{
    public function index()
    {
        return view('admin.prefixes.index', ['prefixes' => ThreadPrefix::orderBy('display_order')->get()]);
    }

    public function create()
    {
        return view('admin.prefixes.edit', ['prefix' => new ThreadPrefix()]);
    }

    public function store(Request $request)
    {
        ThreadPrefix::create($request->validate([
            'title' => ['required', 'string', 'max:100'],
            'css_class' => ['required', 'string', 'max:80'],
            'display_order' => ['required', 'integer', 'min:0'],
        ]));

        return redirect()->route('admin.prefixes.index')->with('success', 'Prefix created.');
    }

    public function edit(ThreadPrefix $prefix)
    {
        return view('admin.prefixes.edit', compact('prefix'));
    }

    public function update(Request $request, ThreadPrefix $prefix)
    {
        $prefix->update($request->validate([
            'title' => ['required', 'string', 'max:100'],
            'css_class' => ['required', 'string', 'max:80'],
            'display_order' => ['required', 'integer', 'min:0'],
        ]));

        return redirect()->route('admin.prefixes.index')->with('success', 'Prefix updated.');
    }

    public function destroy(ThreadPrefix $prefix)
    {
        $prefix->delete();

        return redirect()->route('admin.prefixes.index')->with('success', 'Prefix deleted.');
    }
}
