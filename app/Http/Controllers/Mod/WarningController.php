<?php

namespace App\Http\Controllers\Mod;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WarningDefinition;
use App\Services\WarningService;
use Illuminate\Http\Request;

class WarningController extends Controller
{
    public function __construct(protected WarningService $warnings) {}

    public function warn(Request $request, User $user)
    {
        abort_unless(user_perm('warn'), 403);
        abort_if($user->is_admin, 403, 'Administrators cannot be warned.');

        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'warning_definition_id' => ['nullable', 'integer', 'exists:warning_definitions,id'],
                'title' => ['required', 'string', 'max:100'],
                'points' => ['required', 'integer', 'min:0', 'max:100'],
                'expiry_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
                'notes' => ['nullable', 'string', 'max:2000'],
                'content_type' => ['nullable', 'string', 'max:40'],
                'content_id' => ['nullable', 'integer'],
            ]);

            if (! empty($validated['warning_definition_id'])) {
                $definition = WarningDefinition::find($validated['warning_definition_id']);
                $validated['title'] = $definition->title;
                $validated['expiry_days'] = $definition->expiry_days;
            }

            $this->warnings->warn($request->user(), $user, $validated);

            return redirect()->route('members.show', ['user' => $user->id, 'slug' => $user->username])
                ->with('success', $user->username.' has been warned.');
        }

        return view('mod.warn', [
            'member' => $user,
            'definitions' => WarningDefinition::where('is_enabled', true)->get(),
            'postId' => $request->integer('post') ?: null,
        ]);
    }

    public function index(User $user)
    {
        $viewer = auth()->user();
        $canSeeAll = user_perm('warn') || $viewer->is_admin;
        abort_unless($canSeeAll || ($viewer->id === $user->id && user_perm('viewOwnWarnings')), 403);

        $this->warnings->refreshPoints($user);

        return view('mod.warnings', [
            'member' => $user,
            'warnings' => $user->warnings()->with('warnedBy')->latest()->get(),
            'canSeeNotes' => $canSeeAll,
        ]);
    }
}
