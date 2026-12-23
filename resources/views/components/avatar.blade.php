@props(['conversation'])
@php($channel = $conversation->channel->value)
@php($color = ['messenger' => 'text-messenger', 'instagram' => 'text-instagram', 'whatsapp' => 'text-whatsapp'][$channel])
<span class="relative grid size-11 shrink-0 place-content-center rounded-full bg-brand/12 text-lg font-semibold text-brand" aria-hidden="true">
    {{ mb_strtoupper(grapheme_substr($conversation->displayName(), 0, 1)) }}
    <span class="absolute -right-1 -bottom-1 grid size-5.5 place-content-center rounded-full bg-surface {{ $color }}"><x-icon :name="$channel" class="size-4" /></span>
</span>
