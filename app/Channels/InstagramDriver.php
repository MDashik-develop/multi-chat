<?php

namespace App\Channels;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/** @see https://developers.facebook.com/docs/instagram-platform/instagram-api-with-instagram-login/messaging-api */
class InstagramDriver extends MetaDriver
{
    protected string $host = 'https://graph.instagram.com';

    protected function token(): string
    {
        return $this->setting('instagram_token', 'Instagram Access Token');
    }

    private function send(Conversation $conversation, array $message): string
    {
        return $this->messageId($this->call(fn ($http) => $http->post('/me/messages', [
            'recipient' => ['id' => $conversation->external_id],
            'message' => $message,
        ])), 'message_id');
    }

    public function sendText(Conversation $conversation, string $text): string
    {
        return $this->send($conversation, ['text' => $text]);
    }

    public function sendImage(Conversation $conversation, Message $message): string
    {
        return $this->send($conversation, ['attachments' => [[
            'type' => 'image',
            'payload' => ['url' => $this->publicMediaUrl($message)],
        ]]]);
    }

    public function sendAudio(Conversation $conversation, Message $message): string
    {
        return $this->send($conversation, ['attachment' => [
            'type' => 'audio',
            'payload' => ['url' => $this->publicMediaUrl($message)],
        ]]);
    }

    public function profile(Conversation $conversation): array
    {
        $data = $this->call(fn ($http) => $http->get('/'.$conversation->external_id, ['fields' => 'name,username']));

        return ['name' => $data['name'] ?? null, 'username' => $data['username'] ?? null];
    }

    private function account(): array
    {
        return $this->call(fn ($http) => $http->get('/me', ['fields' => 'user_id,username']));
    }

    public function test(): string
    {
        return '@'.($this->account()['username'] ?? 'instagram');
    }

    public function subscribe(): void
    {
        $id = $this->messageId($this->account(), 'user_id');

        $this->call(fn ($http) => $http->post("/{$id}/subscribed_apps", [
            'subscribed_fields' => 'messages,messaging_postbacks,messaging_seen',
        ]));
    }

    /** Long-lived tokens last 60 days; refreshing one gives it another 60. */
    public function refreshToken(): void
    {
        // This endpoint has no version prefix.
        $data = $this->call(fn () => Http::acceptJson()->connectTimeout(5)->timeout(20)
            ->get($this->host.'/refresh_access_token', [
                'grant_type' => 'ig_refresh_token',
                'access_token' => $this->token(),
            ]));

        Setting::put('instagram_token', $this->messageId($data, 'access_token'));
    }
}
