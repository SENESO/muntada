<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Post;
use App\Models\PostEdit;

class QuoteAndEditTest extends ForumTestCase
{
    public function test_quoting_a_post_returns_the_post_it_came_from(): void
    {
        $author = $this->makeUser(['username' => 'quote_author']);
        $thread = $this->createThreadFor($author, ['message' => 'The original point.']);
        $post = $this->firstPostOf($thread);

        $response = $this->actingAs($this->makeUser())
            ->getJson('/posts/'.$post->id.'/quote')
            ->assertOk();

        $this->assertSame($post->id, $response->json('id'), 'multi-quote keys each quote by its post');
        $this->assertSame('quote_author', $response->json('username'));
        $this->assertStringContainsString('[quote="quote_author, post: '.$post->id.'"]', $response->json('quote'));
        $this->assertStringContainsString('The original point.', $response->json('quote'));
    }

    public function test_quoting_a_post_that_already_holds_a_quote_does_not_nest_it(): void
    {
        $author = $this->makeUser(['username' => 'nested_author']);
        $thread = $this->createThreadFor($author, ['message' => 'Base post.']);

        $quoting = $this->makeUser(['username' => 'quoting_member', 'message_count' => 40]);
        $this->actingAs($quoting)->post('/threads/'.$thread->id.'/replies', [
            'message' => "[quote=\"nested_author, post: 1\"]Base post.[/quote]\nMy reply on top.",
        ])->assertRedirect();

        $reply = Post::where('thread_id', $thread->id)->orderByDesc('position')->firstOrFail();

        $quote = $this->actingAs($this->makeUser())
            ->getJson('/posts/'.$reply->id.'/quote')
            ->assertOk()
            ->json('quote');

        $this->assertSame(1, substr_count($quote, '[quote'), 'only the new wrapper survives, never a nested quote');
        $this->assertStringNotContainsString('Base post.', $quote, 'the earlier quote body is stripped');
        $this->assertStringContainsString('My reply on top.', $quote);
    }

    public function test_the_quote_button_carries_the_post_it_quotes(): void
    {
        $author = $this->makeUser();
        $thread = $this->createThreadFor($author);
        $post = $this->firstPostOf($thread);

        $html = $this->actingAs($this->makeUser())
            ->get('/threads/'.$thread->id.'/'.$thread->slug)
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-quote-url="'.route('posts.quote', $post).'"', $html);
        $this->assertStringContainsString('data-quote-id="'.$post->id.'"', $html);
        $this->assertStringContainsString('aria-pressed="false"', $html);
    }

    public function test_a_reply_that_quotes_a_member_alerts_that_member(): void
    {
        $author = $this->makeUser(['username' => 'quoted_author']);
        $thread = $this->createThreadFor($author);
        $post = $this->firstPostOf($thread);
        $replier = $this->makeUser(['username' => 'replying_member', 'message_count' => 40]);

        $this->actingAs($replier)->post('/threads/'.$thread->id.'/replies', [
            'message' => "[quote=\"quoted_author, post: {$post->id}\"]First post of the thread.[/quote]\nAgreed.",
        ])->assertRedirect();

        $alert = Alert::where('user_id', $author->id)->where('action', 'quote')->first();

        $this->assertNotNull($alert, 'the quoted member is told they were quoted');
        $this->assertSame($replier->id, $alert->from_user_id);
    }

    public function test_a_member_can_edit_their_own_post_and_the_change_is_recorded(): void
    {
        $author = $this->makeUser();
        $thread = $this->createThreadFor($author, ['message' => 'Frist psot.']);
        $post = $this->firstPostOf($thread);

        $this->actingAs($author)
            ->get('/posts/'.$post->id.'/edit')
            ->assertOk()
            ->assertSee('Frist psot.');

        $this->actingAs($author)
            ->put('/posts/'.$post->id, ['message' => 'First post. Typo fixed.'])
            ->assertRedirect();

        $post->refresh();
        $this->assertSame('First post. Typo fixed.', $post->message);
        $this->assertNotNull($post->last_edited_at);
        $this->assertSame($author->id, $post->last_edit_user_id);

        $edit = PostEdit::where('post_id', $post->id)->firstOrFail();
        $this->assertSame('Frist psot.', $edit->old_message);

        $this->get('/threads/'.$thread->id.'/'.$thread->slug)
            ->assertOk()
            ->assertSee('First post. Typo fixed.')
            ->assertSee('title="Edited', false);
    }

