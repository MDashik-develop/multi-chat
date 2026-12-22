@php($tz = config('app.display_timezone'))
@php($day = null)
@foreach ($messages as $message)
    @php($at = $message->sent_at->timezone($tz))
    @if ($day !== $at->toDateString())
        @php($day = $at->toDateString())
        <p class="text-center text-xs text-soft">{{ $at->isToday() ? 'আজ' : $at->format('d/m/Y') }}</p>
    @endif
    @php($out = $message->direction === 'out')
    <article class="flex flex-col {{ $out ? 'items-end' : 'items-start' }}">
        <div class="max-w-[80%] rounded-lg px-3 py-2 wrap-anywhere {{ $out ? 'bg-brand text-white' : 'border border-line bg-white' }}">
            @if ($message->media_path)
                @switch($message->type)
                    @case('image') @case('sticker')
                        <a href="{{ route('media', $message) }}" target="_blank"><img class="max-h-72 rounded" src="{{ route('media', $message) }}" alt="চ্যাটের ছবি" loading="lazy"></a>
                        @break
                    @case('video') <video class="max-h-72" controls preload="none" src="{{ route('media', $message) }}"></video> @break
                    @case('audio') <audio class="max-w-full" controls preload="none" src="{{ route('media', $message) }}"></audio> @break
                    @default <a class="underline" href="{{ route('media', $message) }}">📎 {{ $message->media_name ?: 'ফাইল ডাউনলোড করুন' }}</a>
                @endswitch
            @elseif ($message->media_ref)
                <p>{{ $message->error ?: 'ফাইল ডাউনলোড হচ্ছে' }}</p>
            @endif
            @if (filled($message->body))
                <p class="whitespace-pre-wrap">{{ $message->body }}</p>
            @elseif (in_array($message->type, ['deleted', 'unsupported']))
                <p class="italic">{{ $message->preview() }}</p>
            @endif
        </div>
        <p class="mt-0.5 text-xs text-soft">
            {{ $at->format('g:i A') }}
            @if ($out)
                · {{ $message->user?->name ?? 'অন্য অ্যাপ থেকে' }}
                · <span class="{{ $message->status === 'failed' ? 'font-semibold text-red-700' : '' }}">{{ ['pending' => 'পাঠানো হচ্ছে', 'sent' => 'পাঠানো হয়েছে', 'delivered' => 'পৌঁছেছে', 'read' => 'দেখেছে', 'failed' => 'যায়নি'][$message->status] }}</span>
            @endif
        </p>
        @if ($message->status === 'failed' && $message->error)
            <p class="max-w-[80%] text-xs text-red-700">{{ $message->error }}</p>
        @endif
    </article>
@endforeach
