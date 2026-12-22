@php($tz = config('app.display_timezone'))
@forelse ($conversations as $item)
    <a href="{{ route('chat', [$item, ...$filters]) }}" @if($conversation?->is($item)) aria-current="true" @endif
       class="block border-b border-line px-4 py-3 hover:bg-ground aria-[current]:bg-brand/10">
        <span class="flex items-baseline gap-2">
            <span class="truncate {{ $item->unread_count ? 'font-semibold' : '' }}">{{ $item->displayName() }}</span>
            <time class="ml-auto shrink-0 text-xs text-soft">{{ $item->last_message_at?->timezone($tz)->format($item->last_message_at->timezone($tz)->isToday() ? 'g:i A' : 'd/m/y') }}</time>
        </span>
        <span class="flex items-center gap-2">
            <span class="truncate text-sm {{ $item->unread_count ? 'text-ink' : 'text-soft' }}">{{ $item->preview }}</span>
            @if ($item->unread_count)
                <span class="ml-auto shrink-0 rounded-full bg-brand px-2 text-xs leading-5 font-semibold text-white" aria-label="{{ $item->unread_count }}টি না পড়া">{{ $item->unread_count }}</span>
            @endif
        </span>
        <span class="flex gap-2 text-xs text-soft">
            <x-channel :channel="$item->channel" />
            @if ($item->assignee)<span class="truncate">দায়িত্বে: {{ $item->assignee->name }}</span>@endif
        </span>
    </a>
@empty
    <div class="p-6 text-soft">
        @if ($query['q'] !== '')
            “{{ $query['q'] }}” দিয়ে কিছু পাওয়া যায়নি।
        @else
            এখানে কোনো চ্যাট নেই।
            @can('admin') <a class="text-brand underline" href="{{ route('settings') }}">চ্যানেল কানেক্ট করুন বা demo মেসেজ দিন</a>। @endcan
        @endif
    </div>
@endforelse
@if ($moreConversations)
    <a class="block p-4 text-center text-sm text-brand underline" href="{{ route('inbox', [...$filters, 'more' => $moreConversations]) }}">আরও চ্যাট দেখুন</a>
@endif
