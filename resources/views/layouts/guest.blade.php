<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#102A43">

    <title>@yield('title', 'Masuk') — {{ \App\Models\Outlet::default()?->name ?? 'Washy Washy' }}</title>

    {{-- Semua aset lewat Vite: tidak ada CDN eksternal. --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>[x-cloak] { display: none !important; }</style>

    @stack('styles')
</head>
<body class="h-full font-sans antialiased">
    @yield('content')

    @stack('scripts')
</body>
</html>
