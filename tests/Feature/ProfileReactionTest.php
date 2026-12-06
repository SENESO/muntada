<?php

namespace Tests\Feature;

use App\Models\ContentReaction;
use App\Models\ProfilePost;
use App\Models\ProfilePostComment;
use App\Models\Reaction;

class ProfileReactionTest extends ForumTestCase
{
    protected function wallPostFor($owner, $writer): ProfilePost
    {
        $this->actingAs($writer)
            ->post('/members/'.$owner->id.'/profile-posts', ['message' => 'Left on your wall.'])
            ->assertRedirect();

        return ProfilePost::latest('id')->firstOrFail();
    }

    protected function reaction(string $title): Reaction
    {
        return Reaction::where('title', $title)->firstOrFail();
    }

    public function test_a_member_can_react_to_a_wall_post(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $reactor = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);
        $like = $this->reaction('Like');

        $this->actingAs($reactor)
            ->post('/profile-posts/'.$post->id.'/react', ['reaction_id' => $like->id])
            ->assertRedirect();

        $this->assertDatabaseHas('content_reactions', [
            'content_type' => 'profile_post',
            'content_id' => $post->id,
            'user_id' => $reactor->id,
            'reaction_id' => $like->id,
        ]);
        $this->assertSame(1, $post->fresh()->reaction_count);
    }

    public function test_changing_a_reaction_replaces_it_instead_of_stacking(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $reactor = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);

        $this->actingAs($reactor)->post('/profile-posts/'.$post->id.'/react', ['reaction_id' => $this->reaction('Like')->id]);
        $this->actingAs($reactor)->post('/profile-posts/'.$post->id.'/react', ['reaction_id' => $this->reaction('Love')->id]);

        $rows = ContentReaction::where('content_type', 'profile_post')
            ->where('content_id', $post->id)
            ->where('user_id', $reactor->id)
            ->get();

        $this->assertCount(1, $rows);
        $this->assertSame($this->reaction('Love')->id, $rows->first()->reaction_id);
        $this->assertSame(1, $post->fresh()->reaction_count);
    }

    public function test_reacting_again_with_the_same_reaction_removes_it(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $reactor = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);
        $like = $this->reaction('Like');

        $this->actingAs($reactor)->post('/profile-posts/'.$post->id.'/react', ['reaction_id' => $like->id]);
        $this->actingAs($reactor)->post('/profile-posts/'.$post->id.'/react', ['reaction_id' => $like->id]);

        $this->assertSame(0, ContentReaction::where('content_type', 'profile_post')->where('content_id', $post->id)->count());
        $this->assertSame(0, $post->fresh()->reaction_count);
    }

    public function test_a_member_can_react_to_a_wall_comment(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $reactor = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);

        $this->actingAs($writer)
            ->post('/profile-posts/'.$post->id.'/comments', ['message' => 'A comment on the wall.'])
            ->assertRedirect();

        $comment = ProfilePostComment::latest('id')->firstOrFail();

        $this->actingAs($reactor)
            ->post('/profile-post-comments/'.$comment->id.'/react', ['reaction_id' => $this->reaction('Haha')->id])
            ->assertRedirect();

        $this->assertDatabaseHas('content_reactions', [
            'content_type' => 'profile_post_comment',
            'content_id' => $comment->id,
            'user_id' => $reactor->id,
        ]);
    }

    public function test_the_wall_shows_the_reaction_the_member_gave(): void
    {
        $owner = $this->makeUser(['username' => 'wall_owner']);
        $writer = $this->makeUser();
        $reactor = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);
        $wow = $this->reaction('Wow');

        $this->actingAs($reactor)->post('/profile-posts/'.$post->id.'/react', ['reaction_id' => $wow->id]);

        $this->actingAs($reactor)
            ->get('/members/'.$owner->id.'/wall_owner?tab=posts')
            ->assertOk()
            ->assertSee('profile-posts/'.$post->id.'/react', false);
    }

    public function test_the_alert_row_carries_the_same_artwork(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $reactor = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);
        $love = $this->reaction('Love');

        $this->actingAs($reactor)->post('/profile-posts/'.$post->id.'/react', ['reaction_id' => $love->id]);

        $alert = \App\Models\Alert::where('action', 'reaction')->firstOrFail();
        $this->assertSame('Love', $alert->extra['reaction']);

        $this->actingAs($alert->user)
            ->get('/account/alerts')
            ->assertOk()
            ->assertSee('/assets/reactions/love.svg', false);
    }

    public function test_a_guest_cannot_react_to_a_wall_post(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);
        $this->post('/logout');

        $this->post('/profile-posts/'.$post->id.'/react', ['reaction_id' => $this->reaction('Like')->id])
            ->assertRedirect('/login');

        $this->assertSame(0, $post->fresh()->reaction_count);
    }
}
