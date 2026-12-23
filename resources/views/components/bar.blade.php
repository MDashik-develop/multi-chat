@props(['value', 'max', 'fill' => 'bg-chart'])
{{-- The number sits at the bar's end; 4.5rem is kept free for it. --}}
<span class="flex items-center gap-2">
    <span class="h-5 min-w-0.5 shrink-0 rounded-r {{ $fill }}" style="width: calc((100% - 4.5rem) * {{ $max ? round($value / $max, 4) : 0 }})"></span>
    <span class="font-semibold tabular-nums">{{ number_format($value) }}</span>
</span>
