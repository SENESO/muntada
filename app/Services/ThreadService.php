<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\ContentTag;
use App\Models\DailyStat;
use App\Models\Node;
use App\Models\NodeWatch;
use App\Models\Poll;
use App\Models\Post;
use App\Models\Tag;
use App\Models\Thread;
use App\Models\ThreadWatch;
use App\Models\User;
use App\Support\OptionRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ThreadService
{
    public function __construct(
        protected AlertService $alerts,
        protected BoardMailer $mailer,
        protected OptionRepository $options,
        protected PermissionService $permissions,
    ) {}

    public function assertNotFlooding(User $user): void
    {
        if ($this->permissions->globalValue($user, 'bypassFlood')) {
            return;
        }
        $interval = (int) $this->permissions->globalValue($user, 'floodInterval');
        $last = Cache::get("flood:{$user->id}");
        if ($last && (now()->timestamp - $last) < $interval) {
            $wait = $interval - (now()->timestamp - $last);
            throw ValidationException::withMessages([
                'message' => "Please wait {$wait} more seconds before posting again.",
            ]);
        }
    }

    public function markPosted(User $user): void
    {
        Cache::put("flood:{$user->id}", now()->timestamp, 3600);
    }

    public function assertNotSpam(User $user, string $message): void
    {
        $threshold = (int) $this->options->get('newMemberThreshold');
        $maxUrls = (int) $this->options->get('maxUrlsForNewMembers');
        if ($user->message_count < $threshold) {
            $urlCount = preg_match_all('#https?://#i', $message);
            if ($urlCount > $maxUrls) {
                throw ValidationException::withMessages([
                    'message' => 'New members cannot post that many links yet. Try again after a few posts.',
                ]);
            }
        }
    }

    public function shouldModerate(User $user, Node $node, bool $isThread): bool
    {
        // Staff approve the queue themselves, so their own posts go straight up.
        if ($user->is_admin || $user->is_staff) {
            return false;
        }

        if ($isThread && $node->moderate_threads) {
            return true;
        }
        if (! $isThread && $node->moderate_posts) {
            return true;
        }
        $moderatedCount = (int) $this->options->get('firstPostsModerated');

        return $moderatedCount > 0 && $user->message_count < $moderatedCount;
    }

    public function createThread(User $user, Node $node, array $data): Thread
    {
        $this->assertNotFlooding($user);
        $this->assertNotSpam($user, $data['message']);

        $message = $this->injectMentions($data['message']);
        $moderated = $this->shouldModerate($user, $node, true);

        $thread = DB::transaction(function () use ($user, $node, $data, $message, $moderated) {
            $thread = Thread::create([
                'node_id' => $node->id,
                'prefix_id' => $data['prefix_id'] ?? null,
                'user_id' => $user->id,
                'username' => $user->username,
                'title' => $data['title'],
                'discussion_state' => $moderated ? 'moderated' : 'visible',
                'last_post_at' => now(),
                'last_post_user_id' => $user->id,
                'last_post_username' => $user->username,
            ]);

            $post = Post::create([
                'thread_id' => $thread->id,
                'user_id' => $user->id,
                'username' => $user->username,
                'position' => 0,
                'message' => $message,
                'message_state' => $thread->discussion_state,
                'ip_address' => request()->ip(),
            ]);

            $thread->update(['first_post_id' => $post->id, 'last_post_id' => $post->id]);

            $this->attachFiles($post, 'post', $data['temp_hash'] ?? null);
            $this->syncTags($thread, $data['tags'] ?? '');
            $this->handlePoll($thread, $data['poll'] ?? null);
            $this->recountThread($thread);
            $this->recountNode($node);
            $this->recountUser($user);

            if (($data['watch'] ?? false) || true) {
                ThreadWatch::firstOrCreate(
                    ['thread_id' => $thread->id, 'user_id' => $user->id],
                    ['email_notify' => (bool) ($data['watch_email'] ?? false)]
                );
            }

            DailyStat::bump('threads');
            DailyStat::bump('posts');

            return $thread;
        });

        $this->notifyMentions($thread->first_post_id, $message, $user, $thread);
        if (! $moderated) {
            $this->notifyNodeWatchers($node, $thread, $user);
        }
        $this->markPosted($user);

        return $thread;
    }

    public function createReply(User $user, Thread $thread, array $data): Post
    {
        $this->assertNotFlooding($user);
        $this->assertNotSpam($user, $data['message']);

        $message = $this->injectMentions($data['message']);
        $node = $thread->node;
        $moderated = $thread->discussion_state === 'visible'
            ? $this->shouldModerate($user, $node, false)
            : $thread->discussion_state === 'moderated';

        $post = DB::transaction(function () use ($user, $thread, $data, $message, $moderated) {
            $post = Post::create([
                'thread_id' => $thread->id,
                'user_id' => $user->id,
                'username' => $user->username,
                'position' => Post::where('thread_id', $thread->id)->max('position') + 1,
                'message' => $message,
                'message_state' => $moderated ? 'moderated' : 'visible',
                'ip_address' => request()->ip(),
            ]);

            $this->attachFiles($post, 'post', $data['temp_hash'] ?? null);
            $this->recountThread($thread);
            $this->recountNode($thread->node);
            $this->recountUser($user);

            if ($data['watch'] ?? false) {
                ThreadWatch::firstOrCreate(
                    ['thread_id' => $thread->id, 'user_id' => $user->id],
                    ['email_notify' => (bool) ($data['watch_email'] ?? false)]
                );
            }

            DailyStat::bump('posts');

            return $post;
        });

        $this->notifyMentions($post->id, $message, $user, $thread);
        $this->notifyQuotedUsers($post, $message, $user, $thread);
        if (! $moderated) {
            $this->notifyThreadWatchers($thread, $post, $user);
        }
        $this->markPosted($user);

        return $post;
    }

    public function attachFiles(Post $post, string $contentType, ?string $tempHash): void
    {
        if (! $tempHash) {
            return;
        }
        $count = Attachment::where('temp_hash', $tempHash)
            ->where('user_id', $post->user_id)
            ->whereNull('content_id')
            ->update(['content_type' => $contentType, 'content_id' => $post->id, 'temp_hash' => null]);
        if ($count) {
            $post->update(['attach_count' => $count]);
        }
    }

    public function syncTags(Thread $thread, string $tagsInput): void
    {
        if (! $this->options->get('allowThreadTags')) {
            return;
        }
        $names = collect(preg_split('/[,;]/', $tagsInput))
            ->map(fn ($t) => trim(mb_strtolower($t)))
            ->filter(fn ($t) => $t !== '' && mb_strlen($t) <= 40)
            ->unique()
            ->take((int) $this->options->get('maxTagsPerThread'));

        ContentTag::where('content_type', 'thread')->where('content_id', $thread->id)->delete();
        foreach ($names as $name) {
            $tag = Tag::firstOrCreate(['tag' => $name]);
            ContentTag::firstOrCreate([
                'tag_id' => $tag->id,
                'content_type' => 'thread',
                'content_id' => $thread->id,
            ]);
        }
        $this->recountTags();
    }

    public function recountTags(): void
    {
        Tag::query()->update(['use_count' => 0]);
        DB::table('content_tags')
            ->select('tag_id', DB::raw('count(*) as c'))
            ->groupBy('tag_id')
            ->get()
            ->each(fn ($row) => Tag::where('id', $row->tag_id)->update(['use_count' => $row->c]));
    }

    protected function handlePoll(Thread $thread, ?array $pollData): void
    {
        if (! $pollData || empty($pollData['question'])) {
            return;
        }
        $options = collect($pollData['options'] ?? [])->map(fn ($o) => trim($o))->filter()->values();
        if ($options->count() < 2) {
            return;
        }
        $poll = Poll::create([
            'thread_id' => $thread->id,
            'question' => $pollData['question'],
            'max_votes' => max(1, (int) ($pollData['max_votes'] ?? 1)),
            'public_votes' => (bool) ($pollData['public_votes'] ?? false),
            'change_vote' => (bool) ($pollData['change_vote'] ?? true),
            'closes_at' => ! empty($pollData['close_days']) ? now()->addDays((int) $pollData['close_days']) : null,
        ]);
        foreach ($options as $i => $text) {
            $poll->options()->create([
                'option_text' => mb_substr($text, 0, 150),
                'display_order' => $i + 1,
            ]);
        }
    }

    public function recountThread(Thread $thread): void
    {
        $visible = Post::where('thread_id', $thread->id)->where('message_state', 'visible');
        $last = (clone $visible)->orderByDesc('position')->first();
        $first = (clone $visible)->orderBy('position')->first();
        $thread->update([
            'reply_count' => max(0, $visible->count() - 1),
            'first_post_id' => $first?->id ?? $thread->first_post_id,
            'last_post_id' => $last?->id ?? $thread->last_post_id,
            'last_post_at' => $last?->created_at ?? $thread->last_post_at,
            'last_post_user_id' => $last?->user_id ?? $thread->last_post_user_id,
            'last_post_username' => $last?->username ?? $thread->last_post_username,
        ]);
    }

    public function recountNode(Node $node): void
    {
        $threads = Thread::where('node_id', $node->id)->where('discussion_state', 'visible');
        $lastThread = (clone $threads)->orderByDesc('last_post_at')->first();
        $node->update([
            'thread_count' => (clone $threads)->count(),
            'message_count' => (clone $threads)->sum('reply_count') + (clone $threads)->count(),
            'last_thread_id' => $lastThread?->id,
            'last_thread_title' => $lastThread?->title,
            'last_post_at' => $lastThread?->last_post_at,
            'last_post_user_id' => $lastThread?->last_post_user_id,
            'last_post_username' => $lastThread?->last_post_username,
        ]);
    }

    public function recountUser(User $user): void
    {
        $user->update([
            'message_count' => Post::where('user_id', $user->id)->where('message_state', 'visible')->count(),
        ]);
    }

    protected function injectMentions(string $message): string
    {
        return preg_replace_callback('/@([A-Za-z0-9_]{2,30})/', function ($m) {
            $exists = User::where('username', $m[1])->exists();

            return $exists ? "[mention]{$m[1]}[/mention]" : $m[0];
        }, $message);
    }

    protected function notifyMentions(int $postId, string $message, User $from, Thread $thread): void
    {
        preg_match_all('/\[mention\]([^]]+)\[\/mention\]/', $message, $matches);
        foreach (array_unique($matches[1]) as $username) {
            $mentioned = User::where('username', $username)->first();
            if ($mentioned) {
                $this->alerts->alert($mentioned, $from, 'post', $postId, 'mention', [
                    'thread_title' => $thread->title,
                ]);
                $this->mailer->mention($mentioned, $from, $thread, $message);
            }
        }
    }

    protected function notifyQuotedUsers(Post $post, string $message, User $from, Thread $thread): void
    {
        preg_match_all('/\[quote="?([^",\]]+)"?,\s*post:\s*(\d+)"?\]/i', $message, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $quotedPost = Post::find((int) $match[2]);
            if ($quotedPost && $quotedPost->user_id !== $from->id) {
                $owner = User::find($quotedPost->user_id);
                if ($owner) {
                    $this->alerts->alert($owner, $from, 'post', $post->id, 'quote', [
                        'thread_title' => $thread->title,
                    ]);
                }
            }
        }
    }

    protected function notifyThreadWatchers(Thread $thread, Post $post, User $from): void
    {
        $watchers = ThreadWatch::where('thread_id', $thread->id)->where('user_id', '!=', $from->id)->get();
        foreach ($watchers as $watch) {
            $user = User::find($watch->user_id);
            if ($user) {
                $this->alerts->alert($user, $from, 'post', $post->id, 'reply', [
                    'thread_title' => $thread->title,
                ]);
                if ($watch->email_notify) {
                    $this->mailer->threadReply($user, $from, $thread, $post->message);
                }
            }
        }
    }

    protected function notifyNodeWatchers(Node $node, Thread $thread, User $from): void
    {
        $watches = NodeWatch::where('node_id', $node->id)->where('user_id', '!=', $from->id)->get();
        foreach ($watches as $watch) {
            $user = User::find($watch->user_id);
            if ($user) {
                $this->alerts->alert($user, $from, 'thread', $thread->id, 'new_thread', [
                    'node_title' => $node->title,
                ]);
            }
        }
    }
}
