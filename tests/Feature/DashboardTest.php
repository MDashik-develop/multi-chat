<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\Dashboard;
use App\Support\BanglaDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function chat(string $channel, array $times, array $attributes = []): Conversation
    {
        $chat = Conversation::create(['channel' => $channel, 'external_id' => uniqid('', true), 'last_message_at' => now(), ...$attributes]);
        foreach ($times as $i => $time) {
            $chat->messages()->create(['direction' => $i % 2 ? 'out' : 'in', 'body' => 'x', 'status' => 'received', 'sent_at' => $time]);
        }

        return $chat;
    }

    public function test_numbers_follow_the_display_timezone(): void
    {
        $this->travelTo('2026-12-23 20:00:00'); // 02:00 on the 24th in Dhaka
        $user = User::factory()->create(['name' => 'আশা']);
        // 17:30 is still the 23rd in Dhaka, 18:30 is already the 24th.
        $this->chat('whatsapp', ['2026-12-23 17:30:00', '2026-12-23 18:30:00'], ['assigned_to' => $user->id, 'ordered_at' => now(), 'unread_count' => 3, 'last_inbound_at' => now()]);
        // 30 November 18:30 UTC is 1 December in Dhaka.
        $this->chat('messenger', ['2026-11-30 17:30:00', '2026-11-30 18:30:00', '2025-01-01 00:00:00']);

        $dashboard = app(Dashboard::class);
        $totals = $dashboard->totals();
        $this->assertSame([5, 3, 1, 1, 0, 1, 50.0], [$totals['messages'], $totals['unseen'], $totals['unseenChats'], $totals['today'], $totals['todayReceived'], $totals['orders'], $totals['orderRate']]);

        $this->assertSame([1, 1], [$totals['newCustomers'], $totals['waiting']]);
        // Both arrived at 23:30 in Dhaka, the last slot: Wednesday 23 December and Monday 30 November.
        $busy = $dashboard->busyTimes()->pluck('slots', 'label');
        $this->assertSame([1, 1], [$busy['বুধ'][7], $busy['সোম'][7]]);
        $this->assertSame(2, $busy->flatten()->sum());

        $months = $dashboard->months();
        $this->assertCount(12, $months);
        $this->assertSame([1, 3], [$months[10]['total'], $months[11]['total']]);

        $channels = $dashboard->channels()->keyBy(fn ($row) => $row['channel']->value);
        $this->assertSame([3, 2, 0], [$channels['messenger']['messages'], $channels['whatsapp']['messages'], $channels['instagram']['messages']]);
        $this->assertSame([['name' => 'আশা', 'messages' => 2, 'chats' => 1]], $dashboard->topStaff()->all());
    }

    public function test_dates_are_written_in_the_display_timezone(): void
    {
        $this->travelTo('2026-12-23 20:00:00');
        $this->assertSame('1:30 AM', BanglaDate::short(Carbon::parse('2026-12-23 19:30:00')));
        $this->assertSame('গতকাল', BanglaDate::short(Carbon::parse('2026-12-23 17:30:00')));
        $this->assertSame('5 মার্চ', BanglaDate::short(Carbon::parse('2026-03-05 10:00:00')));
        $this->assertSame('28 মে 2018', BanglaDate::short(Carbon::parse('2018-05-28 10:00:00')));
        $this->assertSame('আজ, 24 ডিসেম্বর 2026', BanglaDate::full(Carbon::parse('2026-12-23 19:30:00')));
    }

    public function test_axis_maximum_is_round_and_never_too_small(): void
    {
        foreach ([0 => 4, 3 => 4, 5 => 8, 37 => 40, 81 => 200, 400 => 400, 401 => 800] as $largest => $expected) {
            $this->assertSame($expected, Dashboard::axisMax($largest));
        }
    }

    public function test_page_is_for_admins_and_works_empty(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk()->assertSee('মোট মেসেজ');
    }

    public function test_demo_year_can_be_added_once_and_removed_without_touching_real_data(): void
    {
        $this->actingAs($admin = User::factory()->admin()->create());
        $real = $this->chat('whatsapp', [now()]);

        $this->post('/demo/year')->assertRedirect('/dashboard');
        $count = Conversation::count();
        $this->assertGreaterThan(100, $count);
        $this->assertSame(0, Message::where('sent_at', '>', now()->addSecond())->count());
        $this->assertSame(12, app(Dashboard::class)->months()->where('total', '>', 0)->count());
        $this->assertCount(10, app(Dashboard::class)->topStaff());
        $this->assertSame(0, User::where('email', 'like', '%@demo.invalid')->where('is_active', true)->count());
        $this->get('/dashboard')->assertOk()->assertSee('demo চ্যাটও আছে');
        $this->assertSame([$real->id], $this->get('/')->assertOk()->viewData('conversations')->modelKeys());
        $this->assertCount(0, $this->get('/?view=closed')->viewData('conversations'));
        $sample = Conversation::firstWhere('status', Conversation::SAMPLE);
        $this->assertCount(0, $this->get('/?q='.urlencode($sample->name))->viewData('conversations'));
        $this->getJson('/poll')->assertJson(['unread' => 0]);
        $this->get('/team')->assertOk()->assertDontSee('demo.invalid');
        $this->assertGreaterThan(0, app(Dashboard::class)->totals()['unseen']);
        $this->post('/demo/year')->assertSessionHasErrors();
        $this->assertSame($count, Conversation::count());

        $this->delete('/demo');
        $this->assertTrue($real->is(Conversation::sole()));
        $this->assertTrue($admin->is(User::sole()));
    }

    public function test_order_mark_and_unread_per_channel(): void
    {
        $this->actingAs(User::factory()->create());
        $chat = $this->chat('instagram', [now()], ['unread_count' => 5]);
        $this->chat('instagram', [now()], ['unread_count' => 1]);
        $this->chat('whatsapp', [now()], ['unread_count' => 1, 'status' => 'closed']);

        $this->getJson('/poll')->assertJson(['unread' => 2, 'unreadBy' => ['instagram' => 2]])->assertJsonMissingPath('unreadBy.whatsapp');
        $this->patch(route('chat.update', $chat), ['ordered' => 1])->assertSessionMissing('ok');
        $this->assertNotNull($chat->fresh()->ordered_at);
        $this->patch(route('chat.update', $chat), ['ordered' => 0]);
        $this->assertNull($chat->fresh()->ordered_at);
    }
}
