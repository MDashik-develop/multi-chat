<x-layout title="অ্যাকাউন্ট">
    <main class="relative min-h-0 flex-1 overflow-y-auto">
        <div class="mx-auto max-w-3xl space-y-6 p-4 sm:p-6">
            <h1 class="text-2xl font-semibold">অ্যাকাউন্ট</h1>
            <x-flash />
            <ul class="divide-y divide-line rounded-lg border border-line bg-surface">
                @foreach ($users as $user)
                    <li class="flex flex-wrap items-center gap-3 p-4">
                        <div class="min-w-0 {{ $user->is_active ? '' : 'opacity-60' }}">
                            <p class="font-semibold">{{ $user->name }} <span class="text-sm font-normal text-soft">{{ $user->is_admin ? 'Admin' : 'স্টাফ' }}{{ $user->is_active ? '' : ' · বন্ধ' }}</span></p>
                            <p class="text-sm break-all text-soft">{{ $user->email }}</p>
                        </div>
                        <details class="ml-auto">
                            <summary class="text-sm text-brand underline">পাসওয়ার্ড বদলান</summary>
                            <form method="post" action="{{ route('team.update', $user) }}" class="mt-2 flex gap-2">
                                @csrf @method('patch')
                                <input class="field" type="password" name="password" minlength="10" autocomplete="new-password" aria-label="{{ $user->name }}-এর নতুন পাসওয়ার্ড" required>
                                <button class="btn-quiet">সেভ</button>
                            </form>
                        </details>
                        @unless ($user->is(auth()->user()))
                            <form method="post" action="{{ route('team.update', $user) }}">
                                @csrf @method('patch')
                                <button class="btn-quiet" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">{{ $user->is_active ? 'বন্ধ করুন' : 'চালু করুন' }}</button>
                            </form>
                        @endunless
                    </li>
                @endforeach
            </ul>
            <form method="post" action="{{ route('team.store') }}" class="grid gap-3 rounded-lg border border-line bg-surface p-5 sm:grid-cols-2">
                @csrf
                <h2 class="text-xl font-semibold sm:col-span-2">নতুন সদস্য</h2>
                <label>নাম<input class="field mt-1" name="name" value="{{ old('name') }}" required></label>
                <label>ইমেইল<input class="field mt-1" type="email" name="email" value="{{ old('email') }}" required></label>
                <label>পাসওয়ার্ড (কমপক্ষে ১০ অক্ষর)<input class="field mt-1" type="password" name="password" minlength="10" autocomplete="new-password" required></label>
                <label class="flex items-center gap-2 self-end py-2"><input type="checkbox" name="is_admin" value="1"> Admin (সেটিংস ও টিম দেখতে পারবে)</label>
                <div><button class="btn">যোগ করুন</button></div>
            </form>
        </div>
    </main>
</x-layout>
