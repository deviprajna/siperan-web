{{--
    Dashboard Siswa & Guru — Langkah 1: Peta Gedung → klik gedung → Map Ruangan.
    Variabel opsional dari DashboardController (Marsha): $rooms (lihat kontrak di components/room-explorer).
    Tanpa $rooms → DUMMY DATA di dalam <x-room-explorer>.

    Admin Sarpras punya tampilan sendiri: admin/verifications/index.
    Setelah route admin.verifications.index ada, DashboardController sebaiknya mengalihkan admin ke sana
    (atau mengirim $summary dan $pendingBookings). Jika belum, yang tampil hanya tautan, bukan data contoh.
--}}
@if (auth()->user()->hasRole('admin') && (isset($pendingBookings) || ! \Illuminate\Support\Facades\Route::has('admin.verifications.index')))
    @include('admin.verifications.index')
@elseif (auth()->user()->hasRole('admin'))
    <x-app-layout>
        <x-slot name="title">Dashboard Admin</x-slot>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dashboard Admin Sarpras</h1>
            <p class="mt-1 text-sm text-slate-500">Periksa dan proses pengajuan ruangan yang masuk.</p>
            <a href="{{ route('admin.verifications.index') }}"
               class="mt-4 inline-flex rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                Buka Verifikasi Pengajuan
            </a>
        </div>
    </x-app-layout>
@else
<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    @php
        $user = auth()->user();
        $firstName = \Illuminate\Support\Str::of($user->name)->before(' ');
        $hour = now()->hour;
        $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
        // Hanya untuk tampilan; validasi hak pengajuan tetap di server.
        $canSubmit = $user->hasRole('guru') || $user->isActiveOfficer();
    @endphp

    <div class="space-y-6">
        {{-- Sambutan --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-600">{{ $greeting }}, {{ $firstName }}</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Cari ruangan yang tersedia</h1>
                <p class="mt-1 max-w-2xl text-sm text-slate-500">
                    Pilih gedung pada peta, lihat status setiap ruangan, lalu buka kalendernya untuk mengatur tanggal dan jam peminjaman.
                </p>
            </div>

            @if (\Illuminate\Support\Facades\Route::has('bookings.index') && $canSubmit)
                <a href="{{ route('bookings.index') }}"
                   class="inline-flex items-center gap-2 self-start rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50 sm:self-auto">
                    <svg class="h-4 w-4 text-slate-500" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M7.5 6h9M7.5 10h9M7.5 14h9M3.5 6h.01M3.5 10h.01M3.5 14h.01" /></svg>
                    Riwayat Pengajuan
                </a>
            @endif
        </div>

        {{-- Info hak & aturan pengajuan --}}
        <div class="grid gap-3 md:grid-cols-[1fr_auto]">
            <div @class([
                    'flex items-start gap-3 rounded-xl border px-4 py-3 text-sm',
                    'border-indigo-100 bg-indigo-50/70 text-indigo-900' => $canSubmit,
                    'border-slate-200 bg-white text-slate-700' => ! $canSubmit,
                ])>
                <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $canSubmit ? 'text-indigo-500' : 'text-slate-400' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="10" cy="10" r="7.5" /><path d="M10 9v4.5M10 6.5h.01" />
                </svg>
                <p>
                    @if ($canSubmit)
                        Kamu dapat mengajukan peminjaman ruangan. Pengajuan diproses Admin Sarpras dan kedaluwarsa otomatis jika tidak diproses dalam 3 hari.
                    @else
                        Akun kamu dapat melihat ketersediaan ruangan. Pengajuan peminjaman hanya dapat dilakukan oleh guru atau siswa pengurus organisasi yang aktif.
                    @endif
                </p>
            </div>
            <ul class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-600" aria-label="Ketentuan peminjaman">
                <li class="rounded-full bg-white px-3 py-1.5 ring-1 ring-slate-200">Minimal H-2</li>
                <li class="rounded-full bg-white px-3 py-1.5 ring-1 ring-slate-200">07.00–17.00</li>
                <li class="rounded-full bg-white px-3 py-1.5 ring-1 ring-slate-200">Maks. 4 jam</li>
            </ul>
        </div>

        <x-room-explorer :rooms="$rooms ?? null" mode="dashboard" />
    </div>
</x-app-layout>
@endif
