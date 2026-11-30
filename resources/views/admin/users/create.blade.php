{{-- Tambah pengguna. Simpan: POST admin.users.store. --}}
<x-app-layout>
    <x-slot name="title">Tambah Pengguna</x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-admin.page-header title="Tambah Pengguna" :back="route('admin.users.index')" back-label="Kembali ke Daftar Pengguna" />

        <x-admin.form :action="route('admin.users.store')" :cancel="route('admin.users.index')">
            @include('admin.users._form', ['user' => null])
        </x-admin.form>
    </div>
</x-app-layout>
