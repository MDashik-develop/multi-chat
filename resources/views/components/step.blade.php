@props(['title'])
<li {{ $attributes->merge(['class' => 'step relative pb-6 pl-12 last:pb-0']) }}>
    <h3 class="pt-1 text-lg leading-snug font-semibold">{{ $title }}</h3>
    <div class="guide-text mt-2 space-y-2">{{ $slot }}</div>
</li>
