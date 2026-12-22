<?php

namespace App\Jobs;

use App\Channels\Channels;
use App\Models\Message;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DownloadMedia implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 120;

    /** Must stay below the queue connection's retry_after. */
    public array $backoff = [30, 120, 600];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Message $message) {}

    public function handle(Channels $channels): void
    {
        if (! $this->message->media_ref || $this->message->media_path) {
            return;
        }

        $file = tempnam(sys_get_temp_dir(), 'media');

        try {
            $channels->for($this->message->conversation)->download($this->message->media_ref, $file);

            $this->message->update([
                'media_path' => Storage::putFile('media/'.$this->message->conversation_id, new File($file)),
                // Read from the file itself, not from what the sender claimed.
                'media_mime' => mime_content_type($file) ?: 'application/octet-stream',
                'error' => null,
            ]);
        } finally {
            @unlink($file);
        }
    }

    public function failed(?Throwable $e): void
    {
        $this->message->update(['error' => 'ফাইলটা ডাউনলোড করা যায়নি।']);
    }
}
