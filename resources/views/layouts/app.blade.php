<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title . ' — ' : '' }}{{ config('app.name', 'SIPERAN') }} · SMK Nusantara Mandiri</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="h-full bg-slate-50 font-sans text-slate-800 antialiased">
    @php

        $user = auth()->user();
        $role = $user?->role;
        $roleValue = $role instanceof \BackedEnum ? $role->value : ($role ?? null);
        $roleLabel = $role instanceof \App\Enums\UserRole ? $role->label() : ucfirst((string) $roleValue);

        // Warna badge peran (hanya tampilan)
        $roleBadge = [
            'siswa' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            'guru' => 'bg-violet-50 text-violet-700 ring-violet-600/20',
            'admin' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            'kepsek' => 'bg-amber-50 text-amber-800 ring-amber-600/25',
        ][$roleValue] ?? 'bg-slate-100 text-slate-700 ring-slate-500/20';

        // Navigasi per peran. 'active' = pola routeIs() untuk highlight.
        $navByRole = [
            'admin' => [
                // Sebelum route verifikasi tersedia, halaman verifikasi tampil di dashboard admin.
                ['route' => \Illuminate\Support\Facades\Route::has('admin.verifications.index') ? 'admin.verifications.index' : 'dashboard', 'active' => ['admin.verifications.*', 'dashboard'], 'label' => 'Verifikasi', 'icon' => 'inbox'],
                ['route' => 'admin.rooms.index', 'active' => 'admin.rooms.*', 'label' => 'Ruangan', 'icon' => 'building'],
                ['route' => 'admin.class-schedules.index', 'active' => 'admin.class-schedules.*', 'label' => 'Jadwal Pelajaran', 'icon' => 'calendar'],
                ['route' => 'admin.organizations.index', 'active' => 'admin.organizations.*', 'label' => 'Organisasi', 'icon' => 'users'],
                ['route' => 'admin.blocked-dates.index', 'active' => 'admin.blocked-dates.*', 'label' => 'Tanggal Blokir', 'icon' => 'ban'],
                ['route' => 'admin.users.index', 'active' => 'admin.users.*', 'label' => 'Pengguna', 'icon' => 'user'],
                ['route' => 'reports.index', 'active' => 'reports.*', 'label' => 'Laporan', 'icon' => 'chart'],
            ],
            'kepsek' => [
                ['route' => 'dashboard', 'active' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
                ['route' => 'reports.index', 'active' => 'reports.*', 'label' => 'Laporan', 'icon' => 'chart'],
            ],
            'default' => [
                ['route' => 'dashboard', 'active' => 'dashboard', 'label' => 'Peta Gedung', 'icon' => 'home'],
                ['route' => 'monitoring.index', 'active' => ['monitoring.*', 'calendar.*'], 'label' => 'Map Ruangan', 'icon' => 'building'],
                ['route' => 'bookings.index', 'active' => 'bookings.*', 'label' => 'Riwayat Pengajuan', 'icon' => 'list'],
            ],
        ];

        // Hanya tampilkan menu yang route-nya sudah tersedia
        $navItems = collect($user ? ($navByRole[$roleValue] ?? $navByRole['default']) : [])
            ->filter(fn ($item) => \Illuminate\Support\Facades\Route::has($item['route']))
            ->values();

        $homeUrl = \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/');

        $icons = [
            'home' => '<path d="M3 10.5L10 4l7 6.5M5 9v7.5h3.5V12h3v4.5H15V9" />',
            'inbox' => '<path d="M3 11.5h4l1.5 2h3l1.5-2h4M4.5 4.5h11L17 11.5V16H3v-4.5z" />',
            'building' => '<path d="M4 17V4h8v13M12 8h4v9M2.5 17h15M6.5 7h1M6.5 10h1M6.5 13h1M9 7h.5M9 10h.5M9 13h.5" />',
            'calendar' => '<path d="M4 5.5h12V16H4zM4 8.5h12M7 3.5v3M13 3.5v3" />',
            'users' => '<path d="M7.5 9a2.5 2.5 0 100-5 2.5 2.5 0 000 5zM2.5 16c0-2.5 2.2-4.5 5-4.5s5 2 5 4.5M13 4.2a2.5 2.5 0 010 4.6M14.5 11.8c1.8.5 3 2.1 3 4.2" />',
            'ban' => '<circle cx="10" cy="10" r="6.5" /><path d="M5.5 14.5l9-9" />',
            'user' => '<path d="M10 9.5a3 3 0 100-6 3 3 0 000 6zM4 16.5c0-3 2.7-5 6-5s6 2 6 5" />',
            'chart' => '<path d="M3.5 16.5h13M6 13.5V9M10 13.5V5.5M14 13.5v-6" />',
            'list' => '<path d="M7.5 6h9M7.5 10h9M7.5 14h9M3.5 6h.01M3.5 10h.01M3.5 14h.01" />',
        ];

        $initials = collect(explode(' ', (string) $user?->name))
            ->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    @endphp

    <div x-data="{ drawer: false }" x-on:keydown.escape.window="drawer = false" class="flex min-h-screen flex-col print:block print:min-h-0">
        <a href="#konten-utama"
           class="sr-only print:hidden focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-indigo-700 focus:shadow-lg">
            Lewati ke konten utama
        </a>

        {{-- ================= HEADER ================= --}}
        <header class="print:hidden sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur supports-[backdrop-filter]:bg-white/75">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3 lg:gap-8">
                    {{-- Tombol drawer (mobile) --}}
                    @if ($user && $navItems->isNotEmpty())
                        <button type="button" x-on:click="drawer = true"
                                class="-ml-2 inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 xl:hidden"
                                aria-controls="drawer-navigasi" x-bind:aria-expanded="drawer.toString()">
                            <span class="sr-only">Buka menu navigasi</span>
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                <path d="M4 7h16M4 12h16M4 17h16" />
                            </svg>
                        </button>
                    @endif

                    {{-- Brand --}}
                    <a href="{{ $homeUrl }}" class="flex shrink-0 items-center gap-2.5 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                        <x-application-logo class="h-9 w-9" />
                        <span class="leading-tight">
                            <span class="block text-base font-bold tracking-tight text-slate-900">SIPERAN</span>
                            <span class="hidden text-[11px] font-medium text-slate-500 sm:block">SMK Nusantara Mandiri</span>
                        </span>
                    </a>

                    {{-- Navigasi desktop --}}
                    @if ($navItems->isNotEmpty())
                        <nav class="hidden items-center gap-1 xl:flex" aria-label="Navigasi utama">
                            @foreach ($navItems as $nav)
                                @php $isActive = request()->routeIs($nav['active']); @endphp
                                <a href="{{ route($nav['route']) }}"
                                   @if ($isActive) aria-current="page" @endif
                                   class="relative rounded-lg px-3 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 {{ $isActive ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    {{ $nav['label'] }}
                                </a>
                            @endforeach
                        </nav>
                    @endif
                </div>

                {{-- Info pengguna --}}
                @if ($user)
                    <div class="flex items-center gap-3">
                        <div class="hidden text-right leading-tight sm:block">
                            <div class="max-w-[12rem] truncate text-sm font-semibold text-slate-900">{{ $user->name }}</div>
                            <span class="mt-0.5 inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $roleBadge }}">
                                {{ $roleLabel }}
                            </span>
                        </div>

                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-indigo-700 text-sm font-bold text-white shadow-sm" aria-hidden="true">
                            {{ $initials ?: '?' }}
                        </div>

                        @if (\Illuminate\Support\Facades\Route::has('logout'))
                            <form method="POST" action="{{ route('logout') }}" class="hidden xl:block">
                                @csrf
                                <button type="submit"
                                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                                    Keluar
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        </header>

        {{-- ================= DRAWER MOBILE ================= --}}
        @if ($user)
            <div x-show="drawer" x-cloak class="fixed inset-0 z-40 print:hidden xl:hidden" role="dialog" aria-modal="true" aria-label="Menu navigasi">
                <div x-show="drawer" x-on:click="drawer = false"
                     x-transition:enter="transition-opacity ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                     x-transition:leave="transition-opacity ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                     class="fixed inset-0 bg-slate-900/50" aria-hidden="true"></div>

                <aside id="drawer-navigasi" x-show="drawer"
                       x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
                       x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
                       class="fixed inset-y-0 left-0 flex w-[85%] max-w-xs flex-col bg-white shadow-xl">
                    <div class="flex h-16 items-center justify-between border-b border-slate-100 px-4">
                        <div class="flex items-center gap-2.5">
                            <x-application-logo class="h-8 w-8" />
                            <span class="font-bold tracking-tight text-slate-900">SIPERAN</span>
                        </div>
                        <button type="button" x-on:click="drawer = false"
                                class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                            <span class="sr-only">Tutup menu</span>
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="M5.5 5.5l9 9M14.5 5.5l-9 9" />
                            </svg>
                        </button>
                    </div>

                    {{-- Kartu profil --}}
                    <div class="m-4 rounded-xl bg-slate-50 p-3.5 ring-1 ring-slate-200/70">
                        <div class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</div>
                        <div class="truncate text-xs text-slate-500">{{ $user->email }}</div>
                        <span class="mt-2 inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $roleBadge }}">
                            {{ $roleLabel }}
                        </span>
                    </div>

                    <nav class="flex-1 space-y-1 overflow-y-auto px-3" aria-label="Navigasi utama (mobile)">
                        @foreach ($navItems as $nav)
                            @php $isActive = request()->routeIs($nav['active']); @endphp
                            <a href="{{ route($nav['route']) }}"
                               @if ($isActive) aria-current="page" @endif
                               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $isActive ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                                <svg class="h-5 w-5 shrink-0 {{ $isActive ? 'text-indigo-600' : 'text-slate-400' }}" viewBox="0 0 20 20" fill="none"
                                     stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    {!! $icons[$nav['icon']] ?? '' !!}
                                </svg>
                                {{ $nav['label'] }}
                            </a>
                        @endforeach
                    </nav>

                    @if (\Illuminate\Support\Facades\Route::has('logout'))
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 p-4">
                            @csrf
                            <button type="submit"
                                    class="flex w-full items-center justify-center gap-2 rounded-lg border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                Keluar
                            </button>
                        </form>
                    @endif
                </aside>
            </div>
        @endif

        {{-- ================= JUDUL HALAMAN (opsional) ================= --}}
        @isset($header)
            <div class="border-b border-slate-200 bg-white">
                <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </div>
        @endisset

        {{-- ================= FLASH & ERROR VALIDASI ================= --}}
        @php
            $flashes = collect([
                ['type' => 'success', 'message' => session('success')],
                ['type' => 'error', 'message' => session('error')],
            ])->filter(fn ($f) => filled($f['message']));
        @endphp

        @if ($flashes->isNotEmpty() || $errors->any())
            <div class="mx-auto w-full max-w-7xl space-y-3 px-4 pt-5 print:hidden sm:px-6 lg:px-8">
                @foreach ($flashes as $flash)
                    @php $ok = $flash['type'] === 'success'; @endphp
                    <div x-data="{ open: true }" x-show="open" x-transition.opacity
                         role="{{ $ok ? 'status' : 'alert' }}"
                         class="flex items-start gap-3 rounded-xl border p-4 text-sm shadow-sm {{ $ok ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800' }}">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $ok ? 'text-emerald-600' : 'text-rose-600' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            @if ($ok)
                                <circle cx="10" cy="10" r="7.5" /><path d="M6.8 10.2l2.2 2.2 4.2-4.6" />
                            @else
                                <circle cx="10" cy="10" r="7.5" /><path d="M10 6v4.5M10 13.5h.01" />
                            @endif
                        </svg>
                        <div class="flex-1">
                            <p class="font-semibold">{{ $ok ? 'Berhasil' : 'Terjadi kesalahan' }}</p>
                            <p class="mt-0.5">{{ $flash['message'] }}</p>
                        </div>
                        <button type="button" x-on:click="open = false"
                                class="-m-1 rounded-md p-1 opacity-70 transition hover:opacity-100 focus:outline-none focus-visible:ring-2 {{ $ok ? 'focus-visible:ring-emerald-500' : 'focus-visible:ring-rose-500' }}">
                            <span class="sr-only">Tutup pesan</span>
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="M5.5 5.5l9 9M14.5 5.5l-9 9" />
                            </svg>
                        </button>
                    </div>
                @endforeach

                @if ($errors->any())
                    <div role="alert" class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 shadow-sm">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                            <circle cx="10" cy="10" r="7.5" /><path d="M10 6v4.5M10 13.5h.01" />
                        </svg>
                        <div class="flex-1">
                            <p class="font-semibold">Periksa kembali isian formulir:</p>
                            <ul class="mt-1 list-inside list-disc space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- ================= KONTEN ================= --}}
        <main id="konten-utama" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8 print:max-w-none print:p-0">
            @isset($slot)
                {{ $slot }}
            @else
                @yield('content')
            @endisset
        </main>

        <footer class="print:hidden border-t border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-4 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <span>&copy; {{ now()->year }} SIPERAN · Sistem Peminjaman Ruangan</span>
                <span>SMK Nusantara Mandiri</span>
            </div>
        </footer>
    </div>

    @stack('scripts')
</body>
</html>
