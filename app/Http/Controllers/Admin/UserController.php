<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('primaryGroup')
            ->when($request->input('q'), fn ($q, $search) => $q->where(fn ($q2) => $q2->where('username', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'groups' => UserGroup::orderBy('display_style_priority', 'desc')->get(),
        ]);
    }

    /** Batch update: activate, ban, group membership, or send an alert. */
    public function batch(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', 'in:activate,ban,unban,add_group,remove_group,alert'],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'group_id' => ['nullable', 'exists:user_groups,id'],
            'alert_text' => ['nullable', 'string', 'max:500'],
        ]);

        $users = User::whereIn('id', $validated['user_ids'])->get();
        $count = $users->count();

        foreach ($users as $user) {
            match ($validated['action']) {
                'activate' => $user->update(['user_state' => 'valid', 'email_verified_at' => $user->email_verified_at ?? now()]),
                'ban' => $this->banUser($user, 'Batch ban from the user list'),
                'unban' => $this->liftBan($user),
                'add_group' => $validated['group_id'] ? $user->groups()->syncWithoutDetaching([$validated['group_id']]) : null,
                'remove_group' => $validated['group_id'] ? $user->groups()->detach($validated['group_id']) : null,
                'alert' => filled($validated['alert_text'] ?? null)
                    ? \App\Models\Alert::create([
                        'user_id' => $user->id,
                        'from_user_id' => $request->user()->id,
                        'from_username' => $request->user()->username,
                        'content_type' => 'batch',
                        'content_id' => 0,
                        'action' => 'batch_alert',
                        'extra' => ['message' => $validated['alert_text']],
                    ])
                    : null,
            };
        }

        \App\Models\AdminLog::record('users.batch', "Batch action «{$validated['action']}» on {$count} member(s)");

        return back()->with('success', "Applied «{$validated['action']}» to {$count} member(s).");
    }

    protected function banUser(User $user, string $reason): void
    {
        if ($user->is_banned) {
            return;
        }
        $user->update(['is_banned' => true]);
        \App\Models\Ban::create(['user_id' => $user->id, 'banned_by_user_id' => auth()->id(), 'reason' => $reason]);
    }

    protected function liftBan(User $user): void
    {
        $user->update(['is_banned' => false]);
        $user->ban?->delete();
    }

    public function create()
    {
        return view('admin.users.edit', ['member' => new User(), 'groups' => UserGroup::all()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:2', 'max:30', 'regex:/^[A-Za-z0-9_]+$/', 'unique:users,username'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:8'],
            'user_state' => ['required', Rule::in(['valid', 'email_confirm', 'disabled'])],
            'is_admin' => ['nullable', 'boolean'],
            'is_staff' => ['nullable', 'boolean'],
            'primary_group_id' => ['required', 'exists:user_groups,id'],
            'secondary_groups' => ['nullable', 'array'],
            'secondary_groups.*' => ['exists:user_groups,id'],
        ]);

        $user = User::create($validated + [
            'is_admin' => $request->boolean('is_admin'),
            'is_staff' => $request->boolean('is_staff'),
            'email_verified_at' => now(),
        ]);
        $user->groups()->sync($request->input('secondary_groups', []));
        $user->forgetGroupIds();

        return redirect()->route('admin.users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', ['member' => $user->load('groups'), 'groups' => UserGroup::all()]);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:2', 'max:30', 'regex:/^[A-Za-z0-9_]+$/', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'min:8'],
            'user_state' => ['required', Rule::in(['valid', 'email_confirm', 'disabled'])],
            'primary_group_id' => ['required', 'exists:user_groups,id'],
            'secondary_groups' => ['nullable', 'array'],
            'secondary_groups.*' => ['exists:user_groups,id'],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }
        if (! $request->user()->is_admin || $user->id === $request->user()->id) {
            unset($validated['password']);
        }
        $validated['is_admin'] = $request->boolean('is_admin') && $request->user()->is_admin;
        $validated['is_staff'] = $request->boolean('is_staff');

        $user->update($validated);
        $user->groups()->sync($request->input('secondary_groups', []));
        $user->forgetGroupIds();

        return redirect()->route('admin.users.index')->with('success', 'User updated.');
    }
}
