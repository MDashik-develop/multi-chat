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
        return $this->sendAttachment($conversation, 'image', $message);
    }

    public function sendAudio(Conversation $conversation, Message $message): string
    {
        return $this->sendAttachment($conversation, 'audio', $message);
    }

    private function sendAttachment(Conversation $conversation, string $type, Message $message): string
    {
        return $this->send($conversation, ['attachment' => [
            'type' => $type,
            'payload' => ['url' => $this->publicMediaUrl($message)],
        ]]);
    }

    public function react(Conversation $conversation, string $messageId, ?string $emoji): void
    {
        $this->sendReaction($conversation, '/me/messages', $messageId, $emoji);
    }

    public function showTyping(Conversation $conversation): void
    {
        $this->typingOn($conversation, '/me/messages');
    }

    public function profile(Conversation $conversation): array
    {
        $data = $this->profileFields($conversation, 'first_name,last_name');

        return [
            'name' => trim(($data['first_name'] ?? '').' '.($data['last_name'] ?? '')) ?: null,
            'picture' => $data['profile_pic'] ?? null,
        ];
    }

    public function test(): string
    {
        try {
            return $this->call(fn ($http) => $http->get('/me', ['fields' => 'id,name']))['name'] ?? 'Facebook Page';
        } catch (ChannelException $e) {
            // Reading the name needs pages_read_engagement, which messaging does not.
            // subscribe() runs next and fails if the token really is unusable.
            if (in_array($e->getCode(), [10, 100, 200], true)) {
                return 'Facebook Page';
            }

            throw $e;
        }
    }

    public function subscribe(): void
    {
        $this->call(fn ($http) => $http->post('/me/subscribed_apps', [
            'subscribed_fields' => 'messages,messaging_postbacks,message_deliveries,message_reads,message_echoes,message_reactions',
        ]));
    }
}
