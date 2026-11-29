{{--
    Monitoring — Langkah 2: Map Ruangan Lengkap + filter.
    Variabel dari MonitoringController (Marsha): $rooms (lihat kontrak di components/room-explorer).
    Route yang diharapkan: monitoring.index (GET, query: date, start_time, end_time, type, min_capacity, building).
    Tanpa $rooms → DUMMY DATA di dalam <x-room-explorer>.
--}}
<x-app-layout>
    <x-slot name="title">Map Ruangan</x-slot>

    <div class="space-y-6">
        <div>
            @if (\Illuminate\Support\Facades\Route::has('dashboard'))
                <a href="{{ route('dashboard') }}"
                   class="mb-2 inline-flex items-center gap-1 rounded text-sm font-medium text-indigo-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15l-5-5 5-5" /></svg>
                    Kembali ke Peta Gedung
                </a>
            @endif
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Map Ruangan</h1>
            <p class="mt-1 text-sm text-slate-500">
                Saring berdasarkan tanggal, jam, jenis, dan kapasitas. Klik ruangan untuk membuka kalender ketersediaannya.
            </p>
        </div>

        <x-room-explorer :rooms="$rooms ?? null" mode="monitoring" />
    </div>
</x-app-layout>
