<?php

namespace App\Http\Controllers;

use App\Models\Message;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    /** Types a browser may show in place. Anything else a customer sends is download only. */
    private const INLINE = '#^(image/(jpeg|png|gif|webp)|video/(mp4|webm|3gpp|quicktime)|audio/[\w.+-]+)$#';

    public function show(Message $message)
    {
        abort_unless($message->media_path && Storage::exists($message->media_path), 404);

        $name = $message->media_name ?: basename($message->media_path);
        $inline = preg_match(self::INLINE, (string) $message->media_mime);

        return Storage::response($message->media_path, $name, [
            'Content-Type' => $inline ? $message->media_mime : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ], $inline ? 'inline' : 'attachment');
    }

    public function public(Message $message)
    {
        abort_unless($message->direction === 'out' && $message->type === 'image', 404);

        return $this->show($message);
    }
}
