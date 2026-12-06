<?php

namespace App\Console\Commands;

use App\Models\Ban;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireBans extends Command
{
    protected $signature = 'forum:expire-bans';

    protected $description = 'Lift temporary bans whose end date has passed';

    public function handle(): int
    {
        $expired = Ban::whereNotNull('end_at')->where('end_at', '<=', now())->get();

        foreach ($expired as $ban) {
            DB::transaction(function () use ($ban) {
                DB::table('users')->where('id', $ban->user_id)->update(['is_banned' => false]);
                $ban->delete();
            });
        }

        $this->info("Lifted {$expired->count()} expired ban(s).");

        return self::SUCCESS;
    }
}
