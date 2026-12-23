@props(['title'])
<details class="fix rounded-md border border-line bg-ground/60">
    <summary class="flex list-none items-center gap-3 px-4 py-2.5 font-semibold [&::-webkit-details-marker]:hidden">
        <span class="min-w-0 flex-1">{{ $title }}</span>
        <svg class="size-5 shrink-0 text-soft" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>
    </summary>
    <div class="space-y-2 border-t border-line bg-surface px-4 py-3">{{ $slot }}</div>
</details>
