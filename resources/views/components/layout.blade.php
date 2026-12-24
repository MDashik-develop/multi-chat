@props(['title' => null, 'unread' => null, 'inChat' => false])
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#fafcfa">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('photo/favicon.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('photo/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('photo/ashik-logo.png') }}">
    <title>{{ $title ? $title.' - ' : '' }}{{ config('app.name') }}</title>
    <script>
        // Before the first paint, so a saved dark theme never flashes white.
        try {
            if (localStorage.theme === 'dark') {
                document.documentElement.dataset.theme = 'dark';
                document.querySelector('[name=theme-color]').content = '#202b27';
            }
            if (localStorage.sidebar === 'collapsed') document.documentElement.dataset.sidebar = 'collapsed';
        } catch {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex h-dvh flex-col bg-ground font-sans text-ink antialiased">
@auth
    <header class="{{ $inChat ? 'hidden md:flex' : 'flex' }} h-14 shrink-0 items-center gap-2 border-b border-line bg-surface px-3">
        <button type="button" id="menu" class="icon-btn" aria-label="মেনু" title="মেনু" aria-controls="sidebar"><x-icon name="menu" /></button>
        <a href="{{ route('inbox') }}" class="flex items-center gap-2 text-lg font-semibold text-brand">
            <img src="{{ asset('photo/ashik-logo.png') }}" alt="{{ config('app.name') }}" width="32" height="32" class="size-8 shrink-0 rounded-full object-cover ring-1 ring-line">
            <span>{{ config('app.name') }}</span>
        </a>
        <span class="ml-auto hidden max-w-48 truncate text-sm text-soft sm:block">{{ auth()->user()->name }}</span>
        <button type="button" id="theme" class="icon-btn ml-auto sm:ml-0" aria-label="ডার্ক মোড" title="ডার্ক বা লাইট মোড">
            <x-icon name="moon" class="dark:hidden" /><x-icon name="sun" class="hidden dark:block" />
        </button>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="icon-btn" aria-label="লগআউট" title="লগআউট"><x-icon name="logout" /></button>
        </form>
    </header>
    <div class="flex min-h-0 flex-1">
        <div id="scrim" class="fixed inset-0 z-30 hidden bg-black/45"></div>
        <nav id="sidebar" class="side" aria-label="মূল মেনু">
            @can('admin')
                <a href="{{ route('dashboard') }}" class="side-link" title="ড্যাশবোর্ড" @if(request()->routeIs('dashboard')) aria-current="page" @endif><x-icon name="dashboard" /><span class="side-text">ড্যাশবোর্ড</span></a>
            @endcan
            @php($view = request()->routeIs('inbox', 'chat') ? (in_array(request('view'), ['mine', 'closed']) ? request('view') : 'open') : null)
            @foreach (['open' => ['inbox', 'ইনবক্স'], 'mine' => ['person', 'আমার চ্যাট'], 'closed' => ['done', 'শেষ হওয়া']] as $key => [$icon, $label])
                <a href="{{ route('inbox', $key === 'open' ? [] : ['view' => $key]) }}" class="side-link relative" title="{{ $label }}" @if($view === $key) aria-current="page" @endif>
                    <x-icon :name="$icon" /><span class="side-text">{{ $label }}</span>
                    @if ($key === 'open')
                        <span id="unread" @if(! $unread) hidden @endif class="absolute top-1/2 right-3 -translate-y-1/2 rounded-full bg-brand px-2 text-xs leading-5 font-semibold text-on-brand">{{ $unread }}</span>
                    @endif
                </a>
            @endforeach
            <div class="mt-auto space-y-1">
            @can('admin')
                <div class="space-y-1 border-t border-line pt-3">
                    @foreach (['ai' => ['ai', 'My AI'], 'settings' => ['settings', 'সেটিংস'], 'guide' => ['guide', 'গাইড'], 'team' => ['people', 'অ্যাকাউন্ট']] as $route => [$icon, $label])
                        <a href="{{ route($route) }}" class="side-link" title="{{ $label }}" @if(request()->routeIs($route, $route.'.*')) aria-current="page" @endif><x-icon :name="$icon" /><span class="side-text">{{ $label }}</span></a>
                    @endforeach
                </div>
            @endcan
                <footer class="side-text border-t border-line px-3 pt-3 text-xs leading-relaxed text-soft">
                    <p>&copy; {{ now()->year }} {{ config('app.name') }} v{{ config('app.version') }}</p>
                    <p>Development by <a class="font-semibold text-brand hover:underline" href="http://ashikdev.top/" target="_blank" rel="noopener">Md Ashik</a></p>
                </footer>
            </div>
        </nav>
        <div class="flex min-w-0 flex-1 flex-col">
            @if ($databaseIsBehind)
                <form method="post" action="{{ route('database.update') }}" class="flex shrink-0 flex-wrap items-center gap-x-4 gap-y-2 bg-warn-soft px-4 py-2.5 text-warn">
                    @csrf
                    <p class="min-w-0 flex-1 basis-60">নতুন version-এর জন্য ডাটাবেস আপডেট বাকি। এটা না করলে কিছু ফিচার কাজ করবে না। আপনার তথ্য মুছবে না।</p>
                    <button class="btn">ডাটাবেস আপডেট করুন</button>
                </form>
            @endif
            {{ $slot }}
        </div>
    </div>
@else
    {{ $slot }}
@endauth
</body>
</html>
