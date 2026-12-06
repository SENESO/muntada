<?php

namespace App\Services;

use App\Models\ContentReaction;
use App\Models\ConversationMessage;
use App\Models\Post;
use App\Models\ProfilePost;
use App\Models\ProfilePostComment;
use App\Models\Reaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReactionService
{
    public function __construct(protected AlertService $alerts) {}

    /**
     * Returns [currentReactionId|null, totalCount] after the toggle.
     */
    public function react(User $user, string $contentType, int $contentId, int $reactionId): array
    {
        $reaction = Reaction::where('active', true)->findOrFail($reactionId);
        [$content, $ownerId] = $this->resolveContent($contentType, $contentId);

        $existing = ContentReaction::where('content_type', $contentType)
            ->where('content_id', $contentId)
            ->where('user_id', $user->id)
            ->first();

        DB::transaction(function () use ($existing, $user, $contentType, $contentId, $reaction, $ownerId) {
            if ($existing && $existing->reaction_id === $reaction->id) {
                $existing->delete();
                $this->adjustOwnerScore($ownerId, -$reaction->score);

                return;
            }

            if ($existing) {
                $this->adjustOwnerScore($ownerId, -$existing->reaction->score + $reaction->score);
                $existing->update(['reaction_id' => $reaction->id]);

                return;
            }

            ContentReaction::create([
                'content_type' => $contentType,
                'content_id' => $contentId,
                'user_id' => $user->id,
                'reaction_id' => $reaction->id,
            ]);
            $this->adjustOwnerScore($ownerId, $reaction->score);

            $owner = User::find($ownerId);
            if ($owner) {
                $this->alerts->alert($owner, $user, $contentType, $contentId, 'reaction', [
                    'reaction' => $reaction->title,
                    'emoji' => $reaction->emoji,
                ]);
            }
        });

        $count = ContentReaction::where('content_type', $contentType)->where('content_id', $contentId)->count();
        match ($contentType) {
            'post' => Post::where('id', $contentId)->update(['reaction_count' => $count]),
            'profile_post' => ProfilePost::where('id', $contentId)->update(['reaction_count' => $count]),
            'profile_post_comment' => ProfilePostComment::where('id', $contentId)->update(['reaction_count' => $count]),
            default => null,
        };

        $current = ContentReaction::where('content_type', $contentType)
            ->where('content_id', $contentId)
            ->where('user_id', $user->id)
            ->value('reaction_id');

        return [$current, $count];
    }

    /** Remove every reaction on a piece of content, taking their score back off its author. */
    public function purge(string $contentType, int $contentId): void
    {
        $reactions = ContentReaction::where('content_type', $contentType)
            ->where('content_id', $contentId)
            ->with('reaction')
            ->get();

        if ($reactions->isEmpty()) {
            return;
        }

        [$content, $ownerId] = $this->resolveContent($contentType, $contentId);
        $total = (int) $reactions->sum(fn ($reaction) => $reaction->reaction->score ?? 0);

        ContentReaction::where('content_type', $contentType)->where('content_id', $contentId)->delete();

        if ($ownerId && $total !== 0) {
            $this->adjustOwnerScore($ownerId, -$total);
        }
    }

    protected function resolveContent(string $contentType, int $contentId): array
    {
        return match ($contentType) {
            'post' => ($post = Post::findOrFail($contentId)) && true ? [$post, $post->user_id] : null,
            'conversation_message' => ($message = ConversationMessage::findOrFail($contentId)) && true ? [$message, $message->user_id] : null,
            'profile_post' => ($profilePost = ProfilePost::findOrFail($contentId)) && true ? [$profilePost, $profilePost->user_id] : null,
            'profile_post_comment' => ($comment = ProfilePostComment::findOrFail($contentId)) && true ? [$comment, $comment->user_id] : null,
            default => abort(404),
        };
    }

    protected function adjustOwnerScore(int $ownerId, int $delta): void
    {
        User::where('id', $ownerId)->increment('reaction_score', $delta);
    }
}
