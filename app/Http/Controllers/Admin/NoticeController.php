<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use Illuminate\Http\Request;

class NoticeController extends Controller
{
    public function index()
    {
        return view('admin.notices.index', ['notices' => Notice::orderBy('display_order')->get()]);
    }

    public function create()
    {
        return view('admin.notices.edit', ['notice' => new Notice()]);
    }

    public function store(Request $request)
    {
        Notice::create($this->validateNotice($request));

        return redirect()->route('admin.notices.index')->with('success', 'Notice created.');
    }

    public function edit(Notice $notice)
    {
        return view('admin.notices.edit', compact('notice'));
    }

    public function update(Request $request, Notice $notice)
    {
        $notice->update($this->validateNotice($request));

        return redirect()->route('admin.notices.index')->with('success', 'Notice updated.');
    }

    public function destroy(Notice $notice)
    {
        $notice->delete();

        return redirect()->route('admin.notices.index')->with('success', 'Notice deleted.');
    }

    protected function validateNotice(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
            'display_order' => ['required', 'integer', 'min:0'],
        ]) + ['active' => $request->boolean('active')];
    }
}
