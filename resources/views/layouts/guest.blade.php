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
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased">
    <div class="flex min-h-screen">
        {{-- Panel informasi (desktop) --}}
        <aside class="relative hidden w-[44%] max-w-xl overflow-hidden bg-indigo-700 text-white lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-indigo-500/40 blur-2xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-16 h-80 w-80 rounded-full bg-indigo-900/50 blur-2xl" aria-hidden="true"></div>

            <div class="relative flex items-center gap-3">
                <x-application-logo class="h-11 w-11 ring-2 ring-white/20 rounded-[10px]" />
                <div class="leading-tight">
                    <p class="text-lg font-bold tracking-tight">SIPERAN</p>
                    <p class="text-xs text-indigo-200">Sistem Peminjaman Ruangan</p>
                </div>
            </div>

            <div class="relative">
                <h2 class="text-3xl font-bold leading-snug">Pinjam ruangan sekolah<br>tanpa ribet.</h2>
                <p class="mt-3 max-w-sm text-sm leading-relaxed text-indigo-100">
                    Cek ketersediaan ruangan, ajukan peminjaman, dan pantau status persetujuan dalam satu tempat.
                </p>

                <dl class="mt-8 grid max-w-sm grid-cols-3 gap-3 text-center">
                    <div class="rounded-xl bg-white/10 px-3 py-3 ring-1 ring-white/15">
                        <dt class="text-[11px] text-indigo-200">Pengajuan</dt>
                        <dd class="mt-0.5 text-sm font-semibold">Min. H-2</dd>
                    </div>
                    <div class="rounded-xl bg-white/10 px-3 py-3 ring-1 ring-white/15">
                        <dt class="text-[11px] text-indigo-200">Jam</dt>
                        <dd class="mt-0.5 text-sm font-semibold">07.00–17.00</dd>
                    </div>
                    <div class="rounded-xl bg-white/10 px-3 py-3 ring-1 ring-white/15">
                        <dt class="text-[11px] text-indigo-200">Durasi</dt>
                        <dd class="mt-0.5 text-sm font-semibold">Maks. {{ config('siperan.max_duration_hours') }} jam</dd>
                    </div>
                </dl>
            </div>

            <p class="relative text-xs text-indigo-200">&copy; {{ now()->year }} SMK Nusantara Mandiri</p>
        </aside>

        {{-- Area formulir --}}
        <main class="flex flex-1 flex-col items-center justify-center px-4 py-10 sm:px-6">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <x-application-logo class="h-10 w-10" />
                <div class="leading-tight">
                    <p class="text-lg font-bold tracking-tight text-slate-900">SIPERAN</p>
                    <p class="text-xs text-slate-500">SMK Nusantara Mandiri</p>
                </div>
            </div>

            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200/80 sm:p-8">
                {{ $slot }}
            </div>

            @isset($below)
                <div class="mt-6 w-full max-w-md">{{ $below }}</div>
            @endisset
        </main>
    </div>
</body>
</html>
