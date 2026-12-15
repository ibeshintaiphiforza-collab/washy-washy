<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#102A43">

    <title>{{ isset($title) ? $title.' — '.\App\Models\Outlet::default()?->name : (\App\Models\Outlet::default()?->name ?? 'Washy Washy') }}</title>

    {{-- Semua aset lewat Vite: tidak ada CDN eksternal. --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>[x-cloak] { display: none !important; }</style>

    @stack('styles')
</head>
<body class="h-full font-sans antialiased">

<div
    x-data="{
        sidebarTerbuka: false,
        dropdownUser: false,
        init() {
            // Tutup sidebar otomatis saat layar melebar ke desktop.
            window.addEventListener('resize', () => {
                if (window.innerWidth >= 1024) this.sidebarTerbuka = false;
            });
        },
    }"
    class="min-h-full"
>
    {{-- Overlay gelap saat sidebar terbuka di layar sempit --}}
    <div
        x-show="sidebarTerbuka"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-on:click="sidebarTerbuka = false"
        class="app-overlay fixed inset-0 z-30 bg-navy/50 backdrop-blur-sm lg:hidden"
    ></div>

    {{-- ============================ SIDEBAR ============================ --}}
    <aside
        x-cloak
        :class="sidebarTerbuka ? 'translate-x-0' : '-translate-x-full'"
        class="app-sidebar fixed inset-y-0 left-0 z-40 flex w-[260px] flex-col bg-navy transition-transform duration-200 ease-out lg:translate-x-0"
    >
        {{-- Brand --}}
        <div class="flex h-16 flex-shrink-0 items-center justify-between gap-3 border-b border-white/10 px-5">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-lg bg-teal text-white">
                    <x-icon name="sparkles-solid" class="h-5 w-5" />
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold leading-tight text-white">Washy Washy</span>
                    <span class="block truncate text-[11px] leading-tight text-white/50">Laundry Management</span>
                </span>
            </a>

            <button
                type="button"
                x-on:click="sidebarTerbuka = false"
                class="rounded-lg p-1 text-white/60 transition-colors duration-150 hover:bg-white/10 hover:text-white lg:hidden"
                aria-label="Tutup menu"
            >
                <x-icon name="x-mark" class="h-5 w-5" />
            </button>
        </div>

        {{-- Menu --}}
        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-5" aria-label="Menu utama">
            @foreach (config('menu') as $grup)
                @php
                    // Sembunyikan seluruh grup kalau tidak ada satu pun item
                    // yang boleh diakses user ini.
                    $itemTampil = collect($grup['items'])
                        ->filter(fn ($item) => auth()->user()?->can($item['can']))
                        ->values();
                @endphp

                @if ($itemTampil->isNotEmpty())
                    <div>
                        @if ($grup['group'])
                            <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-white/40">
                                {{ $grup['group'] }}
                            </p>
                        @endif

                        <ul class="space-y-0.5">
                            @foreach ($itemTampil as $item)
                                @php
                                    // Item dianggap aktif kalau route saat ini atau
                                    // route turunannya sedang dibuka.
                                    $aktif = request()->routeIs($item['route'])
                                        || request()->routeIs(str_replace('.index', '.*', $item['route']));
                                @endphp

                                <li>
                                    <a
                                        href="{{ route($item['route']) }}"
                                        @class([
                                            'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150',
                                            'bg-navy-900 text-white shadow-sm' => $aktif,
                                            'text-white/70 hover:bg-navy-700 hover:text-white' => ! $aktif,
                                        ])
                                        @if ($aktif) aria-current="page" @endif
                                    >
                                        <x-icon :name="$item['icon']" class="h-[18px] w-[18px] flex-shrink-0" />
                                        <span class="truncate">{{ $item['label'] }}</span>

                                        @if ($aktif)
                                            <span class="ml-auto h-1.5 w-1.5 flex-shrink-0 rounded-full bg-teal"></span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        </nav>

        {{-- Info outlet di bawah --}}
        @php $outletAktif = \App\Models\Outlet::default(); @endphp
        @if ($outletAktif)
            <div class="flex-shrink-0 border-t border-white/10 px-4 py-3.5">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-white/10 text-white/70">
                        <x-icon name="building-storefront" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-white/80">{{ $outletAktif->name }}</p>
                        <p class="truncate text-[11px] text-white/40">{{ $outletAktif->code }}</p>
                    </div>
                </div>
            </div>
        @endif
    </aside>

    {{-- ======================= AREA KONTEN ======================= --}}
    <div class="lg:pl-[260px]">
        {{-- Topbar --}}
        <header class="app-topbar sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-surface/95 px-4 backdrop-blur md:px-6 lg:px-8">
            {{-- Hamburger (mobile) --}}
            <button
                type="button"
                x-on:click="sidebarTerbuka = true"
                class="rounded-lg p-2 text-slate-600 transition-colors duration-150 hover:bg-slate-100 hover:text-navy lg:hidden"
                aria-label="Buka menu"
            >
                <x-icon name="bars-3" class="h-5 w-5" />
            </button>

            {{-- Judul halaman --}}
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-base font-semibold text-navy md:text-lg">
                    {{ $title ?? 'Dashboard' }}
                </h1>
                @isset($subtitle)
                    <p class="truncate text-xs text-slate-500">{{ $subtitle }}</p>
                @endisset
            </div>

            {{-- Pencarian opsional --}}
            @isset($search)
                <div class="hidden md:block">{{ $search }}</div>
            @endisset

            {{-- Dropdown user --}}
            <div class="relative flex-shrink-0" x-on:click.outside="dropdownUser = false">
                <button
                    type="button"
                    x-on:click="dropdownUser = !dropdownUser"
                    class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 transition-colors duration-150 hover:bg-slate-100"
                    :aria-expanded="dropdownUser"
                >
                    <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-navy text-xs font-semibold text-white">
                        {{ auth()->user()?->initials() }}
                    </span>

                    <span class="hidden text-left sm:block">
                        <span class="block max-w-[140px] truncate text-sm font-medium leading-tight text-navy">
                            {{ auth()->user()?->name }}
                        </span>
                        <span class="block text-[11px] leading-tight text-slate-500">
                            {{ auth()->user()?->role?->name }}
                        </span>
                    </span>

                    <x-icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block" />
                </button>

                <div
                    x-show="dropdownUser"
                    x-cloak
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="absolute right-0 mt-2 w-56 overflow-hidden rounded-xl border border-slate-200 bg-surface shadow-md"
                >
                    <div class="border-b border-slate-200 px-4 py-3">
                        <p class="truncate text-sm font-medium text-navy">{{ auth()->user()?->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ '@'.auth()->user()?->username }}</p>
                    </div>

                    <div class="p-1.5">
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-slate-600 transition-colors duration-150 hover:bg-slate-100 hover:text-navy">
                            <x-icon name="user" class="h-4 w-4" />
                            Profil Saya
                        </a>

                        <a href="{{ route('password.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-slate-600 transition-colors duration-150 hover:bg-slate-100 hover:text-navy">
                            <x-icon name="key" class="h-4 w-4" />
                            Ganti Password
                        </a>
                    </div>

                    <div class="border-t border-slate-200 p-1.5">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-rose-600 transition-colors duration-150 hover:bg-rose-50">
                                <x-icon name="arrow-left-on-rectangle" class="h-4 w-4" />
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- Isi halaman --}}
        <main class="p-4 md:p-6 lg:p-8">
            {{-- Flash message --}}
            <div class="mb-5 space-y-3">
                <x-alert type="success" :message="session('success')" />
                <x-alert type="error" :message="session('error')" />
                <x-alert type="warning" :message="session('warning')" />
                <x-alert type="info" :message="session('info')" />

                @if ($errors->any() && ! isset($tampilkanErrorInline))
                    <x-alert type="error">
                        <p class="font-medium">Periksa kembali isian Anda:</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif
            </div>

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
