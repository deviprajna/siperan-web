{{--
    Layout khusus Admin Sarpras: sidebar gelap di desktop, bilah atas + laci menu di seluler.
    Berbeda dari layouts/app (Siswa/Guru) agar admin tidak salah konteks.

    Pemakaian: @extends('layouts.admin') + @section('title') / @section('content').

    BELUM TERHUBUNG: $pendingCount (angka di menu Verifikasi). Tidak ada controller/View Composer
    yang mengirimnya, jadi lencana tidak tampil sampai backend menyediakannya.
    Menu hanya menampilkan route yang sudah terdaftar (tidak ada tautan '#').
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1B2238">

    @php $pageTitle = trim($__env->yieldContent('title')) ?: (isset($title) ? trim((string) $title) : ''); @endphp
    <title>{{ $pageTitle !== '' ? $pageTitle . ' — ' : '' }}Admin SIPERAN · SMK Nusantara Mandiri</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700,800|plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="siperan-ui min-h-screen lg:flex">
@php
    $user = auth()->user();
    $pendingCount ??= 0;
    $initials = collect(explode(' ', (string) ($user->name ?? '')))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

    // [label, nama route, ikon, pola route aktif] — nama route mengikuti routes/web.php & routes/admin.php
    $nav = [
        ['Verifikasi', 'admin.verifications.index', 'shield-check', ['admin.verifications.*']],
        ['Ruangan', 'admin.rooms.index', 'building', ['admin.rooms.*']],
        ['Jadwal', 'admin.class-schedules.index', 'calendar', ['admin.class-schedules.*']],
        ['Organisasi', 'admin.organizations.index', 'flag', ['admin.organizations.*']],
        ['Tanggal Blokir', 'admin.blocked-dates.index', 'no-symbol', ['admin.blocked-dates.*']],
        ['Pengguna', 'admin.users.index', 'users', ['admin.users.*']],
        ['Laporan', 'reports.index', 'chart', ['reports.*']],
    ];
    $nav = array_values(array_filter($nav, fn ($n) => \Illuminate\Support\Facades\Route::has($n[1])));
@endphp

<a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 print:hidden">Lewati ke konten</a>

<div x-data="{ menu: false }" x-on:keydown.escape.window="menu = false" class="contents">

    {{-- Bilah atas (seluler) --}}
    <header class="sticky top-0 z-40 flex h-16 items-center gap-3 bg-ink px-4 text-white print:hidden lg:hidden">
        <x-ui.logo :tagline="false" inverse />
        <span class="badge border-white/25 bg-white/10 text-white">Admin</span>
        <button type="button" class="btn btn-secondary btn-sm ml-auto" x-on:click="menu = !menu" x-bind:aria-expanded="menu.toString()" aria-controls="menu-admin">
            <x-ui.icon name="bars" class="h-5 w-5" x-show="!menu" />
            <x-ui.icon name="x-mark" class="h-5 w-5" x-show="menu" x-cloak />
            <span x-text="menu ? 'Tutup' : 'Menu'">Menu</span>
        </button>
    </header>

    {{-- Sidebar (desktop) & laci (seluler) --}}
    {{-- hidden + lg:flex statis supaya tidak berkedip sebelum Alpine siap; !flex membuka laci di seluler --}}
    <aside id="menu-admin" x-bind:class="menu && '!flex'"
           class="fixed inset-x-0 top-16 z-30 hidden max-h-[calc(100vh-4rem)] flex-col gap-6 overflow-y-auto bg-ink px-4 pb-6 pt-4 text-white print:hidden lg:sticky lg:top-0 lg:flex lg:h-screen lg:max-h-none lg:w-64 lg:shrink-0 lg:px-4 lg:py-6">
        <div class="hidden lg:block">
            <a href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/') }}" class="inline-block rounded-xl" aria-label="SIPERAN, ke beranda">
                <x-ui.logo :tagline="false" inverse />
            </a>
            <p class="mt-3 inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-white/10 px-2.5 py-1 text-xs font-semibold">
                <x-ui.icon name="key" class="h-3.5 w-3.5" /> Admin Sarpras</p>
        </div>

        <nav aria-label="Menu admin" class="grid gap-1">
            @foreach ($nav as [$label, $route, $icon, $patterns])
                @php $active = request()->routeIs(...$patterns); @endphp
                <a href="{{ route($route) }}" @class(['side-link', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
                    <x-ui.icon :name="$icon" class="h-5 w-5" />
                    <span class="flex-1">{{ $label }}</span>
                    @if ($route === 'admin.verifications.index' && $pendingCount > 0)
                        <span class="rounded-full bg-amber-300 px-2 py-0.5 text-xs font-bold text-amber-950" aria-label="{{ $pendingCount }} pengajuan menunggu">{{ $pendingCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        @auth
            <div class="mt-auto border-t border-white/15 pt-4">
                <div class="flex items-center gap-3">
                    <span class="avatar" aria-hidden="true">{{ $initials }}</span>
                    <div class="min-w-0 leading-tight">
                        <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
                        <p class="text-xs text-white/75">Admin Sarpras</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <x-ui.button variant="secondary" size="sm" icon="logout" block>Keluar</x-ui.button>
                </form>
            </div>
        @endauth
    </aside>

    <main id="konten" class="min-w-0 flex-1 px-4 pb-16 pt-6 sm:px-8 lg:pt-8 print:p-0">
        <div class="mx-auto max-w-6xl print:max-w-none">
            @if (session()->hasAny(['success', 'error', 'status']) || $errors->any())
                <x-ui.flash class="mb-6 print:hidden" />
            @endif

            @yield('content')
            {{ $slot ?? '' }}
        </div>
    </main>
</div>

@stack('scripts')
</body>
</html>
