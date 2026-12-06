<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailBan;
use App\Models\PermissionEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function show()
    {
        abort_unless(option('registrationEnabled'), 403, 'Registration is currently disabled.');

        return view('auth.register');
    }

    public function store(Request $request)
    {
        abort_unless(option('registrationEnabled'), 403, 'Registration is currently disabled.');

        // Honeypot: bots fill the hidden field, humans never see it.
        if ($request->filled('website_url')) {
            return redirect()->route('home');
        }

        $key = 'register:ip:'.$request->ip();
        if (Cache::get($key, 0) >= 3) {
            throw ValidationException::withMessages(['email' => 'Too many registrations from this address today.']);
        }

        $validated = $request->validate([
            'username' => ['required', 'string', 'min:2', 'max:30', 'regex:/^[A-Za-z0-9_]+$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'captcha_answer' => ['required', 'integer'],
        ], [
            'username.regex' => 'Usernames may only contain letters, numbers and underscores.',
        ]);

        if ((int) $validated['captcha_answer'] !== (int) $request->session()->pull('captcha_answer')) {
            throw ValidationException::withMessages(['captcha_answer' => 'The answer to the verification question is incorrect.']);
        }

        $banned = EmailBan::all()->first(
            fn ($ban) => fnmatch(strtolower($ban->pattern), strtolower($validated['email']))
        );
        if ($banned) {
            throw ValidationException::withMessages(['email' => 'This email address cannot be used to register.']);
        }

        $user = User::create([
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'primary_group_id' => 2,
            'email_verified_at' => now(),
            'last_activity_at' => now(),
        ]);

        Cache::increment($key, 86400);
        \App\Models\DailyStat::bump('registrations');

        Auth::login($user, remember: true);

        return redirect()->route('home')->with('success', 'Welcome to '.option('boardTitle').', '.$user->username.'!');
    }

    public function captcha(Request $request)
    {
        $a = random_int(2, 9);
        $b = random_int(2, 9);
        $request->session()->put('captcha_answer', $a + $b);

        return response()->json(['question' => "What is {$a} + {$b}?"]);
    }
}
