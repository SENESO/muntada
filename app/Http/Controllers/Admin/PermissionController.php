<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Node;
use App\Models\NodePermissionEntry;
use App\Models\PermissionEntry;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\PermissionDefinitions;
use App\Services\PermissionService;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    public function index()
    {
        $entries = PermissionEntry::where('group_key', 'user_group')->get()->groupBy(['group_value', 'permission_id']);

        return view('admin.permissions.index', [
            'groups' => UserGroup::all(),
            'definitions' => PermissionDefinitions::all(),
            'entries' => $entries,
            'nodes' => Node::orderBy('display_order')->get(),
        ]);
    }

    public function updateGroup(Request $request, UserGroup $group)
    {
        $values = $request->input('permissions', []);
        $this->syncEntries('user_group', $group->id, $values);
        app(PermissionService::class)->flushCaches();

        return redirect()->route('admin.permissions.index')->with('success', "Permissions updated for {$group->title}.");
    }

    public function editUser(User $user)
    {
        return view('admin.permissions.user', [
            'member' => $user,
            'definitions' => PermissionDefinitions::all(),
            'entries' => PermissionEntry::where('group_key', 'user')->where('group_value', $user->id)->get()->keyBy('permission_id'),
        ]);
    }

    public function updateUser(Request $request, User $user)
    {
        $this->syncEntries('user', $user->id, $request->input('permissions', []));
        app(PermissionService::class)->flushCaches();

        return redirect()->route('admin.permissions.user', $user)->with('success', "Permissions updated for {$user->username}.");
    }

    public function editNode(Node $node)
    {
        return view('admin.permissions.node', [
            'node' => $node,
            'groups' => UserGroup::all(),
            'definitions' => PermissionDefinitions::all(),
            'entries' => NodePermissionEntry::where('node_id', $node->id)->get()->groupBy(['group_value', 'permission_id']),
        ]);
    }

    public function updateNode(Request $request, Node $node)
    {
        foreach ($request->input('permissions', []) as $groupId => $permissions) {
            foreach ($permissions as $permissionId => $value) {
                $definition = PermissionDefinitions::get($permissionId);
                if (! $definition || ! PermissionDefinitions::isNodeScoped($permissionId)) {
                    continue;
                }
                if ($value === 'inherit') {
                    NodePermissionEntry::where([
                        'node_id' => $node->id, 'permission_id' => $permissionId,
                        'group_key' => 'user_group', 'group_value' => $groupId,
                    ])->delete();
                    continue;
                }
                NodePermissionEntry::updateOrCreate(
                    ['node_id' => $node->id, 'permission_id' => $permissionId, 'group_key' => 'user_group', 'group_value' => $groupId],
                    [
                        'permission_value' => $definition['type'] === 'int' ? 'use_int' : $value,
                        'int_value' => $definition['type'] === 'int' ? (int) $value : null,
                    ]
                );
            }
        }
        app(PermissionService::class)->flushCaches();

        return redirect()->route('admin.permissions.node', $node)->with('success', "Permissions updated for {$node->title}.");
    }

    protected function syncEntries(string $groupKey, int $groupValue, array $values): void
    {
        foreach ($values as $permissionId => $value) {
            $definition = PermissionDefinitions::get($permissionId);
            if (! $definition) {
                continue;
            }
            $key = ['permission_id' => $permissionId, 'group_key' => $groupKey, 'group_value' => $groupValue];
            if ($value === 'unset') {
                PermissionEntry::where($key)->delete();
                continue;
            }
            PermissionEntry::updateOrCreate($key, [
                'permission_value' => $definition['type'] === 'int' ? 'use_int' : $value,
                'int_value' => $definition['type'] === 'int' ? (int) $value : null,
            ]);
        }
    }
}
