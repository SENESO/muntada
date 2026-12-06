<?php

namespace App\Console\Commands;

use App\Services\TrophyService;
use Illuminate\Console\Command;

class AwardTrophies extends Command
{
    protected $signature = 'forum:trophies';

    protected $description = 'Award trophies to every member who has earned them';

    public function handle(TrophyService $trophies): int
    {
        $count = $trophies->awardAll();
        $this->info("Awarded {$count} trophy award(s).");

        return self::SUCCESS;
    }
}
