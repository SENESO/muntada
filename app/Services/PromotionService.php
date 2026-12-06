<?php

namespace App\Services;

use App\Models\AdminLog;
use App\Models\Promotion;
use App\Models\User;

class PromotionService
{
    /** Applies every enabled promotion and returns how many members moved. */
    public function applyAll(): int
    {
        $applied = 0;

        foreach (Promotion::where('is_enabled', true)->orderBy('id')->get() as $promotion) {
            $applied += $this->apply($promotion);
        }

        return $applied;
    }

    public function apply(Promotion $promotion): int
    {
        $moved = 0;

        User::query()
            ->where('user_state', 'valid')
            ->when($promotion->from_group_id, fn ($q) => $q->where('primary_group_id', $promotion->from_group_id))
            ->where('primary_group_id', '!=', $promotion->to_group_id)
            ->chunkById(200, function ($users) use ($promotion, &$moved) {
                foreach ($users as $user) {
                    if (! $promotion->matches($user)) {
                        continue;
                    }

                    $from = $user->primary_group_id;
                    $user->update(['primary_group_id' => $promotion->to_group_id]);
                    $promotion->increment('applied_count');
                    $moved++;

                    AdminLog::record(
                        'promotion.applied',
                        "Promotion «{$promotion->title}» moved {$user->username} from group {$from} to {$promotion->to_group_id}",
                        'user',
                        $user->id
                    );
                }
            });

        return $moved;
    }
}
