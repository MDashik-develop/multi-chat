<?php

namespace Tests\Feature;

use App\Enums\Channel;
use App\Jobs\ReplyWithAi;
use App\Models\AiInstruction;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Setting;
use App\Models\User;
use App\Services\Inbox;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AiReplyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $settings = ['ai_enabled' => '1', 'ai_channels' => 'messenger', 'ai_gemini_key' => 'gem-key', 'messenger_page_token' => 'page-token', 'whatsapp_token' => 'wa-token', 'whatsapp_phone_number_id' => '111'];
        foreach ($settings as $key => $value) {
            Setting::put($key, $value);
        }
        AiInstruction::create(['title' => 'Prices', 'body' => 'Navy shirt costs 750']);
    }

    private function fakeAnswer(string|Closure $answer): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => fn () => Http::response(['choices' => [['message' => ['content' => is_string($answer) ? $answer : $answer()]]]]),
            'graph.facebook.com/*/me/messages' => fn () => Http::response(['message_id' => uniqid('mid', true)]),
            'graph.facebook.com/*' => Http::response(['first_name' => 'Rahim']),
        ]);
    }

    private function receive(string $body = 'দাম কত?', Channel $channel = Channel::Messenger, array $content = []): Conversation
    {
        $inbox = app(Inbox::class);
        $conversation = $inbox->conversation($channel, 'CUST', $channel === Channel::WhatsApp ? ['phone' => '88017'] : []);
        $inbox->record($conversation, 'in', uniqid('in', true), now(), ['type' => 'text', 'body' => $body, ...$content]);

        return $conversation->refresh();
    }

    private function sentToCustomer(): int
    {
        return Http::recorded(fn ($request) => str_ends_with($request->url(), '/messages') && ! isset($request['sender_action']) && ! isset($request['typing_indicator']))->count();
    }

    public function test_ai_answers_through_the_inbox_and_never_sees_a_channel_token(): void
    {
        $this->fakeAnswer('দাম ৭৫০ টাকা।');

        $conversation = $this->receive();

        $reply = $conversation->messages()->where('direction', 'out')->sole();
        $this->assertSame(['দাম ৭৫০ টাকা।', true, null, 'sent'], [$reply->body, $reply->is_ai, $reply->user_id, $reply->status]);
        $this->assertSame(0, $conversation->unread_count);
        $toAi = Http::recorded(fn ($request) => str_contains($request->url(), 'googleapis'))->sole()[0];
        $this->assertSame('https://generativelanguage.googleapis.com/v1beta/openai/chat/completions', $toAi->url());
        $this->assertTrue($toAi->hasHeader('Authorization', 'Bearer gem-key'));
        $this->assertStringContainsString('Navy shirt costs 750', $toAi['messages'][0]['content']);
        $this->assertSame(['role' => 'user', 'content' => 'দাম কত?'], $toAi['messages'][1]);
        $this->assertStringNotContainsString('page-token', $toAi->body());
    }

    public function test_customer_sees_typing_while_the_ai_writes_and_a_refusal_does_not_matter(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['choices' => [['message' => ['content' => 'জি']]]]),
            'graph.facebook.com/*/me/messages' => fn ($request) => isset($request['sender_action'])
                ? Http::response(['error' => ['code' => 100]], 400)
                : Http::response(['message_id' => uniqid('m', true)]),
            'graph.facebook.com/*' => Http::response([]),
        ]);

        $this->receive();
        $this->receive();

        Http::assertSentInOrder([
            fn ($request) => str_contains($request->url(), 'CUST'),
            fn ($request) => ($request['sender_action'] ?? null) === 'typing_on' && $request['recipient']['id'] === 'CUST',
            fn ($request) => str_contains($request->url(), 'googleapis'),
            fn ($request) => isset($request['message']),
            fn ($request) => str_contains($request->url(), 'googleapis'),
            fn ($request) => isset($request['message']),
        ]);
    }

    public function test_ai_learns_which_message_the_customer_answers(): void
    {
        $this->fakeAnswer('জি');
        $first = $this->receive('নেভি শার্ট')->messages()->where('direction', 'in')->sole();

        $this->receive('এটা লাগবে', content: ['reply_to' => $first->external_id]);

        $asked = Http::recorded(fn ($request) => str_contains($request->url(), 'googleapis'))->last()[0]['messages'];
        $this->assertSame('[in reply to: নেভি শার্ট] এটা লাগবে', end($asked)['content']);
    }

    public function test_gpt_is_used_once_it_is_selected(): void
    {
        Setting::put('ai_provider', 'gpt');
        Setting::put('ai_gpt_key', 'gpt-key');
        Http::fake([
            'api.openai.com/v1/chat/completions' => Http::response(['choices' => [['message' => ['content' => 'জি']]]]),
            'graph.facebook.com/*' => Http::response(['message_id' => 'm1']),
        ]);

        $this->receive();

        Http::assertSent(fn ($request) => str_contains($request->url(), 'api.openai.com') && $request->hasHeader('Authorization', 'Bearer gpt-key'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'googleapis'));
    }

    public function test_only_selected_channels_are_answered(): void
    {
        $this->fakeAnswer('hi');

        $this->receive(channel: Channel::WhatsApp);

        Http::assertNothingSent();
    }

    public function test_switched_off_ai_answers_nobody(): void
    {
        Setting::put('ai_enabled', null);
        $this->fakeAnswer('hi');

        $this->receive();

        $this->assertSame(0, $this->sentToCustomer());
    }

    public function test_handoff_tells_the_customer_marks_the_chat_and_stops_the_ai(): void
    {
        $this->fakeAnswer('[HANDOFF] একজন সহকর্মী শীঘ্রই উত্তর দেবেন।');

        $conversation = $this->receive('মানুষের সাথে কথা বলব');
        $this->assertSame(['handoff', 1], [$conversation->ai_status, $conversation->unread_count]);
        $this->assertSame('একজন সহকর্মী শীঘ্রই উত্তর দেবেন।', $conversation->messages()->where('direction', 'out')->sole()->body);

        $this->receive('আছেন?');
        $this->assertSame(1, $this->sentToCustomer());
        $this->actingAs(User::factory()->create())->get('/')->assertSee('মানুষ দরকার');
    }

    public function test_no_reply_marker_sends_nothing(): void
    {
        $this->fakeAnswer('[NO_REPLY]');

        $conversation = $this->receive('ধন্যবাদ');

        $this->assertSame(0, $this->sentToCustomer());
        $this->assertNull($conversation->ai_status);
    }

    public function test_staff_reply_pauses_the_ai_until_it_is_switched_back_on(): void
    {
        $this->fakeAnswer('জি');
        $this->actingAs(User::factory()->create());
        $conversation = $this->receive();

        $this->postJson(route('chat.send', $conversation), ['body' => 'আমি দেখছি'])->assertOk();
        $this->receive('ঠিক আছে');
        $this->assertSame(1, $conversation->messages()->where('is_ai', true)->count());

        $this->patch(route('chat.update', $conversation), ['ai' => 1]);
        $this->receive('আর কিছু?');
        $this->assertSame(2, $conversation->messages()->where('is_ai', true)->count());
    }

    public function test_answer_is_dropped_when_someone_replies_while_it_is_being_written(): void
    {
        $this->fakeAnswer(function (): string {
            Conversation::sole()->messages()->create(['direction' => 'out', 'body' => 'staff', 'status' => 'sent', 'sent_at' => now()]);

            return 'late';
        });

        $this->receive();

        $this->assertDatabaseMissing('messages', ['body' => 'late']);
    }

    public function test_old_messages_are_not_answered(): void
    {
        $this->fakeAnswer('hi');
        $inbox = app(Inbox::class);

        $inbox->record($inbox->conversation(Channel::Messenger, 'CUST'), 'in', 'old', now()->subHours(2), ['type' => 'text', 'body' => 'hello']);

        $this->assertSame(0, $this->sentToCustomer());
    }

    public function test_an_endless_exchange_is_cut_off(): void
    {
        $this->fakeAnswer('hi');
        $conversation = app(Inbox::class)->conversation(Channel::Messenger, 'CUST');
        Message::insert(array_fill(0, ReplyWithAi::MAX_PER_HOUR, ['conversation_id' => $conversation->id, 'direction' => 'out', 'body' => 'x', 'is_ai' => true, 'status' => 'sent', 'sent_at' => now()->subMinutes(5)]));

        $this->assertSame('handoff', $this->receive()->ai_status);
        $this->assertSame(0, $this->sentToCustomer());
    }

    public function test_provider_failure_sends_nothing_and_is_shown_to_the_admin(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([['error' => ['message' => 'API key not valid']]], 401),
            'graph.facebook.com/*' => Http::response(['first_name' => 'Rahim']),
        ]);

        $conversation = $this->receive();

        $this->assertSame([0, 1], [$this->sentToCustomer(), $conversation->unread_count]);
        $this->actingAs(User::factory()->admin()->create())->get('/ai')->assertOk()->assertSee('API key not valid')->assertDontSee('gem-key');
    }

    public function test_unreachable_and_slow_providers_are_told_apart(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $attempts = 0;
        $error = 'cURL error 28: Failed to connect to generativelanguage.googleapis.com port 443 after 10001 ms: Timeout was reached (see https://curl.haxx.se)';
        Http::fake(function () use (&$attempts, &$error): never {
            $attempts++;
            throw new ConnectionException($error);
        });

        $this->post('/ai/try', ['question' => 'hi'])->assertSessionHasErrors('question');
        $this->assertStringContainsString('হোস্টিং', session('errors')->first('question'));
        $this->assertSame(2, $attempts);

        [$attempts, $error] = [0, 'cURL error 28: Operation timed out after 60001 milliseconds with 0 bytes received'];
        $this->post('/ai/try', ['question' => 'hi'])->assertSessionHasErrors('question');
        $this->assertStringContainsString('সেকেন্ডের মধ্যে উত্তর দেয়নি', session('errors')->first('question'));
        $this->assertSame(1, $attempts);
    }

    public function test_admin_can_see_what_the_ai_did_with_the_last_message(): void
    {
        $this->fakeAnswer('জি');
        $admin = User::factory()->admin()->create();

        $conversation = $this->receive();
        $this->actingAs($admin)->get('/ai')->assertOk()->assertSee('উত্তর দিয়েছে');

        $conversation->update(['ai_status' => 'paused']);
        $this->receive();
        $this->get('/ai')->assertSee('রোবট আইকনে');
    }

    public function test_interrupted_job_answers_once_when_it_runs_again(): void
    {
        $this->fakeAnswer('জি');
        Queue::fake([ReplyWithAi::class]);
        $message = $this->receive()->messages()->sole();

        foreach ([1, 2] as $attempt) {
            app()->call([new ReplyWithAi($message), 'handle']);
        }

        $this->assertSame(1, $this->sentToCustomer());
    }

    /** A voice message whose file has already arrived. */
    private function receiveVoice(string $mime = 'audio/ogg'): Conversation
    {
        Storage::fake();
        Storage::put('media/voice', 'sound');

        return $this->receive('', content: ['type' => 'audio', 'body' => null, 'media_path' => 'media/voice', 'media_mime' => $mime]);
    }

    private function fakeGeminiVoice(string $heard): void
    {
        Http::fake([
            '*:generateContent' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'thinking', 'thought' => true], ['text' => $heard]]]]]]),
            '*/chat/completions' => Http::response(['choices' => [['message' => ['content' => 'দাম ৭৫০ টাকা।']]]]),
            'graph.facebook.com/*' => fn () => Http::response(['message_id' => uniqid('m', true)]),
        ]);
    }

    public function test_voice_message_is_written_down_and_answered(): void
    {
        $this->fakeGeminiVoice('নেভি শার্টের দাম কত?');

        $conversation = $this->receiveVoice('video/mp4');

        $this->assertSame('নেভি শার্টের দাম কত?', $conversation->messages()->where('direction', 'in')->sole()->transcript);
        $this->assertSame('দাম ৭৫০ টাকা।', $conversation->messages()->where('direction', 'out')->sole()->body);
        Http::assertSent(fn ($request) => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent'
            && $request->hasHeader('x-goog-api-key', 'gem-key') && ! $request->hasHeader('Authorization')
            && $request['contents'][0]['parts'][1]['inline_data'] === ['mime_type' => 'audio/m4a', 'data' => base64_encode('sound')]);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/chat/completions') && $request['messages'][1]['content'] === '[voice message] নেভি শার্টের দাম কত?');
        $this->actingAs(User::factory()->create())->get(route('chat', $conversation))->assertSee('নেভি শার্টের দাম কত?');
    }

    public function test_unclear_voice_is_marked_so_the_ai_can_ask_again(): void
    {
        $this->fakeGeminiVoice('[UNCLEAR]');

        $this->receiveVoice();

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/chat/completions') && $request['messages'][1]['content'] === '[unclear voice message]');
    }

    public function test_gpt_writes_voice_down_too(): void
    {
        Setting::put('ai_provider', 'gpt');
        Setting::put('ai_gpt_key', 'gpt-key');
        Http::fake([
            'api.openai.com/v1/audio/transcriptions' => Http::response(['text' => 'দাম কত?']),
            'api.openai.com/v1/chat/completions' => Http::response(['choices' => [['message' => ['content' => 'জি']]]]),
            'graph.facebook.com/*' => Http::response(['message_id' => 'm1']),
        ]);

        $conversation = $this->receiveVoice();

        $this->assertSame('দাম কত?', $conversation->messages()->where('direction', 'in')->sole()->transcript);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/audio/transcriptions') && $request->hasFile('file', 'sound', 'voice.ogg'));
    }

    public function test_voice_that_cannot_be_heard_goes_to_the_ai_as_a_marker(): void
    {
        $this->fakeGeminiVoice('unused');

        $conversation = $this->receiveVoice('audio/AMR');

        $this->assertNull($conversation->messages()->where('direction', 'in')->sole()->transcript);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/chat/completions') && $request['messages'][1]['content'] === '[voice message]');
    }

    public function test_photo_reaches_the_ai_only_as_a_marker(): void
    {
        $this->fakeAnswer('[HANDOFF]');

        $this->receive('', content: ['type' => 'image', 'body' => null]);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'googleapis') && $request['messages'][1]['content'] === '[photo]');
    }

    public function test_only_admins_manage_the_ai(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/ai')->assertForbidden();
        $this->put('/ai', ['provider' => 'gpt'])->assertForbidden();
        $this->post('/ai/try', ['question' => 'x'])->assertForbidden();
        $this->post('/ai/instructions', ['title' => 'x', 'body' => 'x'])->assertForbidden();
    }

    public function test_ai_cannot_be_switched_on_without_what_it_needs_but_the_rest_is_saved(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        AiInstruction::query()->delete();

        $this->put('/ai', ['enabled' => 1, 'provider' => 'gpt', 'model' => ['gpt' => 'my-model']])->assertSessionHasErrors('enabled');

        $this->assertNull(Setting::get('ai_enabled'));
        $this->assertSame('my-model', Setting::get('ai_gpt_model'));
        $this->assertSame('gem-key', Setting::get('ai_gemini_key'));
    }

    public function test_settings_and_instructions_are_saved(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->put('/ai', ['enabled' => 1, 'provider' => 'gpt', 'key' => ['gpt' => 'new-key'], 'channels' => ['instagram', 'whatsapp']])->assertSessionHasNoErrors();
        $this->assertSame(['1', 'gpt', 'new-key', 'instagram,whatsapp'], array_map(Setting::get(...), ['ai_enabled', 'ai_provider', 'ai_gpt_key', 'ai_channels']));
        $this->put('/ai', ['provider' => 'gpt', 'url' => ['gpt' => 'http://insecure.example']])->assertSessionHasErrors('url.gpt');

        $this->post('/ai/instructions', ['title' => 'Tone', 'body' => 'Be polite'])->assertSessionHasNoErrors();
        $instruction = AiInstruction::firstWhere('title', 'Tone');
        $this->put(route('ai.instructions.update', $instruction), ['title' => 'Tone', 'body' => 'Be brief']);
        $this->assertSame(['Be brief', false], [$instruction->refresh()->body, $instruction->is_active]);
        $this->delete(route('ai.instructions.destroy', $instruction));
        $this->assertModelMissing($instruction);
    }

    public function test_trying_out_shows_the_answer_without_sending_it(): void
    {
        $this->fakeAnswer('দাম ৭৫০ টাকা।');
        $this->actingAs(User::factory()->admin()->create());

        $this->followingRedirects()->post('/ai/try', ['question' => 'দাম?'])->assertOk()->assertSee('দাম ৭৫০ টাকা।');

        $this->assertSame(0, $this->sentToCustomer());
        $this->assertDatabaseEmpty('messages');
    }

    public function test_privacy_page_names_the_ai_company_while_it_is_on(): void
    {
        $this->get('/privacy')->assertSee('Google (Gemini)');
        Setting::put('ai_enabled', null);
        $this->get('/privacy')->assertDontSee('AI assistant');
    }
}
