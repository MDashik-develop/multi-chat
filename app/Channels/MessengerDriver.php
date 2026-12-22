<?php

namespace App\Channels;

use App\Models\Conversation;
use App\Models\Message;

/** @see https://developers.facebook.com/docs/messenger-platform/send-messages */
class MessengerDriver extends MetaDriver
{
    protected function token(): string
    {
        return $this->setting('messenger_page_token', 'Page Access Token');
    }

    private function send(Conversation $conversation, array $message): string
    {
        return $this->messageId($this->call(fn ($http) => $http->post('/me/messages', [
            'recipient' => ['id' => $conversation->external_id],
            'messaging_type' => 'RESPONSE',
            'message' => $message,
        ])), 'message_id');
    }

    public function sendText(Conversation $conversation, string $text): string
    {
        return $this->send($conversation, ['text' => $text]);
    }

    public function sendImage(Conversation $conversation, Message $message): string
    {
        return $this->send($conversation, ['attachment' => [
            'type' => 'image',
            'payload' => ['url' => $this->publicMediaUrl($message)],
        ]]);
    }

    public function profile(Conversation $conversation): array
    {
        $data = $this->call(fn ($http) => $http->get('/'.$conversation->external_id, ['fields' => 'first_name,last_name']));

        return ['name' => trim(($data['first_name'] ?? '').' '.($data['last_name'] ?? '')) ?: null];
    }

    public function test(): string
    {
        return $this->call(fn ($http) => $http->get('/me', ['fields' => 'id,name']))['name'] ?? 'Facebook Page';
    }

    public function subscribe(): void
    {
        $this->call(fn ($http) => $http->post('/me/subscribed_apps', [
            'subscribed_fields' => 'messages,messaging_postbacks,message_deliveries,message_reads,message_echoes',
        ]));
    }
}
