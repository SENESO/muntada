<?php

namespace App\Http\Controllers;

use App\Models\Page;

class HelpController extends Controller
{
    public function index()
    {
        $pages = Page::ordered()->get();

        return view('help.index', [
            'guides' => $pages->where('section', 'help')->where('in_help_index', true)->values(),
            'policies' => $pages->where('section', 'legal')->where('in_help_index', true)->values(),
        ]);
    }

    public function show(string $page)
    {
        $row = Page::where('slug', $page)->first();
        abort_unless($row, 404);

        return view('help.show', [
            'page' => $row,
            'related' => Page::section($row->section)->where('id', '!=', $row->id)->ordered()->get(),
        ]);
    }
}
