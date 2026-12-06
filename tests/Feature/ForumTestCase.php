<?php

namespace Tests\Feature;

use App\Models\Node;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use Database\Seeders\NodeSeeder;
use Database\Seeders\ReactionSeeder;
use Database\Seeders\UserGroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Shared fixtures for the Muntada feature suite: a seeded board, members,
 * threads with a first post, and the small helpers every test needs.
 */
abstract class ForumTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            UserGroupSeeder::class,
            ReactionSeeder::class,
            NodeSeeder::class,
        ]);
    }

    protected function makeUser(array $attributes = []): User
    {
        $tag = Str::lower(Str::random(8));

        return User::create(array_merge([
            'username' => 'member_'.$tag,
            'email' => $tag.'@example.com',
            'password' => 'MemberPass2026',
            'user_state' => 'valid',
            'primary_group_id' => 2,
            'email_verified_at' => now(),
            'last_activity_at' => now(),
        ], $attributes));
    }

    protected function makeAdmin(array $attributes = []): User
    {
        return $this->makeUser(array_merge([
            'is_admin' => true,
            'is_staff' => true,
            'primary_group_id' => 3,
        ], $attributes));
    }

    protected function forumNode(): Node
    {
        return Node::where('node_type', 'forum')->orderBy('display_order')->firstOrFail();
    }

    protected function createThreadFor(User $user, array $attributes = [], ?Node $node = null): Thread
    {
        $node ??= $this->forumNode();
        $title = $attributes['title'] ?? 'Thread by '.$user->username;

        $thread = Thread::create(array_merge([
            'node_id' => $node->id,
            'user_id' => $user->id,
            'username' => $user->username,
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'discussion_state' => 'visible',
            'discussion_open' => true,
            'reply_count' => 0,
            'view_count' => 0,
        ], $attributes));

        $post = Post::create([
            'thread_id' => $thread->id,
            'user_id' => $user->id,
            'username' => $user->username,
            'position' => 0,
            'message' => $attributes['message'] ?? 'First post of the thread.',
            'message_state' => 'visible',
        ]);

        $thread->forceFill([
            'first_post_id' => $post->id,
            'last_post_id' => $post->id,
            'last_post_at' => now(),
            'last_post_user_id' => $user->id,
            'last_post_username' => $user->username,
        ])->save();

        return $thread->fresh();
    }

    protected function firstPostOf(Thread $thread): Post
    {
        return Post::where('thread_id', $thread->id)->orderBy('position')->firstOrFail();
    }
}
