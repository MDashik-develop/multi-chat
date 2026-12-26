@php($tz = config('app.display_timezone'))
@php($day = null)
@php($statuses = ['pending' => 'পাঠানো হচ্ছে', 'sent' => 'পাঠানো হয়েছে', 'delivered' => 'পৌঁছেছে', 'read' => 'দেখেছে', 'failed' => 'যায়নি'])
@foreach ($messages as $message)
    @php($at = $message->sent_at->timezone($tz))
    @if ($day !== $at->toDateString())
        @php($day = $at->toDateString())
        <p class="py-1 text-center text-xs text-soft">{{ App\Support\BanglaDate::full($message->sent_at) }}</p>
    @endif
    @php($out = $message->direction === 'out')
    <article id="m{{ $message->id }}" class="flex scroll-mt-4 flex-col gap-1 {{ $out ? 'items-end' : 'items-start' }}">
        @if ($message->reply_to === App\Models\Message::STORY)
            <p class="px-1 text-xs text-soft">আপনার স্টোরিতে রিপ্লাই</p>
        @elseif ($message->reply_to)
            @php($original = $quoted[$message->reply_to] ?? null)
            <a @if ($original) href="#m{{ $original->id }}" @endif class="flex max-w-[85%] items-center gap-3 rounded-lg border-l-4 border-brand bg-brand/8 px-3 py-1.5 text-sm sm:max-w-[70%]">
                @if ($original?->media_path && in_array($original->type, ['image', 'sticker']))<img class="size-14 shrink-0 rounded-md object-cover" src="{{ route('media', $original) }}" alt="" loading="lazy">@endif
                <span class="min-w-0">
                <span class="block text-xs font-semibold text-brand">{{ $original ? 'রিপ্লাই: '.($original->direction === 'in' ? $conversation->displayName() : ($original->is_ai ? 'AI' : ($original->user?->name ?? 'আপনি'))) : 'রিপ্লাই' }}</span>
                <span class="line-clamp-2 text-soft wrap-anywhere">{{ $original?->preview() ?? 'পুরোনো একটা মেসেজ, এখানে নেই' }}</span>
                </span>
            </a>
        @endif
        @if ($message->media_path)
            @php($url = route('media', $message))
            @switch($message->type)
                @case('image') @case('sticker')
                    <a href="{{ $url }}" target="_blank" class="max-w-[85%] sm:max-w-[70%]"><img class="max-h-80 rounded-2xl" src="{{ $url }}" alt="চ্যাটের ছবি" loading="lazy"></a>
                    @break
                @case('video') <video class="max-h-80 max-w-[85%] rounded-2xl sm:max-w-[70%]" controls preload="none" src="{{ $url }}"></video> @break
                @case('audio')
                    <div class="voice" data-voice>
                        <button type="button" class="icon-btn-main" aria-label="ভয়েস চালান"><x-icon name="play" class="play" /><x-icon name="pause" class="pause" /></button>
                        <div class="voice-bars"><input type="range" min="0" max="100" step="0.5" value="0" aria-label="ভয়েসের কোন জায়গা থেকে শুনবেন"></div>
                        <span class="voice-time min-w-9 text-right text-xs text-soft tabular-nums"></span>
                        <audio preload="none" src="{{ $url }}"></audio>
                    </div>
                    @if (filled($message->transcript))<p class="max-w-[85%] px-1 text-sm text-soft wrap-anywhere sm:max-w-[70%]" title="AI ভয়েস শুনে লিখেছে, ছোট ভুল থাকতে পারে">“{{ $message->transcript }}”</p>@endif
                    @break
                @default
                    <a class="bubble flex items-center gap-2 underline {{ $out ? 'bubble-mine' : 'bubble-theirs' }}" href="{{ $url }}"><x-icon name="file" />{{ $message->media_name ?: 'ফাইল ডাউনলোড করুন' }}</a>
            @endswitch
        @elseif ($message->media_ref)
            <p class="text-sm text-soft">{{ $message->error ?: 'ফাইল ডাউনলোড হচ্ছে' }}</p>
        @endif
        @if (filled($message->body))
            <p class="bubble whitespace-pre-wrap {{ $out ? 'bubble-mine' : 'bubble-theirs' }}">{{ $message->body }}</p>
        @elseif (in_array($message->type, ['deleted', 'unsupported']))
            <p class="bubble italic text-soft {{ $out ? 'bubble-mine' : 'bubble-theirs' }}">{{ $message->preview() }}</p>
        @endif
        @if ($message->reaction)
            <span class="relative -mt-3 rounded-full border border-line bg-surface px-1.5 text-base leading-6 {{ $out ? 'mr-3' : 'ml-3' }}" title="কাস্টমারের রিঅ্যাকশন"><span class="sr-only">কাস্টমারের রিঅ্যাকশন: </span>{{ $message->reaction }}</span>
        @endif
        @if ($message->our_reaction)
            <span class="relative ml-3 rounded-full border border-brand/40 bg-surface px-1.5 text-base leading-6 {{ $message->reaction ? '' : '-mt-3' }}" title="আপনার রিঅ্যাকশন"><span class="sr-only">আপনার রিঅ্যাকশন: </span>{{ $message->our_reaction }}</span>
        @endif
        <div class="flex items-center gap-1.5 px-1 text-xs text-soft">
            @if ($out)<span>{{ $message->is_ai ? 'AI' : ($message->user?->name ?? 'অন্য অ্যাপ থেকে') }}</span>@endif
            <time>{{ $at->format('g:i A') }}</time>
            @if ($out)
                <span title="{{ $statuses[$message->status] }}" class="{{ ['read' => 'text-messenger', 'failed' => 'text-danger'][$message->status] ?? '' }}">
                    <x-icon :name="$message->status === 'read' ? 'delivered' : $message->status" class="size-4" /><span class="sr-only">{{ $statuses[$message->status] }}</span>
                </span>
            @elseif ($message->external_id && $message->type !== 'deleted' && $conversation->canReply())
                <details class="relative">
                    <summary class="grid size-7 list-none place-content-center rounded-full hover:bg-surface hover:text-ink [&::-webkit-details-marker]:hidden" aria-label="রিঅ্যাকশন দিন" title="রিঅ্যাকশন দিন"><x-icon name="smile" class="size-4" /></summary>
                    <div class="absolute bottom-full left-0 z-10 mb-1 flex rounded-full border border-line bg-surface p-1 shadow-lg">
                        @foreach (App\Models\Message::REACTIONS as $emoji)
                            <button type="button" class="grid size-9 place-content-center rounded-full text-xl hover:bg-ground {{ $message->our_reaction === $emoji ? 'bg-brand/20' : '' }}" data-react="{{ route('chat.react', [$conversation, $message], false) }}" data-emoji="{{ $message->our_reaction === $emoji ? '' : $emoji }}" aria-pressed="{{ $message->our_reaction === $emoji ? 'true' : 'false' }}">{{ $emoji }}</button>
                        @endforeach
                    </div>
                </details>
            @endif
        </div>
        @if ($message->status === 'failed' && $message->error)
            <p class="max-w-[85%] px-1 text-right text-xs text-danger">{{ $message->error }}</p>
        @endif
    </article>
@endforeach
