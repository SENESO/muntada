<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\User;

class AlertService
{
    /**
     * Sends an in-app alert. Repeated unread alerts for the same content and
     * action are folded into one refreshed entry, the way users expect.
     */
    public function alert(User $recipient, ?User $from, string $contentType, int $contentId, string $action, array $extra = []): ?Alert
    {
        if ($from && $from->id === $recipient->id) {
            return null;
        }

        $optouts = $recipient->alert_optouts ?? [];
        if (in_array($contentType, $optouts) || in_array("{$contentType}_{$action}", $optouts)) {
            return null;
        }

        $existing = Alert::where('user_id', $recipient->id)
            ->where('content_type', $contentType)
            ->where('content_id', $contentId)
            ->where('action', $action)
            ->whereNull('read_at')
            ->first();

        if ($existing) {
            $existing->update([
                'from_user_id' => $from?->id,
                'from_username' => $from?->username,
                'extra' => $extra,
                'created_at' => now(),
            ]);

            return $existing;
        }

        return Alert::create([
            'user_id' => $recipient->id,
            'from_user_id' => $from?->id,
            'from_username' => $from?->username,
            'content_type' => $contentType,
            'content_id' => $contentId,
            'action' => $action,
            'extra' => $extra,
        ]);
    }

    public function markAllRead(User $user): void
    {
        Alert::where('user_id', $user->id)->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function unreadCount(User $user): int
    {
        return Alert::where('user_id', $user->id)->whereNull('read_at')->count();
    }
}