    public function test_a_member_cannot_edit_someone_elses_post(): void
    {
        $author = $this->makeUser();
        $thread = $this->createThreadFor($author, ['message' => 'Only mine to change.']);
        $post = $this->firstPostOf($thread);
        $stranger = $this->makeUser();

        $this->actingAs($stranger)->get('/posts/'.$post->id.'/edit')->assertForbidden();
        $this->actingAs($stranger)->put('/posts/'.$post->id, ['message' => 'Hijacked.'])->assertForbidden();

        $this->assertSame('Only mine to change.', $post->fresh()->message);
    }

    public function test_a_moderator_can_edit_a_members_post_and_the_edit_names_them(): void
    {
        $author = $this->makeUser(['username' => 'edited_member']);
        $thread = $this->createThreadFor($author, ['message' => 'Contact me at my home address.']);
        $post = $this->firstPostOf($thread);
        $moderator = $this->makeAdmin(['username' => 'moderator_one']);

        $this->actingAs($moderator)
            ->put('/posts/'.$post->id, ['message' => 'Contact me by message.'])
            ->assertRedirect();

        $post->refresh();
        $this->assertSame('Contact me by message.', $post->message);
        $this->assertSame($moderator->id, $post->last_edit_user_id);
        $this->assertNotSame($author->id, $post->last_edit_user_id);
    }

    public function test_two_stacked_quotes_do_not_leave_blank_lines_between_them(): void
    {
        $author = $this->makeUser(['username' => 'stacked_author']);
        $thread = $this->createThreadFor($author, ['message' => 'First thing worth quoting.']);

        $replier = $this->makeUser(['message_count' => 40]);
        $this->actingAs($replier)->post('/threads/'.$thread->id.'/replies', [
            'message' => "[quote=\"stacked_author, post: 1\"]First thing worth quoting.[/quote]\n"
                ."[quote=\"stacked_author, post: 1\"]Second thing worth quoting.[/quote]\nMy own words.",
        ])->assertRedirect();

        $html = $this->get('/threads/'.$thread->id.'/'.$thread->slug)->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'bbCodeBlock--quote'), 'both quotes render');
        $this->assertSame(0, preg_match('#</blockquote>\s*<br\s*/?>#i', $html), 'no empty line after a quote');
        $this->assertSame(0, preg_match('#<br\s*/?>\s*<blockquote#i', $html), 'no empty line before a quote');
        $this->assertStringContainsString('My own words.', $html);
    }

    public function test_a_rendered_quote_shows_its_author_and_leaves_no_blank_tail(): void
    {
        $author = $this->makeUser(['username' => 'render_author']);
        $thread = $this->createThreadFor($author, ['message' => 'Something worth quoting.']);

        $replier = $this->makeUser(['message_count' => 40]);
        $this->actingAs($replier)->post('/threads/'.$thread->id.'/replies', [
            'message' => "[quote=\"render_author, post: 1\"]Something worth quoting.[/quote]\nMy answer.",
        ])->assertRedirect();

        $html = $this->get('/threads/'.$thread->id.'/'.$thread->slug)->assertOk()->getContent();

        $this->assertStringContainsString('bbCodeBlock--quote', $html);
        $this->assertStringContainsString('render_author said:', $html);
        $this->assertSame(0, preg_match('/<br\s*\/?>\s*<\/div><\/blockquote>/i', $html), 'no empty line inside the quote');
    }
}
