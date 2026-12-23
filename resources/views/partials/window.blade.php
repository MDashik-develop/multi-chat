@if ($conversation->canReply())
    @php($minutes = (int) now()->diffInMinutes($conversation->windowClosesAt()))
    <p class="mb-1 px-2 text-xs {{ $minutes < 120 ? 'font-semibold text-danger' : 'text-soft' }}">
        রিপ্লাই দেওয়ার সময় বাকি {{ $minutes >= 60 ? intdiv($minutes, 60).' ঘণ্টা' : $minutes.' মিনিট' }}
    </p>
@else
    <p class="mb-2 rounded-lg bg-warn-soft px-3 py-2 text-sm text-warn">কাস্টমারের শেষ মেসেজের পর ২৪ ঘণ্টা পার হয়েছে, তাই Meta এখন রিপ্লাই নেবে না। কাস্টমার আবার মেসেজ দিলে বক্সটা খুলে যাবে।</p>
@endif
