{{-- Tambah ruangan. Simpan: POST admin.rooms.store. --}}
<x-app-layout>
    <x-slot name="title">Tambah Ruangan</x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-admin.page-header title="Tambah Ruangan" :back="route('admin.rooms.index')" back-label="Kembali ke Daftar Ruangan" />

        <x-admin.form :action="route('admin.rooms.store')" :cancel="route('admin.rooms.index')" enctype="multipart/form-data">
            @include('admin.rooms._form', ['room' => null])
        </x-admin.form>
    </div>
</x-app-layout>
