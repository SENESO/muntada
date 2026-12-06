<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

class AvatarController extends Controller
{
    public function show(User $user)
    {
        abort_unless($user->avatar_path && Storage::exists($user->avatar_path), 404);

        return Storage::response($user->avatar_path, null, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Generates a coloured initial avatar so every account has a face.
     */
    public function initial(User $user)
    {
        $initial = mb_strtoupper(mb_substr($user->username, 0, 1));
        $palette = ['#0a84ff', '#5e5ce6', '#ff375f', '#ff9f0a', '#30d158', '#64d2ff', '#bf5af2'];
        $color = $palette[crc32($user->username) % count($palette)];

        $size = 192;
        $image = imagecreatetruecolor($size, $size);
        [$r, $g, $b] = sscanf($color, '#%02x%02x%02x');
        $bg = imagecolorallocate($image, $r, $g, $b);
        imagefill($image, 0, 0, $bg);
        $white = imagecolorallocate($image, 255, 255, 255);

        $fontSize = 5; // built-in font, scaled below
        $textWidth = imagefontwidth($fontSize) * strlen($initial);
        $scale = 12;
        $big = imagecreatetruecolor($textWidth * $scale, imagefontheight($fontSize) * $scale);
        imagealphablending($big, false);
        imagesavealpha($big, true);
        $transparent = imagecolorallocatealpha($big, 0, 0, 0, 127);
        imagefill($big, 0, 0, $transparent);
        imagestring($big, $fontSize, 0, 0, $initial, $white);
        imagecopyresampled(
            $image, $big,
            ($size - $textWidth * $scale) / 2, ($size - imagefontheight($fontSize) * $scale) / 2 - 6,
            0, 0,
            $textWidth * $scale, imagefontheight($fontSize) * $scale,
            $textWidth, imagefontheight($fontSize)
        );

        ob_start();
        imagepng($image);
        imagedestroy($image);
        imagedestroy($big);

        return response(ob_get_clean(), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
