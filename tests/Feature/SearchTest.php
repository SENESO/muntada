<?php

namespace Tests\Feature;

use App\Models\Node;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use Database\Seeders\NodeSeeder;
use Database\Seeders\ReactionSeeder;
use Database\Seeders\UserGroupSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Full-text search runs in MySQL, whose InnoDB index only sees committed rows,
 * so these cases migrate fresh instead of wrapping each one in a transaction.
 */
class SearchTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([UserGroupSeeder::class, ReactionSeeder::class, NodeSeeder::class]);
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

    protected function forumNode(): Node
    {
        return Node::where('node_type', 'forum')->orderBy('display_order')->firstOrFail();
    }

    protected function createThreadFor(User $user, array $attributes = [], ?Node $node = null): Thread
    {
        $node ??= $this->forumNode();
        $title = $attributes['title'] ?? 'Thread by '.$user->username;

        $thread = Thread::create([
            'node_id' => $node->id,
            'user_id' => $user->id,
            'username' => $user->username,
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'discussion_state' => 'visible',
            'discussion_open' => true,
            'reply_count' => 0,
            'view_count' => 0,
        ]);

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

    public function test_a_search_states_how_many_results_it_found_and_marks_the_terms(): void
    {
        $author = $this->makeUser();
        $this->createThreadFor($author, [
            'title' => 'Postgres tuning notes',
            'message' => 'We tuned Postgres for a forum of this size and it stayed fast.',
        ]);

        $response = $this->actingAs($this->makeUser())
            ->get('/search?q=Postgres')
            ->assertOk();

        $response->assertSee('result', false);
        $response->assertSee('<mark>Postgres</mark>', false);
    }

    public function test_a_search_can_be_limited_to_one_forum(): void
    {
        $author = $this->makeUser();
        $viewer = $this->makeUser();
        $this->actingAs($viewer);
        $forums = Node::where('node_type', 'forum')->orderBy('display_order')->get()
            ->filter(fn (Node $node) => node_perm($node, 'viewNode'))
            ->take(2)
            ->values();
        $this->assertCount(2, $forums, 'the member can read two forums');
        [$first, $second] = [$forums[0], $forums[1]];

        $this->createThreadFor($author, [
            'title' => 'Postgres in the first forum',
            'message' => 'Postgres tuning in the first forum.',
        ], $first);
        $this->createThreadFor($author, [
            'title' => 'Postgres in the second forum',
            'message' => 'Postgres tuning in the second forum.',
        ], $second);

        $scoped = $this->actingAs($viewer)
            ->get('/search?q=Postgres&node='.$second->id)
            ->assertOk();

        $scoped->assertSee('1 result for');
        $scoped->assertSee('in the second forum');
        $scoped->assertDontSee('in the first forum');
    }

    public function test_a_search_can_be_limited_to_one_thread(): void
    {
        $author = $this->makeUser(['username' => 'thread_author']);
        $node = $this->forumNode();
        $inside = $this->createThreadFor($author, [
            'title' => 'Inside this thread',
            'message' => 'Postgres inside this thread.',
        ], $node);
        $this->createThreadFor($author, [
            'title' => 'Outside this thread',
            'message' => 'Postgres outside this thread.',
        ], $node);

        $scoped = $this->actingAs($this->makeUser())
            ->get('/search?q=Postgres&thread='.$inside->id)
            ->assertOk();

        $scoped->assertSee('Searching inside');
        $scoped->assertSee('inside this thread.');
        $scoped->assertDontSee('outside this thread.');
    }

    public function test_a_thread_that_is_not_readable_is_not_searchable(): void
    {
        $author = $this->makeUser();
        $node = $this->forumNode();
        $thread = $this->createThreadFor($author, [
            'title' => 'Private place',
            'message' => 'Postgres in a place you cannot read.',
        ], $node);

        $thread->forceFill(['discussion_state' => 'deleted'])->save();

        $this->actingAs($this->makeUser())
            ->get('/search?q=Postgres&thread='.$thread->id)
            ->assertNotFound();
    }

    public function test_a_search_can_be_limited_to_one_author(): void
    {
        $writer = $this->makeUser(['username' => 'author_one']);
        $other = $this->makeUser(['username' => 'author_two']);
        $node = $this->forumNode();

        $this->createThreadFor($writer, [
            'title' => 'Written by the first author',
            'message' => 'Postgres notes from the first author.',
        ], $node);
        $this->createThreadFor($other, [
            'title' => 'Written by the second author',
            'message' => 'Postgres notes from the second author.',
        ], $node);

        $scoped = $this->actingAs($this->makeUser())
            ->get('/search?q=Postgres&author=author_one')
            ->assertOk();

        $scoped->assertSee('1 result for');
        $scoped->assertSee('Written by the first author');
        $scoped->assertDontSee('Written by the second author');
    }

    public function test_the_author_field_resolves_through_the_same_lookup_as_messages(): void
    {
        $writer = $this->makeUser(['username' => 'chip_author']);

        $page = $this->actingAs($this->makeUser())
            ->get('/search?q=Postgres&author='.$writer->username)
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-chip-value', $page);
        $this->assertStringContainsString('data-chip-single', $page);
        $this->assertStringContainsString(route('members.lookup'), $page, 'the field is fed by the member lookup');
        $this->assertStringContainsString('data-username="'.$writer->username.'"', $page, 'the resolved author shows as a chip');
    }

    public function test_an_author_who_does_not_exist_is_named_instead_of_silently_matching_nothing(): void
    {
        $this->actingAs($this->makeUser())
            ->get('/search?q=Postgres&author=nobody_at_all')
            ->assertOk()
            ->assertSee('No member called');
    }

    public function test_a_search_with_no_match_says_so_plainly(): void
    {
        $this->actingAs($this->makeUser())
            ->get('/search?q=zzzznothingmatchesthis')
            ->assertOk()
            ->assertSee('No results for');
    }

    public function test_search_is_reachable_for_a_signed_in_member(): void
    {
        $this->actingAs($this->makeUser())->get('/search')->assertOk();
    }
}
