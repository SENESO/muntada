<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Promotion;
use App\Models\UserGroup;
use App\Services\PromotionService;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    public function index()
    {
        return view('admin.promotions.index', [
            'promotions' => Promotion::with('fromGroup', 'toGroup')->orderBy('title')->get(),
            'groups' => UserGroup::orderBy('display_style_priority', 'desc')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.promotions.edit', [
            'promotion' => new Promotion(),
            'groups' => UserGroup::orderBy('display_style_priority', 'desc')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $promotion = Promotion::create($this->validated($request));
        AdminLog::record('promotion.created', 'Created promotion «'.$promotion->title.'»', 'promotion', $promotion->id);

        return redirect()->route('admin.promotions.index')->with('success', 'Promotion created.');
    }

    public function edit(Promotion $promotion)
    {
        return view('admin.promotions.edit', [
            'promotion' => $promotion,
            'groups' => UserGroup::orderBy('display_style_priority', 'desc')->get(),
        ]);
    }

    public function update(Request $request, Promotion $promotion)
    {
        $promotion->update($this->validated($request));
        AdminLog::record('promotion.updated', 'Updated promotion «'.$promotion->title.'»', 'promotion', $promotion->id);

        return redirect()->route('admin.promotions.index')->with('success', 'Promotion saved.');
    }

    public function destroy(Promotion $promotion)
    {
        AdminLog::record('promotion.deleted', 'Deleted promotion «'.$promotion->title.'»', 'promotion', $promotion->id);
        $promotion->delete();

        return back()->with('success', 'Promotion deleted.');
    }

    public function run(PromotionService $promotions)
    {
        $count = $promotions->applyAll();
        AdminLog::record('promotion.run', "Ran promotions manually; {$count} member(s) moved");

        return back()->with('success', "Promotions applied. {$count} member(s) moved.");
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'from_group_id' => ['nullable', 'exists:user_groups,id'],
            'to_group_id' => ['required', 'exists:user_groups,id', 'different:from_group_id'],
            'min_messages' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'min_reaction_score' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'min_days_registered' => ['nullable', 'integer', 'min:0', 'max:3650'],
        ]);

        return [
            'title' => $data['title'],
            'is_enabled' => $request->boolean('is_enabled'),
            'from_group_id' => $data['from_group_id'] ?? null,
            'to_group_id' => $data['to_group_id'],
            'min_messages' => $data['min_messages'] ?? 0,
            'min_reaction_score' => $data['min_reaction_score'] ?? 0,
            'min_days_registered' => $data['min_days_registered'] ?? 0,
            'require_no_warnings' => $request->boolean('require_no_warnings'),
        ];
    }
}
