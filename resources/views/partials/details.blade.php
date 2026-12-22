<dl class="space-y-2 text-sm">
    @foreach (['নাম' => $conversation->name, 'Username' => $conversation->username ? '@'.$conversation->username : null, 'ফোন' => $conversation->phone ? '+'.$conversation->phone : null] as $label => $value)
        @if ($value)<div><dt class="text-soft">{{ $label }}</dt><dd class="wrap-anywhere">{{ $value }}</dd></div>@endif
    @endforeach
</dl>
<form method="post" action="{{ route('chat.update', $conversation) }}" class="mt-4">
    @csrf @method('patch')
    <label class="block text-sm text-soft">দায়িত্বে
        <select class="field mt-1" name="assigned_to" data-autosubmit>
            <option value="">কেউ না</option>
            @foreach ($staff as $member)
                <option value="{{ $member->id }}" @selected($conversation->assigned_to === $member->id)>{{ $member->name }}</option>
            @endforeach
        </select>
    </label>
</form>
<form method="post" action="{{ route('chat.update', $conversation) }}" class="mt-4">
    @csrf @method('patch')
    <label class="block text-sm text-soft">নোট (কাস্টমার দেখবে না)
        <textarea class="field mt-1" name="note" rows="5" maxlength="5000">{{ $conversation->note }}</textarea>
    </label>
    <button class="btn-quiet mt-2">নোট সেভ করুন</button>
</form>
@can('admin')
    <form method="post" action="{{ route('chat.destroy', $conversation) }}" class="mt-8 border-t border-line pt-4" data-confirm="এই কাস্টমারের সব মেসেজ, ছবি ও নোট স্থায়ীভাবে মুছে যাবে। আর ফেরত আনা যাবে না। মুছবেন?">
        @csrf @method('delete')
        <button class="text-sm text-red-700 underline">চ্যাট ও সব তথ্য মুছুন</button>
    </form>
@endcan
