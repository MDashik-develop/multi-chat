<?php

namespace App\Channels;

use App\Enums\Channel;
use App\Models\Conversation;

class Channels
{
    public function driver(Channel $channel): ChannelDriver
    {
        return match ($channel) {
            Channel::Messenger => app(MessengerDriver::class),
            Channel::Instagram => app(InstagramDriver::class),
            Channel::WhatsApp => app(WhatsAppDriver::class),
        };
    }

    public function for(Conversation $conversation): ChannelDriver
    {
        return $conversation->is_demo ? app(DemoDriver::class) : $this->driver($conversation->channel);
    }
}
