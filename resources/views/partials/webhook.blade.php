@foreach ($webhook as $label => $value)
    <div class="flex flex-wrap items-center gap-2">
        <span class="w-full text-sm sm:w-36">{{ $label }}</span>
        @if ($value)
            <code class="min-w-0 flex-1 rounded bg-ground px-2 py-1 text-sm break-all">{{ $value }}</code>
            <button type="button" class="btn-quiet text-sm" data-copy="{{ $value }}">কপি</button>
        @else
            <span class="text-sm text-soft">আগে সেটিংসে Public URL সেভ করুন।</span>
        @endif
    </div>
@endforeach
