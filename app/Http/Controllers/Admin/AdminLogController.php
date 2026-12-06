<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use Illuminate\Http\Request;

class AdminLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AdminLog::query()
            ->when($request->input('q'), fn ($q, $search) => $q->where(fn ($q2) => $q2->where('description', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%")))
            ->latest()
            ->paginate(40)
            ->withQueryString();

        return view('admin.logs.index', compact('logs'));
    }
}
