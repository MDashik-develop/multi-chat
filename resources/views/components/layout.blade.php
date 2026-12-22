@props(['title' => null])
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex h-dvh flex-col bg-ground font-sans text-ink antialiased">
@auth
    <header class="flex shrink-0 items-center gap-1 border-b border-line bg-white px-4 py-2 text-sm">
        <a href="{{ route('inbox') }}" class="mr-3 text-base font-semibold text-brand">{{ config('app.name') }}</a>
        <a href="{{ route('inbox') }}" class="tab" @if(request()->routeIs('inbox', 'chat')) aria-current="page" @endif>ইনবক্স</a>
        @can('admin')
            <a href="{{ route('team') }}" class="tab" @if(request()->routeIs('team')) aria-current="page" @endif>টিম</a>
            <a href="{{ route('settings') }}" class="tab" @if(request()->routeIs('settings')) aria-current="page" @endif>সেটিংস</a>
            <a href="{{ route('guide') }}" class="tab" @if(request()->routeIs('guide')) aria-current="page" @endif>গাইড</a>
        @endcan
        <form method="post" action="{{ route('logout') }}" class="ml-auto flex items-center gap-2">
            @csrf
            <span class="hidden text-soft sm:inline">{{ auth()->user()->name }}</span>
            <button class="tab">লগআউট</button>
        </form>
    </header>
@endauth
{{ $slot }}
</body>
</html>
