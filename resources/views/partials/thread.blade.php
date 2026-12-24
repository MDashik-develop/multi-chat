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
    <article class="flex flex-col gap-1 {{ $out ? 'items-end' : 'items-start' }}">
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
        <p class="flex items-center gap-1.5 px-1 text-xs text-soft">
            @if ($out)<span>{{ $message->is_ai ? 'AI' : ($message->user?->name ?? 'অন্য অ্যাপ থেকে') }}</span>@endif
            <time>{{ $at->format('g:i A') }}</time>
            @if ($out)
                <span title="{{ $statuses[$message->status] }}" class="{{ ['read' => 'text-messenger', 'failed' => 'text-danger'][$message->status] ?? '' }}">
                    <x-icon :name="$message->status === 'read' ? 'delivered' : $message->status" class="size-4" /><span class="sr-only">{{ $statuses[$message->status] }}</span>
                </span>
            @endif
        </p>
        @if ($message->status === 'failed' && $message->error)
            <p class="max-w-[85%] px-1 text-right text-xs text-danger">{{ $message->error }}</p>
        @endif
    </article>
@endforeach
