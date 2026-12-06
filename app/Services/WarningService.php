<?php

namespace App\Services;

use App\Models\Ban;
use App\Models\User;
use App\Models\Warning;
use App\Support\OptionRepository;
use Illuminate\Support\Facades\DB;

class WarningService
{
    public function __construct(
        protected AlertService $alerts,
        protected OptionRepository $options,
    ) {}

    public function warn(User $moderator, User $target, array $data): Warning
    {
        $warning = DB::transaction(function () use ($moderator, $target, $data) {
            $warning = Warning::create([
                'user_id' => $target->id,
                'warned_by_user_id' => $moderator->id,
                'warning_definition_id' => $data['warning_definition_id'] ?? null,
                'title' => $data['title'],
                'points' => (int) ($data['points'] ?? 0),
                'content_type' => $data['content_type'] ?? null,
                'content_id' => $data['content_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'expires_at' => ! empty($data['expiry_days']) ? now()->addDays((int) $data['expiry_days']) : null,
            ]);

            $this->refreshPoints($target);

            return $warning;
        });

        $this->alerts->alert($target, $moderator, 'warning', $warning->id, 'warning', [
            'title' => $warning->title,
            'points' => $warning->points,
        ]);

        return $warning;
    }

    public function refreshPoints(User $user): void
    {
        // Lazily expire warnings whose time has run out.
        Warning::where('expires_at', '<=', now())->where('is_expired', false)->update(['is_expired' => true]);

        $points = Warning::where('user_id', $user->id)->where('is_expired', false)->sum('points');
        $user->update(['warning_points' => $points]);

        $threshold = (int) $this->options->get('warningBanPoints');
        if ($threshold > 0 && $points >= $threshold && ! $user->is_banned) {
            Ban::create([
                'user_id' => $user->id,
                'reason' => 'Automatic ban: warning points threshold reached.',
                'triggered' => true,
            ]);
            $user->update(['is_banned' => true]);
        }
    }
}
