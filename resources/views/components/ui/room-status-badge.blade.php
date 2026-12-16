{{--
    Badge status RUANGAN — warna + ikon + teks (warna tidak pernah jadi penanda tunggal).

    Pemakaian:
        <x-ui.room-status-badge status="tersedia" />
        <x-ui.room-status-badge :status="$room->status_key" size="lg" />
        <x-ui.room-status-badge status="jadwal" label="Terisi: XI RPL 2" />

    PENTING: Komponen ini HANYA memetakan kunci status → tampilan.
    Status dihitung server (rooms, blocked_dates, class_schedules, bookings).
    Kunci status harus disamakan dengan kontrak Marsha (docs/route-contract.md).
--}}
@props([
    'status' => null,
    'label' => null,   // opsional: override teks (mis. nama kelas / alasan blokir)
    'size' => 'md',    // md | lg
])

@php
    $map = [
        'tersedia' => [
            'text' => 'Tersedia',
            'icon' => 'check-circle',
            'class' => 'border-status-tersedia-300 bg-status-tersedia-50 text-status-tersedia-800',
        ],
        'jadwal' => [
            'text' => 'Terisi Jadwal',
            'icon' => 'calendar',
            'class' => 'border-status-jadwal-300 bg-status-jadwal-50 text-status-jadwal-800',
        ],
        'dipesan' => [
            'text' => 'Sudah Dipesan',
            'icon' => 'bookmark',
            'class' => 'border-status-dipesan-300 bg-status-dipesan-50 text-status-dipesan-900',
        ],
        'tidak_tersedia' => [
            'text' => 'Tidak Tersedia',
            'icon' => 'no-symbol',
            'class' => 'border-status-blokir-300 bg-status-blokir-100 text-status-blokir-700',
        ],
    ];

    // Alias agar tahan terhadap variasi kunci dari backend
    $aliases = [
        // Kunci warna dari App\Services\AvailabilityService::roomStatus()['color']
        'green' => 'tersedia', 'red' => 'jadwal', 'yellow' => 'dipesan', 'gray' => 'tidak_tersedia',
        'kosong' => 'tersedia', 'available' => 'tersedia',
        'terisi' => 'jadwal', 'class_schedule' => 'jadwal', 'scheduled' => 'jadwal',
        'booked' => 'dipesan',
        'blokir' => 'tidak_tersedia', 'blocked' => 'tidak_tersedia',
        'nonaktif' => 'tidak_tersedia', 'inactive' => 'tidak_tersedia', 'unavailable' => 'tidak_tersedia',
    ];

    $key = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $key = $aliases[$key] ?? $key;

    $cfg = $map[$key] ?? [
        'text' => 'Status tidak diketahui',
        'icon' => 'question',
        'class' => 'border-status-blokir-300 bg-white text-status-blokir-600',
    ];
@endphp

<span {{ $attributes->class(['badge', 'badge-lg' => $size === 'lg', $cfg['class']]) }}
      data-status="{{ $key }}">
    <x-ui.icon :name="$cfg['icon']" :class="$size === 'lg' ? 'h-4 w-4' : 'h-3.5 w-3.5'" />
    <span>{{ $label ?? $cfg['text'] }}</span>
</span>
