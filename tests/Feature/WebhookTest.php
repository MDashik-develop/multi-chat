<?php

namespace Tests\Feature;

use App\Enums\Channel;
use App\Jobs\DownloadMedia;
use App\Jobs\FetchProfile;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Setting::put('meta_app_secret', 'meta-secret');
        Setting::put('whatsapp_phone_number_id', '111');
        Setting::put('webhook_verify_token', 'verify-me');
    }

    private function deliver(array $payload, string $secret = 'meta-secret')
    {
        $body = json_encode($payload);

        return $this->call('POST', '/webhooks/meta', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, $secret),
        ], content: $body);
    }

    private function messaging(string $object, array $event): array
    {
        return ['object' => $object, 'entry' => [['id' => 'PAGE', 'time' => 1, 'messaging' => [$event]]]];
    }

    private function incoming(array $message, int $timestamp = 1798000000123): array
    {
        return ['sender' => ['id' => 'CUST'], 'recipient' => ['id' => 'PAGE'], 'timestamp' => $timestamp, 'message' => $message];
    }

    private function whatsapp(array $value, string $number = '111'): array
    {
        return ['object' => 'whatsapp_business_account', 'entry' => [['id' => 'WABA', 'changes' => [['field' => 'messages', 'value' => [
            'messaging_product' => 'whatsapp', 'metadata' => ['phone_number_id' => $number], ...$value,
        ]]]]]];
    }

    private function waText(string $id, array $ids, array $contact = []): array
    {
        return $this->whatsapp([
            'contacts' => [['profile' => ['name' => 'রহিম'], ...$contact]],
            'messages' => [[...$ids, 'id' => $id, 'timestamp' => '1798000000', 'type' => 'text', 'text' => ['body' => 'দাম কত?']]],
        ]);
    }

    public function test_verification_handshake(): void
    {
        $this->get('/webhooks/meta?hub.mode=subscribe&hub.verify_token=verify-me&hub.challenge=42')->assertOk()->assertSeeText('42');
        $this->get('/webhooks/meta?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=42')->assertForbidden();
    }

    public function test_unsigned_or_wrongly_signed_events_are_rejected(): void
    {
        $payload = $this->messaging('page', $this->incoming(['mid' => 'm1', 'text' => 'hi']));

        $this->postJson('/webhooks/meta', $payload)->assertForbidden();
        $this->deliver($payload, 'wrong')->assertForbidden();
        Setting::put('meta_app_secret', null);
        $this->deliver($payload, '')->assertForbidden();
        $this->assertDatabaseEmpty('messages');
    }

    public function test_messenger_message_is_stored_once(): void
    {
        $payload = $this->messaging('page', $this->incoming(['mid' => 'm1', 'text' => 'দাম কত?']));
        $this->deliver($payload)->assertOk();
        $this->deliver($payload)->assertOk();

        $conversation = Conversation::sole();
        $this->assertSame(Channel::Messenger, $conversation->channel);
        $this->assertSame(1, $conversation->unread_count);
        $this->assertSame('দাম কত?', Message::sole()->body);
        Queue::assertPushed(FetchProfile::class, 1);
    }

    public function test_message_ids_are_case_sensitive(): void
    {
        $this->deliver($this->messaging('page', $this->incoming(['mid' => 'mAb', 'text' => 'one'])));
        $this->deliver($this->messaging('page', $this->incoming(['mid' => 'mab', 'text' => 'two'])));
        $this->assertDatabaseCount('messages', 2);
    }

    public function test_instagram_messages_are_read_in_both_shapes(): void
    {
        $this->deliver($this->messaging('instagram', $this->incoming(['mid' => 'i1', 'text' => 'a'])))->assertOk();
        $this->deliver(['object' => 'instagram', 'entry' => [['id' => '77', 'changes' => [
            ['field' => 'messages', 'value' => ['sender' => ['id' => 'CUST'], 'recipient' => ['id' => '77'], 'timestamp' => '1798000100', 'message' => ['mid' => 'i2', 'text' => 'b']]],
            ['field' => 'comments', 'value' => ['id' => '1', 'text' => 'not a chat']],
        ]]]])->assertOk();

        $this->assertSame(['a', 'b'], Conversation::sole()->messages()->orderBy('id')->pluck('body')->all());
        $this->assertSame(1798000100, Message::firstWhere('external_id', 'i2')->sent_at->timestamp);
    }

    public function test_attachments_with_text_are_all_kept(): void
    {
        $this->deliver($this->messaging('page', $this->incoming(['mid' => 'm1', 'text' => 'দেখুন', 'attachments' => [
            ['type' => 'image', 'payload' => ['url' => 'https://cdn.example/a.jpg']],
            ['type' => 'image', 'payload' => ['url' => 'https://cdn.example/b.jpg']],
        ]])));
        $this->assertDatabaseCount('messages', 3);
        Queue::assertPushed(DownloadMedia::class, 2);
    }

    public function test_echo_is_outgoing_and_does_not_open_the_reply_window(): void
    {
        $this->deliver($this->messaging('page', [
            'sender' => ['id' => 'PAGE'], 'recipient' => ['id' => 'CUST'], 'timestamp' => now()->getTimestampMs(),
            'message' => ['mid' => 'e1', 'is_echo' => true, 'text' => 'from phone'],
        ]));
        $conversation = Conversation::sole();
        $this->assertSame('CUST', $conversation->external_id);
        $this->assertSame('out', Message::sole()->direction);
        $this->assertFalse($conversation->canReply());
        $this->assertSame(0, $conversation->unread_count);
    }

    public function test_messenger_receipts_never_move_backwards(): void
    {
        $this->deliver($this->messaging('page', [
            'sender' => ['id' => 'PAGE'], 'recipient' => ['id' => 'CUST'], 'timestamp' => 1000, 'message' => ['mid' => 'e1', 'is_echo' => true, 'text' => 'x'],
        ]));
        $this->deliver($this->messaging('page', ['sender' => ['id' => 'CUST'], 'recipient' => ['id' => 'PAGE'], 'read' => ['watermark' => 1000]]));
        $this->assertSame('read', Message::sole()->status);
        $this->deliver($this->messaging('page', ['sender' => ['id' => 'CUST'], 'recipient' => ['id' => 'PAGE'], 'delivery' => ['mids' => ['e1'], 'watermark' => 1000]]));
        $this->assertSame('read', Message::sole()->status);
    }

    public function test_reply_is_shown_with_the_message_it_answers(): void
    {
        $this->deliver($this->messaging('page', $this->incoming(['mid' => 'm1', 'text' => 'নীল শার্ট'], 1798000000000)));
        $this->deliver($this->messaging('page', $this->incoming(['mid' => 'm2', 'text' => 'এটার দাম?', 'reply_to' => ['mid' => 'm1']], 1798000001000)));
        $this->deliver($this->messaging('page', $this->incoming(['mid' => 'm3', 'text' => 'আর এটা?', 'reply_to' => ['mid' => 'gone']], 1798000002000)));
        $original = Message::firstWhere('external_id', 'm1');

        $this->actingAs(User::factory()->create())->get(route('chat', Conversation::sole()))->assertOk()
            ->assertSee('href="#m'.$original->id.'"', false)->assertSee('পুরোনো একটা মেসেজ');
    }

    public function test_replies_are_read_on_whatsapp_and_for_instagram_stories(): void
    {
        $payload = $this->waText('w1', ['from' => '88017']);
        $payload['entry'][0]['changes'][0]['value']['messages'][0]['context'] = ['from' => '1555', 'id' => 'wamid.old'];
        $this->deliver($payload);
        $this->deliver($this->messaging('instagram', $this->incoming(['mid' => 'i1', 'text' => 'সুন্দর', 'reply_to' => ['story' => ['id' => '1', 'url' => 'https://x']]])));

        $this->assertSame(['wamid.old', Message::STORY], Message::orderBy('id')->pluck('reply_to')->all());
    }

    public function test_reaction_sits_on_its_message_and_can_be_taken_back(): void
    {
        $this->deliver($this->messaging('page', $this->incoming(['mid' => 'm1', 'text' => 'hi'])));
        $react = fn (string $sender, array $reaction) => $this->deliver($this->messaging('page', ['sender' => ['id' => $sender], 'recipient' => ['id' => 'PAGE'], 'timestamp' => 1798000001000, 'reaction' => ['mid' => 'm1', ...$reaction]]))->assertOk();

        $react('PAGE', ['action' => 'react', 'emoji' => '👍']);
        $this->assertNull(Message::sole()->reaction);

        $react('CUST', ['action' => 'react', 'emoji' => '❤️']);
        $this->assertSame('❤️', Message::sole()->reaction);
        $this->assertStringContainsString('❤️', Conversation::sole()->preview);

        $react('CUST', ['action' => 'unreact']);
        $this->assertSame([null, 'hi'], [Message::sole()->reaction, Conversation::sole()->preview]);
    }

    public function test_whatsapp_reaction_is_not_a_message_of_its_own(): void
    {
        $this->deliver($this->waText('w1', ['from' => '88017']));
        $message = Conversation::sole()->messages()->create(['direction' => 'out', 'external_id' => 'out1', 'body' => 'দাম ৫০০', 'status' => 'sent', 'sent_at' => now()]);

        $this->deliver($this->whatsapp(['messages' => [['from' => '88017', 'id' => 'r1', 'timestamp' => '1798000005', 'type' => 'reaction', 'reaction' => ['message_id' => 'out1', 'emoji' => '👍']]]]));
        $this->assertSame([2, '👍'], [Message::count(), $message->fresh()->reaction]);

        $this->deliver($this->whatsapp(['messages' => [['from' => '88017', 'id' => 'r2', 'timestamp' => '1798000006', 'type' => 'reaction', 'reaction' => ['message_id' => 'out1']]]]));
        $this->assertNull($message->fresh()->reaction);
    }

    public function test_instagram_unsend_removes_content(): void
    {
        $this->deliver($this->messaging('instagram', $this->incoming(['mid' => 'i1', 'text' => 'গোপন'])));
        $this->deliver($this->messaging('instagram', $this->incoming(['mid' => 'i1', 'is_deleted' => true])));
        $this->assertNull(Message::sole()->body);
        $this->assertStringNotContainsString('গোপন', Conversation::sole()->preview);
    }

    public function test_whatsapp_customer_keeps_one_conversation_when_ids_change(): void
    {
        $this->deliver($this->waText('w1', ['from' => '88017'], ['wa_id' => '88017']))->assertOk();
        $this->deliver($this->waText('w2', ['from' => '88017', 'from_user_id' => 'BD.1'], ['wa_id' => '88017', 'user_id' => 'BD.1']));
        $this->deliver($this->waText('w3', ['from_user_id' => 'BD.1'], ['user_id' => 'BD.1']));
        $this->deliver($this->waText('w4', ['from' => '88017'], ['wa_id' => '88017']));

        $conversation = Conversation::sole();
        $this->assertSame(['BD.1', '88017', 'রহিম', 4], [$conversation->external_id, $conversation->phone, $conversation->name, $conversation->unread_count]);
    }

    public function test_whatsapp_ignores_other_numbers(): void
    {
        $payload = $this->waText('w1', ['from' => '88017']);
        $payload['entry'][0]['changes'][0]['value']['metadata']['phone_number_id'] = '999';
        $this->deliver($payload)->assertOk();
        $this->assertDatabaseEmpty('messages');
    }

    public function test_whatsapp_failed_status_is_final_and_explained(): void
    {
        $this->deliver($this->waText('w1', ['from' => '88017']));
        $message = Conversation::sole()->messages()->create(['direction' => 'out', 'external_id' => 'out1', 'body' => 'x', 'status' => 'sent', 'sent_at' => now()]);

        $this->deliver($this->whatsapp(['statuses' => [['id' => 'out1', 'status' => 'failed', 'errors' => [['title' => 'T', 'error_data' => ['details' => 'কারণ']]]]]]));
        $this->deliver($this->whatsapp(['statuses' => [['id' => 'out1', 'status' => 'sent']]]));
        $this->assertSame(['failed', 'কারণ'], [$message->fresh()->status, $message->fresh()->error]);
    }

    public function test_late_message_does_not_replace_newer_preview(): void
    {
        $this->deliver($this->messaging('page', $this->incoming(['mid' => 'm2', 'text' => 'new'], 1798000100000)));
        $this->deliver($this->messaging('page', $this->incoming(['mid' => 'm1', 'text' => 'old'], 1798000000000)));
        $this->assertSame('new', Conversation::sole()->preview);
    }

    public function test_whatsapp_media_is_downloaded_with_the_token(): void
    {
        Storage::fake();
        Setting::put('whatsapp_token', 'wa-token');
        Http::fake([
            'graph.facebook.com/v27.0/MEDIA*' => Http::response(['url' => 'https://lookaside.fbsbx.com/x']),
            'lookaside.fbsbx.com/*' => Http::response(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')),
        ]);
        $this->deliver($this->whatsapp(['messages' => [['from' => '88017', 'id' => 'w1', 'timestamp' => '1798000000', 'type' => 'image', 'image' => ['id' => 'MEDIA', 'mime_type' => 'text/html']]]]));

        app()->call([new DownloadMedia(Message::sole()), 'handle']);

        $message = Message::sole();
        $this->assertSame('image/png', $message->media_mime);
        Storage::assertExists($message->media_path);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'lookaside') && $r->hasHeader('Authorization', 'Bearer wa-token'));
    }
}
