<?php

namespace Tests\Feature;

class ProfileWarningsRouteTest extends ForumTestCase
{
    public function test_the_warnings_tab_is_not_swallowed_by_the_profile_slug(): void
    {
        $member = $this->makeUser(['username' => 'warned_member']);
        $staff = $this->makeAdmin();

        $this->actingAs($staff)
            ->get('/members/'.$member->id.'/warnings')
            ->assertOk()
            ->assertSee('Warnings')
            ->assertDontSee('Latest activity');
    }

    public function test_the_warn_form_is_reachable(): void
    {
        $member = $this->makeUser();
        $staff = $this->makeAdmin();

        $this->actingAs($staff)
            ->get('/members/'.$member->id.'/warn')
            ->assertOk();
    }

    public function test_the_profile_still_renders_with_its_slug(): void
    {
        $member = $this->makeUser(['username' => 'slug_member']);

        $this->get('/members/'.$member->id.'/slug_member')->assertOk()->assertSee('slug_member');
    }
}
