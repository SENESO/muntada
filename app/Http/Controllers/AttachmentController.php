<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachmentController extends Controller
{
    protected const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    protected const ALLOWED_MIMES = [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'application/pdf', 'text/plain',
        'application/zip', 'application/x-zip-compressed',
    ];

    public function store(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file'],
            'temp_hash' => ['required', 'string', 'max:40'],
        ]);

        $user = $request->user();
        $file = $request->file('file');

        $maxKb = (int) user_perm('maxAttachmentSizeKb') ?: 4096;
        if ($file->getSize() > $maxKb * 1024) {
            return response()->json(['error' => 'File is too large. Maximum size is '.$maxKb.' KB.'], 422);
        }

        $mime = $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            return response()->json(['error' => 'This file type is not allowed.'], 422);
        }

        $isImage = in_array($mime, self::IMAGE_MIMES, true);
        $filename = Str::random(40).'.'.$this->safeExtension($file, $mime);
        $path = 'attachments/'.date('Y/m').'/'.$filename;

        if ($isImage) {
            $this->storeReencodedImage($file, $mime, $path);
        } else {
            Storage::put($path, $file->get());
        }

        [$width, $height] = $isImage ? (getimagesize(Storage::path($path)) ?: [null, null]) : [null, null];

        $attachment = Attachment::create([
            'user_id' => $user->id,
            'temp_hash' => $request->input('temp_hash'),
            'filename' => mb_substr($file->getClientOriginalName(), 0, 255),
            'stored_path' => $path,
            'mime' => $mime,
            'size' => $file->getSize(),
            'width' => $width,
            'height' => $height,
            'is_image' => $isImage,
        ]);

        return response()->json([
            'id' => $attachment->id,
            'filename' => $attachment->filename,
            'is_image' => $isImage,
            'url' => $attachment->url(),
        ]);
    }

    public function show(Attachment $attachment)
    {
        if ($attachment->content_type === 'post') {
            $post = \App\Models\Post::findOrFail($attachment->content_id);
            abort_unless(node_perm($post->thread->node, 'viewNode'), 403);
        } elseif ($attachment->content_type === 'conversation_message') {
            $message = \App\Models\ConversationMessage::findOrFail($attachment->content_id);
            $isRecipient = $message->conversation->recipients()->where('user_id', auth()->id())->exists();
            abort_unless($isRecipient || auth()->user()?->is_admin, 403);
        } else {
            abort_unless($attachment->user_id === auth()->id(), 403);
        }

        $attachment->increment('view_count');

        return Storage::response($attachment->stored_path, $attachment->filename, [
            'Content-Type' => $attachment->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Attachment $attachment, Request $request)
    {
        abort_unless($attachment->user_id === $request->user()->id
            || ($attachment->content_type === 'post' && $attachment->content_id
                && node_perm(\App\Models\Post::find($attachment->content_id)?->thread->node ?? \App\Models\Node::first(), 'deleteAnyPost')), 403);

        Storage::delete($attachment->stored_path);
        $attachment->delete();

        return response()->json(['ok' => true]);
    }

    protected function safeExtension($file, string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            'text/plain' => 'txt',
            default => 'zip',
        };
    }

    /**
     * Re-encodes uploads through GD so any embedded payload is stripped.
     */
    protected function storeReencodedImage($file, string $mime, string $path): void
    {
        $source = match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($file->getRealPath()),
            'image/png' => imagecreatefrompng($file->getRealPath()),
            'image/gif' => imagecreatefromgif($file->getRealPath()),
            'image/webp' => imagecreatefromwebp($file->getRealPath()),
        };

        if (! $source) {
            abort(422, 'The uploaded image could not be processed.');
        }

        $maxDim = 2048;
        $w = imagesx($source);
        $h = imagesy($source);
        if (max($w, $h) > $maxDim) {
            $scale = $maxDim / max($w, $h);
            $resized = imagescale($source, (int) ($w * $scale), (int) ($h * $scale));
            imagedestroy($source);
            $source = $resized;
        }

        ob_start();
        match ($mime) {
            'image/png' => imagepng($source),
            'image/gif' => imagegif($source),
            'image/webp' => imagewebp($source, null, 85),
            default => imagejpeg($source, null, 88),
        };
        Storage::put($path, ob_get_clean());
        imagedestroy($source);
    }
}
