{{-- Detail ruangan (admin.rooms.show). Data: $room (dengan classSchedules & blockedDates). --}}
@extends('layouts.admin')

@php
    $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat'];
    $dot = fn ($t) => str_replace(':', '.', substr((string) $t, 0, 5));
    $schedules = $room->classSchedules->sortBy([['day_of_week', 'asc'], ['start_time', 'asc']]);
    $blockedDates = $room->blockedDates->sortByDesc('start_date');
    $fmt = fn ($d) => $d->copy()->locale('id')->translatedFormat('j F Y');
@endphp

@section('title', $room->name)

@section('content')
<x-admin.page-header :title="$room->name" :subtitle="$room->code . ' · ' . $room->location" :back="route('admin.rooms.index')" back-label="Kembali ke daftar ruangan">
    <x-admin.active-pill :active="$room->is_active" class="!px-3 !py-1.5 !text-sm" />
    <x-ui.button variant="secondary" :href="route('admin.rooms.edit', $room)" icon="pencil">Ubah</x-ui.button>
</x-admin.page-header>

<div class="grid grid-cols-[minmax(0,1fr)] gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
    <div class="min-w-0 space-y-5">
        <x-ui.card class="overflow-hidden">
            @if ($room->photo)
                <img src="{{ asset('storage/' . $room->photo) }}" alt="Foto {{ $room->name }}" class="h-56 w-full bg-paper object-cover">
            @endif
            <div class="p-5">
                <h2 class="font-display text-lg font-bold">Informasi</h2>
                <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold text-ink-muted">Jenis</dt><dd class="font-semibold">{{ $room->type->label() }}</dd></div>
                    <div><dt class="text-xs font-semibold text-ink-muted">Kapasitas</dt><dd class="font-semibold">{{ $room->capacity }} orang</dd></div>
                    <div><dt class="text-xs font-semibold text-ink-muted">Lokasi</dt><dd class="font-semibold">{{ $room->location }}</dd></div>
                    <div><dt class="text-xs font-semibold text-ink-muted">Pendampingan guru</dt><dd class="font-semibold">{{ $room->type === \App\Enums\RoomType::Lab ? 'Wajib didampingi guru' : 'Tidak wajib' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold text-ink-muted">Deskripsi</dt><dd class="whitespace-pre-line break-words">{{ filled($room->description) ? $room->description : 'Tidak ada deskripsi.' }}</dd></div>
                </dl>
            </div>
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b-2 border-paper-line px-5 py-3">
                <h2 class="font-display text-lg font-bold">Jadwal pelajaran ({{ $schedules->count() }})</h2>
                <a href="{{ route('admin.class-schedules.index', ['room_id' => $room->id]) }}" class="text-sm font-semibold text-brand-700 underline-offset-4 hover:underline">Kelola jadwal</a>
            </header>
            @if ($schedules->isEmpty())
                <p class="px-5 py-6 text-sm text-ink-muted">Belum ada jadwal pelajaran untuk ruangan ini.</p>
            @else
                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Jadwal pelajaran">
                    <table class="tbl min-w-[40rem]">
                        <thead><tr><th scope="col">Hari</th><th scope="col">Jam</th><th scope="col">Kelas</th><th scope="col">Mata pelajaran</th><th scope="col">Guru</th><th scope="col">Tahun ajaran</th></tr></thead>
                        <tbody>
                            @foreach ($schedules as $s)
                                <tr><td class="font-semibold">{{ $days[$s->day_of_week] ?? '—' }}</td><td class="whitespace-nowrap tabular-nums">{{ $dot($s->start_time) }}–{{ $dot($s->end_time) }}</td>
                                    <td>{{ $s->class_name }}</td><td>{{ $s->subject }}</td><td>{{ $s->teacher }}</td><td class="whitespace-nowrap">{{ $s->academic_year }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b-2 border-paper-line px-5 py-3">
                <h2 class="font-display text-lg font-bold">Tanggal blokir khusus ruangan ini ({{ $blockedDates->count() }})</h2>
                <a href="{{ route('admin.blocked-dates.index') }}" class="text-sm font-semibold text-brand-700 underline-offset-4 hover:underline">Semua tanggal blokir</a>
            </header>
            @if ($blockedDates->isEmpty())
                <p class="px-5 py-6 text-sm text-ink-muted">Belum ada tanggal blokir khusus untuk ruangan ini.</p>
            @else
                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tanggal blokir">
                    <table class="tbl min-w-[32rem]">
                        <thead><tr><th scope="col">Mulai</th><th scope="col">Selesai</th><th scope="col">Alasan</th></tr></thead>
                        <tbody>
                            @foreach ($blockedDates as $bd)
                                <tr><td class="whitespace-nowrap">{{ $fmt($bd->start_date) }}</td><td class="whitespace-nowrap">{{ $fmt($bd->end_date) }}</td><td class="break-words">{{ $bd->reason }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p class="border-t-2 border-paper-line bg-paper/60 px-5 py-3 text-xs text-ink-soft">Blokir untuk "Semua Ruangan" juga berlaku di sini, tetapi tidak tercantum dalam tabel ini.</p>
        </x-ui.card>
    </div>

    <aside class="space-y-4">
        <x-admin.deactivate-note item="ruangan ini" />
        <x-ui.card class="p-4">
            <x-admin.row-actions class="!ml-0 !w-auto" name="ruangan" :id="$room->id" :label="$room->name"
                                 :edit="route('admin.rooms.edit', $room)" :destroy="route('admin.rooms.destroy', $room)">
                @include('admin.rooms._delete-note')
            </x-admin.row-actions>
        </x-ui.card>
    </aside>
</div>
@endsection
