<?php

namespace App\Channels;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Setting;

/**
 * Instagram API with Unified Login, the only setup Meta offers new apps besides Facebook Login.
 * Its docs describe accounts, tokens and webhooks but not yet messaging, so the message
 * bodies here follow the Instagram Login docs.
 *
 * @see https://developers.facebook.com/documentation/instagram-platform/instagram-api-with-unified-login
 */
class InstagramDriver extends MetaDriver
{
    protected function token(): string
    {
        return $this->setting('instagram_token', 'Instagram Access Token');
    }

    private function send(Conversation $conversation, array $message): string
    {
        return $this->messageId($this->call(fn ($http) => $http->post('/'.$this->accountId().'/messages', [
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

    public function react(Conversation $conversation, string $messageId, ?string $emoji): void
    {
        $this->sendReaction($conversation, '/'.$this->accountId().'/messages', $messageId, $emoji);
    }

    public function showTyping(Conversation $conversation): void
    {
        $this->typingOn($conversation, '/'.$this->accountId().'/messages');
    }

    public function profile(Conversation $conversation): array
    {
        $data = $this->profileFields($conversation, 'name,username');

        return ['name' => $data['name'] ?? null, 'username' => $data['username'] ?? null, 'picture' => $data['profile_pic'] ?? null];
    }

    private function accountId(): string
    {
        return Setting::get('instagram_account_id') ?? $this->account()['id'];
    }

    /**
     * The token belongs to a system user, so /me is not the Instagram account.
     *
     * @return array{id: string, username?: string}
     */
    private function account(): array
    {
        $accounts = collect($this->call(fn ($http) => $http->get('/me/assigned_instagram_accounts', ['fields' => 'id,username']))['data'] ?? []);
        $wanted = Setting::get('instagram_account_id');

        if ($accounts->isEmpty()) {
            throw new ChannelException('এই token-এ কোনো Instagram অ্যাকাউন্ট নেই। Token বানানোর সময় অ্যাকাউন্টটা বেছে নিয়েছেন কি না দেখুন।');
        }

        if ($wanted ? ! $accounts->contains('id', $wanted) : $accounts->count() > 1) {
            throw new ChannelException('Instagram Account ID ঘরে এগুলোর একটা দিন: '
                .$accounts->map(fn ($a) => '@'.($a['username'] ?? '?').' = '.$a['id'])->join(', '));
        }

        return $wanted ? $accounts->firstWhere('id', $wanted) : $accounts->first();
    }

    public function test(): string
    {
        $account = $this->account();
        Setting::put('instagram_account_id', $account['id']);

        return '@'.($account['username'] ?? 'instagram');
    }

    public function subscribe(): void
    {
        $this->call(fn ($http) => $http->post('/'.$this->accountId().'/subscribed_apps', [
            'subscribed_fields' => 'messages,messaging_postbacks,messaging_seen,message_reactions',
        ]));
    }
}
