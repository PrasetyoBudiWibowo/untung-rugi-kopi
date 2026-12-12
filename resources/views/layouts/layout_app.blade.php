<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') - {{ config('app.name') }}</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-stone-100 text-stone-800 antialiased">
    @php
    $navItems = [
    ['label' => 'Ringkasan', 'route' => 'home', 'pattern' => ['home']],
    ['label' => 'Bahan', 'route' => 'ingredients.index', 'pattern' => ['ingredients.*']],
    ['label' => 'Pembelian', 'route' => 'purchases.index', 'pattern' => ['purchases.*']],
    ['label' => 'Pengolahan', 'route' => 'processings.index', 'pattern' => ['processings.*']],
    ['label' => 'Menu', 'route' => 'menus.index', 'pattern' => ['menus.*', 'recipe-items.*']],
    ];
    @endphp

    <header class="border-b border-stone-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('home') }}" class="text-lg font-bold text-amber-900">{{ config('app.name') }}</a>

            <nav class="flex flex-wrap items-center gap-1 text-sm">
                @foreach ($navItems as $item)
                <a href="{{ route($item['route']) }}"
                    class="rounded-md px-3 py-2 font-medium {{ request()->routeIs(...$item['pattern']) ? 'bg-amber-100 text-amber-900' : 'text-stone-600 hover:bg-stone-100' }}">
                    {{ $item['label'] }}
                </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-3 text-sm">
                <span class="text-stone-500">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="rounded-md border border-stone-300 px-3 py-1.5 font-medium text-stone-700 hover:bg-stone-50">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
        <x-alert.common.alert_flash_message />

        @yield('content')
    </main>

    <x-script.common.script_submit_once />
</body>

</html>