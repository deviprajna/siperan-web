{{-- Daftar tanggal blokir (admin.blocked-dates.index). Data: $blockedDates (paginator), $rooms (aktif). Filter: ?room_id=. --}}
@extends('layouts.admin')

@php
    $fmt = fn ($d) => $d->copy()->locale('id')->translatedFormat('j F Y');
    $roomId = is_string(request('room_id')) ? request('room_id') : '';
    $filtered = $roomId !== '';
    $roomOptions = $rooms->mapWithKeys(fn ($r) => [$r->id => "{$r->name} ({$r->code})"]);
    if ($filtered && ! $roomOptions->has($roomId)) {
        $roomOptions->put($roomId, ($blockedDates->first()?->room?->name ?? 'Ruangan terpilih') . ' (nonaktif)');
    }
@endphp

@section('title', 'Tanggal blokir')

@section('content')
<x-admin.page-header title="Tanggal blokir" :subtitle="$blockedDates->total() . ' tanggal blokir ' . ($filtered ? 'sesuai filter' : 'terdaftar') . '. Ruangan tampil Tidak Tersedia pada tanggal ini.'">
    <x-ui.button :href="route('admin.blocked-dates.create')" icon="plus">Tambah tanggal blokir</x-ui.button>
</x-admin.page-header>

<form method="GET" action="{{ route('admin.blocked-dates.index') }}" class="card mb-5 grid gap-4 p-4 sm:grid-cols-[1fr_auto] sm:items-end" role="search" aria-label="Saring tanggal blokir">
    <div>
        <label for="f-room" class="field-label">Ruangan</label>
        <select id="f-room" name="room_id" class="input pr-10" aria-describedby="f-room-hint">
            <option value="">Tampilkan semua data</option>
            @foreach ($roomOptions as $id => $label)<option value="{{ $id }}" @selected($roomId === (string) $id)>{{ $label }}</option>@endforeach
        </select>
        <p id="f-room-hint" class="field-hint">Jika memilih satu ruangan, blokir yang berlaku untuk semua ruangan tidak ikut tampil.</p>
    </div>
    <div class="flex gap-3 sm:mb-6">
        @if ($filtered)<x-ui.button variant="secondary" :href="route('admin.blocked-dates.index')" icon="arrow-path">Atur ulang</x-ui.button>@endif
        <x-ui.button icon="sliders">Terapkan</x-ui.button>
    </div>
</form>

@if ($blockedDates->isEmpty())
    @include('admin._empty', ['title' => $filtered ? 'Tidak ada tanggal blokir yang cocok' : 'Belum ada tanggal blokir', 'filtered' => $filtered])
@else
    <x-ui.card class="overflow-hidden">
        <p class="border-b-2 border-paper-line px-4 py-2 text-xs text-ink-muted lg:hidden">Geser tabel ke samping untuk melihat semua kolom.</p>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel tanggal blokir">
            <table class="tbl min-w-[50rem]">
                <thead><tr><th scope="col">Ruangan</th><th scope="col">Mulai</th><th scope="col">Selesai</th><th scope="col">Alasan</th><th scope="col" class="text-right">Tindakan</th></tr></thead>
                <tbody>
                    @foreach ($blockedDates as $bd)
                        @php
                            $roomName = $bd->room_id === null ? 'Semua Ruangan' : ($bd->room?->name ?? '—');
                            $period = $fmt($bd->start_date) === $fmt($bd->end_date) ? $fmt($bd->start_date) : $fmt($bd->start_date) . ' – ' . $fmt($bd->end_date);
                        @endphp
                        <tr>
                            <td>@if ($bd->room_id === null)<span class="badge border-status-blokir-300 bg-status-blokir-100 text-status-blokir-700"><x-ui.icon name="no-symbol" class="h-3.5 w-3.5" /> Semua Ruangan</span>@else<span class="font-semibold">{{ $roomName }}</span>@endif</td>
                            <td class="whitespace-nowrap">{{ $fmt($bd->start_date) }}</td>
                            <td class="whitespace-nowrap">{{ $fmt($bd->end_date) }}</td>
                            <td class="max-w-[18rem] break-words">{{ $bd->reason }}</td>
                            <td><x-admin.row-actions name="tanggal blokir" :id="$bd->id" :label="$roomName . ', ' . $period"
                                                     :edit="route('admin.blocked-dates.edit', $bd)" :destroy="route('admin.blocked-dates.destroy', $bd)" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
    <x-pagination :paginator="$blockedDates" class="mt-5" />
@endif
@endsection
