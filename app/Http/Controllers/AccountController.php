<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\ThreadWatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function index()
    {
        return view('account.index', ['user' => auth()->user()]);
    }

    public function updateDetails(Request $request)
    {
        abort_unless(user_perm('editProfile'), 403);

        $validated = $request->validate([
            'custom_title' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url', 'max:150'],
            'about' => ['nullable', 'string', 'max:2000'],
            'show_online' => ['nullable', 'boolean'],
        ]);

        $request->user()->update(array_merge($validated, ['show_online' => $request->boolean('show_online')]));

        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if (! Hash::check($validated['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => 'Your current password is incorrect.']);
        }

        $request->user()->update(['password' => $validated['password']]);

        return back()->with('success', 'Password changed.');
    }

    public function updateSignature(Request $request)
    {
        abort_unless(user_perm('useSignature'), 403);

        $validated = $request->validate(['signature' => ['nullable', 'string', 'max:1000']]);
        $request->user()->update($validated);

        return back()->with('success', 'Signature updated.');
    }

    public function updateAvatar(Request $request)
    {
        abort_unless(user_perm('uploadAvatar'), 403);

        $request->validate(['avatar' => ['required', 'image', 'mimes:jpeg,png,gif,webp', 'max:2048']]);

        $source = imagecreatefromstring(file_get_contents($request->file('avatar')->getRealPath()));
        abort_unless($source, 422, 'The image could not be processed.');

        $size = 192;
        $w = imagesx($source);
        $h = imagesy($source);
        $side = min($w, $h);
        $square = imagecreatetruecolor($size, $size);
        imagecopyresampled($square, $source, 0, 0, ($w - $side) / 2, ($h - $side) / 2, $size, $size, $side, $side);
        imagedestroy($source);

        $path = 'avatars/'.$request->user()->id.'.png';
        ob_start();
        imagepng($square);
        Storage::put($path, ob_get_clean());
        imagedestroy($square);

        $request->user()->update(['avatar_path' => $path]);

        return back()->with('success', 'Avatar updated.');
    }

    /** Profile cover: cropped to a wide banner and stored privately. */
    public function updateCover(Request $request)
    {
        $request->validate(['cover' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:4096']]);

        $source = @imagecreatefromstring(file_get_contents($request->file('cover')->getRealPath()));
        abort_unless($source, 422, 'The image could not be processed.');

        $width = 1200;
        $height = 300;
        $w = imagesx($source);
        $h = imagesy($source);
        $ratio = max($width / $w, $height / $h);
        $srcW = (int) round($width / $ratio);
        $srcH = (int) round($height / $ratio);

        $canvas = imagecreatetruecolor($width, $height);
        imagecopyresampled($canvas, $source, 0, 0, (int) (($w - $srcW) / 2), (int) (($h - $srcH) / 2), $width, $height, $srcW, $srcH);
        imagedestroy($source);

        $path = 'covers/'.$request->user()->id.'.jpg';
        ob_start();
        imagejpeg($canvas, null, 88);
        Storage::put($path, ob_get_clean());
        imagedestroy($canvas);

        $request->user()->update(['cover_path' => $path]);

        return back()->with('success', 'Cover updated.');
    }

    public function removeCover(Request $request)
    {
        $user = $request->user();
        if ($user->cover_path) {
            Storage::delete($user->cover_path);
        }
        $user->update(['cover_path' => null]);

        return back()->with('success', 'Cover removed.');
    }

    public function updatePreferences(Request $request)
    {
        $user = $request->user();
        $known = ['post_reply', 'post_mention', 'post_quote', 'post_reaction', 'post_follow', 'post_profile_post', 'email'];
        $enabled = (array) $request->input('enabled', []);
        $optouts = array_values(array_diff($known, $enabled));

        $privacy = $request->input('profile_post_privacy');
        if (in_array($privacy, ['anyone', 'followed', 'nobody'], true)) {
            $user->update(['profile_post_privacy' => $privacy]);
        }

        $user->update([
            'alert_optouts' => array_merge($user->alert_optouts ?? [], [
                'theme' => $request->input('theme', $user->alert_optouts['theme'] ?? 'system'),
                'optouts' => $optouts,
            ]),
        ]);

        return back()->with('success', 'Preferences saved.');
    }

    public function following()
    {
        return view('account.following', [
            'following' => auth()->user()->following()->paginate(30),
        ]);
    }

    public function ignoring()
    {
        return view('account.ignoring', [
            'ignoring' => auth()->user()->ignoredUsers()->paginate(30),
        ]);
    }

    public function watched()
    {
        $watches = ThreadWatch::where('user_id', auth()->id())->with('thread.node')->latest()->paginate(25);

        return view('account.watched', compact('watches'));
    }

    public function watchedForums()
    {
        $watches = \App\Models\NodeWatch::where('user_id', auth()->id())->with('node')->latest()->paginate(25);

        return view('account.watched-forums', compact('watches'));
    }
}
