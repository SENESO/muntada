<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\ModLog;
use App\Models\Post;

class InlineModerationTest extends ForumTestCase
{
    protected function reply(Post $to, array $attributes = []): Post
    {
        return Post::create(array_merge([
            'thread_id' => $to->thread_id,
            'user_id' => $to->user_id,
            'username' => $to->username,
            'position' => Post::where('thread_id', $to->thread_id)->max('position') + 1,
            'message' => 'A post to moderate.',
            'message_state' => 'visible',
        ], $attributes));
    }

    public function test_a_moderator_can_delete_several_posts_in_one_action(): void
    {
        $author = $this->makeUser(['message_count' => 20]);
        $thread = $this->createThreadFor($author);
        $first = $this->reply($this->firstPostOf($thread));
        $second = $this->reply($first);
        $moderator = $this->makeAdmin();

        $this->actingAs($moderator)
            ->post('/threads/'.$thread->id.'/inline-mod', [
                'action' => 'delete',
                'posts' => [$first->id, $second->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success', '2 posts deleted.');

        $this->assertSame('deleted', $first->fresh()->message_state);
        $this->assertSame('deleted', $second->fresh()->message_state);
        $this->assertSame(2, ModLog::where('action', 'post_soft_delete')->count(), 'each post is logged');
    }

    public function test_deleting_in_place_leaves_the_first_post_to_the_thread_tools(): void
    {
        $author = $this->makeUser(['message_count' => 20]);
        $thread = $this->createThreadFor($author);
        $first = $this->firstPostOf($thread);
        $reply = $this->reply($first);
        $moderator = $this->makeAdmin();

        $this->actingAs($moderator)
            ->post('/threads/'.$thread->id.'/inline-mod', [
                'action' => 'delete',
                'posts' => [$first->id, $reply->id],
            ])
            ->assertRedirect();

        $this->assertSame('visible', $first->fresh()->message_state);
        $this->assertSame('deleted', $reply->fresh()->message_state);
        $this->assertSame('visible', $thread->fresh()->discussion_state);
        $this->assertStringContainsString('first post was left alone', session('success'));
    }

    public function test_approving_in_place_restores_the_posts_and_tells_their_authors(): void
    {
        $author = $this->makeUser(['message_count' => 20]);
        $thread = $this->createThreadFor($author);
        $held = $this->reply($this->firstPostOf($thread), ['message_state' => 'moderated']);
        $moderator = $this->makeAdmin();

        $this->actingAs($moderator)
            ->post('/threads/'.$thread->id.'/inline-mod', [
                'action' => 'approve',
                'posts' => [$held->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success', '1 post approved.');

        $this->assertSame('visible', $held->fresh()->message_state);
        $this->assertNotNull(
            Alert::where('user_id', $author->id)->where('action', 'approved')->first(),
            'the author is told their post went live'
        );
    }

    public function test_a_member_cannot_moderate_posts_in_place(): void
    {
        $author = $this->makeUser(['message_count' => 20]);
        $thread = $this->createThreadFor($author);
        $reply = $this->reply($this->firstPostOf($thread));
        $member = $this->makeUser(['message_count' => 20]);

        $this->actingAs($member)
            ->post('/threads/'.$thread->id.'/inline-mod', ['action' => 'delete', 'posts' => [$reply->id]])
            ->assertForbidden();

        $this->assertSame('visible', $reply->fresh()->message_state);
    }

    public function test_a_post_from_another_thread_is_never_touched(): void
    {
        $author = $this->makeUser(['message_count' => 20]);
        $thread = $this->createThreadFor($author);
        $otherThread = $this->createThreadFor($author, ['title' => 'A different thread']);
        $elsewhere = $this->firstPostOf($otherThread);
        $here = $this->reply($this->firstPostOf($thread));
        $moderator = $this->makeAdmin();

        $this->actingAs($moderator)
            ->post('/threads/'.$thread->id.'/inline-mod', [
                'action' => 'delete',
                'posts' => [$here->id, $elsewhere->id],
            ])
            ->assertRedirect();

        $this->assertSame('deleted', $here->fresh()->message_state);
        $this->assertSame('visible', $elsewhere->fresh()->message_state);
    }

    public function test_only_moderators_see_the_selection_boxes(): void
    {
        $author = $this->makeUser(['message_count' => 20]);
        $thread = $this->createThreadFor($author);
        $this->reply($this->firstPostOf($thread));
        $member = $this->makeUser(['message_count' => 20]);
        $moderator = $this->makeAdmin();

        $memberHtml = $this->actingAs($member)
            ->get('/threads/'.$thread->id.'/'.$thread->slug)
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('data-inline-select', $memberHtml);
        $this->assertStringNotContainsString('data-inline-bar', $memberHtml);

        $moderatorHtml = $this->actingAs($moderator)
            ->get('/threads/'.$thread->id.'/'.$thread->slug)
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('data-inline-select-all', $moderatorHtml);
        $this->assertStringContainsString('data-inline-bar', $moderatorHtml);
        $this->assertStringContainsString('data-inline-action="delete"', $moderatorHtml);
    }
}
