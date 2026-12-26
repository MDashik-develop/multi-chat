<?php

namespace App\Channels;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

abstract class MetaDriver implements ChannelDriver
{
    public const DEFAULT_VERSION = 'v27.0';

    protected string $host = 'https://graph.facebook.com';

    abstract protected function token(): string;

    protected function setting(string $key, string $label): string
    {
        return Setting::get($key) ?? throw new ChannelException("সেটিংসে {$label} দেওয়া নেই।");
    }

    protected function http(): PendingRequest
    {
        return Http::withToken($this->token())
            ->baseUrl($this->host.'/'.Setting::get('graph_version', self::DEFAULT_VERSION))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(20);
    }

    /** Runs a request and turns every kind of failure into a ChannelException. */
    protected function call(callable $request): array
    {
        try {
            /** @var Response $response */
            $response = $request($this->http());
        } catch (ConnectionException) {
            throw new ChannelException('Meta-র সার্ভারের সাথে যোগাযোগ করা যায়নি। মেসেজটা গেছে কি না নিশ্চিত নয়।');
        }

        if ($response->failed()) {
            throw new ChannelException($this->explain($response), (int) $response->json('error.code'));
        }

        return $response->json() ?? [];
    }

    private function explain(Response $response): string
    {
        $code = (int) $response->json('error.code');
        $detail = $response->json('error.error_data.details') ?? $response->json('error.message') ?? 'HTTP '.$response->status();

        Log::warning('Meta API error', ['driver' => static::class, 'status' => $response->status(), 'error' => $response->json('error')]);

        $hint = match ($code) {
            190 => 'Access token-এর মেয়াদ শেষ বা token ভুল। সেটিংসে নতুন token দিন।',
            131047 => '২৪ ঘণ্টা পার হয়ে গেছে, তাই মেসেজ পাঠানো যায়নি।',
            613, 130429 => 'খুব দ্রুত অনেক মেসেজ পাঠানো হয়েছে। একটু পরে চেষ্টা করুন।',
            133005 => 'PIN মিলছে না। এই নম্বরে আগে যে ৬ সংখ্যার two-step PIN দেওয়া ছিল সেটা দিন।',
            133006 => 'নম্বরটা এখনো যাচাই করা হয়নি। আগে Meta-তে SMS বা কলের কোড দিয়ে যাচাই করুন।',
            133008, 133009 => 'ভুল PIN অনেকবার বা খুব দ্রুত দেওয়া হয়েছে। কিছুক্ষণ পরে চেষ্টা করুন।',
            133010, 131045 => 'নম্বরটা register করা হয়নি। সেটিংসের WhatsApp অংশে PIN দিয়ে register করুন।',
            133015 => 'নম্বরটা সবে মোছা হয়েছে। ৫ মিনিট পরে আবার চেষ্টা করুন।',
            133016 => 'অনেকবার register করা হয়েছে। Meta নম্বরটা ৭২ ঘণ্টার জন্য আটকে দিয়েছে।',
            131042 => 'WhatsApp অ্যাকাউন্টে payment method-এ সমস্যা আছে। Meta-র Billing দেখুন।',
            551, 1545041 => 'এই কাস্টমারকে এখন মেসেজ পাঠানো যাচ্ছে না।',
            default => 'Meta মেসেজ বা অনুরোধটা নেয়নি।',
        };

        return "{$hint} ({$code}: {$detail})";
    }

    protected function sendReaction(Conversation $conversation, string $path, string $messageId, ?string $emoji): void
    {
        $this->call(fn ($http) => $http->post($path, [
            'recipient' => ['id' => $conversation->external_id],
            'sender_action' => $emoji === null ? 'unreact' : 'react',
            'payload' => ['message_id' => $messageId, ...($emoji === null ? [] : ['reaction' => $emoji])],
        ]));
    }

    /** Not in Instagram's docs, though it shares Messenger's format; Inbox copes with a refusal. */
    protected function typingOn(Conversation $conversation, string $path): void
    {
        $this->call(fn ($http) => $http->timeout(8)->post($path, [
            'recipient' => ['id' => $conversation->external_id],
            'sender_action' => 'typing_on',
        ]));
    }

    /**
     * Asks for the picture too, and settles for the names if Meta refuses it.
     *
     * @return array<string, mixed>
     */
    protected function profileFields(Conversation $conversation, string $names): array
    {
        $fetch = fn (string $fields): array => $this->call(fn ($http) => $http->get('/'.$conversation->external_id, ['fields' => $fields]));

        try {
            return $fetch($names.',profile_pic');
        } catch (ChannelException) {
            return $fetch($names);
        }
    }

    /** Messenger and Instagram fetch images themselves, so they need a public link. */
    protected function publicMediaUrl(Message $message): string
    {
        $base = $this->setting('public_url', 'Public URL');

        return rtrim($base, '/').URL::temporarySignedRoute('media.public', now()->addHour(), $message, absolute: false);
    }

    protected function messageId(array $response, string $path): string
    {
        return data_get($response, $path) ?? throw new ChannelException('Meta মেসেজের কোনো ID ফেরত দেয়নি।');
    }

    public function download(string $mediaRef, string $toFile): Response
    {
        // Attachment links are pre-signed; the token must not be sent to them.
        return Http::connectTimeout(5)->timeout(90)->sink($toFile)->get($mediaRef)->throw();
    }
}
