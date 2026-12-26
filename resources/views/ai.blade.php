@php($panel = 'scroll-mt-4 rounded-xl border border-line bg-surface p-5')
<x-layout title="My AI">
    <main class="relative min-h-0 flex-1 overflow-y-auto">
        <div class="mx-auto max-w-4xl space-y-5 p-3 pb-16 sm:p-6">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-semibold">My AI</h1>
                <span class="rounded-full px-3 py-0.5 text-sm {{ $isEnabled ? 'bg-brand/15 text-brand' : 'bg-line text-soft' }}">{{ $isEnabled ? 'চালু, '.$active->label().' দিয়ে' : 'বন্ধ' }}</span>
                <a href="{{ route('ai.usage') }}" class="btn-quiet ml-auto flex items-center gap-2 text-sm"><x-icon name="dashboard" />AI-এর হিসাব</a>
            </div>
            <x-flash />
            @if ($lastError)
                <p role="alert" class="rounded-lg bg-danger-soft px-4 py-3 text-danger">AI শেষবার উত্তর দিতে পারেনি। {{ $lastError }}</p>
            @endif

            <section id="instructions" class="{{ $panel }}">
                <h2 class="text-xl font-semibold">১. AI-কে শেখান</h2>
                <p class="mb-4 text-soft">AI কে, কীভাবে কথা বলবে, কী বলতে পারবে আর কী পারবে না, দাম, ডেলিভারি, সব এখানে লিখুন। এখানে যা নেই তা AI বানিয়ে বলবে না, আপনার কাছে ছেড়ে দেবে।</p>
                <div class="space-y-3">
                    @foreach ($instructions as $instruction)
                        <details class="fix rounded-lg border border-line">
                            <summary class="flex list-none items-center gap-3 px-4 py-3 [&::-webkit-details-marker]:hidden">
                                <span class="min-w-0 flex-1"><b class="block truncate">{{ $instruction->title }}</b><span class="block truncate text-sm text-soft">{{ Str::limit($instruction->body, 120) }}</span></span>
                                @unless ($instruction->is_active)<span class="shrink-0 rounded-full bg-line px-2 text-xs text-soft">বন্ধ</span>@endunless
                                <svg class="size-5 shrink-0 text-soft" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>
                            </summary>
                            <form id="instruction-{{ $instruction->id }}" method="post" action="{{ route('ai.instructions.update', $instruction) }}" class="space-y-3 border-t border-line p-4">
                                @csrf @method('put')
                                <label class="block">নাম<input class="field mt-1" name="title" value="{{ $instruction->title }}" maxlength="100" required></label>
                                <label class="block">নির্দেশনা<textarea class="field mt-1 min-h-40 [field-sizing:content]" name="body" maxlength="10000" required>{{ $instruction->body }}</textarea></label>
                                <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" class="accent-brand" @checked($instruction->is_active)> AI এটা মেনে চলবে</label>
                            </form>
                            <div class="flex items-center gap-4 px-4 pb-4">
                                <button form="instruction-{{ $instruction->id }}" class="btn">সেভ করুন</button>
                                <form method="post" action="{{ route('ai.instructions.destroy', $instruction) }}" data-confirm="“{{ $instruction->title }}” মুছে যাবে। মুছবেন?">
                                    @csrf @method('delete')
                                    <button class="text-sm text-danger underline">মুছুন</button>
                                </form>
                            </div>
                        </details>
                    @endforeach
                    <details class="fix rounded-lg border border-dashed border-line" @if ($instructions->isEmpty() || $errors->hasAny(['title', 'body'])) open @endif>
                        <summary class="flex list-none items-center gap-3 px-4 py-3 font-semibold text-brand [&::-webkit-details-marker]:hidden"><span class="flex-1">নতুন নির্দেশনা যোগ করুন</span>
                            <svg class="size-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg></summary>
                        <form method="post" action="{{ route('ai.instructions.store') }}" class="space-y-3 border-t border-line p-4">
                            @csrf
                            <label class="block">নাম<input class="field mt-1" name="title" value="{{ old('title') }}" maxlength="100" placeholder="যেমন: সেলসম্যান, ডেলিভারি, দামের তালিকা" required></label>
                            <label class="block">নির্দেশনা<textarea class="field mt-1 min-h-40 [field-sizing:content]" name="body" maxlength="10000" required placeholder="যেমন: তুমি আমাদের দোকানের সেলসম্যান। ভদ্রভাবে “আপনি” করে কথা বলবে।
