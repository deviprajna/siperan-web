<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'SIPERAN — SMK Nusantara Mandiri')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-800 antialiased flex flex-col">
    @php
        $user = auth()->user();
        $role = $user?->role;
        $roleValue = $role instanceof \BackedEnum ? $role->value : $role;
        $roleLabel = is_object($role) && method_exists($role, 'label')
            ? $role->label()
            : ucfirst((string) ($roleValue ?? 'Tamu'));
    @endphp

    {{-- Header & Navigasi Utama --}}
    <header class="bg-white border-b border-gray-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                {{-- Logo & Nama Aplikasi --}}
                <div class="flex items-center gap-6">
                    <a href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '#' }}"
                       class="flex items-center gap-2 font-bold text-lg text-blue-700">
                        <span>SIPERAN</span>
                        <span class="hidden sm:inline text-xs font-normal text-gray-500">
                            SMK Nusantara Mandiri
                        </span>
                    </a>

                    {{-- Menu Navigasi Desktop (Sesuai Role) --}}
                    @if ($user)
                        <nav class="hidden md:flex items-center gap-1 text-sm font-medium">
                            {{-- Menu Siswa & Guru --}}
                            @if (in_array($roleValue, ['siswa', 'guru']))
                                <a href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '#' }}"
                                   class="px-3 py-2 rounded-md hover:bg-blue-50 hover:text-blue-700 {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700' : 'text-gray-600' }}">
                                    Peta &amp; Monitoring
                                </a>
                                <a href="{{ \Illuminate\Support\Facades\Route::has('bookings.index') ? route('bookings.index') : '#' }}"
                                   class="px-3 py-2 rounded-md hover:bg-blue-50 hover:text-blue-700 {{ request()->routeIs('bookings.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600' }}">
                                    Riwayat Pengajuan
                                </a>
                            @endif

                            {{-- Menu Admin Sarpras --}}
                            @if ($roleValue === 'admin')
                                <a href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '#' }}"
                                   class="px-3 py-2 rounded-md hover:bg-blue-50 hover:text-blue-700 {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700' : 'text-gray-600' }}">
                                    Verifikasi
                                </a>
                                <a href="{{ \Illuminate\Support\Facades\Route::has('admin.rooms.index') ? route('admin.rooms.index') : '#' }}"
                                   class="px-3 py-2 rounded-md hover:bg-blue-50 hover:text-blue-700 {{ request()->routeIs('admin.rooms.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600' }}">
                                    Ruangan
                                </a>
                                <a href="{{ \Illuminate\Support\Facades\Route::has('admin.class-schedules.index') ? route('admin.class-schedules.index') : '#' }}"
                                   class="px-3 py-2 rounded-md hover:bg-blue-50 hover:text-blue-700 {{ request()->routeIs('admin.class-schedules.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600' }}">
                                    Jadwal
                                </a>
                                <a href="{{ \Illuminate\Support\Facades\Route::has('admin.organizations.index') ? route('admin.organizations.index') : '#' }}"
                                   class="px-3 py-2 rounded-md hover:bg-blue-50 hover:text-blue-700 {{ request()->routeIs('admin.organizations.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600' }}">
                                    Organisasi
                                </a>
                                <a href="{{ \Illuminate\Support\Facades\Route::has('admin.blocked-dates.index') ? route('admin.blocked-dates.index') : '#' }}"
                                   class="px-3 py-2 rounded-md hover:bg-blue-50 hover:text-blue-700 {{ request()->routeIs('admin.blocked-dates.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600' }}">
                                    Tanggal Blokir
                                </a>
                                <a href="{{ \Illuminate\Support\Facades\Route::has('admin.users.index') ? route('admin.users.index') : '#' }}"
                                   class="px-3 py-2 rounded-md hover:bg-blue-50 hover:text-blue-700 {{ request()->routeIs('admin.users.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600' }}">
                                    Pengguna
                                </a>
                                <a href="{{ \Illuminate\Support\Facades\Route::has('reports.index') ? route('reports.index') : '#' }}"
                                   class="px-3 py-2 rounded-md hover:bg-blue-50 hover:text-blue-700 {{ request()->routeIs('reports.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600' }}">
                                    Laporan
                                </a>
                            @endif

                            {{-- Menu Kepala Sekolah --}}
                            @if ($roleValue === 'kepsek')
                                <a href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '#' }}"
                                   class="px-3 py-2 rounded-md hover:bg-blue-50 hover:text-blue-700 {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700' : 'text-gray-600' }}">
                                    Monitoring
                                </a>
                                <a href="{{ \Illuminate\Support\Facades\Route::has('reports.index') ? route('reports.index') : '#' }}"
                                   class="px-3 py-2 rounded-md hover:bg-blue-50 hover:text-blue-700 {{ request()->routeIs('reports.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600' }}">
                                    Laporan
                                </a>
                            @endif
                        </nav>
                    @endif
                </div>

                {{-- Info Pengguna & Tombol Logout --}}
                @if ($user)
                    <div class="hidden md:flex items-center gap-4">
                        <div class="text-right leading-tight">
                            <div class="text-sm font-semibold text-gray-800">{{ $user->name }}</div>
                            <span class="inline-block text-xs px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 font-medium">
                                {{ $roleLabel }}
                            </span>
                        </div>

                        @if (\Illuminate\Support\Facades\Route::has('logout'))
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                        class="text-sm px-3 py-1.5 rounded-md border border-gray-300 text-gray-700 hover:bg-gray-100">
                                    Logout
                                </button>
                            </form>
                        @endif
                    </div>

                    {{-- Tombol Menu Mobile --}}
                    <button type="button"
                            onclick="document.getElementById('mobile-menu').classList.toggle('hidden')"
                            class="md:hidden inline-flex items-center justify-center p-2 rounded-md text-gray-600 hover:bg-gray-100"
                            aria-label="Buka menu navigasi">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                @endif
            </div>
        </div>

        {{-- Menu Navigasi Mobile --}}
        @if ($user)
            <div id="mobile-menu" class="hidden md:hidden border-t border-gray-200 bg-white px-4 py-3 space-y-2">
                <div class="pb-2 border-b border-gray-100">
                    <div class="text-sm font-semibold text-gray-800">{{ $user->name }}</div>
                    <div class="text-xs text-blue-700 font-medium">{{ $roleLabel }}</div>
                </div>

                <div class="flex flex-col gap-1 text-sm">
                    @if (in_array($roleValue, ['siswa', 'guru']))
                        <a href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '#' }}" class="py-1.5 text-gray-700">Peta &amp; Monitoring</a>
                        <a href="{{ \Illuminate\Support\Facades\Route::has('bookings.index') ? route('bookings.index') : '#' }}" class="py-1.5 text-gray-700">Riwayat Pengajuan</a>
                    @elseif ($roleValue === 'admin')
                        <a href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '#' }}" class="py-1.5 text-gray-700">Verifikasi</a>
                        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.rooms.index') ? route('admin.rooms.index') : '#' }}" class="py-1.5 text-gray-700">Ruangan</a>
                        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.class-schedules.index') ? route('admin.class-schedules.index') : '#' }}" class="py-1.5 text-gray-700">Jadwal</a>
                        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.organizations.index') ? route('admin.organizations.index') : '#' }}" class="py-1.5 text-gray-700">Organisasi</a>
                        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.blocked-dates.index') ? route('admin.blocked-dates.index') : '#' }}" class="py-1.5 text-gray-700">Tanggal Blokir</a>
                        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.users.index') ? route('admin.users.index') : '#' }}" class="py-1.5 text-gray-700">Pengguna</a>
                        <a href="{{ \Illuminate\Support\Facades\Route::has('reports.index') ? route('reports.index') : '#' }}" class="py-1.5 text-gray-700">Laporan</a>
                    @elseif ($roleValue === 'kepsek')
                        <a href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '#' }}" class="py-1.5 text-gray-700">Monitoring</a>
                        <a href="{{ \Illuminate\Support\Facades\Route::has('reports.index') ? route('reports.index') : '#' }}" class="py-1.5 text-gray-700">Laporan</a>
                    @endif
                </div>

                @if (\Illuminate\Support\Facades\Route::has('logout'))
                    <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-gray-100">
                        @csrf
                        <button type="submit" class="w-full text-left py-1.5 text-sm text-red-600 font-medium">
                            Logout
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </header>

    {{-- Header Halaman (Opsional) --}}
    @hasSection('header')
        <div class="bg-white border-b border-gray-200">
            <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8">
                @yield('header')
            </div>
        </div>
    @elseif (isset($header))
        <div class="bg-white border-b border-gray-200">
            <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8">
                {{ $header }}
            </div>
        </div>
    @endif

    {{-- Area Notifikasi Global & Konten Utama --}}
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        {{-- Banner Sukses --}}
        @if (session('success'))
            <div class="mb-4 rounded-lg border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800" role="alert">
                <strong class="font-semibold">Berhasil:</strong> {{ session('success') }}
            </div>
        @endif

        {{-- Banner Galat --}}
        @if (session('error'))
            <div class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <strong class="font-semibold">Gagal:</strong> {{ session('error') }}
            </div>
        @endif

        {{-- Pesan Validasi Server --}}
        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <p class="font-semibold mb-1">Periksa kembali data yang diisi:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Konten Halaman --}}
        @yield('content')
        {{ $slot ?? '' }}
    </main>

    {{-- Footer --}}
    <footer class="bg-white border-t border-gray-200 py-4 text-center text-xs text-gray-500">
        SIPERAN — Sistem Peminjaman Ruangan SMK Nusantara Mandiri
    </footer>

    @stack('scripts')
</body>
</html>