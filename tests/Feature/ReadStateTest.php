<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\ThreadRead;

class ReadStateTest extends ForumTestCase
{
    protected function addReply($thread, $user, string $message = 'A reply.'): Post
    {
        \Illuminate\Support\Facades\Cache::forget('flood:'.$user->id);

        $this->actingAs($user)->post('/threads/'.$thread->id.'/replies', ['message' => $message])->assertRedirect();

        return Post::where('thread_id', $thread->id)->orderByDesc('position')->firstOrFail();
    }

    public function test_a_thread_never_opened_is_marked_unread_in_its_forum(): void
    {
        $author = $this->makeUser();
        $thread = $this->createThreadFor($author, ['title' => 'Never opened by you']);
        $reader = $this->makeUser();

        $this->actingAs($reader)
            ->get('/forums/'.$thread->node_id.'/'.$thread->node->slug)
            ->assertOk()
            ->assertSee('is-unread', false)
            ->assertSee('Go to first unread');
    }

    public function test_opening_a_thread_marks_it_read_and_clears_the_marker(): void
    {
        $author = $this->makeUser();
        $thread = $this->createThreadFor($author, ['title' => 'Read me once']);
        $reader = $this->makeUser();

        $this->actingAs($reader)->get('/threads/'.$thread->id.'/'.$thread->slug)->assertOk();

        $read = ThreadRead::where('thread_id', $thread->id)->where('user_id', $reader->id)->first();
        $this->assertNotNull($read, 'opening it records a read mark');
        $this->assertSame($thread->last_post_id, (int) $read->last_read_post_id);

        $html = $this->actingAs($reader)
            ->get('/forums/'.$thread->node_id.'/'.$thread->node->slug)
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('Go to first unread', $html);
    }

    public function test_a_new_reply_makes_the_thread_unread_again_and_the_jump_points_at_it(): void
    {
        $author = $this->makeUser(['message_count' => 40]);
        $thread = $this->createThreadFor($author, ['title' => 'Comes back to life']);
        $reader = $this->makeUser(['message_count' => 30]);

        $this->actingAs($reader)->get('/threads/'.$thread->id.'/'.$thread->slug)->assertOk();
        $reply = $this->addReply($thread, $author, 'Something new to read.');

        $html = $this->actingAs($reader)
            ->get('/forums/'.$thread->node_id.'/'.$thread->node->slug)
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('is-unread', $html);
        $this->assertStringContainsString('/posts/'.$reply->id, $html, 'the jump link targets the unread reply');
    }

    public function test_a_member_can_mark_a_thread_unread_again(): void
    {
        $author = $this->makeUser();
        $thread = $this->createThreadFor($author, ['title' => 'Mark me unread']);
        $reader = $this->makeUser();

        $this->actingAs($reader)->get('/threads/'.$thread->id.'/'.$thread->slug)->assertOk();
        $this->assertSame(1, ThreadRead::where('thread_id', $thread->id)->where('user_id', $reader->id)->count());

        $this->actingAs($reader)->post('/threads/'.$thread->id.'/mark-unread')->assertRedirect();

        $this->assertSame(0, ThreadRead::where('thread_id', $thread->id)->where('user_id', $reader->id)->count());
    }

    public function test_whats_new_lists_only_unread_threads_and_drops_them_once_read(): void
    {
        $author = $this->makeUser();
        $waiting = $this->createThreadFor($author, ['title' => 'Still waiting for you']);
        $this->createThreadFor($author, ['title' => 'You already read this']);
        $reader = $this->makeUser();

        // Open only the second thread by hand: find it and read it.
        $already = \App\Models\Thread::where('title', 'You already read this')->firstOrFail();
        $this->actingAs($reader)->get('/threads/'.$already->id.'/'.$already->slug)->assertOk();

        $page = $this->actingAs($reader)->get('/whats-new')->assertOk();
        $page->assertSee('Still waiting for you');
        $page->assertDontSee('You already read this');
        $page->assertSee('1 unread');
    }

    public function test_the_recent_tab_shows_recent_activity_even_when_it_is_read(): void
    {
        $author = $this->makeUser();
        $thread = $this->createThreadFor($author, ['title' => 'Recent but read']);
        $reader = $this->makeUser();

        $this->actingAs($reader)->get('/threads/'.$thread->id.'/'.$thread->slug)->assertOk();

        $this->actingAs($reader)
            ->get('/whats-new?tab=recent')
            ->assertOk()
            ->assertSee('Recent but read');
    }

    public function test_whats_new_needs_a_signed_in_member(): void
    {
        $this->get('/whats-new')->assertRedirect('/login');
    }
}