নেভি টি-শার্ট ৭৫০ টাকা, M থেকে XL আছে।
ঢাকায় ডেলিভারি ৬০ টাকা, বাইরে ১২০ টাকা।
নিজে থেকে ছাড় দেবে না।">{{ old('body') }}</textarea></label>
                            <button class="btn">যোগ করুন</button>
                        </form>
                    </details>
                </div>
            </section>

            <section id="apis" class="{{ $panel }}">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1 basis-72">
                        <h2 class="text-xl font-semibold">২. প্রোডাক্ট খোঁজার API</h2>
                        <p class="text-soft">আপনার ওয়েবসাইটের API জুড়ে দিন। কাস্টমার কিছু চাইলে AI সেখান থেকে খুঁজে আসল দাম আর স্টক বলবে। API না থাকলে এই অংশ বাদ দিন।</p>
                    </div>
                    <a href="{{ route('ai.apis.create') }}" class="btn">+ API যোগ করুন</a>
                </div>
                @if ($apis->isNotEmpty())
                    <ul class="divide-y divide-line rounded-lg border border-line">
                        @foreach ($apis as $api)
                            <li>
                                <a href="{{ route('ai.apis.edit', $api) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-ground">
                                    <x-icon name="search" class="text-brand" />
                                    <span class="min-w-0 flex-1"><b class="block truncate">{{ $api->name }}</b><span class="block truncate text-sm text-soft">{{ $api->purpose }}</span></span>
                                    <span class="shrink-0 rounded-full px-2 text-xs {{ $api->is_active ? 'bg-brand/15 text-brand' : 'bg-line text-soft' }}">{{ $api->is_active ? 'চালু' : 'বন্ধ' }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <form method="post" action="{{ route('ai.update') }}" class="space-y-5" autocomplete="off">
                @csrf @method('put')
                <section id="provider" class="{{ $panel }}">
                    <h2 class="text-xl font-semibold">৩. কোন AI দিয়ে চলবে</h2>
                    <p class="mb-4 text-soft">দুটোই সেভ করে রাখতে পারেন। যেটা বেছে নেবেন সেটাই উত্তর দেবে।</p>
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($providers as $row)
                            @php($name = $row['provider']->value)
                            <fieldset class="space-y-3 rounded-lg border border-line p-4 has-[.provider:checked]:border-brand has-[.provider:checked]:bg-brand/8">
                                <label class="flex cursor-pointer items-center gap-3 text-lg font-semibold">
                                    <input type="radio" class="provider size-4 accent-brand" name="provider" value="{{ $name }}" @checked(old('provider', $active->value) === $name)>{{ $row['provider']->label() }}
                                </label>
                                <label class="block">API key
                                    <input class="field mt-1" type="password" name="key[{{ $name }}]" autocomplete="new-password" placeholder="{{ $row['hasKey'] ? 'সেভ করা আছে। বদলাতে চাইলে নতুনটা দিন' : 'এখনো দেওয়া হয়নি' }}">
                                </label>
                                <p class="flex flex-wrap items-center justify-between gap-2 text-sm text-soft">
                                    <a class="text-brand underline" href="{{ $row['provider']->keyPage() }}" target="_blank" rel="noopener">Key এখান থেকে নিন</a>
                                    @if ($row['hasKey'])<label class="flex items-center gap-2"><input type="checkbox" name="clear[{{ $name }}]" value="1"> Key মুছে ফেলুন</label>@endif
                                </p>
                                <label class="block">Model<input class="field mt-1" name="model[{{ $name }}]" value="{{ old("model.$name", $row['model']) }}"></label>
                                <p class="text-sm"><a class="text-brand underline" href="{{ $row['provider']->modelPage() }}" target="_blank" rel="noopener">সব model-এর নাম দেখুন</a></p>
                                <label class="block">URL<input class="field mt-1 text-sm" name="url[{{ $name }}]" value="{{ old("url.$name", $row['url']) }}"></label>
                            </fieldset>
                        @endforeach
                    </div>
                </section>

                <section id="channels" class="{{ $panel }}">
                    <h2 class="text-xl font-semibold">৪. কোথায় উত্তর দেবে</h2>
                    <p class="mb-4 text-soft">যে চ্যানেলে টিক দেবেন, AI শুধু সেখানেই উত্তর দেবে।</p>
                    <div class="grid gap-2 sm:grid-cols-3">
                        @foreach (App\Enums\Channel::cases() as $channel)
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-line p-3 has-checked:border-brand has-checked:bg-brand/8">
                                <input type="checkbox" class="size-4 accent-brand" name="channels[]" value="{{ $channel->value }}" @checked(in_array($channel->value, old('channels', $selectedChannels), true))>
                                <x-icon :name="$channel->value" class="{{ ['messenger' => 'text-messenger', 'instagram' => 'text-instagram', 'whatsapp' => 'text-whatsapp'][$channel->value] }}" />{{ $channel->label() }}
                            </label>
                        @endforeach
                    </div>
                    <label class="mt-5 flex cursor-pointer items-start gap-3 border-t border-line pt-5">
                        <input type="checkbox" class="mt-1 size-5 accent-brand" name="enabled" value="1" @checked($isEnabled)>
                        <span><b class="block">AI নিজে থেকে উত্তর দেবে</b><span class="text-sm text-soft">টিক না দিলে সব সেভ থাকবে, কিন্তু AI কাউকে কিছু পাঠাবে না।</span></span>
                    </label>
                    <button class="btn mt-4">সেভ করুন</button>
                </section>
            </form>

            <section id="try" class="{{ $panel }}">
                <h2 class="text-xl font-semibold">৫. আগে পরীক্ষা করুন</h2>
                <p class="mb-4 text-soft">কাস্টমারের মতো কিছু লিখুন। উত্তরটা শুধু আপনি দেখবেন, কোথাও যাবে না। আগে উপরে সেভ করে নিন।</p>
                <form method="post" action="{{ route('ai.try') }}" class="flex gap-2">
                    @csrf
                    <input class="field" name="question" value="{{ old('question') }}" maxlength="1000" placeholder="নেভি টি-শার্টের দাম কত?" aria-label="পরীক্ষার প্রশ্ন" required>
                    <button class="btn shrink-0">জিজ্ঞেস করুন</button>
                </form>
                @if (session()->has('answer'))
                    <div role="status" class="mt-4 space-y-2 rounded-lg bg-ground p-4">
                        <p class="bubble bubble-mine w-fit whitespace-pre-wrap">{{ session('answer') ?: 'এখানে উত্তর দেওয়ার দরকার নেই, তাই AI কিছু পাঠাত না।' }}</p>
                        @if (session('images'))<div class="flex flex-wrap gap-2">@foreach (session('images') as $image)<img class="h-32 rounded-lg" src="{{ $image }}" alt="AI এই ছবিটা পাঠাত" referrerpolicy="no-referrer">@endforeach</div>@endif
                        @foreach (session('lookups', []) as $lookup)<p class="flex items-center gap-2 text-sm text-soft"><x-icon name="search" class="size-4" />AI খুঁজেছে: {{ $lookup }}</p>@endforeach
                        @if (session('needsPerson'))<p class="text-sm text-warn">AI নিশ্চিত নয়। আসল চ্যাটে এটা স্টাফের কাছে যেত।</p>@endif
                    </div>
                @endif
            </section>

            <section id="status" class="{{ $panel }}">
                <h2 class="text-lg font-semibold">AI এখন কী করছে</h2>
                <dl class="mt-3 space-y-3">
                    <div><dt class="text-sm text-soft">শেষ মেসেজে কী করেছে</dt><dd class="wrap-anywhere">{{ $lastRun ?? 'এখনো কোনো মেসেজ AI-এর কাছে পৌঁছায়নি' }}</dd></div>
                    <div><dt class="text-sm text-soft">অপেক্ষায় থাকা কাজ</dt><dd>{{ $waitingJobs }}টা</dd></div>
                    @if ($lastFailure)<div><dt class="text-sm text-soft">শেষ যে কাজটা ব্যর্থ হয়েছে</dt><dd class="text-sm wrap-anywhere text-danger">{{ $lastFailure }}</dd></div>@endif
                </dl>
            </section>

            <section class="{{ $panel }}">
                <h2 class="text-lg font-semibold">AI কী পারে আর কী পারে না</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-soft">
                    <li>AI শুধু উত্তরের লেখাটা দেয়। Facebook, Instagram বা WhatsApp-এর token সে পায় না, পাঠায় {{ config('app.name') }}।</li>
                    <li>না পারলে বা কাস্টমার মানুষ চাইলে থেমে যায়, তালিকায় “মানুষ দরকার” দেখায়।</li>
                    <li>আপনি নিজে রিপ্লাই দিলে সেই চ্যাটে AI থেমে যায়। চ্যাটের উপরের AI আইকনে চেপে আবার চালু করা যায়।</li>
                    <li>প্রোডাক্টের API-তে ছবি থাকলে কাস্টমারকে সেই ছবি পাঠাতে পারে, একবারে সর্বোচ্চ ৩টা।</li>
                    <li>কাস্টমারের ভয়েস শুনে লেখায় বদলে উত্তর দেয়। লেখাটা চ্যাটে ভয়েসের নিচে দেখায়।</li>
                    <li>কাস্টমারের পাঠানো ছবি এখনো বোঝে না, সেগুলো মানুষের জন্য রেখে দেয়।</li>
                </ul>
            </section>
        </div>
    </main>
</x-layout>
