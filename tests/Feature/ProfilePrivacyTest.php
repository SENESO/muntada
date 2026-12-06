<?php

namespace Tests\Feature;

use App\Models\ProfilePost;

class ProfilePrivacyTest extends ForumTestCase
{
    public function test_by_default_anyone_may_post_on_a_profile(): void
    {
        $owner = $this->makeUser();
        $visitor = $this->makeUser();

        $this->actingAs($visitor)
            ->post('/members/'.$owner->id.'/profile-posts', ['message' => 'Hello.'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, ProfilePost::where('profile_user_id', $owner->id)->count());
    }

    public function test_a_member_can_close_their_wall(): void
    {
        $owner = $this->makeUser(['profile_post_privacy' => 'nobody']);
        $visitor = $this->makeUser();

        $this->actingAs($visitor)
            ->post('/members/'.$owner->id.'/profile-posts', ['message' => 'Let me in.'])
            ->assertRedirect()
            ->assertSessionHasErrors('message');

        $this->assertSame(0, ProfilePost::where('profile_user_id', $owner->id)->count());
    }

    public function test_the_wall_still_accepts_posts_from_the_owner(): void
    {
        $owner = $this->makeUser(['profile_post_privacy' => 'nobody']);

        $this->actingAs($owner)
            ->post('/members/'.$owner->id.'/profile-posts', ['message' => 'A note to myself.'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, ProfilePost::where('profile_user_id', $owner->id)->count());
    }

    public function test_followers_only_lets_a_follower_through(): void
    {
        $owner = $this->makeUser(['profile_post_privacy' => 'followed']);
        $follower = $this->makeUser();
        $stranger = $this->makeUser();

        $this->actingAs($follower)->post('/members/'.$owner->id.'/follow')->assertRedirect();

        $this->actingAs($follower)
            ->post('/members/'.$owner->id.'/profile-posts', ['message' => 'From a follower.'])
            ->assertSessionHasNoErrors();

        $this->actingAs($stranger)
            ->post('/members/'.$owner->id.'/profile-posts', ['message' => 'From a stranger.'])
            ->assertSessionHasErrors('message');

        $this->assertSame(1, ProfilePost::where('profile_user_id', $owner->id)->count());
    }

    public function test_the_composer_is_hidden_when_the_wall_is_closed(): void
    {
        $owner = $this->makeUser(['username' => 'closed_wall', 'profile_post_privacy' => 'nobody']);
        $visitor = $this->makeUser();

        $this->actingAs($visitor)
            ->get('/members/'.$owner->id.'/closed_wall?tab=posts')
            ->assertOk()
            ->assertSee('not accepting profile posts')
            ->assertDontSee("Write something on closed_wall");
    }

    public function test_a_member_can_save_the_privacy_setting(): void
    {
        $member = $this->makeUser();

        $this->actingAs($member)
            ->post('/account/preferences', ['profile_post_privacy' => 'followed', 'enabled' => ['email']])
            ->assertRedirect();

        $this->assertSame('followed', $member->fresh()->profile_post_privacy);
    }

    public function test_an_invalid_privacy_value_is_ignored(): void
    {
        $member = $this->makeUser();

        $this->actingAs($member)
            ->post('/account/preferences', ['profile_post_privacy' => 'everyone-i-know', 'enabled' => ['email']])
            ->assertRedirect();

        $this->assertSame('anyone', $member->fresh()->profile_post_privacy);
    }
}
