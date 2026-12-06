<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $request->input('email'))->first();
        if ($user) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($token), 'created_at' => now()]
            );

            Mail::raw(
                "Hello {$user->username},\n\n".
                "A password reset was requested for your account. Open this link within 60 minutes to choose a new password:\n\n".
                route('password.reset', ['token' => $token, 'email' => $user->email])."\n\n".
                "If you did not request this, you can ignore this message.",
                fn ($mail) => $mail->to($user->email)->subject('Password reset - '.option('boardTitle'))
            );
        }

        return back()->with('success', 'If that address has an account, a reset link is on its way.');
    }

    public function showReset(string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => request('email')]);
    }

    public function reset(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $row = DB::table('password_reset_tokens')->where('email', $validated['email'])->first();
        $expired = $row && Carbon::parse($row->created_at)->addMinutes(60)->isPast();

        if (! $row || $expired || ! Hash::check($validated['token'], $row->token)) {
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired.']);
        }

        $user = User::where('email', $validated['email'])->first();
        if (! $user) {
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired.']);
        }

        // forceFill keeps the model's hashed cast in play; a query-builder update would store the raw password.
        $user->forceFill(['password' => $validated['password']])->save();
        DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

        return redirect()->route('login')->with('success', 'Password updated. You can sign in now.');
    }
}
