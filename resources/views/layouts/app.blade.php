{{--
    Layout utama (Siswa, Guru, Kepala Sekolah; juga halaman non-admin milik Admin).
    Bisa dipakai dua cara:
      - @extends('layouts.app') + @section('title') / @section('content')   (gaya desain baru)
      - <x-app-layout> + <x-slot name="title"> / <x-slot name="header">       (view lama & halaman Breeze)
    Menu hanya menampilkan route yang sudah terdaftar (tidak ada tautan '#').
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#3346D3">

    @php $pageTitle = trim($__env->yieldContent('title')) ?: (isset($title) ? trim((string) $title) : ''); @endphp
    <title>{{ $pageTitle !== '' ? $pageTitle . ' — ' : '' }}SIPERAN · SMK Nusantara Mandiri</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700,800|plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="siperan-ui min-h-screen">
@php
    $user = auth()->user();
    $roleKey = $user?->role instanceof \BackedEnum ? $user->role->value : (string) ($user->role ?? '');
    $isOfficer = $roleKey === 'siswa' && $user->isActiveOfficer();
    $initials = collect(explode(' ', (string) ($user->name ?? '')))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

    // [label, nama route, ikon, pola route aktif]
    $nav = match ($roleKey) {
        'admin' => [
            ['Beranda', 'dashboard', 'map', ['dashboard']],
            ['Verifikasi', 'admin.verifications.index', 'shield-check', ['admin.verifications.*']],
            ['Kelola data', 'admin.rooms.index', 'squares', ['admin.rooms.*', 'admin.class-schedules.*', 'admin.organizations.*', 'admin.blocked-dates.*', 'admin.users.*']],
            ['Laporan', 'reports.index', 'chart', ['reports.*']],
        ],
        'kepsek' => [
            ['Beranda', 'dashboard', 'map', ['dashboard']],
            ['Peta ruangan', 'monitoring.index', 'building', ['monitoring.*']],
            ['Laporan', 'reports.index', 'chart', ['reports.*']],
        ],
        default => [ // siswa & guru
            ['Beranda', 'dashboard', 'map', ['dashboard']],
            ['Peta ruangan', 'monitoring.index', 'building', ['monitoring.*']],
            ['Kalender', 'calendar.index', 'calendar', ['calendar.*']],
            ['Pengajuan saya', 'bookings.index', 'document', ['bookings.*']],
        ],
    };
    $nav = array_values(array_filter($nav, fn ($n) => \Illuminate\Support\Facades\Route::has($n[1])));
    $home = \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/');
@endphp

<a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 print:hidden">
    Lewati ke konten
</a>

<header class="sticky top-0 z-40 border-b-2 border-paper-line bg-white/95 backdrop-blur print:hidden" x-data="{ menu: false }"
        x-on:keydown.escape.window="menu = false">
    <div class="mx-auto flex h-[4.25rem] max-w-7xl items-center gap-4 px-4 sm:px-6">
        <a href="{{ $home }}" class="rounded-xl" aria-label="SIPERAN, ke beranda">
            <x-ui.logo :tagline="false" />
        </a>

        <nav class="ml-4 hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
            @foreach ($nav as [$label, $route, $icon, $patterns])
                @php $active = request()->routeIs(...$patterns); @endphp
                <a href="{{ route($route) }}" @class(['nav-link', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
                    <x-ui.icon :name="$icon" class="h-4 w-4" />
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        @auth
            <div class="ml-auto hidden items-center gap-3 lg:flex">
                <div class="text-right leading-tight">
                    <p class="text-sm font-semibold text-ink">{{ $user->name }}</p>
                    <x-ui.role-badge :role="$user->role" :officer="$isOfficer" class="mt-1" />
                </div>
                <span class="avatar" aria-hidden="true">{{ $initials }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-ui.button variant="secondary" size="sm" icon="logout">Keluar</x-ui.button>
                </form>
            </div>

            <button type="button" class="btn btn-secondary btn-sm ml-auto lg:hidden" x-on:click="menu = !menu"
                    x-bind:aria-expanded="menu.toString()" aria-controls="menu-seluler">
                <x-ui.icon name="bars" class="h-5 w-5" x-show="!menu" />
                <x-ui.icon name="x-mark" class="h-5 w-5" x-show="menu" x-cloak />
                <span x-text="menu ? 'Tutup' : 'Menu'">Menu</span>
            </button>
        @endauth
    </div>

    @auth
        {{-- Menu seluler --}}
        <div id="menu-seluler" x-show="menu" x-cloak x-transition.origin.top
             class="border-t-2 border-paper-line bg-white px-4 pb-5 pt-4 lg:hidden">
            <div class="flex items-center gap-3">
                <span class="avatar" aria-hidden="true">{{ $initials }}</span>
                <div class="min-w-0 leading-tight">
                    <p class="truncate text-sm font-semibold text-ink">{{ $user->name }}</p>
                    <x-ui.role-badge :role="$user->role" :officer="$isOfficer" class="mt-1" />
                </div>
            </div>
            <nav class="mt-4 grid gap-1" aria-label="Navigasi utama (seluler)">
                @foreach ($nav as [$label, $route, $icon, $patterns])
                    @php $active = request()->routeIs(...$patterns); @endphp
                    <a href="{{ route($route) }}" @class(['nav-link', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
                        <x-ui.icon :name="$icon" class="h-4 w-4" />
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <x-ui.button variant="secondary" icon="logout" block>Keluar</x-ui.button>
            </form>
        </div>
    @endauth
</header>

{{-- Judul halaman bergaya Breeze (dipakai halaman profil) --}}
@isset($header)
    <div class="border-b-2 border-paper-line bg-white print:hidden">
        <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6">{{ $header }}</div>
    </div>
@endisset

<main id="konten" class="mx-auto max-w-7xl px-4 pb-16 pt-6 sm:px-6 lg:pt-8 print:max-w-none print:p-0">
    @if (session()->hasAny(['success', 'error', 'status']) || $errors->any())
        <x-ui.flash class="mb-6 print:hidden" />
    @endif

    @yield('content')
    {{ $slot ?? '' }}
</main>

@stack('scripts')
</body>
</html>
