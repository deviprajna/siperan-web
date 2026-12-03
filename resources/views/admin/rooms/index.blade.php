{{-- Daftar ruangan (admin.rooms.index). Data: $rooms (paginator). Filter: ?search=, ?type= (RoomType). --}}
@extends('layouts.admin')

@php
    $search = is_string(request('search')) ? request('search') : '';
    $type = is_string(request('type')) ? request('type') : '';
    $filtered = $search !== '' || $type !== '';
@endphp

@section('title', 'Ruangan')

@section('content')
<x-admin.page-header title="Ruangan" :subtitle="$rooms->total() . ' ruangan ' . ($filtered ? 'sesuai filter' : 'terdaftar') . '. Kelola ruangan yang bisa dipinjam.'">
    <x-ui.button :href="route('admin.rooms.create')" icon="plus">Tambah ruangan</x-ui.button>
</x-admin.page-header>

<x-admin.deactivate-note item="ruangan" class="mb-5" />

<form method="GET" action="{{ route('admin.rooms.index') }}" class="card mb-5 grid gap-4 p-4 sm:grid-cols-[1fr_14rem_auto] sm:items-end" role="search" aria-label="Cari ruangan">
    <div>
        <label for="f-search" class="field-label">Cari nama atau kode</label>
        <input id="f-search" type="search" name="search" value="{{ $search }}" class="input" placeholder="Contoh: Aula">
    </div>
    <div>
        <label for="f-type" class="field-label">Jenis ruangan</label>
        <select id="f-type" name="type" class="input pr-10">
            <option value="">Semua jenis</option>
            @foreach (\App\Enums\RoomType::cases() as $t)
                <option value="{{ $t->value }}" @selected($type === $t->value)>{{ $t->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex gap-3">
        @if ($filtered)<x-ui.button variant="secondary" :href="route('admin.rooms.index')" icon="arrow-path">Atur ulang</x-ui.button>@endif
        <x-ui.button icon="sliders">Terapkan</x-ui.button>
    </div>
</form>

@if ($rooms->isEmpty())
    @include('admin._empty', ['title' => $filtered ? 'Tidak ada ruangan yang cocok' : 'Belum ada ruangan', 'filtered' => $filtered])
@else
    <x-ui.card class="overflow-hidden">
        <p class="border-b-2 border-paper-line px-4 py-2 text-xs text-ink-muted lg:hidden">Geser tabel ke samping untuk melihat semua kolom.</p>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel ruangan">
            <table class="tbl min-w-[56rem]">
                <thead><tr><th scope="col">Kode</th><th scope="col">Ruangan</th><th scope="col">Jenis</th><th scope="col" class="text-right">Kapasitas</th><th scope="col">Status</th><th scope="col" class="text-right">Tindakan</th></tr></thead>
                <tbody>
                    @foreach ($rooms as $room)
                        <tr @class(['opacity-70' => ! $room->is_active])>
                            <td><span class="floor-chip whitespace-nowrap text-sm font-bold">{{ $room->code }}</span></td>
                            <td><a href="{{ route('admin.rooms.show', $room) }}" class="font-semibold text-ink underline-offset-4 hover:text-brand-700 hover:underline">{{ $room->name }}</a>
                                <p class="text-xs text-ink-muted">{{ $room->location }}</p></td>
                            <td>{{ $room->type->label() }}@if ($room->type === \App\Enums\RoomType::Lab)<p class="text-xs font-semibold text-brand-700">Wajib didampingi guru</p>@endif</td>
                            <td class="text-right tabular-nums">{{ $room->capacity }}</td>
                            <td><x-admin.active-pill :active="$room->is_active" /></td>
                            <td>
                                <x-admin.row-actions name="ruangan" :id="$room->id" :label="$room->name"
                                                     :show="route('admin.rooms.show', $room)" :edit="route('admin.rooms.edit', $room)" :destroy="route('admin.rooms.destroy', $room)">
                                    @include('admin.rooms._delete-note')
                                </x-admin.row-actions>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
    <x-pagination :paginator="$rooms" class="mt-5" />
@endif
@endsection
