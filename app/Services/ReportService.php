<?php

namespace App\Services;

use App\Models\Post;
use App\Models\Report;
use App\Models\User;

class ReportService
{
    /**
     * Reports funnel into a single open report per piece of content; a second
     * report on the same content appends a comment instead of duplicating.
     */
    public function report(User $reporter, string $contentType, int $contentId, string $message): Report
    {
        [$ownerId, $ownerName] = $this->resolveContentUser($contentType, $contentId);

        $report = Report::firstOrCreate(
            ['content_type' => $contentType, 'content_id' => $contentId, 'report_state' => 'open'],
            [
                'content_user_id' => $ownerId,
                'content_username' => $ownerName,
                'comment_count' => 0,
                'last_update_at' => now(),
            ]
        );

        $report->comments()->create([
            'user_id' => $reporter->id,
            'username' => $reporter->username,
            'message' => $message,
        ]);
        $report->update(['comment_count' => $report->comments()->count(), 'last_update_at' => now()]);

        return $report;
    }

    public function changeState(Report $report, string $state, ?User $assigned = null): void
    {
        $report->update([
            'report_state' => $state,
            'assigned_user_id' => $assigned?->id ?? $report->assigned_user_id,
            'last_update_at' => now(),
        ]);
    }

    protected function resolveContentUser(string $contentType, int $contentId): array
    {
        return match ($contentType) {
            'post' => ($p = Post::with('user')->findOrFail($contentId)) && true ? [$p->user_id, $p->username] : null,
            'user' => ($u = User::findOrFail($contentId)) && true ? [$u->id, $u->username] : null,
            'conversation_message' => ($m = \App\Models\ConversationMessage::findOrFail($contentId)) && true ? [$m->user_id, $m->username] : null,
            'profile_post' => ($m = \App\Models\ProfilePost::findOrFail($contentId)) && true ? [$m->user_id, $m->username] : null,
            'profile_post_comment' => ($m = \App\Models\ProfilePostComment::findOrFail($contentId)) && true ? [$m->user_id, $m->username] : null,
            default => abort(404),
        };
    }
}
