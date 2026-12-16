{{--
    Kartu ruangan. $room = array ternormalisasi dari <x-room-explorer>
    (id, code, name, type, type_label, location, capacity, status, status_note).
    Klik kartu → halaman Tanggal & Kalender ruangan (route 'calendar.show'), membawa filter tanggal/jam.
--}}
@props(['room', 'filters' => []])

@php
    $query = array_filter([
        'date' => $filters['date'] ?? null,
        'start_time' => $filters['start_time'] ?? null,
        'end_time' => $filters['end_time'] ?? null,
        'building' => $room['building'] ?? null, // agar tombol kembali membuka gedung yang sama
    ]);

    $url = \Illuminate\Support\Facades\Route::has('calendar.show')
        ? route('calendar.show', ['room' => $room['id']] + $query)
        : null;

    $cta = match ($room['status']) {
        'kosong' => 'Pilih Ruangan',
        'blokir' => 'Lihat Info',
        default => 'Lihat Kalender',
    };

    $typeIcon = [
        'kelas' => '<path d="M3 5.5h14v8H3zM7 16.5h6M10 13.5v3" />',
        'lab' => '<path d="M3.5 5h13v8.5h-13zM2 16h16" />',
        'aula' => '<path d="M3 16.5V8l7-4.5L17 8v8.5M7.5 16.5v-4h5v4" />',
        'lapangan' => '<circle cx="10" cy="10" r="6.5" /><path d="M3.5 10h13M10 3.5v13" />',
        'ruang_rapat' => '<path d="M4 8h12v3H4zM6 11v5M14 11v5M7 5.5a1 1 0 100-.01M13 5.5a1 1 0 100-.01" />',
    ][$room['type']] ?? '<rect x="4" y="4" width="12" height="12" rx="2" />';

    $muted = $room['status'] === 'blokir';
    $tag = $url ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($url) href="{{ $url }}" @endif
    @class([
        'group flex h-full flex-col rounded-xl border border-slate-200 p-4 shadow-sm transition',
        'hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2' => $url,
        'bg-white' => ! $muted,
        'bg-slate-50/60' => $muted,
    ])
    @if ($url) aria-label="{{ $room['name'] }} — {{ $cta }}" @endif>

    <div class="flex items-start justify-between gap-3">
        <div class="flex min-w-0 items-start gap-3">
            <span @class([
                    'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg ring-1',
                    'bg-indigo-50 text-indigo-600 ring-indigo-100' => ! $muted,
                    'bg-slate-100 text-slate-400 ring-slate-200' => $muted,
                ]) aria-hidden="true">
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">{!! $typeIcon !!}</svg>
            </span>
            <div class="min-w-0">
                <h3 class="truncate font-semibold {{ $muted ? 'text-slate-600' : 'text-slate-900' }}">{{ $room['name'] }}</h3>
                <p class="text-xs text-slate-500">
                    <span class="font-mono font-medium text-slate-600">{{ $room['code'] }}</span>
                    · {{ $room['type_label'] }}
                </p>
            </div>
        </div>
    </div>

    <dl class="mt-4 grid grid-cols-2 gap-2 text-xs">
        <div class="rounded-lg bg-slate-50 px-2.5 py-2">
            <dt class="text-slate-500">Kapasitas</dt>
            <dd class="mt-0.5 font-semibold text-slate-800">{{ $room['capacity'] }} orang</dd>
        </div>
        <div class="rounded-lg bg-slate-50 px-2.5 py-2">
            <dt class="text-slate-500">Lokasi</dt>
            <dd class="mt-0.5 truncate font-semibold text-slate-800" title="{{ $room['location'] }}">{{ $room['location'] }}</dd>
        </div>
    </dl>

    <div class="mt-4 flex flex-1 flex-col justify-end gap-3">
        <div>
            <x-room-status-badge :status="$room['status']" />
            @if ($room['status_note'])
                <p class="mt-1.5 truncate text-xs text-slate-500" title="{{ $room['status_note'] }}">{{ $room['status_note'] }}</p>
            @endif
        </div>

        <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-sm font-semibold">
            @if ($url)
                <span class="{{ $muted ? 'text-slate-500' : 'text-indigo-600' }}">{{ $cta }}</span>
                <svg class="h-4 w-4 transition group-hover:translate-x-0.5 {{ $muted ? 'text-slate-400' : 'text-indigo-500' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5l5 5-5 5" /></svg>
            @else
                <span class="text-xs font-medium text-slate-400">Kalender ruangan segera tersedia</span>
            @endif
        </div>
    </div>
</{{ $tag }}>
