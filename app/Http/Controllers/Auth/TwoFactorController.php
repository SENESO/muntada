<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * The code step after the password. Nothing here signs anyone in until a code
 * from their app, or one of their recovery codes, checks out.
 */
class TwoFactorController extends Controller
{
    public function __construct(protected TwoFactorService $twoFactor) {}

    public function show(Request $request)
    {
        if (! $request->session()->has('two_factor.user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-step');
    }

    public function store(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:24']]);

        $id = $request->session()->get('two_factor.user_id');
        if (! $id) {
            return redirect()->route('login');
        }

        $throttleKey = 'two-step:'.$id.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'code' => 'Too many attempts. Try again in '.RateLimiter::availableIn($throttleKey).' seconds.',
            ]);
        }

        $user = User::find($id);
        if (! $user || ! $user->hasTwoFactor()) {
            $request->session()->forget(['two_factor.user_id', 'two_factor.remember']);

            return redirect()->route('login');
        }

        $code = (string) $request->input('code');
        $passed = $this->twoFactor->verifyCode((string) $user->two_factor_secret, $code)
            || $this->twoFactor->useRecoveryCode($user, $code);

        if (! $passed) {
            RateLimiter::hit($throttleKey, 300);

            throw ValidationException::withMessages([
                'code' => 'That code is not right. Enter the code your app shows now, or one of your recovery codes.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, (bool) $request->session()->pull('two_factor.remember', false));
        $request->session()->forget('two_factor.user_id');
        $request->session()->regenerate();

        $this->twoFactor->recordLogin($user, $request);

        $response = redirect()->intended(route('home'))->with('success', 'Welcome back, '.$user->username.'.');

        if ($request->boolean('trust_device')) {
            $token = $this->twoFactor->trustDevice($user, $request);
            $response->withCookie(cookie(
                TwoFactorService::COOKIE,
                $token,
                TwoFactorService::TRUST_DAYS * 24 * 60,
                '/',
                null,
                $request->isSecure(),
                true,
                false,
                'lax'
            ));
        }

        return $response;
    }
}
