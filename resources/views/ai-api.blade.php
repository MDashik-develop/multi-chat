@php($panel = 'scroll-mt-4 rounded-xl border border-line bg-surface p-5')
@php($rows = old('parameters', $api->parameters))
<x-layout :title="$api->exists ? $api->name : 'নতুন API'">
    <main class="relative min-h-0 flex-1 overflow-y-auto">
        <div class="mx-auto max-w-4xl space-y-5 p-3 pb-16 sm:p-6">
            <div>
                <a href="{{ route('ai') }}#apis" class="inline-flex items-center gap-2 text-brand hover:underline"><x-icon name="back" />My AI</a>
                <h1 class="mt-2 text-2xl font-semibold">{{ $api->exists ? $api->name : 'নতুন API যোগ করুন' }}</h1>
            </div>
            <x-flash />

            <form method="post" action="{{ $api->exists ? route('ai.apis.update', $api) : route('ai.apis.store') }}" class="space-y-5" autocomplete="off" id="api-form">
                @csrf
                @if ($api->exists) @method('put') @endif
                <section class="{{ $panel }} space-y-4">
                    <label class="block"><b>নাম</b><input class="field mt-1" name="name" value="{{ old('name', $api->name) }}" maxlength="100" placeholder="প্রোডাক্ট খোঁজা" required></label>
                    <label class="block"><b>কী কাজ, AI কখন ব্যবহার করবে</b>
                        <textarea class="field mt-1 [field-sizing:content]" name="purpose" rows="2" maxlength="1000" required placeholder="যেমন: আমাদের দোকানের প্রোডাক্ট, দাম আর স্টক খোঁজে। কাস্টমার কোনো জিনিস, দাম বা সাইজ জানতে চাইলে ব্যবহার করবে।">{{ old('purpose', $api->purpose) }}</textarea>
                    </label>
                    <label class="block"><b>ধরন</b>
                        <select class="field mt-1" name="method">
                            <option value="GET" @selected(old('method', $api->method) !== 'POST')>শুধু তথ্য খোঁজে (GET)</option>
                            <option value="POST" @selected(old('method', $api->method) === 'POST')>অর্ডার করে বা কিছু জমা দেয় (POST)</option>
                        </select>
                    </label>
                    <div>
                        <label class="block"><b>API-র URL</b><input class="field mt-1 font-mono text-sm" id="api-url" name="url" value="{{ old('url', $api->url) }}" placeholder="https://example.com/api/products?search=shirt" spellcheck="false" aria-describedby="url-help" required></label>
                        <p id="url-help" class="mt-1 text-sm text-soft">পুরো লিংকটা paste করুন, ? চিহ্নের পরের query-গুলো নিজে থেকেই নিচে বসে যাবে।</p>
                        <p id="url-found" role="status" hidden class="mt-2 rounded-lg bg-brand/12 px-3 py-2 text-sm text-brand"></p>
                    </div>
                </section>

                <section class="{{ $panel }}">
                    <h2 class="text-xl font-semibold">Query</h2>
                    <p class="mb-4 text-soft">AI কোন কোন জিনিস দিয়ে খুঁজতে পারবে। মানে যত পরিষ্কার লিখবেন, AI তত ঠিক খুঁজবে।</p>
                    <ul id="parameters" class="space-y-3">
                        @foreach ($rows as $i => $row)<x-parameter-row :index="$i" :row="$row" />@endforeach
                    </ul>
                    <button type="button" id="add-parameter" class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg border border-dashed border-brand/60 py-3 font-semibold text-brand hover:bg-brand/8">
                        <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M10 4v12M4 10h12"/></svg>Query যোগ করুন
                    </button>
                    <template id="parameter-template"><x-parameter-row index="__i__" /></template>
                </section>

                <section id="fields" class="{{ $panel }}">
                    <h2 class="text-xl font-semibold">উত্তরে কোনটার মানে কী <span class="text-base font-normal text-soft">(ঐচ্ছিক)</span></h2>
                    <p class="mb-4 text-soft">যেমন title মানে প্রোডাক্টের নাম। এখানে কিছু দিলে <b>AI শুধু এগুলোই দেখবে</b>, বাকি সব লুকানো থাকবে। কিছু না দিলে সব দেখবে। কাস্টমার যে দাম দেবে, সেটার ধরন “কাস্টমারের দাম” দিন, তাহলে WhatsApp-এ ছবির ক্যাপশনে দাম যাবে।</p>
                    <ul id="field-rows" class="space-y-3">
                        @foreach (old('fields', $api->fields ?? []) as $i => $row)<x-field-row :index="$i" :row="$row" />@endforeach
                    </ul>
                    <button type="button" id="add-field" class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg border border-dashed border-brand/60 py-3 font-semibold text-brand hover:bg-brand/8">
                        <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M10 4v12M4 10h12"/></svg>তথ্য যোগ করুন
                    </button>
                    <template id="field-template"><x-field-row index="__i__" /></template>
                    <p class="mt-3 text-sm text-soft">নাম মনে না থাকলে নিচের <a class="text-brand underline" href="#test">চালিয়ে দেখুন</a> চাপুন। যা যা পাওয়া যায় তার তালিকা আসবে, সেখান থেকে এক চাপে যোগ করা যাবে।</p>
                </section>

                <section class="{{ $panel }} space-y-4">
                    <details class="fix" @if ($api->header_name || $api->places() || $errors->hasAny(['header_name', 'header_value', 'signing_secret'])) open @endif>
                        <summary class="flex list-none items-center gap-3 [&::-webkit-details-marker]:hidden">
                            <span class="flex-1"><b class="block">API-তে key লাগলে</b><span class="text-sm text-soft">না লাগলে এই অংশ বাদ দিন</span></span>
                            <svg class="size-5 shrink-0 text-soft" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>
                        </summary>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <label class="block text-sm text-soft">Header-এর নাম<input class="field mt-1 font-mono text-base" name="header_name" value="{{ old('header_name', $api->header_name) }}" placeholder="Authorization" spellcheck="false"></label>
                            <label class="block text-sm text-soft">মান<input class="field mt-1 text-base" type="password" name="header_value" autocomplete="new-password" placeholder="{{ $api->header_value ? 'সেভ করা আছে। বদলাতে চাইলে নতুনটা দিন' : 'Bearer আপনার-key' }}"></label>
                        </div>
                        @if ($api->header_value)<label class="mt-2 flex items-center gap-2 text-sm text-soft"><input type="checkbox" name="clear_header" value="1"> সেভ করা key মুছে ফেলুন</label>@endif
                        <label class="mt-3 block text-sm text-soft">Signature-এর গোপন key (শুধু অর্ডারের API চাইলে, X-Signature হিসেবে যায়)<input class="field mt-1 text-base" type="password" name="signing_secret" maxlength="500" autocomplete="new-password" placeholder="{{ $api->signing_secret ? 'সেভ করা আছে। বদলাতে চাইলে নতুনটা দিন' : '' }}"></label>
                        @if ($api->signing_secret)<label class="mt-2 flex items-center gap-2 text-sm text-soft"><input type="checkbox" name="clear_signing" value="1"> সেভ করা গোপন key মুছে ফেলুন</label>@endif
                        <p class="mt-2 text-sm text-soft">Key তালা দিয়ে রাখা হয়, AI এটা দেখে না।</p>
                    </details>
                    <label class="flex items-center gap-3 border-t border-line pt-4"><input type="checkbox" class="size-5 accent-brand" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $api->is_active)> <b>AI এই API ব্যবহার করতে পারবে</b></label>
                    <button class="btn">সেভ করুন</button>
                </section>
            </form>

            @if ($api->exists)
                <section id="test" class="{{ $panel }}">
                    <h2 class="text-xl font-semibold">চালিয়ে দেখুন</h2>
                    <p class="mb-4 text-soft">API ঠিকমতো কাজ করছে কি না আর AI কী দেখবে, দেখে নিন। বদলালে আগে উপরে সেভ করে নিন।</p>
                    @if ($api->places())<p class="mb-4 rounded-lg bg-danger/10 px-3 py-2 text-danger">এখানে চালালে সত্যি অর্ডার হবে।</p>@endif
                    <form method="post" action="{{ route('ai.apis.test', $api) }}" @if ($api->places()) data-confirm="সত্যি একটা অর্ডার জমা হবে। চালাবেন?" @endif class="grid items-end gap-3 sm:grid-cols-2">
                        @csrf
                        @foreach ($api->askable() as $key => $parameter)
                            <label class="block text-sm text-soft"><span class="font-mono">{{ $parameter['name'] }}</span>{{ $parameter['required'] ? ' (লাগবেই)' : '' }}
                                @if ($parameter['type'] === 'choice' || $parameter['type'] === 'boolean')
                                    <select class="field mt-1 text-base" name="values[{{ $key }}]"><option value="">খালি</option>
                                        @foreach ($parameter['type'] === 'choice' ? collect(App\Models\AiApi::choices($parameter))->mapWithKeys(fn ($c) => [$c => $c]) : ['1' => 'হ্যাঁ', '0' => 'না'] as $value => $label)<option value="{{ $value }}" @selected((string) old("values.$key") === (string) $value)>{{ $label }}</option>@endforeach
                                    </select>
                                @else
                                    <input class="field mt-1 text-base" name="values[{{ $key }}]" value="{{ old("values.$key") }}" @if ($parameter['type'] === 'number') inputmode="decimal" @endif>
                                @endif
                            </label>
                        @endforeach
                        <div><button class="btn">চালান</button></div>
                    </form>
                    @if (session('found'))
                        <div class="mt-5">
                            <h3 class="font-semibold">API যা যা দেয়</h3>
                            <p class="text-sm text-soft">দরকারিগুলোর পাশে + চাপুন, উপরে মানে লিখে সেভ করুন। প্রোডাক্টের ছবির জন্য বড় সাইজের একটাই নিন, যেমন large।</p>
                            <ul id="found" class="mt-3 max-h-96 divide-y divide-line overflow-y-auto rounded-lg border border-line">
                                @foreach (session('found') as $field)
                                    <li class="flex items-center gap-3 px-3 py-2">
                                        <span class="min-w-0 flex-1"><span class="block truncate font-mono text-sm">{{ $field['path'] }}</span><span class="block truncate text-sm text-soft">{{ $field['sample'] }}</span></span>
                                        <button type="button" class="icon-btn text-xl text-brand" data-add-field="{{ $field['path'] }}" data-kind="{{ $field['kind'] }}" aria-label="{{ $field['path'] }} যোগ করুন" title="যোগ করুন">+</button>
                                    </li>
                                @endforeach
                            </ul>
                            <h3 class="mt-5 font-semibold">AI যা দেখবে</h3>
                        </div>
                    @endif
                    @if (session('result'))<pre role="status" class="mt-4 max-h-96 overflow-auto rounded-lg bg-ground p-4 text-sm whitespace-pre-wrap wrap-anywhere">{{ session('result') }}</pre>@endif
                </section>

                <form method="post" action="{{ route('ai.apis.destroy', $api) }}" data-confirm="“{{ $api->name }}” মুছে যাবে, AI আর এটা দিয়ে খুঁজতে পারবে না। মুছবেন?">
                    @csrf @method('delete')
                    <button class="text-sm text-danger underline">এই API মুছুন</button>
                </form>
            @endif

            <section class="{{ $panel }}">
                <h2 class="text-lg font-semibold">নিরাপদ রাখতে</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-soft">
                    <li>GET দিলে AI শুধু খুঁজতে পারে। POST দিলে AI সত্যি অর্ডার করতে পারে, তাই শুধু অর্ডারের API-তেই POST দিন। কাস্টমার রাজি হলে তবেই অর্ডার করতে AI-কে বলা আছে, আর একই চ্যাটে ১০ মিনিটে একটার বেশি হয় না।</li>
                    <li>API যা ফেরত দেয় তা AI কাস্টমারকে বলে দিতে পারে। কাস্টমারকে যা জানাতে চান না, তা এড়াতে উপরে শুধু দরকারি তথ্যগুলো বেছে দিন। অন্য কাস্টমারের তথ্য দেয় এমন API জুড়বেন না।</li>
                </ul>
            </section>
        </div>
    </main>
</x-layout>
