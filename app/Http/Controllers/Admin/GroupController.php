<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserGroup;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    public function index()
    {
        return view('admin.groups.index', ['groups' => UserGroup::withCount('users')->get()]);
    }

    public function create()
    {
        return view('admin.groups.edit', ['group' => new UserGroup()]);
    }

    public function store(Request $request)
    {
        UserGroup::create($this->validateGroup($request));

        return redirect()->route('admin.groups.index')->with('success', 'Group created.');
    }

    public function edit(UserGroup $group)
    {
        return view('admin.groups.edit', compact('group'));
    }

    public function update(Request $request, UserGroup $group)
    {
        $group->update($this->validateGroup($request));

        return redirect()->route('admin.groups.index')->with('success', 'Group updated.');
    }

    public function destroy(UserGroup $group)
    {
        abort_if($group->id <= 4, 422, 'Built-in groups cannot be deleted.');
        $group->delete();

        return redirect()->route('admin.groups.index')->with('success', 'Group deleted.');
    }

    protected function validateGroup(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'user_title' => ['nullable', 'string', 'max:100'],
            'banner_text' => ['nullable', 'string', 'max:100'],
            'banner_class' => ['nullable', 'string', 'max:50'],
            'username_css' => ['nullable', 'string', 'max:150'],
            'display_style_priority' => ['required', 'integer', 'min:0', 'max:1000'],
        ]);
    }
}
