<?php

namespace App\Services;

use App\Models\Node;
use App\Models\NodePermissionEntry;
use App\Models\PermissionEntry;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class PermissionService
{
    /**
     * Effective global value for a permission: true/false for flags, int for ints.
     * User-level entries override group entries. "never" beats everything.
     */
    public function globalValue(?User $user, string $permissionId): bool|int
    {
        $definition = PermissionDefinitions::get($permissionId);
        abort_unless($definition, 404, "Unknown permission: {$permissionId}");

        $groupIds = $this->groupIdsFor($user);
        $cacheKey = 'perm:g:'.md5(json_encode([$groupIds, $user?->id]));

        $set = Cache::remember($cacheKey, 3600, fn () => $this->buildGlobalSet($groupIds, $user?->id));

        return $set[$permissionId] ?? $definition['default'];
    }

    /**
     * Effective node-scoped value, walking the node tree upward until a
     * non-inherit entry is found, falling back to the global value.
     */
    public function nodeValue(?User $user, Node $node, string $permissionId): bool|int
    {
        $definition = PermissionDefinitions::get($permissionId);
        abort_unless($definition, 404, "Unknown permission: {$permissionId}");

        $groupIds = $this->groupIdsFor($user);
        $userId = $user?->id;

        $chain = [];
        $cursor = $node;
        while ($cursor) {
            $chain[] = $cursor->id;
            $cursor = $cursor->parent;
        }

        foreach ($chain as $nodeId) {
            $entries = NodePermissionEntry::where('node_id', $nodeId)
                ->where('permission_id', $permissionId)
                ->where(function ($q) use ($groupIds, $userId) {
                    $q->where(function ($q2) use ($groupIds) {
                        $q2->where('group_key', 'user_group')->whereIn('group_value', $groupIds);
                    });
                    if ($userId) {
                        $q->orWhere(fn ($q2) => $q2->where('group_key', 'user')->where('group_value', $userId));
                    }
                })
                ->get()
                ->filter(fn ($e) => $e->permission_value !== 'inherit');

            if ($entries->isNotEmpty()) {
                return $this->resolveEntries($entries, $definition, $userId);
            }
        }

        if ($permissionId === 'viewNode' && $node->private_node) {
            // Private nodes are invisible without an explicit allow on the node itself.
            return false;
        }

        return $this->globalValue($user, $permissionId);
    }

    public function flushCaches(): void
    {
        Cache::flush();
    }

    protected function buildGlobalSet(array $groupIds, ?int $userId): array
    {
        $entries = PermissionEntry::where(function ($q) use ($groupIds, $userId) {
            $q->where(fn ($q2) => $q2->where('group_key', 'user_group')->whereIn('group_value', $groupIds));
            if ($userId) {
                $q->orWhere(fn ($q2) => $q2->where('group_key', 'user')->where('group_value', $userId));
            }
        })->get()->groupBy('permission_id');

        $set = [];
        foreach (PermissionDefinitions::all() as $group) {
            foreach ($group['permissions'] as $id => $definition) {
                $set[$id] = $definition['default'];
                if (isset($entries[$id])) {
                    $set[$id] = $this->resolveEntries(collect($entries[$id]), $definition, $userId);
                }
            }
        }

        return $set;
    }

    protected function resolveEntries($entries, array $definition, ?int $userId): bool|int
    {
        $userEntry = $userId ? $entries->firstWhere('group_key', 'user') : null;
        if ($userEntry) {
            return $this->entryValue($userEntry, $definition);
        }

        if ($entries->contains('permission_value', 'never')) {
            return $definition['type'] === 'int' ? 0 : false;
        }

        if ($definition['type'] === 'int') {
            $values = $entries->where('permission_value', 'use_int')->pluck('int_value');

            return $values->isNotEmpty() ? (int) $values->max() : (int) $definition['default'];
        }

        if ($entries->contains('permission_value', 'allow')) {
            return true;
        }

        if ($entries->contains('permission_value', 'deny')) {
            return false;
        }

        return $definition['default'];
    }

    protected function entryValue($entry, array $definition): bool|int
    {
        return match ($entry->permission_value) {
            'allow' => $definition['type'] === 'int' ? (int) $definition['default'] : true,
            'deny', 'never' => $definition['type'] === 'int' ? 0 : false,
            'use_int' => (int) $entry->int_value,
            default => $definition['default'],
        };
    }

    protected function groupIdsFor(?User $user): array
    {
        if (! $user) {
            return [1]; // Guests group, seeded with id 1
        }

        $ids = $user->groupIds();
        sort($ids);

        return $ids;
    }
}
