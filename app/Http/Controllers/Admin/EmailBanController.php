<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailBan;
use Illuminate\Http\Request;

class EmailBanController extends Controller
{
    public function index()
    {
        return view('admin.email-bans.index', ['bans' => EmailBan::latest()->paginate(30)]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pattern' => ['required', 'string', 'max:150'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        EmailBan::create($validated);

        return back()->with('success', 'Email ban added.');
    }

    public function destroy(EmailBan $emailBan)
    {
        $emailBan->delete();

        return back()->with('success', 'Email ban removed.');
    }
}
