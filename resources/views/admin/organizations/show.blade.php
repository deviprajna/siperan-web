{{--
    Detail organisasi + kelola anggota (admin.organizations.show). Data: $organization (dengan advisor & members.user).
    Tambah: POST admin.organizations.members.store (user_id, position, period_start, period_end).
    Hapus : DELETE admin.organizations.members.destroy {organization} {member}.
    $users (opsional dari controller): daftar pengguna untuk dropdown. BELUM TERHUBUNG → sementara isian ID Pengguna.
--}}
@extends('layouts.admin')

@php
    $fmt = fn ($d) => $d?->copy()->locale('id')->translatedFormat('j F Y');
    $members = $organization->members->sortBy([
        fn ($a, $b) => (int) $b->is_active <=> (int) $a->is_active,
        fn ($a, $b) => strcasecmp((string) $a->user?->name, (string) $b->user?->name),
    ]);
    $userOptions = isset($users) ? collect($users)->mapWithKeys(fn ($u) => [$u->id => $u->name . ($u->identity_number ? " ({$u->identity_number})" : '')]) : null;
    $oldUser = is_scalar(old('user_id')) ? (string) old('user_id') : '';
    $oldPosition = is_scalar(old('position')) ? (string) old('position') : '';
@endphp

@section('title', $organization->name)

@section('content')
<x-admin.page-header :title="$organization->name" :subtitle="$organization->type->label() . ' · Pembina: ' . ($organization->advisor?->name ?? 'belum ada')"
                     :back="route('admin.organizations.index')" back-label="Kembali ke daftar organisasi">
    <x-admin.active-pill :active="$organization->is_active" class="!px-3 !py-1.5 !text-sm" />
    <x-ui.button variant="secondary" :href="route('admin.organizations.edit', $organization)" icon="pencil">Ubah</x-ui.button>
</x-admin.page-header>

<div class="grid grid-cols-[minmax(0,1fr)] gap-5 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start">
    <section aria-labelledby="anggota-judul" class="min-w-0">
        <h2 id="anggota-judul" class="mb-1 font-display text-lg font-bold">Anggota <span class="text-ink-muted">({{ $members->count() }})</span></h2>
        <p class="mb-3 text-sm text-ink-soft">Data anggota tidak dapat diubah; jika salah, hapus lalu tambahkan lagi. Status Aktif tidak berubah otomatis saat periode berakhir, jadi periksa juga akhir periodenya.</p>
        <x-ui.card class="overflow-hidden">
            @if ($members->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-ink-muted">Belum ada anggota. Tambahkan lewat formulir di samping.</p>
            @else
                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel anggota">
                    <table class="tbl min-w-[36rem]">
                        <thead><tr><th scope="col">Nama</th><th scope="col">Jabatan</th><th scope="col">Periode</th><th scope="col">Status</th><th scope="col" class="text-right">Tindakan</th></tr></thead>
                        <tbody>
                            @foreach ($members as $m)
                                @php
                                    $modal = 'hapus-anggota-' . $m->id;
                                    $name = $m->user?->name ?? '—';
                                    $period = $fmt($m->period_start) . ' – ' . ($m->period_end ? $fmt($m->period_end) : 'belum ditentukan');
                                @endphp
                                <tr>
                                    <td><p class="font-semibold">{{ $name }}</p><p class="text-xs text-ink-muted">{{ $m->user?->identity_number ?: 'Tanpa NIS/NIP' }}</p></td>
                                    <td>{{ $m->position->label() }}</td>
                                    <td class="min-w-[8.5rem] text-sm">{{ $period }}</td>
                                    <td><x-admin.active-pill :active="$m->is_active" /></td>
                                    <td class="text-right">
                                        <x-ui.button variant="ghost" size="sm" type="button" icon="x-mark" class="!text-rose-700 hover:!bg-rose-50" x-data x-on:click="$dispatch('open-modal', '{{ $modal }}')">Hapus<span class="sr-only"> {{ $name }}</span></x-ui.button>
                                        <x-ui.modal :name="$modal" title="Hapus anggota?" max-width="md">
                                            <form id="form-{{ $modal }}" method="POST" action="{{ route('admin.organizations.members.destroy', [$organization, $m]) }}">@csrf @method('DELETE')</form>
                                            <p class="break-words text-left"><strong class="text-ink">{{ $name }}</strong> ({{ $m->position->label() }}, {{ $period }}) dihapus dari {{ $organization->name }}. Akun penggunanya tetap ada.</p>
                                            <x-slot:footer>
                                                <x-ui.button variant="secondary" type="button" x-on:click="$dispatch('close-modal', '{{ $modal }}')">Batal</x-ui.button>
                                                <x-ui.button variant="danger" form="form-{{ $modal }}" icon="x-mark">Ya, hapus</x-ui.button>
                                            </x-slot:footer>
                                        </x-ui.modal>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    </section>

    <aside class="space-y-4">
        <form method="POST" action="{{ route('admin.organizations.members.store', $organization) }}" class="card space-y-4 p-5" aria-labelledby="tambah-judul"
              x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
            @csrf
            <h2 id="tambah-judul" class="font-display text-lg font-bold">Tambah anggota</h2>
            @if ($userOptions !== null)
                <x-ui.select name="user_id" label="Pengguna" required>
                    <option value="">Pilih pengguna</option>
                    @foreach ($userOptions as $id => $label)<option value="{{ $id }}" @selected($oldUser === (string) $id)>{{ $label }}</option>@endforeach
                </x-ui.select>
            @else
                <div>
                    <x-ui.field name="user_id" type="number" label="ID Pengguna" required min="1" inputmode="numeric" autocomplete="off"
                                hint="Bukan NIS/NIP. Pastikan ID milik orang yang benar, lalu periksa namanya di tabel setelah disimpan." />
                    <a href="{{ route('admin.users.index') }}" target="_blank" rel="noopener" class="mt-1 inline-block text-sm font-semibold text-brand-700 underline-offset-4 hover:underline">Cari ID di halaman Pengguna (tab baru)</a>
                </div>
            @endif
            <x-ui.select name="position" label="Jabatan" required hint="Semua jabatan selain Anggota termasuk pengurus.">
                <option value="">Pilih jabatan</option>
                @foreach (\App\Enums\OrganizationPosition::cases() as $p)<option value="{{ $p->value }}" @selected($oldPosition === $p->value)>{{ $p->label() }}</option>@endforeach
            </x-ui.select>
            <x-ui.field name="period_start" type="date" label="Awal periode" required hint="Pengguna yang sama tidak boleh punya awal periode yang sama di organisasi ini." />
            <x-ui.field name="period_end" type="date" label="Akhir periode" optional hint="Kosongkan jika belum ditentukan." />
            <x-ui.button block icon="plus" x-bind:disabled="submitting">Tambah anggota</x-ui.button>
        </form>
        <x-admin.deactivate-note item="organisasi" />
    </aside>
</div>
@endsection
