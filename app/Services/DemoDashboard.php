<?php

namespace App\Services;

use App\Enums\Channel;
use App\Models\Conversation;
use App\Support\BanglaDate;
use Illuminate\Support\Collection;

/** Invented numbers in the same shape as the real ones. Nothing is read from or written to the database. */
class DemoDashboard extends Dashboard
{
    /** Messages per month, oldest first. */
    private const MONTHLY = [1240, 1385, 1320, 1610, 1745, 1690, 2080, 2265, 2190, 2540, 2875, 3120];

    /** Relative number of messages per three-hour slot, midnight first. */
    private const SLOTS = [6, 2, 3, 12, 17, 19, 30, 26];

    /** Relative number of messages per day, Saturday first. */
    private const DAYS = ['শনি' => 1.1, 'রবি' => 0.9, 'সোম' => 0.85, 'মঙ্গল' => 0.95, 'বুধ' => 1.0, 'বৃহস্পতি' => 1.25, 'শুক্র' => 1.45];

    private const STAFF = [
        ['আশা রহমান', 4120, 268], ['তানভীর হাসান', 3685, 241], ['নুসরাত জাহান', 3240, 219], ['ইমরান হোসেন', 2790, 187], ['সাদিয়া ইসলাম', 2415, 164],
        ['রাকিব আহমেদ', 2060, 143], ['মিতু আক্তার', 1720, 118], ['ফাহিম চৌধুরী', 1385, 97], ['শারমিন সুলতানা', 1040, 74], ['জুবায়ের আলম', 720, 52],
    ];

    /** @return array<string, int|float> */
    public function totals(): array
    {
        $channels = $this->channels();
        $customers = $channels->sum('customers');
        $orders = $channels->sum('orders');

        return [
            'newCustomers' => 214,
            'waiting' => 9,
            'messages' => array_sum(self::MONTHLY),
            'customers' => $customers,
            'unseen' => 23,
            'unseenChats' => 11,
            'today' => 148,
            'todayReceived' => 81,
            'orders' => $orders,
            'orderRate' => round($orders / $customers * 100, 1),
        ];
    }

    public function months(): Collection
    {
        $first = $this->now()->startOfMonth()->subMonths(11);

        return collect(self::MONTHLY)->map(function (int $total, int $i) use ($first): array {
            $month = $first->copy()->addMonths($i);
            $received = (int) round($total * 0.54);

            return [
                'label' => BanglaDate::SHORT_MONTHS[$month->month - 1],
                'year' => $month->format('Y'),
                'total' => $total,
                'received' => $received,
                'sent' => $total - $received,
            ];
        });
    }

    public function busyTimes(): Collection
    {
        $received = $this->months()->sum('received');
        $weight = array_sum(self::SLOTS) * array_sum(self::DAYS);
        $days = collect(self::DAYS)->map(fn (float $day, string $label): array => [
            'label' => $label,
            'slots' => array_map(fn (int $slot): int => (int) floor($received * $slot * $day / $weight), self::SLOTS),
        ])->values()->all();

        // Rounding down leaves a few over; Friday evening, the busiest slot, takes them.
        $days[6]['slots'][6] += $received - collect($days)->pluck('slots')->flatten()->sum();

        return collect($days);
    }

    public function channels(): Collection
    {
        $total = array_sum(self::MONTHLY);
        $messenger = (int) round($total * 0.34);
        $instagram = (int) round($total * 0.19);

        return collect([
            [Channel::Messenger, $messenger, 612, 171],
            [Channel::Instagram, $instagram, 388, 124],
            [Channel::WhatsApp, $total - $messenger - $instagram, 845, 297],
        ])->map(fn (array $row): array => [
            'channel' => $row[0],
            'messages' => $row[1],
            'customers' => $row[2],
            'orders' => $row[3],
            'rate' => round($row[3] / $row[2] * 100, 1),
        ]);
    }

    public function topStaff(int $limit = 10): Collection
    {
        return collect(self::STAFF)->take($limit)
            ->map(fn (array $row): array => ['name' => $row[0], 'messages' => $row[1], 'chats' => $row[2]]);
    }

    /** Conversations that are never saved, so the page does not link to them. */
    public function recentOrders(int $limit = 8): Collection
    {
        return collect([
            ['রহিম উদ্দিন', Channel::WhatsApp, 1], ['সুমি আক্তার', Channel::Instagram, 2], ['নাসরিন বেগম', Channel::Messenger, 4], ['আরিফ হোসেন', Channel::WhatsApp, 7],
            ['তানিয়া ইসলাম', Channel::WhatsApp, 26], ['সোহেল খান', Channel::Messenger, 31], ['লিজা চৌধুরী', Channel::Instagram, 52], ['মাহফুজ সরকার', Channel::WhatsApp, 75],
        ])->take($limit)->map(fn (array $row): Conversation => new Conversation([
            'name' => $row[0],
            'channel' => $row[1],
            'ordered_at' => now()->subHours($row[2]),
        ]));
    }
}
