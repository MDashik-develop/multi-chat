@props(['title'])
<x-layout :title="$title">
    <main class="relative min-h-0 flex-1 overflow-y-auto">
        <article class="legal mx-auto max-w-2xl space-y-4 p-6 pb-16">
            <h1 class="text-3xl font-semibold">{{ $title }}</h1>
            {{ $slot }}
        </article>
    </main>
</x-layout>
