<?php

namespace App\Services;

use App\Models\DailyStat;
use App\Models\ModLog;
use App\Models\Node;
use App\Models\Post;
use App\Models\Thread;
use App\Models\ThreadRedirect;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ModerationService
{
    public function __construct(
        protected ThreadService $threads,
        protected AlertService $alerts,
    ) {}

    public function setThreadState(User $moderator, Thread $thread, string $state, string $reason = ''): void
    {
        $before = $thread->discussion_state;
        DB::transaction(function () use ($thread, $state, $moderator, $before, $reason) {
            $thread->update(['discussion_state' => $state]);
            Post::where('thread_id', $thread->id)->where('message_state', $before)->update(['message_state' => $state]);
            $this->threads->recountThread($thread);
            $this->threads->recountNode($thread->node);
            $this->log($moderator, $state === 'visible' ? 'thread_approve' : ($state === 'deleted' ? 'thread_soft_delete' : 'thread_moderate'), 'thread', $thread->id, "Thread \"{$thread->title}\" {$before} → {$state}".($reason ? " ({$reason})" : ''));
        });

        if ($state === 'visible' && $before === 'moderated' && $thread->user) {
            $this->alerts->alert($thread->user, $moderator, 'thread', $thread->id, 'approved', [
                'thread_title' => $thread->title,
            ]);
        }
    }

    public function setPostState(User $moderator, Post $post, string $state, string $reason = ''): void
    {
        DB::transaction(function () use ($post, $state, $moderator, $reason) {
            $before = $post->message_state;
            $post->update(['message_state' => $state]);
            $this->threads->recountThread($post->thread);
            $this->threads->recountNode($post->thread->node);
            $this->threads->recountUser($post->user);
            $this->log($moderator, $state === 'visible' ? 'post_approve' : ($state === 'deleted' ? 'post_soft_delete' : 'post_moderate'), 'post', $post->id, "Post #{$post->id} {$before} → {$state}".($reason ? " ({$reason})" : ''));
        });

        if ($state === 'visible' && $post->user) {
            $this->alerts->alert($post->user, $moderator, 'post', $post->id, 'approved', [
                'thread_title' => $post->thread->title,
            ]);
        }
    }

    public function hardDeleteThread(User $moderator, Thread $thread): void
    {
        DB::transaction(function () use ($thread, $moderator) {
            $node = $thread->node;
            $this->log($moderator, 'thread_hard_delete', 'thread', $thread->id, "Thread \"{$thread->title}\" permanently removed");
            $thread->delete();
            $this->threads->recountNode($node);
        });
    }

    public function hardDeletePost(User $moderator, Post $post): void
    {
        DB::transaction(function () use ($post, $moderator) {
            $thread = $post->thread;
            $isFirst = $post->position === 0;
            $this->log($moderator, 'post_hard_delete', 'post', $post->id, "Post #{$post->id} permanently removed");
            $post->delete();
            if ($isFirst) {
                $node = $thread->node;
                $thread->delete();
                $this->threads->recountNode($node);
            } else {
                $this->threads->recountThread($thread);
                $this->threads->recountNode($thread->node);
                $this->threads->recountUser($post->user);
            }
        });
    }

    public function setLocked(User $moderator, Thread $thread, bool $locked): void
    {
        $thread->update(['discussion_open' => ! $locked]);
        $this->log($moderator, $locked ? 'thread_lock' : 'thread_unlock', 'thread', $thread->id, "Thread \"{$thread->title}\" ".($locked ? 'locked' : 'unlocked'));
    }

    public function setSticky(User $moderator, Thread $thread, bool $sticky): void
    {
        $thread->update(['sticky' => $sticky]);
        $this->log($moderator, $sticky ? 'thread_stick' : 'thread_unstick', 'thread', $thread->id, "Thread \"{$thread->title}\" ".($sticky ? 'pinned' : 'unpinned'));
    }

    public function moveThread(User $moderator, Thread $thread, Node $destination, bool $leaveRedirect = false): void
    {
        DB::transaction(function () use ($thread, $destination, $leaveRedirect, $moderator) {
            $source = $thread->node;
            $thread->update(['node_id' => $destination->id]);
            if ($leaveRedirect && $source->id !== $destination->id) {
                ThreadRedirect::create([
                    'thread_id' => $thread->id,
                    'node_id' => $source->id,
                    'expires_at' => now()->addDays(30),
                ]);
            }
            $this->threads->recountNode($source);
            $this->threads->recountNode($destination);
            $this->log($moderator, 'thread_move', 'thread', $thread->id, "Thread \"{$thread->title}\" moved from \"{$source->title}\" to \"{$destination->title}\"");
        });
    }

    public function mergeThreads(User $moderator, Thread $source, Thread $target): void
    {
        DB::transaction(function () use ($source, $target, $moderator) {
            Post::where('thread_id', $source->id)->update(['thread_id' => $target->id]);
            $position = 0;
            foreach (Post::where('thread_id', $target->id)->orderBy('created_at')->orderBy('id')->get() as $post) {
                $post->update(['position' => $position++]);
            }
            ThreadRedirect::create([
                'thread_id' => $target->id,
                'node_id' => $source->node_id,
                'expires_at' => now()->addDays(30),
            ]);
            $sourceNode = $source->node;
            $source->delete();
            $this->threads->recountThread($target);
            $this->threads->recountNode($sourceNode);
            $this->threads->recountNode($target->node);
            $this->log($moderator, 'thread_merge', 'thread', $target->id, "Thread \"{$source->title}\" merged into \"{$target->title}\"");
        });
    }

    public function log(User $moderator, string $action, string $contentType, int $contentId, string $description): void
    {
        ModLog::create([
            'user_id' => $moderator->id,
            'username' => $moderator->username,
            'action' => $action,
            'content_type' => $contentType,
            'content_id' => $contentId,
            'description' => $description,
        ]);
        DailyStat::bump('moderation_actions');
    }
}
