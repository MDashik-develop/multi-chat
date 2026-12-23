<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use App\Services\Dashboard;
use App\Services\DemoDashboard;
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

    public function test_only_admins_can_open_the_dashboard_or_change_what_it_shows(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/dashboard')->assertForbidden();
        $this->patch('/dashboard', ['demo' => 0])->assertForbidden();
    }

    public function test_demo_numbers_show_until_an_admin_switches_to_real_ones(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->chat('whatsapp', [now()]);

        $this->assertGreaterThan(1000, $this->get('/dashboard')->assertOk()->assertSee('Demo তথ্য')->viewData('totals')['messages']);

        $this->patch('/dashboard', ['demo' => 0])->assertRedirect('/dashboard');
        $this->assertSame(1, $this->get('/dashboard')->assertOk()->viewData('totals')['messages']);

        $this->patch('/dashboard', ['demo' => 1]);
        $this->assertGreaterThan(1000, $this->get('/dashboard')->viewData('totals')['messages']);
    }

    public function test_real_dashboard_works_without_any_messages(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->patch('/dashboard', ['demo' => 0]);

        $this->get('/dashboard')->assertOk()->assertSee('এখনো কোনো অর্ডার নেই');
    }

    public function test_demo_numbers_agree_with_each_other_and_store_nothing(): void
    {
        $demo = app(DemoDashboard::class);
        $totals = $demo->totals();
        $received = $demo->months()->sum('received');

        $this->assertSame($totals['messages'], $demo->months()->sum('total'));
        $this->assertSame($totals['messages'], $demo->channels()->sum('messages'));
        $this->assertSame($totals['customers'], $demo->channels()->sum('customers'));
        $this->assertSame($totals['orders'], $demo->channels()->sum('orders'));
        $this->assertSame($received, $demo->busyTimes()->pluck('slots')->flatten()->sum());
        $this->assertLessThanOrEqual($totals['messages'], $demo->topStaff()->sum('messages'));
        $this->assertCount(10, $demo->topStaff());
        $this->assertCount(8, $demo->recentOrders());
        $this->assertDatabaseEmpty('conversations');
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
