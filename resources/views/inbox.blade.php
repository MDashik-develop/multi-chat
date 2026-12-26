@php($pollUrl = route('inbox.poll', [...$filters, 'chat' => $conversation?->id, 'limit' => request('limit'), 'more' => request('more')], false))
<x-layout :title="$conversation?->displayName() ?? 'ইনবক্স'" :unread="$unread" :in-chat="(bool) $conversation">
    <p id="offline" hidden role="alert" class="bg-danger px-4 py-1 text-center text-sm text-surface">সার্ভারের সাথে সংযোগ নেই। আবার চেষ্টা চলছে।</p>
    <main data-poll="{{ $pollUrl }}" class="flex min-h-0 flex-1">
        <section aria-label="চ্যাটের তালিকা" class="{{ $conversation ? 'hidden md:flex' : 'flex' }} w-full shrink-0 flex-col border-r border-line bg-surface md:w-80 xl:w-96">
            <div class="space-y-3 border-b border-line p-3">
                <form method="get" action="{{ route('inbox') }}" class="relative">
                    @if ($query['channel'])<input type="hidden" name="channel" value="{{ $query['channel'] }}">@endif
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-soft" />
                    <input class="field rounded-full bg-ground pl-10 text-base" type="search" name="q" value="{{ $query['q'] }}" placeholder="নাম, নম্বর বা মেসেজ" aria-label="চ্যাট খুঁজুন">
                </form>
                <nav aria-label="চ্যানেল" class="grid grid-cols-4 gap-1">
                    @php($colors = ['' => 'text-brand', 'messenger' => 'text-messenger', 'instagram' => 'text-instagram', 'whatsapp' => 'text-whatsapp'])
                    @foreach (['' => 'সব', ...collect(App\Enums\Channel::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])] as $value => $label)
                        <a href="{{ route('inbox', array_filter([...$filters, 'channel' => $value])) }}" @if((string) $query['channel'] === $value) aria-current="true" @endif
                           class="relative flex flex-col items-center gap-0.5 rounded-lg py-1.5 text-xs text-soft hover:bg-ground aria-[current]:bg-brand/12 aria-[current]:font-semibold aria-[current]:text-ink">
                            <x-icon :name="$value ?: 'all'" class="{{ $colors[$value] }}" />{{ $label }}
                            @php($count = $value === '' ? $unread : ($unreadBy->$value ?? 0))
                            <span data-unread="{{ $value }}" title="না পড়া চ্যাট" @if(! $count) hidden @endif class="absolute top-0.5 left-1/2 ml-1.5 min-w-4.5 rounded-full px-1 text-center text-[11px] leading-4.5 font-semibold text-on-badge {{ ['' => 'bg-brand', 'messenger' => 'bg-messenger', 'instagram' => 'bg-instagram', 'whatsapp' => 'bg-whatsapp'][$value] }}">{{ $count }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>
            <div id="list" class="relative min-h-0 flex-1 space-y-0.5 overflow-y-auto p-2">@include('partials.list')</div>
        </section>

        @if ($conversation)
            <section aria-label="চ্যাট" class="relative flex min-w-0 flex-1 flex-col">
                <div class="flex h-16 shrink-0 items-center gap-2 border-b border-line bg-surface px-2 md:px-4">
                    <a href="{{ route('inbox', $filters) }}" class="icon-btn md:hidden" aria-label="তালিকায় ফিরুন"><x-icon name="back" /></a>
                    <x-avatar :conversation="$conversation" />
                    <div class="ml-1 min-w-0 flex-1">
                        <h1 class="truncate text-lg leading-tight font-semibold">{{ $conversation->displayName() }}</h1>
                        <p class="truncate text-xs text-soft"><x-channel :channel="$conversation->channel" /> @if ($conversation->is_demo) Demo, রিপ্লাই কোথাও যাবে না @endif</p>
                    </div>
                    <form method="post" action="{{ route('chat.update', $conversation) }}">
                        @csrf @method('patch')
                        @php($closing = $conversation->status === 'open')
                        <button class="btn-quiet flex items-center gap-2 max-sm:size-10 max-sm:justify-center max-sm:rounded-full max-sm:border-0 max-sm:p-0" name="status" value="{{ $closing ? 'closed' : 'open' }}" title="{{ $closing ? 'চ্যাট শেষ করুন' : 'আবার খুলুন' }}">
                            <x-icon :name="$closing ? 'done' : 'inbox'" /><span class="max-sm:sr-only">{{ $closing ? 'শেষ করুন' : 'আবার খুলুন' }}</span>
                        </button>
                    </form>
                    @if ($aiIsOn)
                        <form method="post" action="{{ route('chat.update', $conversation) }}">
                            @csrf @method('patch')
                            @php($aiAnswers = $conversation->ai_status === null)
                            <button class="icon-btn {{ $aiAnswers ? 'bg-brand/15 text-brand' : '' }}" name="ai" value="{{ $aiAnswers ? 0 : 1 }}" aria-pressed="{{ $aiAnswers ? 'true' : 'false' }}" aria-label="AI উত্তর দেবে" title="{{ $aiAnswers ? 'এই চ্যাটে AI উত্তর দিচ্ছে, থামাতে চাপুন' : 'এই চ্যাটে AI থেমে আছে, চালু করতে চাপুন' }}"><x-icon name="ai" /></button>
                        </form>
                    @endif
                    <form method="post" action="{{ route('chat.update', $conversation) }}">
                        @csrf @method('patch')
                        @php($ordered = (bool) $conversation->ordered_at)
                        <button class="icon-btn {{ $ordered ? 'bg-brand/15 text-brand' : '' }}" name="ordered" value="{{ $ordered ? 0 : 1 }}" aria-pressed="{{ $ordered ? 'true' : 'false' }}" aria-label="অর্ডার হয়েছে" title="{{ $ordered ? 'অর্ডার হয়েছে, বাদ দিতে চাপুন' : 'অর্ডার হয়েছে বলে চিহ্ন দিন' }}"><x-icon name="bag" /></button>
                    </form>
                    <button type="button" class="icon-btn" data-toggle="details" aria-controls="details" aria-expanded="{{ session('ok') ? 'true' : 'false' }}" aria-label="কাস্টমারের তথ্য ও নোট" title="কাস্টমারের তথ্য ও নোট"><x-icon name="info" /></button>
                </div>

                <div id="scroller" class="relative min-h-0 flex-1 overflow-y-auto px-3 py-4 md:px-6">
                    @if ($olderLimit)
                        <a class="mb-4 block text-center text-sm text-brand underline" href="{{ route('chat', [$conversation, ...$filters, 'limit' => $olderLimit]) }}">আগের মেসেজ দেখুন</a>
                    @endif
                    <div id="thread" class="space-y-3">@include('partials.thread')</div>
                </div>

                <div class="border-t border-line bg-surface px-2 pt-2 pb-[max(.5rem,env(safe-area-inset-bottom))] md:px-4">
                    <div id="window">@include('partials.window')</div>
                    <p id="reply-error" role="alert" class="px-2 text-sm text-danger">{{ $errors->first() }}</p>
                    <form id="reply" data-typing="{{ route('chat.typing', $conversation, false) }}" method="post" action="{{ route('chat.send', $conversation) }}" enctype="multipart/form-data">
                        @csrf
                        <div id="picked" hidden class="mb-2 flex items-center gap-3 px-2 text-sm text-soft">
                            <img alt="" class="size-14 rounded-lg object-cover"><span class="min-w-0 truncate"></span>
                            <button type="button" class="icon-btn" aria-label="ছবি বাদ দিন" title="ছবি বাদ দিন"><x-icon name="close" /></button>
                        </div>
                        <fieldset class="flex items-end gap-1 disabled:opacity-50" @disabled(! $conversation->canReply())>
                            <label class="icon-btn" title="ছবি যোগ করুন"><x-icon name="attach" class="size-6" /><input class="sr-only" type="file" name="image" accept="image/jpeg,image/png" aria-label="ছবি যোগ করুন"></label>
                            <button type="button" id="record" class="icon-btn" data-format="{{ $conversation->channel->audioFormat() }}" aria-label="ভয়েস রেকর্ড করুন" title="ভয়েস রেকর্ড করুন"><x-icon name="mic" class="size-6" /></button>
                            <textarea class="field mx-1 max-h-40 min-w-0 flex-1 resize-none rounded-3xl bg-ground px-4 text-base [field-sizing:content]" name="body" rows="1" placeholder="রিপ্লাই লিখুন" aria-label="রিপ্লাই">{{ old('body') }}</textarea>
                            <button type="submit" class="icon-btn-main" aria-label="পাঠান" title="পাঠান"><x-icon name="send" /></button>
                        </fieldset>
                        <div id="recording" hidden class="flex h-11 items-center gap-3">
                            <button type="button" id="record-cancel" class="icon-btn hover:text-danger" aria-label="রেকর্ড বাতিল করুন" title="বাতিল"><x-icon name="trash" /></button>
                            <span class="size-3 rounded-full bg-danger motion-safe:animate-pulse"></span>
                            <span class="flex-1">রেকর্ড হচ্ছে <span id="record-time" class="ml-1 font-semibold tabular-nums">0:00</span></span>
                            <button type="button" id="record-send" class="icon-btn-main" aria-label="ভয়েস পাঠান" title="ভয়েস পাঠান"><x-icon name="send" /></button>
                        </div>
                    </form>
                </div>

                <aside id="details" @if(! session('ok')) hidden @endif aria-label="কাস্টমারের তথ্য" class="absolute inset-y-0 right-0 z-10 w-full overflow-y-auto border-l border-line bg-surface p-4 sm:w-80 sm:shadow-xl">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-lg font-semibold">কাস্টমারের তথ্য</h2>
                        <button type="button" class="icon-btn" data-toggle="details" aria-controls="details" aria-label="তথ্য বন্ধ করুন"><x-icon name="close" /></button>
                    </div>
                    @if (session('ok'))<p role="status" class="mb-3 rounded-lg bg-brand/12 px-3 py-2 text-sm text-brand">{{ session('ok') }}</p>@endif
                    @include('partials.details')
                </aside>
            </section>
        @else
            <div class="hidden flex-1 place-content-center justify-items-center gap-3 text-soft md:grid">
                <x-icon name="all" class="size-12 text-brand/50" />
                <p>পড়তে বা রিপ্লাই দিতে তালিকা থেকে একটা চ্যাট বেছে নিন।</p>
            </div>
        @endif
    </main>
</x-layout>
