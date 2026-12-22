@php($pollUrl = route('inbox.poll', [...$filters, 'chat' => $conversation?->id, 'limit' => request('limit'), 'more' => request('more')], false))
<x-layout :title="$conversation?->displayName() ?? 'ইনবক্স'">
    <p id="offline" hidden role="alert" class="bg-red-700 px-4 py-1 text-center text-sm text-white">সার্ভারের সাথে সংযোগ নেই। আবার চেষ্টা চলছে।</p>
    <main data-poll="{{ $pollUrl }}" class="flex min-h-0 flex-1">
        <section aria-label="চ্যাটের তালিকা" class="{{ $conversation ? 'hidden md:flex' : 'flex' }} w-full shrink-0 flex-col border-r border-line bg-white md:w-80">
            <div class="space-y-2 border-b border-line p-3">
                <form method="get" action="{{ route('inbox') }}">
                    @if ($query['channel'])<input type="hidden" name="channel" value="{{ $query['channel'] }}">@endif
                    <input class="field" type="search" name="q" value="{{ $query['q'] }}" placeholder="নাম, নম্বর বা মেসেজ খুঁজুন" aria-label="খুঁজুন">
                </form>
                <nav aria-label="চ্যানেল" class="flex flex-wrap gap-1">
                    <a class="tab" href="{{ route('inbox', array_diff_key($filters, ['channel' => 1])) }}" @if(! $query['channel']) aria-current="true" @endif>সব</a>
                    @foreach (App\Enums\Channel::cases() as $channel)
                        <a class="tab" href="{{ route('inbox', [...$filters, 'channel' => $channel->value]) }}" @if($query['channel'] === $channel->value) aria-current="true" @endif>{{ $channel->label() }}</a>
                    @endforeach
                </nav>
                <nav aria-label="অবস্থা" class="flex gap-1">
                    @foreach (['open' => 'খোলা', 'mine' => 'আমার', 'closed' => 'শেষ'] as $view => $label)
                        <a class="tab" href="{{ route('inbox', array_filter(['channel' => $query['channel'], 'view' => $view])) }}" @if($query['view'] === $view && $query['q'] === '') aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
            <div id="list" class="min-h-0 flex-1 overflow-y-auto">@include('partials.list')</div>
        </section>

        @if ($conversation)
            <section aria-label="চ্যাট" class="flex min-w-0 flex-1 flex-col">
                <div class="flex items-center gap-3 border-b border-line bg-white px-4 py-2">
                    <a href="{{ route('inbox', $filters) }}" class="btn-quiet md:hidden" aria-label="তালিকায় ফিরুন">←</a>
                    <div class="min-w-0">
                        <h1 class="truncate text-lg leading-tight font-semibold">{{ $conversation->displayName() }}</h1>
                        <x-channel :channel="$conversation->channel" />
                        @if ($conversation->is_demo)<span class="text-xs text-soft">· Demo, আসলে কোথাও যাবে না</span>@endif
                    </div>
                    <form method="post" action="{{ route('chat.update', $conversation) }}" class="ml-auto shrink-0">
                        @csrf @method('patch')
                        <button class="btn-quiet" name="status" value="{{ $conversation->status === 'open' ? 'closed' : 'open' }}">{{ $conversation->status === 'open' ? 'শেষ করুন' : 'আবার খুলুন' }}</button>
                    </form>
                </div>

                <details class="border-b border-line bg-white px-4 py-2 lg:hidden">
                    <summary class="text-sm text-soft">কাস্টমারের তথ্য ও নোট</summary>
                    <div class="pt-3">@include('partials.details')</div>
                </details>

                <div id="scroller" class="min-h-0 flex-1 overflow-y-auto p-4">
                    @if ($olderLimit)
                        <a class="mb-4 block text-center text-sm text-brand underline" href="{{ route('chat', [$conversation, ...$filters, 'limit' => $olderLimit]) }}">আগের মেসেজ দেখুন</a>
                    @endif
                    <div id="thread" class="space-y-3">@include('partials.thread')</div>
                </div>

                <div class="border-t border-line bg-white p-3">
                    <div id="window">@include('partials.window')</div>
                    <p id="reply-error" role="alert" class="text-sm text-red-700">{{ $errors->first() }}</p>
                    <form id="reply" method="post" action="{{ route('chat.send', $conversation) }}" enctype="multipart/form-data">
                        @csrf
                        <fieldset class="flex items-end gap-2 disabled:opacity-50" @disabled(! $conversation->canReply())>
                            <label class="btn-quiet shrink-0 cursor-pointer focus-within:outline-2">ছবি<input class="sr-only" type="file" name="image" accept="image/jpeg,image/png"></label>
                            <button type="button" id="record" class="btn-quiet shrink-0" data-format="{{ $conversation->channel->audioFormat() }}">ভয়েস</button>
                            <textarea class="field max-h-40 min-w-0 flex-1 [field-sizing:content]" name="body" rows="1" placeholder="রিপ্লাই লিখুন" aria-label="রিপ্লাই">{{ old('body') }}</textarea>
                            <button type="submit" class="btn shrink-0">পাঠান</button>
                        </fieldset>
                        <div id="recording" hidden class="flex items-center gap-3">
                            <span class="size-3 animate-pulse rounded-full bg-red-600"></span>
                            <span>রেকর্ড হচ্ছে <span id="record-time">0:00</span></span>
                            <button type="button" id="record-cancel" class="btn-quiet ml-auto">বাতিল</button>
                            <button type="button" id="record-send" class="btn">পাঠান</button>
                        </div>
                        <p id="picked" class="mt-1 truncate text-sm text-soft"></p>
                    </form>
                </div>
            </section>
            <aside aria-label="কাস্টমারের তথ্য" class="hidden w-72 shrink-0 overflow-y-auto border-l border-line bg-white p-4 lg:block">@include('partials.details')</aside>
        @else
            <div class="hidden flex-1 place-content-center text-soft md:grid">বাঁ পাশ থেকে একটা চ্যাট খুলুন।</div>
        @endif
    </main>
</x-layout>
