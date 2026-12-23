<x-layout title="সেটিংস">
    <main class="relative min-h-0 flex-1 overflow-y-auto">
        <div class="mx-auto max-w-3xl space-y-6 p-4 pb-16 sm:p-6">
            <h1 class="text-2xl font-semibold">সেটিংস</h1>
            <p class="rounded-lg bg-brand/10 px-4 py-3">প্রথমবার কানেক্ট করছেন? <a class="font-semibold text-brand underline" href="{{ route('guide') }}">ধাপে ধাপে গাইড দেখুন</a></p>
            <x-flash />

            @foreach ($sections as $key => $section)
                <section id="{{ $key }}" class="scroll-mt-4 rounded-lg border border-line bg-surface p-5">
                    <div class="flex flex-wrap items-baseline gap-x-3">
                        <h2 class="text-xl font-semibold">{{ $section['title'] }}</h2>
                        @if ($key !== 'app')
                            <span class="text-sm {{ $connected[$key] ? 'text-whatsapp' : 'text-soft' }}">{{ $connected[$key] ? 'কানেক্টেড: '.$connected[$key] : 'কানেক্ট করা হয়নি' }}</span>
                        @endif
                        <a class="ml-auto text-sm text-brand underline" href="{{ $section['doc'] }}" target="_blank" rel="noopener">{{ $section['docLabel'] }}</a>
                    </div>
                    <p class="mb-4 text-soft">{{ $section['intro'] }} <a class="text-brand underline" href="{{ route('guide') }}#{{ $key }}">কীভাবে করবেন</a></p>

                    <form method="post" action="{{ route('settings.update', $key) }}" class="space-y-4" autocomplete="off">
                        @csrf @method('put')
                        @foreach ($section['fields'] as $name => $field)
                            <div>
                                <label class="font-semibold" for="{{ $name }}">{{ $field['label'] }}</label>
                                @if ($field['secret'])
                                    <input class="field mt-1" id="{{ $name }}" type="password" name="{{ $name }}" autocomplete="new-password" aria-describedby="{{ $name }}-help"
                                           placeholder="{{ $isSet[$name] ? 'সেভ করা আছে। বদলাতে চাইলে নতুনটা দিন' : 'এখনো দেওয়া হয়নি' }}">
                                    @if ($isSet[$name])
                                        <label class="mt-1 flex items-center gap-2 text-sm text-soft"><input type="checkbox" name="clear[{{ $name }}]" value="1"> সেভ করাটা মুছে ফেলুন</label>
                                    @endif
                                @else
                                    <input class="field mt-1" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $values[$name]) }}" aria-describedby="{{ $name }}-help">
                                @endif
                                <p id="{{ $name }}-help" class="mt-1 text-sm text-soft">{{ $field['help'] }}</p>
                            </div>
                        @endforeach
                        <button class="btn">সেভ করুন</button>
                    </form>

                    @if ($key === 'app')
                        <div class="mt-6 space-y-3 border-t border-line pt-4">
                            <h3 class="font-semibold">Webhook</h3>
                            <p class="text-sm text-soft">App Dashboard-এ Messenger, Instagram ও WhatsApp, তিন জায়গাতেই এই একই দুইটা মান বসান। সাথে <code>messages</code> field চালু করুন।</p>
                            @include('partials.webhook')
                        </div>
                    @else
                        <form method="post" action="{{ route('settings.connect', $key) }}" class="mt-4 border-t border-line pt-4">
                            @csrf
                            <button class="btn-quiet">কানেক্ট ও যাচাই করুন</button>
                            <p class="mt-1 text-sm text-soft">Token ঠিক আছে কি না দেখে, তারপর নতুন মেসেজ এখানে পাঠাতে Meta-কে জানায়। আগে webhook বসিয়ে নিন।</p>
                        </form>
                        @if ($key === 'whatsapp')
                            <form method="post" action="{{ route('settings.register') }}" class="mt-4 border-t border-line pt-4" autocomplete="off"
                                  data-confirm="উপরে সেভ করা Phone Number ID-টা register হবে। PIN-টা কোথাও লিখে রেখেছেন তো?">
                                @csrf
                                <h3 class="font-semibold">আসল নম্বর register করুন</h3>
                                <p class="mt-1 text-sm text-soft">নতুন নম্বরে একবারই লাগে। Meta-তে নম্বর যাচাই করার পর এখানে ৬ সংখ্যার PIN দিন। আগে PIN দেওয়া থাকলে সেটাই, না থাকলে নতুন একটা ঠিক করুন। PIN এখানে সেভ থাকে না, তাই নিজে লিখে রাখুন।</p>
                                <div class="mt-2 flex gap-2">
                                    <input class="field max-w-40" type="password" name="pin" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="off" aria-label="৬ সংখ্যার PIN" required>
                                    <button class="btn-quiet">Register করুন</button>
                                </div>
                            </form>
                        @endif
                    @endif
                </section>
            @endforeach

            <section id="demo" class="rounded-lg border border-line bg-surface p-5">
                <h2 class="text-xl font-semibold">Demo মেসেজ</h2>
                <p class="mb-4 text-soft">Meta কানেক্ট না করেই ইনবক্স চালিয়ে দেখুন। এই চ্যাটের রিপ্লাই কোথাও যায় না।</p>
                <form method="post" action="{{ route('demo.store') }}" class="grid gap-3 sm:grid-cols-2">
                    @csrf
                    <label>চ্যানেল
                        <select class="field mt-1" name="channel">
                            @foreach (App\Enums\Channel::cases() as $channel)<option value="{{ $channel->value }}">{{ $channel->label() }}</option>@endforeach
                        </select>
                    </label>
                    <label>কাস্টমারের নাম<input class="field mt-1" name="name" maxlength="100" required></label>
                    <label class="sm:col-span-2">মেসেজ<input class="field mt-1" name="body" maxlength="1000" required></label>
                    <div><button class="btn">Demo মেসেজ আনুন</button></div>
                </form>
                <form method="post" action="{{ route('demo.year') }}" class="mt-4 border-t border-line pt-4" data-confirm="Dashboard-এর হিসাবে ১৫০টার মতো বানানো চ্যাট আর ১০ জন বানানো স্টাফ যোগ হবে। ইনবক্সে এগুলো দেখাবে না, পরে একবারে মোছা যাবে। আনবেন?">
                    @csrf
                    <button class="btn-quiet">Dashboard-এর জন্য এক বছরের demo ডেটা আনুন</button>
                </form>
                @if ($demoCount)
                    <form method="post" action="{{ route('demo.destroy') }}" class="mt-4" data-confirm="{{ $demoCount }}টি demo চ্যাট ও demo স্টাফ মুছে যাবে। আসল চ্যাট থাকবে। মুছবেন?">
                        @csrf @method('delete')
                        <button class="btn-quiet">{{ $demoCount }}টি demo চ্যাট মুছুন</button>
                    </form>
                @endif
            </section>
        </div>
    </main>
</x-layout>
