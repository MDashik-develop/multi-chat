<?php

namespace App\Channels;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;

/** Used by practice conversations. Never contacts Meta. */
class DemoDriver implements ChannelDriver
{
    public function sendText(Conversation $conversation, string $text): string
    {
        return 'demo.'.Str::uuid();
    }

    public function sendImage(Conversation $conversation, Message $message): string
    {
        return 'demo.'.Str::uuid();
    }

    public function sendAudio(Conversation $conversation, Message $message): string
    {
        return 'demo.'.Str::uuid();
    }

    public function react(Conversation $conversation, string $messageId, ?string $emoji): void {}

    public function showTyping(Conversation $conversation): void {}

    public function profile(Conversation $conversation): array
    {
        return [];
    }

    public function download(string $mediaRef, string $toFile): Response
    {
        throw new ChannelException('Demo চ্যাটে ডাউনলোড করার মতো ফাইল নেই।');
    }

    public function test(): string
    {
        return 'Demo';
    }

    public function subscribe(): void {}
}
