<?php

namespace App\Http\Controllers\Mod;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;

class ReportCenterController extends Controller
{
    public function index()
    {
        abort_unless(user_perm('viewReportCenter'), 403);

        return view('mod.reports', [
            'open' => Report::whereIn('report_state', ['open', 'assigned'])->with('assignedTo')->latest('last_update_at')->get(),
            'closed' => Report::whereIn('report_state', ['resolved', 'rejected'])->latest('last_update_at')->limit(20)->get(),
        ]);
    }

    public function show(Report $report)
    {
        abort_unless(user_perm('viewReportCenter'), 403);

        return view('mod.report-show', [
            'report' => $report->load(['comments', 'assignedTo']),
        ]);
    }

    public function comment(Request $request, Report $report)
    {
        abort_unless(user_perm('viewReportCenter'), 403);

        $validated = $request->validate(['message' => ['required', 'string', 'max:2000']]);

        $report->comments()->create([
            'user_id' => $request->user()->id,
            'username' => $request->user()->username,
            'message' => $validated['message'],
        ]);
        $report->update(['comment_count' => $report->comments()->count(), 'last_update_at' => now()]);

        return back()->with('success', 'Comment added.');
    }

    public function changeState(Request $request, Report $report)
    {
        abort_unless(user_perm('viewReportCenter'), 403);

        $validated = $request->validate(['state' => ['required', 'in:open,assigned,resolved,rejected']]);

        $report->update([
            'report_state' => $validated['state'],
            'assigned_user_id' => $validated['state'] === 'assigned' ? $request->user()->id : $report->assigned_user_id,
            'last_update_at' => now(),
        ]);

        return back()->with('success', 'Report updated.');
    }
}
