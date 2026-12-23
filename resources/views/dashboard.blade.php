@php($panel = 'rounded-xl border border-line bg-surface p-4 sm:p-5')
<x-layout title="ড্যাশবোর্ড">
    <main class="relative min-h-0 flex-1 overflow-y-auto">
        <div class="space-y-4 p-3 pb-12 sm:p-6">
            <h1 class="text-2xl font-semibold">ড্যাশবোর্ড</h1>
            <x-flash />
            @if ($demoCount)
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg bg-warn-soft px-4 py-2.5 text-sm text-warn">
                    <p class="min-w-0 flex-1">এই হিসাবে {{ number_format($demoCount) }}টা demo চ্যাটও আছে, তাই সংখ্যাগুলো আসল নয়।</p>
                    <form method="post" action="{{ route('demo.destroy') }}" data-confirm="সব demo চ্যাট ও demo স্টাফ মুছে যাবে। আসল চ্যাট থাকবে। মুছবেন?">
                        @csrf @method('delete')
                        <button class="font-semibold underline">Demo ডেটা মুছুন</button>
                    </form>
                </div>
            @endif

            <dl class="grid grid-cols-2 gap-3 md:grid-cols-3 2xl:grid-cols-6">
                @foreach ([
                    ['all', 'মোট মেসেজ', $totals['messages'], number_format($totals['customers']).' জন কাস্টমার'],
                    ['unseen', 'না দেখা', $totals['unseen'], number_format($totals['unseenChats']).'টা চ্যাটে'],
                    ['today', 'আজকের মেসেজ', $totals['today'], number_format($totals['todayReceived']).'টা এসেছে, '.number_format($totals['today'] - $totals['todayReceived']).'টা গেছে'],
                    ['pending', 'রিপ্লাই বাকি', $totals['waiting'], 'গত ২৪ ঘণ্টার মধ্যে লিখেছেন'],
                    ['person', 'নতুন কাস্টমার', $totals['newCustomers'], 'এই মাসে'],
                    ['bag', 'মোট অর্ডার', $totals['orders'], 'কাস্টমারের '.$totals['orderRate'].'%'],
                ] as [$icon, $label, $value, $note])
                    <div class="{{ $panel }}">
                        <dt class="flex items-center gap-2 text-sm text-soft"><x-icon :name="$icon" />{{ $label }}</dt>
                        <dd class="mt-1 text-3xl font-semibold">{{ number_format($value) }}</dd>
                        <dd class="text-sm text-soft">{{ $note }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="grid gap-4 xl:grid-cols-3">
            <section class="{{ $panel }} flex flex-col" aria-labelledby="by-time">
                @php($times = ['12 AM', '3 AM', '6 AM', '9 AM', '12 PM', '3 PM', '6 PM', '9 PM'])
                @php($most = $busyTimes->max(fn ($day) => max($day['slots'])))
                <h2 id="by-time" class="text-lg font-semibold">কাস্টমার কখন বেশি লেখে</h2>
                <p class="text-sm text-soft">
                    @if ($most)
                        @php($peak = $busyTimes->first(fn ($day) => max($day['slots']) === $most))
                        @php($at = array_search($most, $peak['slots'], true))
                        সবচেয়ে ব্যস্ত {{ $peak['label'] }}বার {{ $times[$at] }} থেকে {{ $times[($at + 1) % 8] }}
                    @else
                        মেসেজ আসা শুরু হলে এখানে দেখাবে
                    @endif
                </p>
                <table class="mt-4 h-64 w-full flex-1 table-fixed border-separate border-spacing-0.5 text-xs text-soft">
                    <caption class="sr-only">শেষ ১২ মাসে কাস্টমারের পাঠানো মেসেজ, বার আর সময় অনুযায়ী</caption>
                    <tbody>
                        @foreach ($busyTimes as $i => $day)
                            <tr>
                                <th scope="row" class="w-14 pr-2 text-right font-normal">{{ $day['label'] }}</th>
                                @foreach ($day['slots'] as $slot => $count)
                                    @php($level = $most ? (int) ceil($count / $most * 5) : 0)
                                    <td tabindex="0" class="heat group relative rounded-sm p-0 hover:outline-2 hover:outline-ink" style="--level: {{ $level * 20 }}%">
                                        <span class="sr-only">{{ $count }}</span>
                                        <span class="pointer-events-none absolute z-10 hidden w-max rounded-lg border border-line bg-surface px-3 py-2 text-left text-sm text-ink shadow-lg group-hover:block group-focus:block {{ $i < 3 ? 'top-full mt-1' : 'bottom-full mb-1' }} {{ $slot < 4 ? 'left-0' : 'right-0' }}" aria-hidden="true">
                                            <b class="block text-base">{{ number_format($count) }}টা মেসেজ</b>
                                            <span class="text-soft">{{ $day['label'] }}বার, {{ $times[$slot] }} থেকে {{ $times[($slot + 1) % 8] }}</span>
                                        </span>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><td></td>@foreach ($times as $time)<th scope="col" class="h-5 text-left text-[11px] font-normal whitespace-nowrap">{{ $time }}</th>@endforeach</tr>
                    </tfoot>
                </table>
                <p class="mt-3 flex items-center justify-end gap-1 text-xs text-soft" aria-hidden="true">
                    কম @foreach (range(0, 5) as $level)<span class="heat size-3.5 rounded-sm" style="--level: {{ $level * 20 }}%"></span>@endforeach বেশি
                </p>
            </section>

            <section class="{{ $panel }} xl:col-span-2" aria-labelledby="by-month">
                <h2 id="by-month" class="text-lg font-semibold">মাসে কত মেসেজ</h2>
                <p class="text-sm text-soft">আসা ও পাঠানো মিলিয়ে, শেষ ১২ মাস</p>
                <div class="mt-6 flex">
                    <div class="relative h-56 w-10 shrink-0 text-xs text-soft tabular-nums sm:w-12" aria-hidden="true">
                        @foreach (range(0, 4) as $step)
                            <span class="absolute right-2 translate-y-1/2" style="bottom: {{ $step * 25 }}%">{{ number_format($axisMax / 4 * $step) }}</span>
                        @endforeach
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="relative h-56">
                            @foreach (range(0, 4) as $step)<span class="absolute inset-x-0 border-t border-line" style="bottom: {{ $step * 25 }}%"></span>@endforeach
                            <ul class="absolute inset-0 flex">
                                @foreach ($months as $i => $month)
                                    <li tabindex="0" class="group relative flex h-full flex-1 flex-col items-center justify-end rounded hover:bg-ground/70"
                                        aria-label="{{ $month['label'] }} {{ $month['year'] }}: {{ $month['total'] }}টা মেসেজ, {{ $month['received'] }}টা এসেছে, {{ $month['sent'] }}টা গেছে">
                                        @if ($month['total'] && ($month['total'] === $months->max('total') || $loop->last))
                                            <span class="relative mb-1 text-xs font-semibold tabular-nums">{{ number_format($month['total']) }}</span>
                                        @endif
                                        <span class="relative w-3/5 max-w-6 shrink-0 rounded-t bg-chart" style="height: {{ round($month['total'] / $axisMax * 100, 2) }}%"></span>
                                        <span class="pointer-events-none absolute top-0 z-10 hidden w-max rounded-lg border border-line bg-surface px-3 py-2 text-sm shadow-lg group-hover:block group-focus:block {{ $i < 3 ? 'left-0' : ($i > 8 ? 'right-0' : '') }}" aria-hidden="true">
                                            <b class="block text-base">{{ number_format($month['total']) }}</b>
                                            <span class="block text-soft">{{ $month['label'] }} {{ $month['year'] }}</span>
                                            <span class="block">এসেছে {{ number_format($month['received']) }}, গেছে {{ number_format($month['sent']) }}</span>
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="mt-2 flex text-xs text-soft" aria-hidden="true">
                            @foreach ($months as $month)<span class="flex-1 text-center whitespace-nowrap {{ $loop->even ? '' : 'max-sm:invisible' }}">{{ $month['label'] }}</span>@endforeach
                        </div>
                    </div>
                </div>
                <details class="mt-4 text-sm">
                    <summary class="text-brand underline">টেবিলে দেখুন</summary>
                    <table class="mt-2 w-full max-w-md text-left tabular-nums">
                        <thead class="text-soft"><tr><th class="py-1 font-normal">মাস</th><th class="text-right font-normal">এসেছে</th><th class="text-right font-normal">গেছে</th><th class="text-right font-normal">মোট</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($months as $month)<tr><td class="py-1">{{ $month['label'] }} {{ $month['year'] }}</td><td class="text-right">{{ number_format($month['received']) }}</td><td class="text-right">{{ number_format($month['sent']) }}</td><td class="text-right font-semibold">{{ number_format($month['total']) }}</td></tr>@endforeach
                        </tbody>
                    </table>
                </details>
            </section>
            </div>

            <div class="grid gap-4 lg:grid-cols-2 2xl:grid-cols-[5fr_4fr_3fr]">
                <section class="{{ $panel }}" aria-labelledby="by-channel">
                    <h2 id="by-channel" class="text-lg font-semibold">কোন সোশ্যাল মিডিয়া কেমন করছে</h2>
                    <p class="text-sm text-soft">মেসেজের সংখ্যা, আর কতজন অর্ডার করেছেন</p>
                    <ul class="mt-5 space-y-5">
                        @foreach ($channels as $row)
                            @php($key = $row['channel']->value)
                            <li>
                                <p class="mb-1 flex items-center gap-2 font-semibold"><x-icon :name="$key" class="{{ ['messenger' => 'text-messenger', 'instagram' => 'text-instagram', 'whatsapp' => 'text-whatsapp'][$key] }}" />{{ $row['channel']->label() }}</p>
                                <x-bar :value="$row['messages']" :max="$channels->max('messages')" :fill="['messenger' => 'bg-chart-messenger', 'instagram' => 'bg-chart-instagram', 'whatsapp' => 'bg-chart-whatsapp'][$key]" />
                                <p class="mt-1 text-sm text-soft">{{ number_format($row['customers']) }} জন কাস্টমার, {{ number_format($row['orders']) }}টা অর্ডার ({{ $row['rate'] }}%)</p>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <section class="{{ $panel }}" aria-labelledby="by-staff">
                    <h2 id="by-staff" class="text-lg font-semibold">সেরা ১০ স্টাফ</h2>
                    <p class="text-sm text-soft">যাদের দায়িত্বে থাকা চ্যাটে সবচেয়ে বেশি মেসেজ</p>
                    <ol class="mt-5 space-y-2.5">
                        @forelse ($staff as $row)
                            <li class="grid grid-cols-[7.5rem_1fr] items-center gap-3 sm:grid-cols-[9rem_1fr]" title="{{ $row['name'] }}: {{ $row['chats'] }}টা চ্যাট, {{ $row['messages'] }}টা মেসেজ">
                                <span class="min-w-0 leading-tight"><span class="block truncate">{{ $row['name'] }}</span><span class="text-xs text-soft">{{ number_format($row['chats']) }}টা চ্যাট</span></span>
                                <x-bar :value="$row['messages']" :max="$staff->max('messages')" />
                            </li>
                        @empty
                            <li class="text-soft">এখনো কোনো চ্যাটের দায়িত্ব কাউকে দেওয়া হয়নি। চ্যাট খুলে ⓘ চাপুন, তারপর “দায়িত্বে” থেকে একজনকে বেছে নিন।</li>
                        @endforelse
                    </ol>
                </section>

                <section class="{{ $panel }} lg:max-2xl:col-span-2" aria-labelledby="orders">
                    <h2 id="orders" class="text-lg font-semibold">সাম্প্রতিক অর্ডার</h2>
                    <p class="text-sm text-soft">যেসব চ্যাটে অর্ডারের চিহ্ন দেওয়া</p>
                    <ul class="mt-4 space-y-3">
                        @forelse ($orders as $order)
                            <li class="flex items-center gap-3">
                                <x-avatar :conversation="$order" />
                                <span class="min-w-0 flex-1 truncate">
                                    @if ($order->status === App\Models\Conversation::SAMPLE) {{ $order->displayName() }} @else <a class="hover:underline" href="{{ route('chat', $order) }}">{{ $order->displayName() }}</a> @endif
                                    <span class="sr-only">{{ $order->channel->label() }}</span>
                                </span>
                                <time class="shrink-0 text-xs text-soft">{{ App\Support\BanglaDate::short($order->ordered_at) }}</time>
                            </li>
                        @empty
                            <li class="text-soft">এখনো কোনো অর্ডার নেই। কেউ অর্ডার করলে তার চ্যাটের উপরে ব্যাগ আইকনে চাপুন।</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </div>
    </main>
</x-layout>
