<?php

namespace App\Services;

use App\Models\Thread;
use App\Models\ThreadRead;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Which threads a member has read, and where they left off.
 */
class ReadStateService
{
    /** Record that the member has now seen everything up to a post in this thread. */
    public function markRead(User $user, Thread $thread, ?int $lastPostId = null): void
    {
        $lastPostId ??= $thread->last_post_id;

        ThreadRead::updateOrCreate(
            ['user_id' => $user->id, 'thread_id' => $thread->id],
            ['last_read_post_id' => $lastPostId, 'read_at' => now()]
        );
    }

    /** Clear the mark, so the thread counts as unread again. */
    public function markUnread(User $user, Thread $thread): void
    {
        ThreadRead::where('user_id', $user->id)->where('thread_id', $thread->id)->delete();
    }

    /** thread_id => last read post id, for the threads on this page. */
    public function readsFor(User $user, Collection $threadIds): Collection
    {
        if ($threadIds->isEmpty()) {
            return collect();
        }

        return ThreadRead::where('user_id', $user->id)
            ->whereIn('thread_id', $threadIds->all())
            ->pluck('last_read_post_id', 'thread_id');
    }

    /**
     * Attach `is_unread` and `first_unread_post_id` to each thread so a view can
     * mark rows and link to the first post the member has not seen.
     */
    public function annotate(User $user, Collection $threads): Collection
    {
        $reads = $this->readsFor($user, $threads->pluck('id'));

        return $threads->each(function (Thread $thread) use ($reads) {
            $read = $reads[$thread->id] ?? null;
            $lastRead = $read ? (int) $read : null;

            $thread->is_unread = $thread->last_post_id !== null
                && ($lastRead === null || $thread->last_post_id > $lastRead);

            $thread->first_unread_post_id = $thread->is_unread ? $this->firstUnreadPostId($thread, $lastRead) : null;
        });
    }

    /** The first post after the member's mark, or the opening post for a thread they never opened. */
    public function firstUnreadPostId(Thread $thread, ?int $lastReadPostId): ?int
    {
        if (! $lastReadPostId) {
            return $thread->first_post_id;
        }

        $next = $thread->posts()
            ->where('id', '>', $lastReadPostId)
            ->where('message_state', 'visible')
            ->orderBy('position')
            ->value('id');

        return $next ?? $thread->last_post_id;
    }
}
