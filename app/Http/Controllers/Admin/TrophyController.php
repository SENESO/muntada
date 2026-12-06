<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Trophy;
use App\Services\TrophyService;
use Illuminate\Http\Request;

class TrophyController extends Controller
{
    public function index()
    {
        return view('admin.trophies.index', [
            'trophies' => Trophy::withCount('awards')->orderBy('min_messages')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $trophy = Trophy::create($this->validated($request));
        AdminLog::record('trophy.created', 'Created trophy «'.$trophy->title.'»', 'trophy', $trophy->id);

        return back()->with('success', 'Trophy created.');
    }

    public function update(Request $request, Trophy $trophy)
    {
        $trophy->update($this->validated($request));
        AdminLog::record('trophy.updated', 'Updated trophy «'.$trophy->title.'»', 'trophy', $trophy->id);

        return back()->with('success', 'Trophy saved.');
    }

    public function destroy(Trophy $trophy)
    {
        AdminLog::record('trophy.deleted', 'Deleted trophy «'.$trophy->title.'»', 'trophy', $trophy->id);
        $trophy->delete();

        return back()->with('success', 'Trophy deleted.');
    }

    public function run(TrophyService $trophies)
    {
        $count = $trophies->awardAll();
        AdminLog::record('trophy.run', "Ran trophy awards manually; {$count} award(s)");

        return back()->with('success', "Trophies awarded: {$count}.");
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'points' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'min_messages' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'min_reaction_score' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        return [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'points' => $data['points'] ?? 0,
            'min_messages' => $data['min_messages'] ?? 0,
            'min_reaction_score' => $data['min_reaction_score'] ?? 0,
            'is_enabled' => $request->boolean('is_enabled'),
        ];
    }
}
