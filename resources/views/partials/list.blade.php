@forelse ($conversations as $item)
    <a href="{{ route('chat', [$item, ...$filters]) }}" @if($conversation?->is($item)) aria-current="true" @endif
       class="flex items-center gap-3 rounded-xl px-2.5 py-2.5 hover:bg-ground aria-[current]:bg-brand/12">
        <x-avatar :conversation="$item" />
        <span class="min-w-0 flex-1">
            <span class="flex items-baseline gap-2">
                <span class="truncate {{ $item->unread_count ? 'font-semibold' : '' }}">{{ $item->displayName() }}</span>
                <time class="ml-auto shrink-0 text-xs text-soft">{{ $item->last_message_at ? App\Support\BanglaDate::short($item->last_message_at) : '' }}</time>
            </span>
            <span class="flex items-center gap-2">
                <span class="truncate text-sm {{ $item->unread_count ? 'text-ink' : 'text-soft' }}">{{ $item->preview }}</span>
                @if ($item->unread_count)
                    <span class="ml-auto shrink-0 rounded-full bg-brand px-2 text-xs leading-5 font-semibold text-on-brand" aria-label="{{ $item->unread_count }}টি না পড়া">{{ $item->unread_count }}</span>
                @endif
            </span>
            <span class="sr-only">{{ $item->channel->label() }}</span>
            @if ($item->ai_status === 'handoff')<span class="mt-0.5 inline-block rounded-full bg-warn-soft px-2 text-xs text-warn">মানুষ দরকার</span>@endif
            @if ($item->assignee)<span class="block truncate text-xs text-soft">দায়িত্বে {{ $item->assignee->name }}</span>@endif
        </span>
    </a>
@empty
    <div class="p-4 text-soft">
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
