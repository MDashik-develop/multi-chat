@props(['channel'])
@php($color = ['messenger' => 'text-messenger', 'instagram' => 'text-instagram', 'whatsapp' => 'text-whatsapp'][$channel->value])
<span class="text-xs font-semibold {{ $color }}">{{ $channel->label() }}</span>
