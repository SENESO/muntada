<?php

namespace Tests\Feature;

class AuthTest extends ForumTestCase
{
    public function test_the_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Log in');
    }

    public function test_a_member_can_log_in(): void
    {
        $user = $this->makeUser(['username' => 'signin_member']);

        $this->post('/login', ['login' => 'signin_member', 'password' => 'MemberPass2026'])
            ->assertRedirect();

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_a_wrong_password_is_rejected(): void
    {
        $this->makeUser(['username' => 'wrongpass_member']);

        $this->from('/login')
            ->post('/login', ['login' => 'wrongpass_member', 'password' => 'not-the-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors();

        $this->assertGuest();
    }

    public function test_a_member_can_log_out(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/logout')->assertRedirect();
        $this->assertGuest();
    }
}
