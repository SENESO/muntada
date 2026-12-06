<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TotpService;
use App\Services\TwoFactorService;

class TwoFactorTest extends ForumTestCase
{
    public function test_it_matches_the_rfc_6238_reference_codes(): void
    {
        $totp = new TotpService();
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame('94287082', $totp->code($secret, 59, 8));
        $this->assertSame('07081804', $totp->code($secret, 1111111109, 8));
        $this->assertSame('14050471', $totp->code($secret, 1111111111, 8));
        $this->assertSame('89005924', $totp->code($secret, 1234567890, 8));
        $this->assertSame('69279037', $totp->code($secret, 2000000000, 8));
        $this->assertSame('65353130', $totp->code($secret, 20000000000, 8));
    }

    public function test_a_generated_secret_is_base32_and_round_trips(): void
    {
        $totp = new TotpService();
        $secret = $totp->generateSecret();

        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $secret);
        $this->assertSame(20, strlen($totp->base32Decode($secret)));
    }

    public function test_a_code_is_accepted_within_the_clock_window_and_rejected_outside_it(): void
    {
        $totp = new TotpService();
        $secret = $totp->generateSecret();

        $this->assertTrue($totp->verify($secret, $totp->code($secret)));
        $this->assertTrue($totp->verify($secret, $totp->code($secret, time() - 30)));
        $this->assertFalse($totp->verify($secret, $totp->code($secret, time() - 120)));
        $this->assertFalse($totp->verify($secret, '000000') && $totp->code($secret) !== '000000');
        $this->assertFalse($totp->verify($secret, 'abcdef'));
        $this->assertFalse($totp->verify($secret, '12345'));
    }

    public function test_the_provisioning_uri_carries_the_board_name_and_secret(): void
    {
        $totp = new TotpService();
        $uri = $totp->provisioningUri('ABCDEFGHIJKLMNOP', 'sara_k', 'Muntada');

        $this->assertStringStartsWith('otpauth://totp/Muntada%3Asara_k?', $uri);
        $this->assertStringContainsString('secret=ABCDEFGHIJKLMNOP', $uri);
        $this->assertStringContainsString('issuer=Muntada', $uri);
    }

    protected function enableTwoFactor(User $user): string
    {
        $secret = app(TwoFactorService::class)->newSecret();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_enabled_at' => now(),
            'two_factor_recovery_codes' => app(TwoFactorService::class)->hashRecoveryCodes(['aaaaa-bbbbb', 'ccccc-dddddd']),
        ])->save();

        return $secret;
    }

    public function test_the_security_page_starts_with_two_step_off(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get('/account/security')
            ->assertOk()
            ->assertSee('Two-step verification is')
            ->assertSee('Set up two-step verification')
            ->assertSee('Recent sign-ins');
    }

    public function test_a_wrong_code_does_not_turn_two_step_on_and_a_right_one_does(): void
    {
        $user = $this->makeUser();
        $secret = app(TwoFactorService::class)->newSecret();

        $this->actingAs($user)
            ->withSession(['two_factor.setup_secret' => $secret])
            ->post('/account/security/two-step/confirm', ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertFalse($user->fresh()->hasTwoFactor());

        $this->actingAs($user)
            ->withSession(['two_factor.setup_secret' => $secret])
            ->post('/account/security/two-step/confirm', ['code' => app(TotpService::class)->code($secret)])
            ->assertRedirect()
            ->assertSessionHas('two_factor.new_codes');

        $user->refresh();
        $this->assertTrue($user->hasTwoFactor());
        $this->assertCount(10, $user->two_factor_recovery_codes);
        $this->assertNotContains('aaaaa-bbbbb', $user->two_factor_recovery_codes, 'recovery codes must be stored hashed');
    }

    public function test_a_password_alone_does_not_sign_in_a_member_with_two_step_on(): void
    {
        $user = $this->makeUser(['password' => 'MemberPass2026']);
        $this->enableTwoFactor($user);

        $this->post('/login', ['login' => $user->username, 'password' => 'MemberPass2026'])
            ->assertRedirect(route('login.two-step'));

        $this->assertGuest();
    }

    public function test_the_code_step_signs_the_member_in_and_a_wrong_code_does_not(): void
    {
        $user = $this->makeUser(['password' => 'MemberPass2026']);
        $secret = $this->enableTwoFactor($user);

        $this->withSession(['two_factor.user_id' => $user->id])
            ->post('/login/two-step', ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->withSession(['two_factor.user_id' => $user->id])
            ->post('/login/two-step', ['code' => app(TotpService::class)->code($secret)])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_a_recovery_code_works_once(): void
    {
        $user = $this->makeUser(['password' => 'MemberPass2026']);
        $this->enableTwoFactor($user);

        $this->withSession(['two_factor.user_id' => $user->id])
            ->post('/login/two-step', ['code' => 'aaaaa-bbbbb'])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($user->fresh());
        $this->assertCount(1, $user->fresh()->two_factor_recovery_codes);

        $this->post('/logout');

        $this->withSession(['two_factor.user_id' => $user->id])
            ->post('/login/two-step', ['code' => 'aaaaa-bbbbb'])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_trusted_device_skips_the_code_step_next_time(): void
    {
        $user = $this->makeUser(['password' => 'MemberPass2026']);
        $secret = $this->enableTwoFactor($user);

        $response = $this->withSession(['two_factor.user_id' => $user->id])
            ->post('/login/two-step', ['code' => app(TotpService::class)->code($secret), 'trust_device' => 1])
            ->assertRedirect('/');

        $token = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === TwoFactorService::COOKIE)?->getValue();
        $this->assertNotEmpty($token);
        $this->assertSame(1, $user->twoFactorDevices()->count());

        $this->post('/logout');

        $this->withUnencryptedCookie(TwoFactorService::COOKIE, $token)
            ->post('/login', ['login' => $user->username, 'password' => 'MemberPass2026'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_revoking_a_trusted_device_brings_the_code_step_back(): void
    {
        $user = $this->makeUser(['password' => 'MemberPass2026']);
        $secret = $this->enableTwoFactor($user);

        $response = $this->withSession(['two_factor.user_id' => $user->id])
            ->post('/login/two-step', ['code' => app(TotpService::class)->code($secret), 'trust_device' => 1]);
        $token = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === TwoFactorService::COOKIE)?->getValue();

        $device = $user->twoFactorDevices()->firstOrFail();
        $this->actingAs($user)->delete('/account/security/devices/'.$device->id)->assertRedirect();
        $this->assertSame(0, $user->twoFactorDevices()->count());

        $this->post('/logout');

        $this->withUnencryptedCookie(TwoFactorService::COOKIE, $token)
            ->post('/login', ['login' => $user->username, 'password' => 'MemberPass2026'])
            ->assertRedirect(route('login.two-step'));
        $this->assertGuest();
    }

    public function test_turning_it_off_needs_the_password(): void
    {
        $user = $this->makeUser(['password' => 'MemberPass2026']);
        $this->enableTwoFactor($user);

        $this->actingAs($user)->delete('/account/security/two-step', ['password' => 'not-my-password'])
            ->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->hasTwoFactor());

        $this->actingAs($user)->delete('/account/security/two-step', ['password' => 'MemberPass2026'])
            ->assertRedirect();
        $this->assertFalse($user->fresh()->hasTwoFactor());
    }

    public function test_a_sign_in_is_recorded_and_listed_on_the_security_page(): void
    {
        $user = $this->makeUser(['password' => 'MemberPass2026']);

        $this->post('/login', ['login' => $user->username, 'password' => 'MemberPass2026'])->assertRedirect('/');

        $this->assertSame(1, $user->loginRecords()->count());

        $this->actingAs($user->fresh())->get('/account/security')
            ->assertOk()
            ->assertSee('127.0.0.1');
    }

    public function test_one_member_cannot_revoke_another_members_device(): void
    {
        $owner = $this->makeUser(['password' => 'MemberPass2026']);
        $other = $this->makeUser();
        $this->enableTwoFactor($owner);

        $response = $this->withSession(['two_factor.user_id' => $owner->id])
            ->post('/login/two-step', [
                'code' => app(TotpService::class)->code($owner->fresh()->two_factor_secret),
                'trust_device' => 1,
            ]);
        $device = $owner->twoFactorDevices()->firstOrFail();

        $this->actingAs($other)->delete('/account/security/devices/'.$device->id)->assertForbidden();
        $this->assertSame(1, $owner->twoFactorDevices()->count());
    }
}
