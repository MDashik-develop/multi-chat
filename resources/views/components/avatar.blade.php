@props(['conversation'])
@php($channel = $conversation->channel->value)
@php($color = ['messenger' => 'text-messenger', 'instagram' => 'text-instagram', 'whatsapp' => 'text-whatsapp'][$channel])
<span class="relative grid size-11 shrink-0 place-content-center rounded-full bg-brand/12 text-lg font-semibold text-brand" aria-hidden="true">
    @if ($conversation->avatar_path)
        {{-- The file name changes with the picture, so browsers never keep an old one. --}}
        <img class="size-11 rounded-full object-cover" src="{{ route('avatar', [$conversation, 'v' => basename($conversation->avatar_path)]) }}" alt="" loading="lazy">
    @else
        {{ mb_strtoupper(grapheme_substr($conversation->displayName(), 0, 1)) }}
    @endif
    <span class="absolute -right-1 -bottom-1 grid size-5.5 place-content-center rounded-full bg-surface {{ $color }}"><x-icon :name="$channel" class="size-4" /></span>
</span>
