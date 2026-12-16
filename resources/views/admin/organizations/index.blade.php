{{-- Daftar organisasi (admin.organizations.index). Data: $organizations (paginator, dengan advisor & members_count). Filter: ?search=, ?type=. --}}
@extends('layouts.admin')

@php
    $search = is_string(request('search')) ? request('search') : '';
    $type = is_string(request('type')) ? request('type') : '';
    $filtered = $search !== '' || $type !== '';
@endphp

@section('title', 'Organisasi')

@section('content')
<x-admin.page-header title="Organisasi" :subtitle="$organizations->total() . ' organisasi ' . ($filtered ? 'sesuai filter' : 'terdaftar') . '. Pengurus aktif dapat mengajukan atas nama organisasinya.'">
    <x-ui.button :href="route('admin.organizations.create')" icon="plus">Tambah organisasi</x-ui.button>
</x-admin.page-header>

<x-admin.deactivate-note item="organisasi" class="mb-5" />

<form method="GET" action="{{ route('admin.organizations.index') }}" class="card mb-5 grid gap-4 p-4 sm:grid-cols-[1fr_14rem_auto] sm:items-end" role="search" aria-label="Cari organisasi">
    <div>
        <label for="f-search" class="field-label">Cari nama organisasi</label>
        <input id="f-search" type="search" name="search" value="{{ $search }}" class="input" placeholder="Contoh: OSIS">
    </div>
    <div>
        <label for="f-type" class="field-label">Jenis organisasi</label>
        <select id="f-type" name="type" class="input pr-10">
            <option value="">Semua jenis</option>
            @foreach (\App\Enums\OrganizationType::cases() as $t)<option value="{{ $t->value }}" @selected($type === $t->value)>{{ $t->label() }}</option>@endforeach
        </select>
    </div>
    <div class="flex gap-3">
        @if ($filtered)<x-ui.button variant="secondary" :href="route('admin.organizations.index')" icon="arrow-path">Atur ulang</x-ui.button>@endif
        <x-ui.button icon="sliders">Terapkan</x-ui.button>
    </div>
</form>

@if ($organizations->isEmpty())
    @include('admin._empty', ['title' => $filtered ? 'Tidak ada organisasi yang cocok' : 'Belum ada organisasi', 'filtered' => $filtered])
@else
    <x-ui.card class="overflow-hidden">
        <p class="border-b-2 border-paper-line px-4 py-2 text-xs text-ink-muted lg:hidden">Geser tabel ke samping untuk melihat semua kolom.</p>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel organisasi">
            <table class="tbl min-w-[52rem]">
                <thead><tr><th scope="col">Organisasi</th><th scope="col">Pembina</th><th scope="col" class="text-right">Anggota</th><th scope="col">Status</th><th scope="col" class="text-right">Tindakan</th></tr></thead>
                <tbody>
                    @foreach ($organizations as $org)
                        <tr @class(['opacity-70' => ! $org->is_active])>
                            <td><a href="{{ route('admin.organizations.show', $org) }}" class="font-semibold text-ink underline-offset-4 hover:text-brand-700 hover:underline">{{ $org->name }}</a>
                                <p class="text-xs text-ink-muted">{{ $org->type->label() }}</p></td>
                            <td>{{ $org->advisor?->name ?? 'Belum ada pembina' }}</td>
                            <td class="text-right tabular-nums">{{ $org->members_count }}</td>
                            <td><x-admin.active-pill :active="$org->is_active" /></td>
                            <td><x-admin.row-actions name="organisasi" :id="$org->id" :label="$org->name"
                                                     :show="route('admin.organizations.show', $org)" :edit="route('admin.organizations.edit', $org)" :destroy="route('admin.organizations.destroy', $org)">
                                    @include('admin.organizations._delete-note')
                                </x-admin.row-actions></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
    <x-pagination :paginator="$organizations" class="mt-5" />
@endif
@endsection
