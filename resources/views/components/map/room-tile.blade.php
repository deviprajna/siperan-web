{{--
    Ubin ruangan di panel gedung.
    $room (dari MonitoringController, dikelompokkan di monitoring/partials/map-page):
        id, code, name, type, type_label, capacity, status (green|red|yellow|gray), status_label, status_note, matches
    - matches (status server "green") → menyala; tombol "Isi Pengajuan" bila pengguna boleh mengajukan (Policy server)
    - tidak cocok → pudar, aria-disabled, menampilkan keterangan status dari server
    Teks badge selalu tetap (Tersedia / Terisi Jadwal / Sudah Dipesan / Tidak Tersedia);
    label server (mis. "Jadwal KBM", "Menunggu") tampil sebagai keterangan di bawahnya.

    <x-map.room-tile :room="$room" :booking-url="$url" :calendar-url="$url" :can-submit="$canSubmit" />
--}}
@props(['room', 'bookingUrl' => null, 'calendarUrl' => null, 'canSubmit' => false])

@php
    $typeKey = (string) data_get($room, 'type');
    $matches = (bool) data_get($room, 'matches');
    $note = collect([data_get($room, 'status_label'), data_get($room, 'status_note')])->filter()->implode(' · ');
@endphp

<div @unless ($matches) aria-disabled="true" @endunless
     {{ $attributes->class(['room-tile', 'border-emerald-300 [--extrude:#6EE7B7]' => $matches, 'room-tile-off' => ! $matches]) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="font-display font-semibold leading-tight text-ink">
                {{ data_get($room, 'name') }}
                <span class="floor-chip ml-1 align-middle">{{ data_get($room, 'code') }}</span>
            </p>
            <p class="mt-0.5 flex items-center gap-1 text-xs text-ink-muted">
                <x-ui.icon name="users" class="h-3.5 w-3.5" />
                {{ data_get($room, 'type_label') }}, {{ data_get($room, 'capacity') }} orang
            </p>
        </div>
        @if ($matches && $canSubmit && $bookingUrl)
            <x-ui.button size="sm" :href="$bookingUrl" class="shrink-0 px-3">Isi Pengajuan<span class="sr-only"> untuk {{ data_get($room, 'name') }}</span></x-ui.button>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-1.5">
        <x-ui.room-status-badge :status="data_get($room, 'status')" />
        @if ($typeKey === 'lab')
            <span class="badge border-brand-200 bg-white text-brand-800">
                <x-ui.icon name="academic-cap" class="h-3.5 w-3.5" /> Didampingi guru
            </span>
        @endif
    </div>

    @if ($note !== '' && data_get($room, 'status_label') !== 'Tersedia')
        <p class="text-xs font-medium text-ink-soft">{{ $note }}</p>
    @endif

    @if ($calendarUrl)
        <a href="{{ $calendarUrl }}" class="inline-flex items-center gap-1 self-start text-xs font-semibold text-brand-700 underline-offset-4 hover:underline">
            <x-ui.icon name="calendar" class="h-3.5 w-3.5" /> Lihat jadwal ruangan<span class="sr-only"> {{ data_get($room, 'name') }}</span></a>
    @endif
</div>
