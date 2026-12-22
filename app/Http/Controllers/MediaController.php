<?php

namespace App\Http\Controllers;

use App\Models\Message;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    /** Types a browser may show in place. Anything else a customer sends is download only. */
    private const INLINE = '#^(image/(jpeg|png|gif|webp)|video/(mp4|webm|3gpp|quicktime)|audio/[\w.+-]+)$#';

    /** Names PHP reports for audio that browsers know by another name. */
    private const BROWSER_NAMES = ['audio/x-m4a' => 'audio/mp4', 'audio/x-hx-aac-adts' => 'audio/aac', 'audio/x-wav' => 'audio/wav'];

    public function show(Message $message)
    {
        abort_unless($message->media_path && Storage::exists($message->media_path), 404);

        $inline = preg_match(self::INLINE, (string) $message->media_mime);

        $name = str_replace(['/', '\\'], '-', $message->media_name ?: basename($message->media_path));
        $type = self::BROWSER_NAMES[$message->media_mime] ?? $message->media_mime;

        // A file response answers range requests, which browsers need to seek in audio and video.
        $response = response()->file(Storage::path($message->media_path), [
            'Content-Type' => $inline ? $type : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);

        return $response->setContentDisposition($inline ? 'inline' : 'attachment', $name, str_replace('%', '', Str::ascii($name)) ?: 'file');
    }

    public function public(Message $message)
    {
        abort_unless($message->direction === 'out' && in_array($message->type, ['image', 'audio'], true), 404);

        return $this->show($message);
    }
}
