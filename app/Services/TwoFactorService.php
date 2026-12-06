<?php

namespace App\Services;

use App\Models\LoginRecord;
use App\Models\TwoFactorDevice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Two-step verification: the challenge after the password, the recovery codes,
 * the devices a member chooses to trust, and the record of recent sign-ins.
 */
class TwoFactorService
{
    public const COOKIE = 'muntada_2fa';

    /** How long a trusted device is remembered. */
    public const TRUST_DAYS = 30;

    public const RECOVERY_CODE_COUNT = 10;

    public function __construct(protected TotpService $totp) {}

    public function totp(): TotpService
    {
        return $this->totp;
    }

    /** A fresh secret, kept out of the account until a code from it is confirmed. */
    public function newSecret(): string
    {
        return $this->totp->generateSecret();
    }

    public function provisioningUri(User $user, string $secret): string
    {
        return $this->totp->provisioningUri($secret, $user->username, option('boardTitle'));
    }

    public function verifyCode(string $secret, string $code): bool
    {
        return $this->totp->verify($secret, $code);
    }

    /**
     * Recovery codes are shown once and stored hashed, so a copy of the
     * database cannot be used to sign in.
     *
     * @return array<int, string>
     */
    public function generateRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < self::RECOVERY_CODE_COUNT; $i++) {
            $codes[] = Str::lower(Str::random(5).'-'.Str::random(5));
        }

        return $codes;
    }

    /** @param array<int, string> $codes */
    public function hashRecoveryCodes(array $codes): array
    {
        return array_map(fn (string $code) => hash('sha256', Str::lower(trim($code))), $codes);
    }

    /**
     * A recovery code works once: the used one is removed from the account.
     */
    public function useRecoveryCode(User $user, string $code): bool
    {
        $hash = hash('sha256', Str::lower(trim($code)));
        $codes = $user->two_factor_recovery_codes ?? [];

        $index = array_search($hash, $codes, true);
        if ($index === false) {
            return false;
        }

        unset($codes[$index]);
        $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

        return true;
    }

    public function recoveryCodesLeft(User $user): int
    {
        return count($user->two_factor_recovery_codes ?? []);
    }

    /** Whether this request still has to pass a code before it counts as signed in. */
    public function challengeRequired(User $user, Request $request): bool
    {
        if (! $user->hasTwoFactor()) {
            return false;
        }

        return ! $this->isTrustedDevice($user, $request);
    }

    public function isTrustedDevice(User $user, Request $request): bool
    {
        $token = $request->cookie(self::COOKIE);
        if (! is_string($token) || strlen($token) < 20) {
            return false;
        }

        $device = TwoFactorDevice::where('user_id', $user->id)
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if (! $device || $device->expired()) {
            return false;
        }

        $device->forceFill(['last_used_at' => now()])->save();

        return true;
    }

    /** Returns the cookie value for a newly trusted device. */
    public function trustDevice(User $user, Request $request): string
    {
        $token = Str::random(48);

        TwoFactorDevice::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'label' => $this->deviceLabel($request->userAgent()),
            'ip_address' => $request->ip(),
            'expires_at' => now()->addDays(self::TRUST_DAYS),
        ]);

        return $token;
    }

    public function forgetDevice(User $user, Request $request): void
    {
        $token = $request->cookie(self::COOKIE);
        if (is_string($token)) {
            TwoFactorDevice::where('user_id', $user->id)->where('token_hash', hash('sha256', $token))->delete();
        }
    }

    public function recordLogin(User $user, Request $request): void
    {
        LoginRecord::create([
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'created_at' => now(),
        ]);
    }

    public function deviceLabel(?string $agent): string
    {
        $agent = (string) $agent;

        $browser = match (true) {
            str_contains($agent, 'Edg') => 'Edge',
            str_contains($agent, 'OPR') || str_contains($agent, 'Opera') => 'Opera',
            str_contains($agent, 'Firefox') => 'Firefox',
            str_contains($agent, 'Chrome') => 'Chrome',
            str_contains($agent, 'Safari') => 'Safari',
            default => 'Browser',
        };

        $system = match (true) {
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'iPad') => 'iPad',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Mac OS X') || str_contains($agent, 'Macintosh') => 'Mac',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'device',
        };

        return $browser.' on '.$system;
    }
}
