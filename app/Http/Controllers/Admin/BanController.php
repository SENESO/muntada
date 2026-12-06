<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ban;
use App\Models\User;

class BanController extends Controller
{
    public function index()
    {
        return view('admin.bans.index', [
            'bans' => Ban::with('user')->latest()->paginate(30),
        ]);
    }
}
