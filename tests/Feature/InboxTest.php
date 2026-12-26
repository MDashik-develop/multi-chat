<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
        $this->agent = User::factory()->create();
        $this->actingAs($this->agent);
        foreach (['messenger_page_token' => 'pt', 'instagram_token' => 'it', 'instagram_account_id' => '77', 'whatsapp_token' => 'wt', 'whatsapp_phone_number_id' => '111', 'public_url' => 'https://chat.example.com'] as $key => $value) {
            Setting::put($key, $value);
        }
    }

    private function chat(array $attributes = []): Conversation
    {
        return Conversation::create(['channel' => 'messenger', 'external_id' => 'CUST', 'name' => 'রহিম', 'last_inbound_at' => now()->subHour(), 'last_message_at' => now()->subHour(), 'status' => 'open', ...$attributes]);
    }

    public function test_messenger_reply(): void
    {
        Http::fake(['*' => Http::response(['message_id' => 'mid.1'])]);
        $this->postJson(route('chat.send', $this->chat()), ['body' => '৫০০ টাকা'])->assertOk();

        $message = Message::sole();
        $this->assertSame(['sent', 'mid.1', $this->agent->id], [$message->status, $message->external_id, $message->user_id]);
        Http::assertSent(fn ($r) => $r->url() === 'https://graph.facebook.com/v27.0/me/messages'
            && $r->hasHeader('Authorization', 'Bearer pt')
            && $r['recipient']['id'] === 'CUST' && $r['messaging_type'] === 'RESPONSE' && $r['message']['text'] === '৫০০ টাকা');
    }

    public function test_instagram_reply(): void
    {
        Http::fake(['*' => Http::response(['message_id' => 'ig.1'])]);
        $this->postJson(route('chat.send', $this->chat(['channel' => 'instagram'])), ['body' => 'hi'])->assertOk();
        Http::assertSent(fn ($r) => $r->url() === 'https://graph.facebook.com/v27.0/77/messages' && $r->hasHeader('Authorization', 'Bearer it'));
    }

    public function test_whatsapp_uses_phone_or_falls_back_to_user_id(): void
    {
        Http::fake(['*' => Http::sequence()->push(['messages' => [['id' => 'w1']]])->push(['messages' => [['id' => 'w2']]])]);
        $this->postJson(route('chat.send', $this->chat(['channel' => 'whatsapp', 'external_id' => 'BD.1', 'phone' => '88017'])), ['body' => 'a'])->assertOk();
        $this->postJson(route('chat.send', $this->chat(['channel' => 'whatsapp', 'external_id' => 'BD.2'])), ['body' => 'b'])->assertOk();

        Http::assertSent(fn ($r) => ($r['to'] ?? null) === '+88017' && ! isset($r['recipient']));
        Http::assertSent(fn ($r) => ($r['recipient'] ?? null) === 'BD.2' && ! isset($r['to']));
    }

    public function test_image_link_given_to_meta_works_without_login(): void
    {
        Http::fake(['*' => Http::response(['message_id' => 'mid.1'])]);
        $this->post(route('chat.send', $this->chat()), ['image' => UploadedFile::fake()->image('a.jpg')])->assertRedirect();

        $url = Http::recorded()[0][0]['message']['attachment']['payload']['url'];
        $this->assertStringStartsWith('https://chat.example.com/m/', $url);
        auth()->logout();
        $path = substr($url, strlen('https://chat.example.com'));
        $this->get($path)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(strtok($path, '?'))->assertForbidden();
    }

    private function voice(string $format): UploadedFile
    {
        $bytes = $format === 'wav'
            ? 'RIFF'.pack('V', 36 + 320).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 16000, 32000, 2, 16).'data'.pack('V', 320).str_repeat("\0", 320)
            : str_repeat("\xFF\xFB\x90\x64".str_repeat("\0", 413), 4);
        $path = tempnam(sys_get_temp_dir(), 'voice');
        file_put_contents($path, $bytes);

        return new UploadedFile($path, 'voice.'.$format, null, null, true);
    }

    public function test_voice_goes_out_in_each_channels_format(): void
    {
        Http::fake([
            '*/111/media' => Http::response(['id' => 'M1']),
            '*/111/messages' => Http::response(['messages' => [['id' => 'w1']]]),
            'graph.facebook.com/v27.0/me/messages' => Http::response(['message_id' => 'm1']),
            '*/77/messages' => Http::response(['message_id' => 'i1']),
        ]);
        $messenger = $this->chat();
        $instagram = $this->chat(['channel' => 'instagram']);
        $whatsapp = $this->chat(['channel' => 'whatsapp', 'phone' => '88017']);

        $this->postJson(route('chat.send', $messenger), ['audio' => $this->voice('mp3')])->assertOk();
        $this->postJson(route('chat.send', $instagram), ['audio' => $this->voice('wav')])->assertOk();
        $this->postJson(route('chat.send', $whatsapp), ['audio' => $this->voice('mp3')])->assertOk();
        $this->postJson(route('chat.send', $instagram), ['audio' => $this->voice('mp3')])->assertUnprocessable();

        $this->assertSame(['sent', 'sent', 'sent'], Message::pluck('status')->all());
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/77/messages') && $r['message']['attachment']['type'] === 'audio');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/111/messages') && $r['audio'] === ['id' => 'M1']);

        $url = Http::recorded(fn ($r) => str_ends_with($r->url(), '/me/messages') && str_contains($r->url(), 'facebook'))->first()[0]['message']['attachment']['payload']['url'];
        auth()->logout();
        $this->get(substr($url, strlen('https://chat.example.com')), ['Range' => 'bytes=0-3'])
            ->assertStatus(206)->assertHeader('Content-Type', 'audio/mpeg');
    }

    public function test_whatsapp_image_is_uploaded_then_sent(): void
    {
        Http::fake(['*/111/media' => Http::response(['id' => 'M1']), '*/111/messages' => Http::response(['messages' => [['id' => 'w1']]])]);
        $this->postJson(route('chat.send', $this->chat(['channel' => 'whatsapp', 'phone' => '88017'])), ['image' => UploadedFile::fake()->image('a.png')])->assertOk();
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/messages') && $r['image'] === ['id' => 'M1']);
        $this->assertSame('sent', Message::sole()->status);
    }

    public function test_typing_is_shown_to_the_customer_on_each_channel(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);
        $whatsapp = $this->chat(['channel' => 'whatsapp', 'phone' => '88017']);
        $whatsapp->messages()->create(['direction' => 'in', 'external_id' => 'wamid.1', 'body' => 'hi', 'status' => 'received', 'sent_at' => now()]);

        foreach ([$this->chat(), $this->chat(['channel' => 'instagram']), $whatsapp] as $chat) {
            $this->postJson(route('chat.typing', $chat))->assertNoContent();
        }

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/me/messages') && $r->data() === ['recipient' => ['id' => 'CUST'], 'sender_action' => 'typing_on']);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/77/messages') && $r['sender_action'] === 'typing_on');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/111/messages') && $r['message_id'] === 'wamid.1' && $r['typing_indicator'] === ['type' => 'text']);
    }

    public function test_staff_react_on_each_channel_and_take_it_back(): void
    {
        Http::fake(['*' => Http::response(['messages' => [['id' => 'r']]])]);
        $received = fn (Conversation $chat, string $id) => $chat->messages()->create(['direction' => 'in', 'external_id' => $id, 'body' => 'hi', 'status' => 'received', 'sent_at' => now()]);
        $messenger = $this->chat();
        $whatsapp = $this->chat(['channel' => 'whatsapp', 'phone' => '88017']);
        $first = $received($messenger, 'mid.1#1');
        $second = $received($whatsapp, 'wamid.1');

        $this->postJson(route('chat.react', [$messenger, $first]), ['emoji' => '❤️'])->assertOk();
        $this->assertSame('❤️', $first->fresh()->our_reaction);
        Http::assertSent(fn ($r) => $r->data() === ['recipient' => ['id' => 'CUST'], 'sender_action' => 'react', 'payload' => ['message_id' => 'mid.1', 'reaction' => '❤️']]);

        $this->postJson(route('chat.react', [$messenger, $first]), ['emoji' => null])->assertOk();
        $this->assertNull($first->fresh()->our_reaction);
        Http::assertSent(fn ($r) => $r->data() === ['recipient' => ['id' => 'CUST'], 'sender_action' => 'unreact', 'payload' => ['message_id' => 'mid.1']]);

        $this->postJson(route('chat.react', [$whatsapp, $second]), ['emoji' => '👍'])->assertOk();
        Http::assertSent(fn ($r) => ($r['type'] ?? '') === 'reaction' && $r['reaction'] === ['message_id' => 'wamid.1', 'emoji' => '👍']);
    }

    public function test_reaction_that_is_not_possible_is_refused(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 100, 'message' => 'no']], 400)]);
        $chat = $this->chat();
        $message = $chat->messages()->create(['direction' => 'in', 'external_id' => 'm', 'body' => 'hi', 'status' => 'received', 'sent_at' => now()]);

        $this->postJson(route('chat.react', [$chat, $message]), ['emoji' => 'x'])->assertUnprocessable();
        $this->postJson(route('chat.react', [$this->chat(['external_id' => 'other']), $message]), ['emoji' => '👍'])->assertNotFound();
        $this->postJson(route('chat.react', [$chat, $message]), ['emoji' => '👍'])->assertUnprocessable();
        $this->assertNull($message->fresh()->our_reaction);
    }

    public function test_typing_is_not_sent_once_the_window_is_closed(): void
    {
        $this->postJson(route('chat.typing', $this->chat(['last_inbound_at' => now()->subHours(25)])))->assertNoContent();

        Http::assertNothingSent();
    }

    public function test_closed_window_blocks_sending(): void
    {
        $this->postJson(route('chat.send', $this->chat(['last_inbound_at' => now()->subHours(25)])), ['body' => 'hi'])->assertUnprocessable();
        $this->assertDatabaseEmpty('messages');
        Http::assertNothingSent();
    }

    public function test_api_failure_is_shown_on_the_message(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 190, 'message' => 'expired']], 400)]);
        $chat = $this->chat();
        $this->postJson(route('chat.send', $chat), ['body' => 'hi'])->assertOk();
        $this->assertSame('failed', Message::sole()->status);
        $this->get(route('chat', $chat))->assertOk()->assertSee('Access token');
    }

    public function test_echo_that_arrives_first_is_replaced_by_our_copy(): void
    {
        $chat = $this->chat();
        Http::fake(function () use ($chat) {
            $chat->messages()->create(['direction' => 'out', 'external_id' => 'mid.1', 'body' => 'hi', 'status' => 'sent', 'sent_at' => now()]);

            return Http::response(['message_id' => 'mid.1']);
        });
        $this->postJson(route('chat.send', $chat), ['body' => 'hi'])->assertOk();
        $this->assertSame($this->agent->id, Message::sole()->user_id);
    }

    public function test_instagram_limit_counts_bytes(): void
    {
        $this->postJson(route('chat.send', $this->chat(['channel' => 'instagram'])), ['body' => str_repeat('ক', 334)])->assertUnprocessable();
    }

    public function test_pages_filters_and_escaping(): void
    {
        $chat = $this->chat(['unread_count' => 2, 'preview' => '<script>x</script>']);
        $chat->messages()->create(['direction' => 'in', 'external_id' => 'a', 'body' => '<script>alert(1)</script> 100%', 'status' => 'received', 'sent_at' => now()]);
        $this->chat(['channel' => 'whatsapp', 'external_id' => 'x', 'name' => 'করিম']);

        $this->get('/')->assertOk()->assertSee('রহিম')->assertSee('করিম')->assertDontSee('<script>x', false);
        $this->get('/?channel=whatsapp')->assertSee('করিম')->assertDontSee('রহিম');
        $this->get('/?q=100%25')->assertSee('রহিম')->assertDontSee('করিম');
        $this->get('/?view=mine')->assertDontSee('রহিম');
        $this->getJson('/poll?chat='.$chat->id.'&visible=0')->assertOk()->assertJson(['unread' => 1, 'canReply' => true]);
        $this->assertSame(2, $chat->fresh()->unread_count);
        $this->get(route('chat', $chat))->assertOk()->assertDontSee('<script>alert', false);
        $this->assertSame(0, $chat->fresh()->unread_count);
    }

    public function test_assign_note_and_status(): void
    {
        $chat = $this->chat();
        $this->patch(route('chat.update', $chat), ['assigned_to' => $this->agent->id]);
        $this->patch(route('chat.update', $chat), ['status' => 'closed']);
        $this->patch(route('chat.update', $chat), ['note' => 'VIP', 'channel' => 'whatsapp']);
        $chat->refresh();
        $this->assertSame([$this->agent->id, 'closed', 'VIP', 'messenger'], [$chat->assigned_to, $chat->status, $chat->note, $chat->channel->value]);
    }

    public function test_customer_html_file_is_download_only(): void
    {
        Storage::put('media/x.html', '<script>1</script>');
        $message = $this->chat()->messages()->create(['direction' => 'in', 'type' => 'file', 'media_path' => 'media/x.html', 'media_mime' => 'text/html', 'sent_at' => now()]);
        $response = $this->get(route('media', $message))->assertOk()->assertHeader('Content-Type', 'application/octet-stream');
        $this->assertStringStartsWith('attachment', $response->headers->get('Content-Disposition'));
    }

    public function test_access_rules(): void
    {
        $this->get('/settings')->assertForbidden();
        $this->get('/team')->assertForbidden();
        $this->agent->update(['is_active' => false]);
        $this->get('/')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/login');
    }

    public function test_settings_are_encrypted_and_secrets_never_shown(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->put('/settings/messenger', ['messenger_page_token' => 'TOPSECRET'])->assertSessionHasNoErrors();
        $this->get('/settings')->assertOk()->assertDontSee('TOPSECRET')->assertSee('https://chat.example.com/webhooks/meta');
        $this->assertStringNotContainsString('TOPSECRET', DB::table('settings')->where('key', 'messenger_page_token')->value('value'));

        $this->put('/settings/messenger', ['messenger_page_token' => '']);
        $this->assertSame('TOPSECRET', Setting::get('messenger_page_token'));
        $this->put('/settings/messenger', ['clear' => ['messenger_page_token' => 1]]);
        $this->assertNull(Setting::get('messenger_page_token'));
        $this->put('/settings/app', ['public_url' => 'http://x.com'])->assertSessionHasErrors('public_url');
    }

    public function test_guide_is_for_admins_and_shows_the_webhook_values(): void
    {
        $this->get('/guide')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        $page = $this->get('/guide')->assertOk()->assertSee('https://chat.example.com/webhooks/meta');
        $page->assertSee(Setting::get('webhook_verify_token'));
        foreach (['app', 'messenger', 'instagram', 'whatsapp'] as $section) {
            $page->assertSee('id="'.$section.'"', false);
        }
        $this->get('/settings')->assertOk()->assertSee(route('guide'));
    }

    public function test_whatsapp_number_is_registered_then_connected(): void
    {
        $this->post('/settings/whatsapp/register', ['pin' => '123456'])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        Setting::put('whatsapp_business_account_id', '222');
        Http::fake([
            '*/111/register' => Http::sequence()->push(['error' => ['code' => 133005, 'message' => 'PIN mismatch']], 400)->push(['success' => true]),
            '*/222/subscribed_apps' => Http::response(['success' => true]),
            '*/111?fields=status' => Http::sequence()->push(['status' => 'PENDING'])->push(['status' => 'CONNECTED']),
            '*/111?*' => Http::response(['verified_name' => 'Shop', 'display_phone_number' => '+880 1']),
        ]);

        $this->post('/settings/whatsapp/connect')->assertSessionHasErrors('whatsapp');
        $this->assertNull(Setting::get('connected_whatsapp'));

        $this->post('/settings/whatsapp/register', ['pin' => '12'])->assertSessionHasErrors('pin')->assertSessionMissing('_old_input.pin');
        $this->post('/settings/whatsapp/register', ['pin' => '000000'])->assertSessionHasErrors('whatsapp');
        $this->post('/settings/whatsapp/register', ['pin' => '123456'])->assertSessionHasNoErrors();
        $this->assertSame('Shop +880 1', Setting::get('connected_whatsapp'));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/111/register') && $r['pin'] === '123456' && $r['messaging_product'] === 'whatsapp');
    }

    public function test_legal_pages_are_public(): void
    {
        auth()->logout();
        $this->get('/privacy')->assertOk()->assertSee('Privacy Policy');
        Setting::put('business_name', 'Test Shop');
        Setting::put('contact_email', 'privacy@example.com');
        $this->get('/privacy')->assertOk()->assertSee('Test Shop')->assertSee('privacy@example.com');
        $this->get('/data-deletion')->assertOk()->assertSee('privacy@example.com');
    }

    public function test_only_admins_delete_a_chat_and_its_files_go_too(): void
    {
        $chat = $this->chat();
        $other = $this->chat(['external_id' => 'other']);
        foreach ([$chat, $other] as $c) {
            Storage::put("media/{$c->id}/a.jpg", 'x');
            $c->messages()->create(['direction' => 'in', 'type' => 'image', 'media_path' => "media/{$c->id}/a.jpg", 'sent_at' => now()]);
        }

        $this->delete(route('chat.destroy', $chat))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        $this->delete(route('chat.destroy', $chat))->assertRedirect('/');

        $this->assertTrue($other->is(Conversation::sole()));
        $this->assertSame(1, Message::count());
        Storage::assertMissing("media/{$chat->id}/a.jpg");
        Storage::assertExists("media/{$other->id}/a.jpg");
    }

    public function test_saved_tokens_survive_a_new_app_key(): void
    {
        Crypt::swap(new Encrypter(random_bytes(32), 'aes-256-cbc'));

        $this->assertSame('pt', Setting::get('messenger_page_token'));
        $this->assertSame('0600', substr(sprintf('%o', fileperms($this->settingsKeyPath)), -4));
    }

    public function test_tokens_saved_with_the_app_key_move_to_their_own_key_when_read(): void
    {
        DB::table('settings')->where('key', 'messenger_page_token')->update(['value' => Crypt::encryptString('old')]);

        $this->assertSame('old', Setting::get('messenger_page_token'));

        Crypt::swap(new Encrypter(random_bytes(32), 'aes-256-cbc'));
        $this->assertSame('old', Setting::get('messenger_page_token'));
    }

    public function test_settings_can_be_entered_again_after_every_key_is_lost(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        unlink($this->settingsKeyPath);

        $this->postJson(route('chat.send', $this->chat()), ['body' => 'hi'])->assertOk();
        $this->assertSame('failed', Message::sole()->status);
        $this->get('/settings')->assertOk()->assertSee('আর পড়া যাচ্ছে না');

        $this->put('/settings/messenger', ['messenger_page_token' => 'new'])->assertSessionHasNoErrors();
        $this->assertSame('new', Setting::get('messenger_page_token'));
    }

    public function test_connect_checks_and_subscribes(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Setting::put('instagram_account_id', null);
        $shop = ['id' => '77', 'username' => 'shop'];
        Http::fake([
            '*/me/assigned_instagram_accounts*' => Http::sequence()->push(['data' => [$shop]])
                ->push(['data' => [$shop, ['id' => '88', 'username' => 'other']]])->push(['data' => []]),
            '*/77/subscribed_apps' => Http::response(['success' => true]),
        ]);
        $this->post('/settings/instagram/connect')->assertSessionHasNoErrors();
        $this->assertSame(['@shop', '77'], [Setting::get('connected_instagram'), Setting::get('instagram_account_id')]);

        Setting::put('instagram_account_id', null);
        $this->post('/settings/instagram/connect')->assertSessionHasErrors('instagram');
        $this->assertStringContainsString('@other = 88', session('errors')->first('instagram'));
        $this->post('/settings/instagram/connect')->assertSessionHasErrors('instagram');

        Setting::put('whatsapp_token', null);
        $this->post('/settings/whatsapp/connect')->assertSessionHasErrors('whatsapp');
    }

    public function test_messenger_connects_without_permission_to_read_the_page_name(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Http::fake([
            '*/me?*' => Http::response(['error' => ['code' => 100, 'message' => 'requires pages_read_engagement']], 400),
            '*/me/subscribed_apps' => Http::sequence()
                ->push(['success' => true])
                ->push(['error' => ['code' => 200, 'message' => 'no permission']], 403),
        ]);
        $this->post('/settings/messenger/connect')->assertSessionHasNoErrors();
        $this->assertSame('Facebook Page', Setting::get('connected_messenger'));

        $this->post('/settings/messenger/connect')->assertSessionHasErrors('messenger');
        $this->assertNull(Setting::get('connected_messenger'));
    }

    public function test_demo_and_team(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->post('/demo', ['channel' => 'whatsapp', 'name' => 'সুমি', 'body' => 'হ্যালো'])->assertRedirect();
        $this->postJson(route('chat.send', Conversation::sole()), ['body' => 'ok'])->assertOk();
        Http::assertNothingSent();
        $this->assertDatabaseHas('messages', ['body' => 'ok', 'status' => 'sent']);
        $this->delete('/demo');
        $this->assertDatabaseEmpty('conversations');

        $this->post('/team', ['name' => 'আশা', 'email' => 'a@example.com', 'password' => 'long-enough-1'])->assertSessionHasNoErrors();
        $this->get('/team')->assertOk()->assertSee('আশা');
        auth()->logout();
        $this->post('/login', ['email' => 'a@example.com', 'password' => 'long-enough-1'])->assertRedirect('/');
    }
}
