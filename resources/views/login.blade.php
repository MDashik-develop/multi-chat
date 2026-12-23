<x-layout title="লগইন">
    <main class="m-auto w-full max-w-sm p-6">
        <div class="flex items-center gap-3">
            <img src="{{ asset('photo/ashik-logo.png') }}" alt="{{ config('app.name') }}" width="44" height="44" class="size-11 shrink-0 rounded-full object-cover ring-1 ring-line">
            <h1 class="text-3xl font-semibold text-brand">{{ config('app.name') }}</h1>
        </div>
        <p class="mt-1 mb-6 text-soft">Messenger, Instagram আর WhatsApp এক ইনবক্সে।</p>
        <form method="post" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <x-flash />
            <label class="block">ইমেইল
                <input class="field mt-1" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            </label>
            <label class="block">পাসওয়ার্ড
                <input class="field mt-1" type="password" name="password" autocomplete="current-password" required>
            </label>
            <label class="flex items-center gap-2"><input type="checkbox" name="remember" value="1"> মনে রাখুন</label>
            <button class="btn w-full">লগইন</button>
        </form>
    </main>
</x-layout>
