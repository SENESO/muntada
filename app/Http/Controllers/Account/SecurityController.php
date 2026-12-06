<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\TwoFactorDevice;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SecurityController extends Controller
{
    public function __construct(protected TwoFactorService $twoFactor) {}

    public function index(Request $request)
    {
        $user = $request->user();

        return view('account.security', [
            'user' => $user,
            'setupSecret' => $request->session()->get('two_factor.setup_secret'),
            'provisioningUri' => $request->session()->get('two_factor.setup_secret')
                ? $this->twoFactor->provisioningUri($user, $request->session()->get('two_factor.setup_secret'))
                : null,
            'recoveryCodes' => $request->session()->get('two_factor.new_codes'),
            'codesLeft' => $this->twoFactor->recoveryCodesLeft($user),
            'devices' => $user->twoFactorDevices()->orderByDesc('last_used_at')->get(),
            'logins' => $user->loginRecords()->take(10)->get(),
        ]);
    }

    public function start(Request $request)
    {
        if ($request->user()->hasTwoFactor()) {
            return back();
        }

        $request->session()->put('two_factor.setup_secret', $this->twoFactor->newSecret());

        return back();
    }

    public function cancel(Request $request)
    {
        $request->session()->forget('two_factor.setup_secret');

        return back();
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);

        $user = $request->user();
        $secret = $request->session()->get('two_factor.setup_secret');

        if (! $secret) {
            return back()->withErrors(['code' => 'The setup expired. Start again.']);
        }

        if (! $this->twoFactor->verifyCode($secret, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is not right. Enter the code your app shows now.']);
        }

        $codes = $this->twoFactor->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_enabled_at' => now(),
            'two_factor_recovery_codes' => $this->twoFactor->hashRecoveryCodes($codes),
        ])->save();

        $request->session()->forget('two_factor.setup_secret');
        $request->session()->flash('two_factor.new_codes', $codes);

        return back()->with('success', 'Two-step verification is on. Save your recovery codes now.');
    }

    public function disable(Request $request)
    {
        $request->validate(['password' => ['required', 'string']]);

        $user = $request->user();

        if (! Hash::check($request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'That password is not right.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_enabled_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        $user->twoFactorDevices()->delete();
        $this->twoFactor->forgetDevice($user, $request);

        return back()->with('success', 'Two-step verification is off.');
    }

    public function regenerateRecoveryCodes(Request $request)
    {
        $request->validate(['password' => ['required', 'string']]);

        $user = $request->user();

        if (! Hash::check($request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'That password is not right.']);
        }

        if (! $user->hasTwoFactor()) {
            return back();
        }

        $codes = $this->twoFactor->generateRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $this->twoFactor->hashRecoveryCodes($codes)])->save();
        $request->session()->flash('two_factor.new_codes', $codes);

        return back()->with('success', 'New recovery codes. The old ones no longer work.');
    }

    public function revokeDevice(Request $request, TwoFactorDevice $device)
    {
        abort_unless($device->user_id === $request->user()->id, 403);

        $device->delete();

        return back()->with('success', 'That device will be asked for a code next time.');
    }

    public function revokeAllDevices(Request $request)
    {
        $request->user()->twoFactorDevices()->delete();
        $this->twoFactor->forgetDevice($request->user(), $request);

        return back()->with('success', 'All trusted devices were signed out.');
    }
}
