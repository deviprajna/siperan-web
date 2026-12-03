{{-- Detail pengguna (admin.users.show). Data: $user (dengan organizationMemberships.organization & bookings). --}}
@extends('layouts.admin')

@php
    $fmt = fn ($d) => $d?->copy()->locale('id')->translatedFormat('j F Y');
    $dot = fn ($t) => str_replace(':', '.', substr((string) $t, 0, 5));
    $memberships = $user->organizationMemberships->sortByDesc('period_start');
    $bookings = $user->bookings->sortByDesc('booking_date');
    $isMe = $user->is(auth()->user());
@endphp

@section('title', $user->name)

@section('content')
<x-admin.page-header :title="$user->name" :subtitle="$user->email" :back="route('admin.users.index')" back-label="Kembali ke daftar pengguna">
    <x-ui.role-badge :role="$user->role" class="!px-3 !py-1.5 !text-sm" />
    <x-admin.active-pill :active="$user->is_active" class="!px-3 !py-1.5 !text-sm" />
    <x-ui.button variant="secondary" :href="route('admin.users.edit', $user)" icon="pencil">Ubah</x-ui.button>
</x-admin.page-header>

<div class="grid grid-cols-[minmax(0,1fr)] gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
    <div class="min-w-0 space-y-5">
        <x-ui.card class="p-5">
            <h2 class="font-display text-lg font-bold">Informasi akun</h2>
            <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-3">
                <div><dt class="text-xs font-semibold text-ink-muted">ID Pengguna</dt><dd class="font-semibold">{{ $user->id }}</dd></div>
                <div><dt class="text-xs font-semibold text-ink-muted">NIS/NIP</dt><dd class="font-semibold">{{ $user->identity_number ?: '—' }}</dd></div>
                <div><dt class="text-xs font-semibold text-ink-muted">Telepon</dt><dd class="font-semibold">{{ $user->phone ?: '—' }}</dd></div>
                <div class="sm:col-span-3"><dt class="text-xs font-semibold text-ink-muted">Status masuk</dt><dd class="font-semibold">{{ $user->is_active ? 'Bisa masuk' : 'Tidak bisa masuk (403)' }}</dd></div>
            </dl>
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <h2 class="border-b-2 border-paper-line px-5 py-3 font-display text-lg font-bold">Keanggotaan organisasi ({{ $memberships->count() }})</h2>
            @if ($memberships->isEmpty())
                <p class="px-5 py-6 text-sm text-ink-muted">Belum menjadi anggota organisasi.</p>
            @else
                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Keanggotaan organisasi">
                    <table class="tbl min-w-[36rem]">
                        <thead><tr><th scope="col">Organisasi</th><th scope="col">Jabatan</th><th scope="col">Periode</th><th scope="col">Status</th></tr></thead>
                        <tbody>
                            @foreach ($memberships as $m)
                                <tr><td class="font-semibold">{{ $m->organization?->name ?? '—' }}</td><td>{{ $m->position->label() }}</td>
                                    <td class="whitespace-nowrap">{{ $fmt($m->period_start) }} – {{ $m->period_end ? $fmt($m->period_end) : 'belum ditentukan' }}</td>
                                    <td><x-admin.active-pill :active="$m->is_active" /></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <h2 class="border-b-2 border-paper-line px-5 py-3 font-display text-lg font-bold">Riwayat peminjaman ({{ $bookings->count() }})</h2>
            @if ($bookings->isEmpty())
                <p class="px-5 py-6 text-sm text-ink-muted">Belum ada riwayat peminjaman.</p>
            @else
                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Riwayat peminjaman">
                    <table class="tbl min-w-[36rem]">
                        <thead><tr><th scope="col">Kegiatan</th><th scope="col">Tanggal</th><th scope="col">Jam</th><th scope="col">Status</th></tr></thead>
                        <tbody>
                            @foreach ($bookings as $b)
                                <tr><td class="break-words font-semibold">{{ $b->event_name }}</td><td class="whitespace-nowrap">{{ $fmt($b->booking_date) }}</td>
                                    <td class="whitespace-nowrap tabular-nums">{{ $dot($b->start_time) }}–{{ $dot($b->end_time) }}</td>
                                    <td><x-ui.booking-status-badge :status="$b->status" /></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    </div>

    <aside class="space-y-4">
        @if ($bookings->isNotEmpty())
            <x-admin.deactivate-note item="akun" />
        @endif
        <x-ui.card class="p-4">
            <x-admin.row-actions class="!ml-0 !w-auto" name="pengguna" :id="$user->id" :label="$user->name" :has-history="$bookings->isNotEmpty()"
                                 :edit="route('admin.users.edit', $user)" :destroy="$isMe ? null : route('admin.users.destroy', $user)">
                @include('admin.users._delete-note')
            </x-admin.row-actions>
            @if ($isMe)
                <p class="mt-2 text-xs text-ink-muted">Akun yang sedang kamu pakai tidak dapat dihapus dari sini.</p>
            @endif
        </x-ui.card>
    </aside>
</div>
@endsection
