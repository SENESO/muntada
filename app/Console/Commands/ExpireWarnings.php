<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Warning;
use App\Services\WarningService;
use Illuminate\Console\Command;

class ExpireWarnings extends Command
{
    protected $signature = 'forum:expire-warnings';

    protected $description = 'Expire warning points that have reached their end date and refresh the affected members';

    public function handle(WarningService $warnings): int
    {
        $userIds = Warning::where('expires_at', '<=', now())
            ->where('is_expired', false)
            ->distinct()
            ->pluck('user_id');

        foreach (User::whereIn('id', $userIds)->get() as $user) {
            $warnings->refreshPoints($user);
        }

        $this->info("Refreshed warning points for {$userIds->count()} member(s).");

        return self::SUCCESS;
    }
}
