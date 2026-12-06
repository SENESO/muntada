<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Thread;

class ThreadTest extends ForumTestCase
{
    public function test_a_thread_page_shows_its_first_post(): void
    {
        $author = $this->makeUser();
        $thread = $this->createThreadFor($author, [
            'title' => 'Board etiquette questions',
            'message' => 'How do you all handle off-topic drift?',
        ]);

        $this->get('/threads/'.$thread->id.'/'.$thread->slug)
            ->assertOk()
            ->assertSee('Board etiquette questions')
            ->assertSee('How do you all handle off-topic drift?');
    }

    public function test_a_member_can_start_a_thread(): void
    {
        $member = $this->makeUser();
        $node = $this->forumNode();

        $this->actingAs($member)
            ->post('/forums/'.$node->id.'/threads', [
                'title' => 'What are you building this weekend?',
                'message' => 'I am rebuilding my home lab.',
            ])
            ->assertRedirect();

        $thread = Thread::where('title', 'What are you building this weekend?')->firstOrFail();

        $this->assertSame($member->id, $thread->user_id);
        $this->assertSame($node->id, $thread->node_id);
        $this->assertSame(1, Post::where('thread_id', $thread->id)->count());
        $this->assertSame('I am rebuilding my home lab.', Post::where('thread_id', $thread->id)->first()->message);
    }

    public function test_a_member_can_reply_and_the_counts_follow(): void
    {
        $author = $this->makeUser();
        $reader = $this->makeUser(['message_count' => 25]);
        $thread = $this->createThreadFor($author);

        $this->actingAs($reader)
            ->post('/threads/'.$thread->id.'/replies', ['message' => 'Count me in.'])
            ->assertRedirect();

        $this->assertSame(2, Post::where('thread_id', $thread->id)->count());
        $this->assertSame(1, $thread->fresh()->reply_count);

        $reply = Post::where('thread_id', $thread->id)->orderByDesc('position')->firstOrFail();
        $this->assertSame('Count me in.', $reply->message);
        $this->assertSame($reader->id, $reply->user_id);
    }

    public function test_a_first_reply_from_a_new_member_waits_for_approval(): void
    {
        $author = $this->makeUser();
        $newcomer = $this->makeUser();
        $thread = $this->createThreadFor($author);

        $this->actingAs($newcomer)
            ->post('/threads/'.$thread->id.'/replies', ['message' => 'Hello, first post.'])
            ->assertRedirect();

        $reply = Post::where('thread_id', $thread->id)->orderByDesc('position')->firstOrFail();
        $this->assertSame('moderated', $reply->message_state);
        $this->assertSame(0, $thread->fresh()->reply_count);
    }

    public function test_a_guest_cannot_reply(): void
    {
        $thread = $this->createThreadFor($this->makeUser());

        $this->post('/threads/'.$thread->id.'/replies', ['message' => 'Sneaking in.'])
            ->assertRedirect('/login');

        $this->assertSame(1, Post::where('thread_id', $thread->id)->count());
    }
}
