<?php

namespace App\Services;

use App\Enums\Channel;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** A year of invented chats, so the dashboard can be seen with numbers in it. Only the dashboard counts them. */
class DemoData
{
    /** ".invalid" can never be a real address, so these accounts are safe to recognise and delete. */
    private const STAFF_DOMAIN = '@demo.invalid';

    private const STAFF = ['আশা রহমান', 'তানভীর হাসান', 'নুসরাত জাহান', 'ইমরান হোসেন', 'সাদিয়া ইসলাম', 'রাকিব আহমেদ', 'মিতু আক্তার', 'ফাহিম চৌধুরী', 'শারমিন সুলতানা', 'জুবায়ের আলম'];

    private const FIRST = ['রহিম', 'করিম', 'সুমি', 'নাসরিন', 'আরিফ', 'তানিয়া', 'সোহেল', 'রুমা', 'মাহফুজ', 'লিজা', 'শাকিল', 'পারভীন', 'হাসান', 'মৌসুমী', 'রিয়াদ', 'ঝুমা'];

    private const LAST = ['উদ্দিন', 'মিয়া', 'আক্তার', 'বেগম', 'হোসেন', 'খান', 'সরকার', 'চৌধুরী', 'ইসলাম', 'দাস'];

    private const ASK = ['দাম কত?', 'এটা কি এখনো আছে?', 'ঢাকার বাইরে ডেলিভারি হয়?', 'L সাইজ হবে?', 'অন্য রং আছে?', 'কবে পাবো?', 'ছবি দেখাবেন?', 'একটু কম হবে?', 'ঠিক আছে, নিতে চাই।', 'ধন্যবাদ!'];

    private const ANSWER = ['জি, আছে।', '৫৫০ টাকা।', 'সারা দেশে ডেলিভারি দিই।', 'জি, L সাইজ আছে।', 'কালো আর নীল আছে।', '২ থেকে ৩ দিনের মধ্যে পাবেন।', 'ঠিকানা আর ফোন নম্বর দিন।', 'অর্ডার কনফার্ম করেছি।', 'আর কিছু লাগবে?'];

    /** Starting hours, repeated for how likely they are: busiest after work. */
    private const HOURS = [8, 9, 10, 11, 11, 12, 13, 14, 15, 16, 17, 18, 18, 19, 19, 19, 20, 20, 20, 20, 21, 21, 21, 22];

    public static function staff()
    {
        return User::where('email', 'like', '%'.self::STAFF_DOMAIN);
    }

    public function create(): void
    {
        DB::transaction(function () {
            $staff = $this->createStaff();
            $waiting = $staff; // everyone gets one chat before the busy ones get more

            for ($monthsAgo = 11; $monthsAgo >= 0; $monthsAgo--) {
                $chats = 6 + (11 - $monthsAgo) + random_int(0, 4);
                for ($i = 0; $i < $chats; $i++) {
                    // The lower of two picks makes the first names busier, as in a real team.
                    $user = array_shift($waiting) ?? $staff[min(random_int(0, 9), random_int(0, 9))];
                    $this->createChat($user, $monthsAgo, recent: $monthsAgo === 0 && $i < 6);
                }
            }
        });
    }

    private function createStaff(): array
    {
        return array_map(fn (int $i) => User::create([
            'name' => self::STAFF[$i],
            'email' => 'staff'.($i + 1).self::STAFF_DOMAIN,
            'password' => Str::random(40),
            'is_active' => false, // nobody can log in as them
        ])->id, array_keys(self::STAFF));
    }

    private function createChat(int $user, int $monthsAgo, bool $recent): void
    {
        $channel = Arr::random([Channel::WhatsApp, Channel::WhatsApp, Channel::WhatsApp, Channel::WhatsApp, Channel::Messenger, Channel::Messenger, Channel::Messenger, Channel::Instagram, Channel::Instagram]);
        $start = now()->startOfMonth()->subMonths($monthsAgo);
        // A long chat lasts up to 17 hours; leave room so none ends in the future.
        $end = $monthsAgo ? $start->copy()->addDays(27) : now()->subHours(42)->max($start);
        $at = $recent
            ? now()->subMinutes(random_int(20, 300))
            : $start->copy()->addMinutes(random_int(0, (int) $start->diffInMinutes($end)))
                ->timezone(config('app.display_timezone'))->setTime(Arr::random(self::HOURS), random_int(0, 59))->utc()->max($start);

        $conversation = new Conversation([
            'channel' => $channel,
            'external_id' => 'demo.'.Str::uuid(),
            'name' => Arr::random(self::FIRST).' '.Arr::random(self::LAST),
            'is_demo' => true,
            'assigned_to' => $user,
            'status' => Conversation::SAMPLE,
        ]);
        $conversation->save();

        $rows = [];
        $count = $recent ? Arr::random([1, 3, 5]) : random_int(6, 26);
        for ($i = 0; $i < $count; $i++) {
            $incoming = $i % 2 === 0;
            $last = ['direction' => $incoming ? 'in' : 'out', 'body' => Arr::random($incoming ? self::ASK : self::ANSWER)];
            $rows[] = [
                ...$last,
                'conversation_id' => $conversation->id,
                'user_id' => $incoming ? null : $user,
                'external_id' => 'demo.'.Str::uuid(),
                'type' => 'text',
                'status' => $incoming ? 'received' : 'read',
                'sent_at' => $at->format('Y-m-d H:i:s'),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $lastAt = $at->copy();
            $lastIn = $incoming ? $at->copy() : $lastIn;
            $at->addMinutes($recent ? 2 : random_int(1, 40));
        }
        Message::insert($rows);

        $conversation->update([
            'preview' => ($last['direction'] === 'out' ? 'আপনি: ' : '').$last['body'],
            'last_message_at' => $lastAt,
            'last_inbound_at' => $lastIn,
            'unread_count' => $recent ? random_int(1, 4) : 0,
            'ordered_at' => ! $recent && random_int(1, 100) <= 34 ? $lastAt : null,
        ]);
    }
}
