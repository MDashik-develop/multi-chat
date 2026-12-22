<?php

namespace App\Jobs;

use App\Channels\ChannelException;
use App\Channels\Channels;
use App\Models\Conversation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class FetchProfile implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Conversation $conversation) {}

    public function handle(Channels $channels): void
    {
        try {
            $profile = array_filter($channels->for($this->conversation)->profile($this->conversation));
        } catch (ChannelException) {
            return; // Already logged. The chat works without a name.
        }

        $this->conversation->update($profile);
    }
}
