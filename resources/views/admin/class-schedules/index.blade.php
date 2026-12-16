{{-- Daftar jadwal pelajaran (admin.class-schedules.index). Data: $schedules (paginator), $rooms (aktif). Filter: ?room_id=, ?day= (1–5). --}}
@extends('layouts.admin')

@php
    $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat'];
    $dot = fn ($t) => str_replace(':', '.', substr((string) $t, 0, 5));
    $roomId = is_string(request('room_id')) ? request('room_id') : '';
    $day = is_string(request('day')) ? request('day') : '';
    $filtered = $roomId !== '' || $day !== '';
    $roomOptions = $rooms->mapWithKeys(fn ($r) => [$r->id => "{$r->name} ({$r->code})"]);
    // Filter dari halaman detail bisa menunjuk ruangan nonaktif yang tidak ada di $rooms
    if ($roomId !== '' && ! $roomOptions->has($roomId)) {
        $roomOptions->put($roomId, ($schedules->first()?->room?->name ?? 'Ruangan terpilih') . ' (nonaktif)');
    }
@endphp

@section('title', 'Jadwal pelajaran')

@section('content')
<x-admin.page-header title="Jadwal pelajaran" :subtitle="$schedules->total() . ' jadwal ' . ($filtered ? 'sesuai filter' : 'terdaftar') . '. Jadwal tetap membuat ruangan tampil Terisi Jadwal di peta.'">
    <x-ui.button :href="route('admin.class-schedules.create')" icon="plus">Tambah jadwal</x-ui.button>
</x-admin.page-header>

<form method="GET" action="{{ route('admin.class-schedules.index') }}" class="card mb-5 grid gap-4 p-4 sm:grid-cols-[1fr_12rem_auto] sm:items-end" role="search" aria-label="Saring jadwal">
    <div>
        <label for="f-room" class="field-label">Ruangan</label>
        <select id="f-room" name="room_id" class="input pr-10">
            <option value="">Semua ruangan</option>
            @foreach ($roomOptions as $id => $label)<option value="{{ $id }}" @selected($roomId === (string) $id)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div>
        <label for="f-day" class="field-label">Hari</label>
        <select id="f-day" name="day" class="input pr-10">
            <option value="">Semua hari</option>
            @foreach ($days as $n => $label)<option value="{{ $n }}" @selected($day === (string) $n)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div class="flex gap-3">
        @if ($filtered)<x-ui.button variant="secondary" :href="route('admin.class-schedules.index')" icon="arrow-path">Atur ulang</x-ui.button>@endif
        <x-ui.button icon="sliders">Terapkan</x-ui.button>
    </div>
</form>

@if ($schedules->isEmpty())
    @include('admin._empty', ['title' => $filtered ? 'Tidak ada jadwal yang cocok' : 'Belum ada jadwal pelajaran', 'filtered' => $filtered])
@else
    <x-ui.card class="overflow-hidden">
        <p class="border-b-2 border-paper-line px-4 py-2 text-xs text-ink-muted lg:hidden">Geser tabel ke samping untuk melihat semua kolom.</p>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel jadwal pelajaran">
            <table class="tbl min-w-[56rem]">
                <thead><tr><th scope="col">Hari & jam</th><th scope="col">Ruangan</th><th scope="col">Kelas & mata pelajaran</th><th scope="col">Guru</th><th scope="col">Tahun ajaran</th><th scope="col" class="text-right">Tindakan</th></tr></thead>
                <tbody>
                    @foreach ($schedules as $s)
                        @php $summary = "{$s->subject}, {$s->class_name}, " . ($days[$s->day_of_week] ?? '') . ' ' . $dot($s->start_time) . '–' . $dot($s->end_time); @endphp
                        <tr>
                            <td class="whitespace-nowrap"><p class="font-semibold">{{ $days[$s->day_of_week] ?? '—' }}</p><p class="text-xs tabular-nums text-ink-muted">{{ $dot($s->start_time) }}–{{ $dot($s->end_time) }}</p></td>
                            <td>{{ $s->room?->name ?? '—' }}</td>
                            <td><p class="font-semibold">{{ $s->subject }}</p><p class="text-xs text-ink-muted">{{ $s->class_name }}</p></td>
                            <td>{{ $s->teacher }}</td>
                            <td class="whitespace-nowrap">{{ $s->academic_year }}</td>
                            <td><x-admin.row-actions name="jadwal" :id="$s->id" :label="$summary"
                                                     :edit="route('admin.class-schedules.edit', $s)" :destroy="route('admin.class-schedules.destroy', $s)" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
    <x-pagination :paginator="$schedules" class="mt-5" />
@endif
@endsection
