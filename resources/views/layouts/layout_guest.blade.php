<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') - {{ config('app.name') }}</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-stone-100 text-stone-800 antialiased">
    <main class="flex min-h-screen items-center justify-center px-4">
        <div class="w-full max-w-sm">
            <div class="mb-6 text-center">
                <h1 class="text-2xl font-bold text-amber-900">{{ config('app.name') }}</h1>
                <p class="mt-1 text-sm text-stone-500">Hitung modal dan untung rugi tiap gelas kopi</p>
            </div>

            @yield('content')
        </div>
    </main>

    <x-script.common.script_submit_once />
</body>

</html>