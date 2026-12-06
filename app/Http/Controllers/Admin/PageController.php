<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function index()
    {
        return view('admin.pages.index', [
            'pages' => Page::ordered()->get(),
            'messageCount' => \App\Models\ContactMessage::where('handled', false)->count(),
        ]);
    }

    public function edit(Page $page)
    {
        return view('admin.pages.edit', compact('page'));
    }

    public function update(Request $request, Page $page)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['nullable', 'string', 'max:60000'],
            'section' => ['required', 'in:help,legal'],
            'position' => ['required', 'integer', 'min:0', 'max:999'],
            'in_help_index' => ['nullable', 'boolean'],
        ]);

        $page->update([
            'title' => $data['title'],
            'body' => $data['body'] ?? '',
            'section' => $data['section'],
            'position' => $data['position'],
            'in_help_index' => $request->boolean('in_help_index'),
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.pages.index')->with('success', $page->title.' saved.');
    }
}
