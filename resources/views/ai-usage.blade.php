@php($panel = 'rounded-xl border border-line bg-surface p-4 sm:p-5')
<x-layout title="AI-এর হিসাব">
    <main class="relative min-h-0 flex-1 overflow-y-auto">
        <div class="space-y-4 p-3 pb-12 sm:p-6">
            <div>
                <a href="{{ route('ai') }}" class="inline-flex items-center gap-2 text-brand hover:underline"><x-icon name="back" />My AI</a>
                <h1 class="mt-2 text-2xl font-semibold">AI-এর হিসাব</h1>
                <p class="max-w-3xl text-soft">AI কতটুকু পড়েছে আর লিখেছে, token-এ মাপা। এটা দিয়েই Gemini বা GPT বিল করে। বাংলায় একটা শব্দে সাধারণত কয়েকটা token লাগে।</p>
            </div>

            <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ([['আজকের token', $totals['today'], 'রাত ১২টা থেকে'], ['এই মাসের token', $totals['month'], 'সব কাজ মিলিয়ে'], ['উত্তরের কাজ', $totals['replies'], 'এই মাসে AI-কে কতবার ডাকা হয়েছে'], ['প্রতিবারে গড়ে', $totals['perReply'], 'token, উত্তর দিতে']] as [$label, $value, $note])
                    <div class="{{ $panel }}"><dt class="text-sm text-soft">{{ $label }}</dt><dd class="mt-1 text-3xl font-semibold">{{ number_format($value) }}</dd><dd class="text-sm text-soft">{{ $note }}</dd></div>
                @endforeach
            </dl>

            <section class="{{ $panel }}" aria-labelledby="by-day">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div><h2 id="by-day" class="text-lg font-semibold">প্রতিদিন কত token</h2><p class="text-sm text-soft">শেষ ৩০ দিন</p></div>
                    <ul class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                        <li class="flex items-center gap-2"><span class="size-3 rounded-sm bg-chart"></span>Input: AI যা পড়েছে</li>
                        <li class="flex items-center gap-2"><span class="size-3 rounded-sm bg-chart-second"></span>Output: AI যা লিখেছে</li>
                    </ul>
                </div>
                <div class="mt-6 flex">
                    <div class="relative h-60 w-16 shrink-0 text-xs text-soft tabular-nums" aria-hidden="true">
                        @foreach (range(0, 4) as $step)<span class="absolute right-2 translate-y-1/2" style="bottom: {{ $step * 25 }}%">{{ number_format($axisMax / 4 * $step) }}</span>@endforeach
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="relative h-60">
                            @foreach (range(0, 4) as $step)<span class="absolute inset-x-0 border-t border-line" style="bottom: {{ $step * 25 }}%"></span>@endforeach
                            <ul class="absolute inset-0 flex">
                                @foreach ($days as $i => $day)
                                    <li tabindex="0" class="group relative flex h-full flex-1 flex-col items-center justify-end rounded hover:bg-ground/70" aria-label="{{ $day['date'] }}: input {{ $day['input'] }}, output {{ $day['output'] }} token">
                                        @if ($day['output'])<span class="w-3/5 max-w-6 shrink-0 rounded-t bg-chart-second" style="height: max(2px, {{ round($day['output'] / $axisMax * 100, 2) }}%)"></span>@endif
                                        @if ($day['input'])<span class="w-3/5 max-w-6 shrink-0 bg-chart {{ $day['output'] ? 'border-t-2 border-surface' : 'rounded-t' }}" style="height: {{ round($day['input'] / $axisMax * 100, 2) }}%"></span>@endif
                                        <span class="pointer-events-none absolute top-0 z-10 hidden w-max rounded-lg border border-line bg-surface px-3 py-2 text-sm shadow-lg group-hover:block group-focus:block {{ $i < 10 ? 'left-0' : ($i > 19 ? 'right-0' : '') }}" aria-hidden="true">
                                            <b class="block text-base">{{ number_format($day['input'] + $day['output']) }}</b><span class="block text-soft">{{ $day['date'] }}</span>
                                            <span class="block">Input {{ number_format($day['input']) }}</span><span class="block">Output {{ number_format($day['output']) }}</span>
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="mt-2 flex text-xs text-soft" aria-hidden="true">
                            @foreach ($days as $i => $day)<span class="relative h-4 flex-1">@if (($loop->count - 1 - $i) % 5 === 0)<span class="absolute left-1/2 -translate-x-1/2 whitespace-nowrap {{ ($loop->count - 1 - $i) % 10 ? 'max-sm:hidden' : '' }}">{{ $day['date'] }}</span>@endif</span>@endforeach
                        </div>
                    </div>
                </div>
            </section>

            <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[1fr_2fr]">
                <section class="{{ $panel }}" aria-labelledby="by-task">
                    <h2 id="by-task" class="text-lg font-semibold">কোন কাজে কত token</h2>
                    <p class="text-sm text-soft">শেষ ৩০ দিন</p>
                    <ul class="mt-5 space-y-5">
                        @foreach ($tasks as $row)
                            <li><p class="mb-1 flex justify-between gap-3"><span class="font-semibold">{{ $row['task']->label() }}</span><span class="text-sm text-soft">{{ number_format($row['calls']) }} বার</span></p><x-bar :value="$row['tokens']" :max="$tasks->max('tokens')" /></li>
                        @endforeach
                    </ul>
                </section>

                <section class="{{ $panel }}" aria-labelledby="recent">
                    <h2 id="recent" class="text-lg font-semibold">শেষ ২৫টা কাজ</h2>
                    <p class="text-sm text-soft">প্রোডাক্ট খুঁজতে হলে একটা উত্তরে AI-কে দুই বা তিনবার ডাকতে হয়, তাই একই চ্যাট কয়েকবার দেখাতে পারে।</p>
                    @if ($recent->isEmpty())
                        <p class="mt-5 text-soft">এখনো কোনো হিসাব নেই। AI পরের বার কাজ করলেই এখানে দেখাবে।</p>
                    @else
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm whitespace-nowrap">
                                <thead class="border-b border-line text-soft"><tr><th class="py-2 pr-4 font-normal">সময়</th><th class="py-2 pr-4 font-normal">কাজ</th><th class="py-2 pr-4 font-normal">চ্যাট</th><th class="py-2 pr-4 font-normal">Model</th><th class="py-2 pr-4 text-right font-normal">Input</th><th class="py-2 text-right font-normal">Output</th></tr></thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($recent as $usage)
                                        @php($at = $usage->created_at->timezone(config('app.display_timezone')))
                                        <tr>
                                            <td class="py-2 pr-4 tabular-nums">{{ $at->isToday() ? '' : App\Support\BanglaDate::short($at).', ' }}{{ $at->format('g:i A') }}</td>
                                            <td class="py-2 pr-4">{{ $usage->task->label() }}</td>
                                            <td class="max-w-48 truncate py-2 pr-4">@if ($usage->conversation)<a class="text-brand hover:underline" href="{{ route('chat', $usage->conversation) }}">{{ $usage->conversation->displayName() }}</a>@endif</td>
                                            <td class="py-2 pr-4 text-soft">{{ $usage->model }}</td>
                                            <td class="py-2 pr-4 text-right tabular-nums">{{ number_format($usage->input_tokens) }}</td>
                                            <td class="py-2 text-right tabular-nums">{{ number_format($usage->output_tokens) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </main>
</x-layout>
