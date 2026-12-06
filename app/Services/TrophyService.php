<?php

namespace App\Services;

use App\Models\Trophy;
use App\Models\TrophyAward;
use App\Models\User;

class TrophyService
{
    /** Awards every trophy each member has earned but does not hold yet. */
    public function awardAll(): int
    {
        $awarded = 0;

        foreach (Trophy::where('is_enabled', true)->get() as $trophy) {
            User::query()
                ->where('user_state', 'valid')
                ->where('message_count', '>=', $trophy->min_messages)
                ->where('reaction_score', '>=', $trophy->min_reaction_score)
                ->chunkById(200, function ($users) use ($trophy, &$awarded) {
                    foreach ($users as $user) {
                        $exists = TrophyAward::where('trophy_id', $trophy->id)->where('user_id', $user->id)->exists();
                        if ($exists) {
                            continue;
                        }
                        TrophyAward::create([
                            'trophy_id' => $trophy->id,
                            'user_id' => $user->id,
                            'awarded_at' => now(),
                        ]);
                        $awarded++;
                    }
                });
        }

        return $awarded;
    }
}
