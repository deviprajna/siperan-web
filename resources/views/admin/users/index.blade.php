{{-- Daftar pengguna (admin.users.index). Data: $users (paginator). Filter: ?search=, ?role= (UserRole). --}}
@extends('layouts.admin')

@php
    $search = is_string(request('search')) ? request('search') : '';
    $role = is_string(request('role')) ? request('role') : '';
    $filtered = $search !== '' || $role !== '';
    $me = auth()->user();
@endphp

@section('title', 'Pengguna')

@section('content')
<x-admin.page-header title="Pengguna" :subtitle="$users->total() . ' pengguna ' . ($filtered ? 'sesuai filter' : 'terdaftar') . '. Akun dibuat oleh Admin; tidak ada pendaftaran mandiri.'">
    <x-ui.button :href="route('admin.users.create')" icon="plus">Tambah pengguna</x-ui.button>
</x-admin.page-header>

<x-admin.deactivate-note item="akun" class="mb-5" />

<form method="GET" action="{{ route('admin.users.index') }}" class="card mb-5 grid gap-4 p-4 sm:grid-cols-[1fr_14rem_auto] sm:items-end" role="search" aria-label="Cari pengguna">
    <div>
        <label for="f-search" class="field-label">Cari nama, email, atau NIS/NIP</label>
        <input id="f-search" type="search" name="search" value="{{ $search }}" class="input">
    </div>
    <div>
        <label for="f-role" class="field-label">Peran</label>
        <select id="f-role" name="role" class="input pr-10">
            <option value="">Semua peran</option>
            @foreach (\App\Enums\UserRole::cases() as $r)<option value="{{ $r->value }}" @selected($role === $r->value)>{{ $r->label() }}</option>@endforeach
        </select>
    </div>
    <div class="flex gap-3">
        @if ($filtered)<x-ui.button variant="secondary" :href="route('admin.users.index')" icon="arrow-path">Atur ulang</x-ui.button>@endif
        <x-ui.button icon="sliders">Terapkan</x-ui.button>
    </div>
</form>

@if ($users->isEmpty())
    @include('admin._empty', ['title' => $filtered ? 'Tidak ada pengguna yang cocok' : 'Belum ada pengguna', 'filtered' => $filtered])
@else
    <x-ui.card class="overflow-hidden">
        <p class="border-b-2 border-paper-line px-4 py-2 text-xs text-ink-muted lg:hidden">Geser tabel ke samping untuk melihat semua kolom.</p>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel pengguna">
            <table class="tbl min-w-[56rem]">
                <thead><tr><th scope="col">Pengguna</th><th scope="col">NIS/NIP</th><th scope="col">Peran</th><th scope="col">Status</th><th scope="col" class="text-right">Tindakan</th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr @class(['opacity-70' => ! $user->is_active])>
                            <td><a href="{{ route('admin.users.show', $user) }}" class="font-semibold text-ink underline-offset-4 hover:text-brand-700 hover:underline">{{ $user->name }}</a>
                                @if ($user->is($me))<span class="text-xs font-semibold text-ink-muted">(akunmu)</span>@endif
                                <p class="break-all text-xs text-ink-muted">{{ $user->email }} · ID Pengguna: {{ $user->id }}</p></td>
                            <td>{{ $user->identity_number ?: '—' }}</td>
                            <td><x-ui.role-badge :role="$user->role" /></td>
                            <td><x-admin.active-pill :active="$user->is_active" />@unless ($user->is_active)<p class="mt-1 text-xs text-ink-muted">Tidak bisa masuk (403)</p>@endunless</td>
                            <td><x-admin.row-actions name="pengguna" :id="$user->id" :label="$user->name"
                                                     :show="route('admin.users.show', $user)" :edit="route('admin.users.edit', $user)"
                                                     :destroy="$user->is($me) ? null : route('admin.users.destroy', $user)">
                                    @include('admin.users._delete-note')
                                </x-admin.row-actions></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
    <x-pagination :paginator="$users" class="mt-5" />
@endif
@endsection
