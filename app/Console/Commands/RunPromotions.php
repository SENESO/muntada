<?php

namespace App\Console\Commands;

use App\Services\PromotionService;
use Illuminate\Console\Command;

class RunPromotions extends Command
{
    protected $signature = 'forum:promote';

    protected $description = 'Apply user group promotions to every member who now meets the criteria';

    public function handle(PromotionService $promotions): int
    {
        $count = $promotions->applyAll();
        $this->info("Promoted {$count} member(s).");

        return self::SUCCESS;
    }
}
