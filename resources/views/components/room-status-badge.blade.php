{{--
    Badge status ruangan (WARNA + TEKS).
    Status dihitung oleh server (Marsha). Komponen ini hanya MEMETAKAN nilai status ke tampilan,
    tidak menghitung bentrok/ketersediaan.

    Pemakaian:
        <x-room-status-badge status="kosong" />
        <x-room-status-badge :status="$room->status" size="lg" />
        <x-room-status-badge status="nonaktif" label="Nonaktif" />

    Nilai yang diterima (string atau BackedEnum ->value):
        kosong   | available | tersedia
        jadwal   | kbm       | scheduled | class
        dipesan  | booked    | reserved
        blokir   | diblokir  | blocked   | nonaktif | inactive | unavailable
--}}
@props([
    'status' => null,
    'label' => null,
    'size' => 'md',
])

@php
    $value = $status instanceof \BackedEnum ? $status->value : strtolower(trim((string) $status));

    $aliases = [
        'kosong' => 'kosong', 'available' => 'kosong', 'tersedia' => 'kosong',
        'jadwal' => 'jadwal', 'kbm' => 'jadwal', 'scheduled' => 'jadwal', 'class' => 'jadwal',
        'dipesan' => 'dipesan', 'booked' => 'dipesan', 'reserved' => 'dipesan',
        'blokir' => 'blokir', 'diblokir' => 'blokir', 'blocked' => 'blokir',
        'nonaktif' => 'blokir', 'inactive' => 'blokir', 'unavailable' => 'blokir',
    ];

    $styles = [
        'kosong' => ['text' => 'Kosong', 'class' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/25', 'dot' => 'bg-emerald-500'],
        'jadwal' => ['text' => 'Jadwal Pelajaran', 'class' => 'bg-rose-50 text-rose-800 ring-rose-600/25', 'dot' => 'bg-rose-500'],
        'dipesan' => ['text' => 'Sudah Dipesan', 'class' => 'bg-amber-50 text-amber-800 ring-amber-600/30', 'dot' => 'bg-amber-400'],
        'blokir' => ['text' => 'Diblokir / Nonaktif', 'class' => 'bg-slate-100 text-slate-700 ring-slate-500/25', 'dot' => 'bg-slate-400'],
    ];

    $key = $aliases[$value] ?? null;
    $style = $key
        ? $styles[$key]
        : ['text' => 'Status Tidak Diketahui', 'class' => 'bg-slate-50 text-slate-600 ring-slate-400/30 border-dashed', 'dot' => 'bg-slate-300'];

    $sizes = [
        'sm' => 'px-2 py-0.5 text-[11px] gap-1',
        'md' => 'px-2.5 py-1 text-xs gap-1.5',
        'lg' => 'px-3 py-1.5 text-sm gap-2',
    ];
@endphp

<span {{ $attributes->merge([
    'class' => 'inline-flex items-center whitespace-nowrap rounded-full font-semibold ring-1 ring-inset ' . $style['class'] . ' ' . ($sizes[$size] ?? $sizes['md']),
]) }}
      data-room-status="{{ $key ?? 'unknown' }}">
    <span class="h-2 w-2 shrink-0 rounded-full {{ $style['dot'] }}" aria-hidden="true"></span>
    <span>{{ $label ?? $style['text'] }}</span>
</span>
