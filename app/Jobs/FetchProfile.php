<?php

namespace App\Jobs;

use App\Channels\ChannelDriver;
use App\Channels\ChannelException;
use App\Channels\Channels;
use App\Models\Conversation;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\File;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FetchProfile implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    private const PICTURE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public int $timeout = 120;

    /** Lets a new attempt through if a worker died without finishing. */
    public int $uniqueFor = 3600;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Conversation $conversation) {}

    public function uniqueId(): string
    {
        return (string) $this->conversation->id;
    }

    public function handle(Channels $channels): void
    {
        if (! $this->conversation->needsProfile()) {
            return;
        }
        $this->conversation->update(['profile_checked_at' => now()]);

        $driver = $channels->for($this->conversation);

        try {
            $profile = array_filter($driver->profile($this->conversation));
        } catch (ChannelException) {
            return; // Already logged. The chat works without a name.
        }

        $this->conversation->update(Arr::only($profile, ['name', 'username']));

        if (isset($profile['picture'])) {
            $this->savePicture($driver, $profile['picture']);
        }
    }

    /** Meta's picture links expire within days, so the chat keeps its own copy. */
    private function savePicture(ChannelDriver $driver, string $url): void
    {
        $file = tempnam(sys_get_temp_dir(), 'avatar');

        try {
            $driver->download($url, $file);

            if (! in_array(mime_content_type($file), self::PICTURE_TYPES, true)) {
                return;
            }

            $previous = $this->conversation->avatar_path;
            // Lives with the chat's other files, so deleting the chat removes it too.
            $this->conversation->update(['avatar_path' => Storage::putFile('media/'.$this->conversation->id, new File($file))]);

            if ($previous) {
                Storage::delete($previous);
            }
        } catch (HttpClientException $e) {
            Log::warning('Profile picture could not be downloaded', ['conversation' => $this->conversation->id, 'error' => class_basename($e)]);
        } finally {
            @unlink($file);
        }
    }
}
