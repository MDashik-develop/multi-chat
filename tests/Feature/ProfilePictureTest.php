<?php

namespace Tests\Feature;

use App\Channels\Channels;
use App\Enums\Channel;
use App\Jobs\FetchProfile;
use App\Models\Conversation;
use App\Models\Setting;
use App\Models\User;
use App\Services\Inbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePictureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
        Queue::fake();
        Setting::put('messenger_page_token', 'pt');
        Setting::put('instagram_token', 'it');
    }

    private function chat(string $channel = 'messenger'): Conversation
    {
        return Conversation::create(['channel' => $channel, 'external_id' => 'CUST']);
    }

    private function fetch(Conversation $conversation): Conversation
    {
        (new FetchProfile($conversation->fresh()))->handle(app(Channels::class));

        return $conversation->fresh();
    }

    private function picture(): string
    {
        return UploadedFile::fake()->image('face.jpg')->getContent();
    }

    public function test_picture_is_saved_and_shown_to_staff_only(): void
    {
        Http::fake([
            '*/CUST?*' => Http::response(['first_name' => 'Rahim', 'last_name' => 'Mia', 'profile_pic' => 'https://cdn.example/face.jpg']),
            'cdn.example/*' => fn () => Http::response($this->picture()),
        ]);

        $chat = $this->fetch($this->chat());

        $this->assertSame('Rahim Mia', $chat->name);
        Storage::assertExists($chat->avatar_path);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'cdn.example') && ! $request->hasHeader('Authorization'));
        $this->get(route('avatar', $chat))->assertRedirect('/login');
        $this->actingAs(User::factory()->create());
        $this->get(route('avatar', $chat))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get('/')->assertSee(route('avatar', $chat), false);
    }

    public function test_name_still_arrives_when_meta_refuses_the_picture(): void
    {
        Http::fake(fn ($request) => str_contains(urldecode($request->url()), 'profile_pic')
            ? Http::response(['error' => ['code' => 100, 'message' => 'no field']], 400)
            : Http::response(['name' => 'Rakib', 'username' => 'rakib']));

        $chat = $this->fetch($this->chat('instagram'));

        $this->assertSame(['Rakib', 'rakib', null], [$chat->name, $chat->username, $chat->avatar_path]);
    }

    public function test_a_file_that_is_not_a_picture_or_fails_to_download_is_ignored(): void
    {
        Http::fake([
            '*/CUST?*' => Http::response(['first_name' => 'Rahim', 'profile_pic' => 'https://cdn.example/x']),
            'cdn.example/*' => Http::sequence()->push('<html>')->pushStatus(403),
        ]);
        $chat = $this->chat();

        $this->assertNull($this->fetch($chat)->avatar_path);
        $this->travel(8)->days();
        $this->assertNull($this->fetch($chat)->avatar_path);
        $this->assertSame('Rahim', $chat->fresh()->name);
    }

    public function test_profile_is_looked_up_again_only_after_a_week_and_replaces_the_old_file(): void
    {
        Http::fake([
            '*/CUST?*' => Http::response(['first_name' => 'Rahim', 'profile_pic' => 'https://cdn.example/face.jpg']),
            'cdn.example/*' => fn () => Http::response($this->picture()),
        ]);
        $inbox = app(Inbox::class);
        $first = $this->fetch($this->chat())->avatar_path;

        $inbox->conversation(Channel::Messenger, 'CUST');
        Queue::assertNothingPushed();

        $this->travel(8)->days();
        $chat = $inbox->conversation(Channel::Messenger, 'CUST');
        Queue::assertPushed(FetchProfile::class, 1);

        $second = $this->fetch($chat)->avatar_path;
        $this->assertNotSame($first, $second);
        Storage::assertMissing($first);
        Storage::assertExists($second);
    }

    public function test_whatsapp_customers_are_never_looked_up(): void
    {
        app(Inbox::class)->conversation(Channel::WhatsApp, '88017', ['phone' => '88017']);

        Queue::assertNothingPushed();
    }
}
