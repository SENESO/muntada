<?php

namespace App\Http\Controllers\Mod;

use App\Http\Controllers\Controller;
use App\Models\ModLog;

class ModLogController extends Controller
{
    public function index()
    {
        abort_unless(user_perm('viewModLog') || auth()->user()?->is_admin, 403);

        return view('mod.log', [
            'entries' => ModLog::latest()->paginate(40),
        ]);
    }
}
