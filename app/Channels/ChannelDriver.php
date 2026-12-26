<?php

namespace App\Channels;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Client\Response;

interface ChannelDriver
{
    /** Sends the text and returns the channel's message id. */
    public function sendText(Conversation $conversation, string $text): string;

    /** Sends the image stored on the message and returns the channel's message id. */
    public function sendImage(Conversation $conversation, Message $message): string;

    /** Sends the voice recording stored on the message and returns the channel's message id. */
    public function sendAudio(Conversation $conversation, Message $message): string;

    /** Reacts to a customer's message; null takes the reaction back. */
    public function react(Conversation $conversation, string $messageId, ?string $emoji): void;

    /** Shows the customer that an answer is being written, for some twenty seconds. */
    public function showTyping(Conversation $conversation): void;

    /** @return array{name?: ?string, username?: ?string, picture?: ?string} */
    public function profile(Conversation $conversation): array;

    /** Downloads an incoming attachment into the given file. */
    public function download(string $mediaRef, string $toFile): Response;

    /** Checks the saved credentials and returns the connected account's name. */
    public function test(): string;

    /** Asks Meta to deliver this account's events to our webhook. */
    public function subscribe(): void;
}
