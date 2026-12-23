<?php

namespace App\Services;

use App\Enums\Channel;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Support\BanglaDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Numbers for the dashboard. Days and months follow the display timezone. */
class Dashboard
{
    protected function now(): Carbon
    {
        return now(config('app.display_timezone'));
    }

    public function totals(): array
    {
        $today = Message::where('sent_at', '>=', $this->now()->startOfDay()->utc())
            ->selectRaw("count(*) as total, coalesce(sum(direction = 'in'), 0) as received")->toBase()->first();
        $chats = Conversation::selectRaw('count(*) as total, count(ordered_at) as ordered, coalesce(sum(unread_count), 0) as unseen, coalesce(sum(unread_count > 0), 0) as unseen_chats')
            ->toBase()->first();

        $firstMessages = Message::selectRaw('min(sent_at) as first_at')->groupBy('conversation_id');

        return [
            'newCustomers' => DB::query()->fromSub($firstMessages, 'firsts')->where('first_at', '>=', $this->now()->startOfMonth()->utc())->count(),
            // Still answerable, and the customer wrote last.
            'waiting' => Conversation::where('status', '!=', 'closed')->where('last_inbound_at', '>', now()->subHours(Conversation::WINDOW_HOURS))
                ->whereColumn('last_inbound_at', '>=', 'last_message_at')->count(),
            'messages' => Message::count(),
            'customers' => (int) $chats->total,
            'unseen' => (int) $chats->unseen,
            'unseenChats' => (int) $chats->unseen_chats,
            'today' => (int) $today->total,
            'todayReceived' => (int) $today->received,
            'orders' => (int) $chats->ordered,
            'orderRate' => $chats->total ? round($chats->ordered / $chats->total * 100, 1) : 0,
        ];
    }

    /** The last twelve months, oldest first, including empty ones. */
    public function months(): Collection
    {
        $first = $this->now()->startOfMonth()->subMonths(11);
        $rows = Message::where('sent_at', '>=', $first->copy()->utc())
            ->selectRaw("date_format(convert_tz(sent_at, '+00:00', ?), '%Y-%m') as month, count(*) as total, sum(direction = 'in') as received", [$this->now()->format('P')])
            ->groupBy('month')->toBase()->get()->keyBy('month');

        return collect(range(0, 11))->map(function (int $i) use ($first, $rows) {
            $month = $first->copy()->addMonths($i);
            $row = $rows->get($month->format('Y-m'));

            return [
                'label' => BanglaDate::SHORT_MONTHS[$month->month - 1],
                'year' => $month->format('Y'),
                'total' => (int) ($row->total ?? 0),
                'received' => (int) ($row->received ?? 0),
                'sent' => (int) (($row->total ?? 0) - ($row->received ?? 0)),
            ];
        });
    }

    /**
     * When customers write: messages received over the last twelve months, by day
     * (Saturday first) and three-hour slot (midnight first).
     */
    public function busyTimes(): Collection
    {
        $offset = $this->now()->format('P');
        $rows = Message::where('direction', 'in')->where('sent_at', '>=', $this->now()->startOfMonth()->subMonths(11)->utc())
            ->selectRaw("dayofweek(convert_tz(sent_at, '+00:00', ?)) as day, hour(convert_tz(sent_at, '+00:00', ?)) div 3 as slot, count(*) as total", [$offset, $offset])
            ->groupBy('day', 'slot')->toBase()->get()->groupBy('day')->map->pluck('total', 'slot');

        // MySQL counts from Sunday = 1 to Saturday = 7.
        return collect([7 => 'শনি', 1 => 'রবি', 2 => 'সোম', 3 => 'মঙ্গল', 4 => 'বুধ', 5 => 'বৃহস্পতি', 6 => 'শুক্র'])
            ->map(fn (string $label, int $day) => [
                'label' => $label,
                'slots' => array_map(fn (int $slot) => (int) ($rows[$day][$slot] ?? 0), range(0, 7)),
            ])->values();
    }

    public function recentOrders(int $limit = 8): Collection
    {
        return Conversation::whereNotNull('ordered_at')->orderByDesc('ordered_at')->limit($limit)->get();
    }

    public function channels(): Collection
    {
        $messages = DB::table('messages')->join('conversations', 'conversations.id', '=', 'conversation_id')
            ->groupBy('channel')->selectRaw('channel, count(*) as total')->pluck('total', 'channel');
        $chats = Conversation::groupBy('channel')->selectRaw('channel, count(*) as customers, count(ordered_at) as orders')
            ->toBase()->get()->keyBy('channel');

        return collect(Channel::cases())->map(function (Channel $channel) use ($messages, $chats) {
            $customers = (int) ($chats[$channel->value]->customers ?? 0);
            $orders = (int) ($chats[$channel->value]->orders ?? 0);

            return [
                'channel' => $channel,
                'messages' => (int) ($messages[$channel->value] ?? 0),
                'customers' => $customers,
                'orders' => $orders,
                'rate' => $customers ? round($orders / $customers * 100, 1) : 0,
            ];
        });
    }

    /** Staff ranked by the messages in the chats assigned to them. */
    public function topStaff(int $limit = 10): Collection
    {
        $rows = DB::table('conversations')->join('messages', 'conversations.id', '=', 'conversation_id')
            ->whereNotNull('assigned_to')->groupBy('assigned_to')
            ->selectRaw('assigned_to, count(*) as messages, count(distinct conversations.id) as chats')
            ->orderByDesc('messages')->orderBy('assigned_to')->limit($limit)->get();
        $names = User::whereKey($rows->pluck('assigned_to'))->pluck('name', 'id');

        return $rows->map(fn ($row) => ['name' => $names[$row->assigned_to], 'messages' => (int) $row->messages, 'chats' => (int) $row->chats]);
    }

    /** A round axis maximum that is a little above the tallest bar, in four even steps. */
    public static function axisMax(int $largest): int
    {
        $step = max(1, $largest / 4);
        $power = 10 ** floor(log10($step));
        foreach ([1, 2, 5, 10] as $factor) {
            if ($step <= $factor * $power) {
                return (int) ($factor * $power * 4);
            }
        }
    }
}
