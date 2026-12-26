<?php

namespace App\Channels;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/** @see https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/send-messages */
class WhatsAppDriver extends MetaDriver
{
    protected function token(): string
    {
        return $this->setting('whatsapp_token', 'WhatsApp Access Token');
    }

    private function phoneNumberId(): string
    {
        return $this->setting('whatsapp_phone_number_id', 'Phone Number ID');
    }

    private function send(Conversation $conversation, string $type, array $content): string
    {
        // Customers with a username may not share a phone number; they are reached by user id.
        $to = $conversation->phone
            ? ['to' => '+'.$conversation->phone]
            : ['recipient' => $conversation->external_id];

        return $this->messageId($this->call(fn ($http) => $http->post('/'.$this->phoneNumberId().'/messages', [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            ...$to,
            'type' => $type,
            $type => $content,
        ])), 'messages.0.id');
    }

    public function sendText(Conversation $conversation, string $text): string
    {
        return $this->send($conversation, 'text', ['body' => $text, 'preview_url' => true]);
    }

    public function sendImage(Conversation $conversation, Message $message): string
    {
        return $this->sendMedia($conversation, 'image', $message);
    }

    public function sendAudio(Conversation $conversation, Message $message): string
    {
        return $this->sendMedia($conversation, 'audio', $message);
    }

    private function sendMedia(Conversation $conversation, string $type, Message $message): string
    {
        $upload = $this->call(fn ($http) => $http
            ->attach('file', Storage::get($message->media_path), basename($message->media_path), ['Content-Type' => $message->media_mime])
            ->post('/'.$this->phoneNumberId().'/media', ['messaging_product' => 'whatsapp']));

        return $this->send($conversation, $type, ['id' => $this->messageId($upload, 'id'), ...($type === 'image' && filled($message->body) ? ['caption' => $message->body] : [])]);
    }

    public function react(Conversation $conversation, string $messageId, ?string $emoji): void
    {
        $this->send($conversation, 'reaction', ['message_id' => $messageId, 'emoji' => $emoji ?? '']);
    }

    /** WhatsApp ties this to a received message, and marks that message as read. */
    public function showTyping(Conversation $conversation): void
    {
        $latest = $conversation->messages()->where('direction', 'in')->whereNotNull('external_id')->orderByDesc('sent_at')->orderByDesc('id')->value('external_id');

        if ($latest) {
            $this->call(fn ($http) => $http->timeout(8)->post('/'.$this->phoneNumberId().'/messages', [
                'messaging_product' => 'whatsapp',
                'status' => 'read',
                'message_id' => $latest,
                'typing_indicator' => ['type' => 'text'],
            ]));
        }
    }

    public function profile(Conversation $conversation): array
    {
        return []; // WhatsApp includes the name in every webhook.
    }

    public function download(string $mediaRef, string $toFile): Response
    {
        // The link behind a media id expires after five minutes, so look it up every time.
        $url = $this->messageId($this->call(fn ($http) => $http->get('/'.$mediaRef)), 'url');

        return Http::withToken($this->token())->connectTimeout(5)->timeout(90)->sink($toFile)->get($url)->throw();
    }

    public function test(): string
    {
        $data = $this->call(fn ($http) => $http->get('/'.$this->phoneNumberId(), ['fields' => 'display_phone_number,verified_name']));

        return trim(($data['verified_name'] ?? '').' '.($data['display_phone_number'] ?? '')) ?: 'WhatsApp';
    }

    /** Only a CONNECTED number can send and receive. */
    public function numberStatus(): string
    {
        return $this->call(fn ($http) => $http->get('/'.$this->phoneNumberId(), ['fields' => 'status']))['status'] ?? 'UNKNOWN';
    }

    /**
     * Turns a verified number on for the API; Meta's dashboard cannot do this step.
     * The PIN is the number's existing two-step PIN, or becomes it if there was none.
     */
    public function register(string $pin): void
    {
        $this->call(fn ($http) => $http->post('/'.$this->phoneNumberId().'/register', [
            'messaging_product' => 'whatsapp',
            'pin' => $pin,
        ]));
    }

    public function subscribe(): void
    {
        $account = $this->setting('whatsapp_business_account_id', 'Messaging account ID');

        $this->call(fn ($http) => $http->post("/{$account}/subscribed_apps"));
    }
}
