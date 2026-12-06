<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\ConversationRecipient;
use App\Models\User;

class ConversationTest extends ForumTestCase
{
    protected function startConversation(User $from, User $to, string $title = 'A quiet word', ?string $message = null): Conversation
    {
        \Illuminate\Support\Facades\Cache::forget('flood:'.$from->id);   // one test may start several in a row

        $this->actingAs($from)->post('/conversations', [
            'recipients' => $to->username,
            'title' => $title,
            'message' => $message ?? 'Hello there.',
        ])->assertRedirect();

        return Conversation::where('title', $title)->latest('id')->firstOrFail();
    }

    public function test_the_lookup_finds_members_by_prefix_and_ignores_the_caller(): void
    {
        $me = $this->makeUser(['username' => 'looker_upper']);
        $this->makeUser(['username' => 'samira_one']);
        $this->makeUser(['username' => 'samira_two']);
        $this->makeUser(['username' => 'unrelated_member']);

        $results = $this->actingAs($me)
            ->getJson('/members/lookup?q=sami')
            ->assertOk()
            ->json('results');

        $this->assertSame(['samira_one', 'samira_two'], array_column($results, 'username'));

        $this->assertSame([], $this->actingAs($me)->getJson('/members/lookup?q=looker')->json('results'), 'you cannot add yourself');
        $this->assertSame([], $this->actingAs($me)->getJson('/members/lookup?q=s')->json('results'), 'one letter is not enough to search');
    }

    public function test_the_lookup_reports_nothing_for_a_name_that_does_not_exist(): void
    {
        $me = $this->makeUser();

        $this->actingAs($me)
            ->getJson('/members/lookup?q=nobodyhere')
            ->assertOk()
            ->assertJson(['results' => []]);
    }

    public function test_the_lookup_requires_a_signed_in_member(): void
    {
        $this->getJson('/members/lookup?q=member')->assertUnauthorized();
    }

    public function test_a_new_conversation_reaches_every_recipient_and_shows_unread(): void
    {
        $sender = $this->makeUser(['username' => 'sender_member']);
        $first = $this->makeUser(['username' => 'first_recipient']);
        $second = $this->makeUser(['username' => 'second_recipient']);

        $conversation = $this->startConversation($sender, $first, 'Two of you', 'Both of you should read this.');
        $secondRecipient = ConversationRecipient::create(['conversation_id' => $conversation->id, 'user_id' => $second->id]);

        $this->actingAs($first)
            ->get('/conversations')
            ->assertOk()
            ->assertSee('Two of you')
            ->assertSee('1 unread');

        $this->assertNull($secondRecipient->fresh()->last_read_at, 'a recipient who never opened it stays unread');
    }

    public function test_the_inbox_row_counts_the_messages_it_holds(): void
    {
        $sender = $this->makeUser();
        $reader = $this->makeUser();
        $conversation = $this->startConversation($sender, $reader, 'One message so far');

        $this->actingAs($reader)
            ->get('/conversations')
            ->assertOk()
            ->assertSee('<strong>1</strong>Message', false)
            ->assertDontSee('Replies', false);

        $this->actingAs($reader)->get('/conversations/'.$conversation->id)->assertOk();
        \Illuminate\Support\Facades\Cache::forget('flood:'.$reader->id);
        $this->actingAs($reader)->post('/conversations/'.$conversation->id.'/messages', ['message' => 'And a reply.'])->assertRedirect();

        $this->actingAs($reader)
            ->get('/conversations')
            ->assertOk()
            ->assertSee('<strong>2</strong>Messages', false);
    }

    public function test_the_conversation_view_states_how_many_messages_it_holds(): void
    {
        $sender = $this->makeUser();
        $reader = $this->makeUser();
        $conversation = $this->startConversation($sender, $reader, 'Count me');

        $this->actingAs($reader)
            ->get('/conversations/'.$conversation->id)
            ->assertOk()
            ->assertSee('1 message');
    }

    public function test_opening_a_conversation_clears_its_unread_state_and_it_stays_cleared(): void
    {
        $sender = $this->makeUser();
        $reader = $this->makeUser();
        $conversation = $this->startConversation($sender, $reader, 'Please read me');

        $this->actingAs($reader)->get('/conversations/'.$conversation->id)->assertOk();

        $this->assertNotNull(
            ConversationRecipient::where('conversation_id', $conversation->id)->where('user_id', $reader->id)->first()->last_read_at,
            'reading it records the read time'
        );

        $this->actingAs($reader)
            ->get('/conversations')
            ->assertOk()
            ->assertDontSee('1 unread');
    }

    public function test_the_unread_filter_shows_only_unread_conversations(): void
    {
        $sender = $this->makeUser();
        $reader = $this->makeUser();
        $read = $this->startConversation($sender, $reader, 'Already seen');
        $this->startConversation($sender, $reader, 'Still waiting');

        $this->actingAs($reader)->get('/conversations/'.$read->id)->assertOk();

        $this->actingAs($reader)
            ->get('/conversations?filter=unread')
            ->assertOk()
            ->assertSee('Still waiting')
            ->assertDontSee('Already seen');
    }

    public function test_starring_from_the_inbox_survives_a_reload_and_the_starred_filter_uses_it(): void
    {
        $sender = $this->makeUser();
        $reader = $this->makeUser();
        $kept = $this->startConversation($sender, $reader, 'Worth keeping');
        $this->startConversation($sender, $reader, 'Forget this one');

        $this->actingAs($reader)->post('/conversations/'.$kept->id.'/star')->assertRedirect();

        $this->assertTrue(
            ConversationRecipient::where('conversation_id', $kept->id)->where('user_id', $reader->id)->first()->is_starred
        );

        $this->actingAs($reader)
            ->get('/conversations')
            ->assertOk()
            ->assertSee('aria-pressed="true"', false);

        $this->actingAs($reader)
            ->get('/conversations?filter=starred')
            ->assertOk()
            ->assertSee('Worth keeping')
            ->assertDontSee('Forget this one');
    }

    public function test_a_conversation_answers_land_in_the_other_inbox_as_unread(): void
    {
        $sender = $this->makeUser();
        $reader = $this->makeUser();
        $conversation = $this->startConversation($sender, $reader, 'Reply please');

        $this->actingAs($reader)->get('/conversations/'.$conversation->id)->assertOk();

        // The reader read it a minute ago; the answer arrives after that.
        ConversationRecipient::where('conversation_id', $conversation->id)
            ->where('user_id', $reader->id)
            ->update(['last_read_at' => now()->subMinute()]);
        \Illuminate\Support\Facades\Cache::forget('flood:'.$sender->id);
        $this->actingAs($sender)->post('/conversations/'.$conversation->id.'/messages', ['message' => 'Any thoughts?'])->assertRedirect();

        $this->assertTrue(
            ConversationRecipient::where('conversation_id', $conversation->id)->where('user_id', $reader->id)->first()->last_read_at
                < $conversation->fresh()->last_message_at,
            'a new message makes it unread again'
        );

        $this->actingAs($reader)
            ->get('/conversations')
            ->assertOk()
            ->assertSee('1 unread');
    }
}
