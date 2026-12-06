<?php

namespace Tests\Feature;

class ProfileTest extends ForumTestCase
{
    public function test_a_profile_shows_the_about_tab_details(): void
    {
        $member = $this->makeUser([
            'username' => 'profile_member',
            'about' => 'Builds small tools.',
            'location' => 'Cairo',
        ]);

        $this->get('/members/'.$member->id.'/profile_member?tab=about')
            ->assertOk()
            ->assertSee('Builds small tools.')
            ->assertSee('Cairo');
    }

    public function test_a_member_can_follow_and_unfollow(): void
    {
        $member = $this->makeUser();
        $other = $this->makeUser();

        $this->actingAs($member)->post('/members/'.$other->id.'/follow')->assertRedirect();
        $this->assertDatabaseHas('user_follow', ['user_id' => $member->id, 'follow_user_id' => $other->id]);

        $this->actingAs($member)->delete('/members/'.$other->id.'/follow')->assertRedirect();
        $this->assertDatabaseMissing('user_follow', ['user_id' => $member->id, 'follow_user_id' => $other->id]);
    }

    public function test_an_unknown_tab_falls_back_to_the_activity_feed(): void
    {
        $member = $this->makeUser(['username' => 'fallback_member']);
        $this->createThreadFor($member, ['title' => 'Activity should show for a bad tab']);

        $this->get('/members/'.$member->id.'/fallback_member?tab=not-a-tab')
            ->assertOk()
            ->assertSee('Activity should show for a bad tab');
    }

    public function test_the_about_tab_links_to_the_members_content(): void
    {
        $member = $this->makeUser(['username' => 'about_links']);

        $this->get('/members/'.$member->id.'/about_links?tab=about')
            ->assertOk()
            ->assertSee('Find content')
            ->assertSee('tab=threads', false)
            ->assertSee('tab=posts', false);
    }

    public function test_profile_tabs_render_for_a_visitor(): void
    {
        $member = $this->makeUser(['username' => 'tabs_member']);
        $this->createThreadFor($member, ['title' => 'A thread from the tabs test']);

        $this->get('/members/'.$member->id.'/tabs_member')->assertOk()->assertSee('A thread from the tabs test');
        $this->get('/members/'.$member->id.'/tabs_member?tab=about')->assertOk();
        $this->get('/members/'.$member->id.'/tabs_member?tab=posts')->assertOk();
    }
}
