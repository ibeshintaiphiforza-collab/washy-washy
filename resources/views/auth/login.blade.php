@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="flex min-h-full">

    {{-- ==================== PANEL BRANDING (kiri) ==================== --}}
    <div class="relative hidden w-1/2 flex-col justify-between bg-navy p-10 lg:flex xl:w-[55%] xl:p-14">
        {{-- Aksen dekoratif tipis, bukan gradient mencolok --}}
        <div class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -right-24 -top-24 h-72 w-72 rounded-full bg-teal/10"></div>
            <div class="absolute -bottom-32 -left-16 h-80 w-80 rounded-full bg-white/5"></div>
        </div>

        <div class="relative">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal text-white">
                    <x-icon name="sparkles-solid" class="h-6 w-6" />
                </span>
                <div>
                    <p class="text-lg font-semibold leading-tight text-white">Washy Washy</p>
                    <p class="text-xs leading-tight text-white/50">Laundry Management System</p>
                </div>
            </div>
        </div>

        {{-- Ilustrasi SVG sederhana --}}
        <div class="relative my-8 flex flex-1 items-center justify-center">
            <svg viewBox="0 0 320 260" class="h-auto w-full max-w-md" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Ilustrasi mesin cuci">
                <rect x="60" y="30" width="200" height="200" rx="20" fill="#1B3A57" />
                <rect x="60" y="30" width="200" height="46" rx="20" fill="#0A1D2E" />
                <rect x="60" y="56" width="200" height="20" fill="#0A1D2E" />
                <circle cx="86" cy="53" r="7" fill="#168C8C" />
                <circle cx="108" cy="53" r="7" fill="#168C8C" opacity="0.55" />
                <circle cx="234" cy="53" r="9" fill="#168C8C" opacity="0.85" />
                <circle cx="160" cy="150" r="66" fill="#0A1D2E" />
                <circle cx="160" cy="150" r="54" fill="#102A43" />
                <circle cx="160" cy="150" r="54" fill="none" stroke="#168C8C" stroke-width="2.5" stroke-dasharray="8 10" opacity="0.85" />
                <circle cx="160" cy="150" r="34" fill="#168C8C" opacity="0.16" />
                <path d="M132 148c10-14 22-14 28 0s18 14 28 0" fill="none" stroke="#168C8C" stroke-width="3.5" stroke-linecap="round" />
                <path d="M132 166c10-14 22-14 28 0s18 14 28 0" fill="none" stroke="#168C8C" stroke-width="3.5" stroke-linecap="round" opacity="0.55" />
                <circle cx="196" cy="112" r="6" fill="#E8F4F4" opacity="0.75" />
                <circle cx="124" cy="106" r="4" fill="#E8F4F4" opacity="0.5" />
                <rect x="96" y="236" width="128" height="10" rx="5" fill="#1B3A57" />
            </svg>
        </div>

        <div class="relative max-w-md">
            <h2 class="text-xl font-semibold leading-snug text-white xl:text-2xl">
                Kelola cucian, pembayaran, dan produksi dalam satu tempat.
            </h2>
            <p class="mt-2.5 text-sm leading-relaxed text-white/60">
                Catat order, cetak nota, pantau status cucian di papan produksi, dan lihat laporan harian — semuanya dari satu dashboard.
            </p>

            <div class="mt-7 flex flex-wrap gap-x-6 gap-y-3">
                @foreach ([
                    ['shopping-cart', 'Kasir cepat'],
                    ['squares-2x2', 'Papan produksi'],
                    ['chart-bar', 'Laporan harian'],
                ] as [$ikon, $teks])
                    <div class="flex items-center gap-2">
                        <x-icon :name="$ikon" class="h-4 w-4 text-teal" />
                        <span class="text-xs text-white/70">{{ $teks }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ==================== PANEL FORM (kanan) ==================== --}}
    <div class="flex w-full items-center justify-center bg-bg px-5 py-10 sm:px-8 lg:w-1/2 xl:w-[45%]">
        <div class="w-full max-w-sm">

            {{-- Logo versi mobile (panel branding disembunyikan) --}}
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-navy text-white">
                    <x-icon name="sparkles-solid" class="h-6 w-6" />
                </span>
                <div>
                    <p class="text-lg font-semibold leading-tight text-navy">Washy Washy</p>
                    <p class="text-xs leading-tight text-slate-500">Laundry Management System</p>
                </div>
            </div>

            <h1 class="text-2xl font-semibold text-navy">Selamat datang kembali</h1>
            <p class="mt-1.5 text-sm text-slate-500">Masuk untuk mulai melayani pelanggan hari ini.</p>

            {{-- Status sesi (mis. setelah reset password) --}}
            @if (session('status'))
                <div class="mt-5">
                    <x-alert type="success" :message="session('status')" />
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-5">
                    <x-alert type="error">
                        <ul class="space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4" x-data="{ lihatPassword: false }">
                @csrf

                <x-input
                    name="username"
                    label="Username"
                    icon="user"
                    placeholder="mis. kasir"
                    :value="old('username')"
                    required
                    autofocus
                    autocomplete="username"
                />

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-navy">
                        Password <span class="text-rose-500">*</span>
                    </label>

                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <x-icon name="lock-closed" class="h-4 w-4" />
                        </span>

                        <input
                            :type="lihatPassword ? 'text' : 'password'"
                            type="password"
                            name="password"
                            id="password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="block w-full rounded-lg border border-slate-300 py-2 pl-10 pr-10 text-sm text-navy placeholder:text-slate-400 shadow-sm transition-colors duration-150 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0 @error('password') border-rose-400 @enderror"
                        >

                        <button
                            type="button"
                            x-on:click="lihatPassword = !lihatPassword"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 transition-colors duration-150 hover:text-navy"
                            :aria-label="lihatPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                        >
                            <x-icon name="eye" x-show="!lihatPassword" class="h-4 w-4" />
                            <x-icon name="eye-slash" x-show="lihatPassword" x-cloak class="h-4 w-4" />
                        </button>
                    </div>

                    @error('password')
                        <p class="mt-1.5 flex items-start gap-1 text-xs text-rose-600">
                            <x-icon name="exclamation-circle" class="mt-px h-3.5 w-3.5 flex-shrink-0" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <label class="flex cursor-pointer items-center gap-2.5">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        @checked(old('remember'))
                        class="h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30"
                    >
                    <span class="text-sm text-slate-600">Ingat saya di perangkat ini</span>
                </label>

                <x-btn type="submit" variant="primary" size="lg" full>
                    Masuk
                </x-btn>
            </form>

            {{-- Info akun demo, memudahkan pengujian --}}
            <div class="mt-8 rounded-xl border border-slate-200 bg-surface p-4">
                <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <x-icon name="information-circle" class="h-3.5 w-3.5" />
                    Akun demo
                </p>

                <dl class="mt-2.5 space-y-1.5 text-xs">
                    @foreach ([
                        ['admin', 'Admin'],
                        ['kasir', 'Kasir'],
                        ['operator', 'Operator Produksi'],
                    ] as [$username, $peran])
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">{{ $peran }}</dt>
                            <dd class="font-mono text-navy">{{ $username }} / password</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
