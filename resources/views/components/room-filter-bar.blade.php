{{--
    Bar filter ruangan (GET). Penyaringan & perhitungan status dilakukan server.
    Atribut min/max jam hanya petunjuk input; validasi resmi tetap di server (config/siperan.php).
    Bergantung pada state Alpine `building` milik <x-room-explorer> untuk mengirim gedung terpilih.
--}}
@props(['filters' => []])

@php
    $action = \Illuminate\Support\Facades\Route::has('monitoring.index') ? route('monitoring.index') : url()->current();
    $hasActive = filled($filters['type'] ?? null) || filled($filters['min_capacity'] ?? null)
        || filled($filters['start_time'] ?? null) || filled($filters['end_time'] ?? null)
        || (($filters['date'] ?? null) && $filters['date'] !== now()->toDateString());

    $input = 'block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
    $label = 'mb-1 block text-xs font-medium text-slate-600';
@endphp

<form method="GET" action="{{ $action }}" role="search" aria-label="Filter ruangan"
      x-data="{ open: window.matchMedia('(min-width: 768px)').matches }"
      class="rounded-xl border border-slate-200 bg-white shadow-sm">
    <input type="hidden" name="building" x-bind:value="building ?? ''">

    <div class="flex items-center justify-between gap-3 px-4 py-3 md:hidden">
        <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()"
                class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
            <svg class="h-4 w-4 text-slate-500" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M3 5h14M6 10h8M8.5 15h3" /></svg>
            Filter ruangan
            @if ($hasActive)
                <span class="rounded-full bg-indigo-100 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700">Aktif</span>
            @endif
        </button>
        <svg class="h-4 w-4 text-slate-400 transition" x-bind:class="open && 'rotate-180'" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 8l5 5 5-5" /></svg>
    </div>

    <div x-show="open" x-cloak class="border-t border-slate-100 p-4 md:border-t-0">
        <div class="grid grid-cols-2 gap-3 md:grid-cols-12 md:items-end">
            <div class="col-span-2 md:col-span-3">
                <label for="filter-date" class="{{ $label }}">Tanggal</label>
                <input id="filter-date" type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="{{ $input }}">
            </div>
            <div class="md:col-span-2">
                <label for="filter-start" class="{{ $label }}">Jam mulai</label>
                <input id="filter-start" type="time" name="start_time" value="{{ $filters['start_time'] ?? '' }}" min="07:00" max="17:00" class="{{ $input }}">
            </div>
            <div class="md:col-span-2">
                <label for="filter-end" class="{{ $label }}">Jam selesai</label>
                <input id="filter-end" type="time" name="end_time" value="{{ $filters['end_time'] ?? '' }}" min="07:00" max="17:00" class="{{ $input }}">
            </div>
            <div class="md:col-span-2">
                <label for="filter-type" class="{{ $label }}">Jenis ruangan</label>
                <select id="filter-type" name="type" class="{{ $input }}">
                    <option value="">Semua jenis</option>
                    @foreach (\App\Enums\RoomType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-1">
                <label for="filter-capacity" class="{{ $label }}">Kapasitas min.</label>
                <input id="filter-capacity" type="number" name="min_capacity" value="{{ $filters['min_capacity'] ?? '' }}" min="1" inputmode="numeric" placeholder="—" class="{{ $input }}">
            </div>
            <div class="col-span-2 flex gap-2 md:col-span-2">
                <button type="submit"
                        class="flex-1 rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                    Terapkan
                </button>
                @if ($hasActive)
                    <a href="{{ $action }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50" title="Hapus semua filter">
                        Reset
                    </a>
                @endif
            </div>
        </div>
        <p class="mt-3 text-xs text-slate-500">
            Jam operasional 07.00–17.00, maksimal {{ config('siperan.max_duration_hours') }} jam per pengajuan. Kosongkan jam untuk melihat status sepanjang hari.
        </p>
    </div>
</form>
