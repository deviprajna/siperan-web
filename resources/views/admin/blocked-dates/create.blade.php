{{-- Tambah tanggal blokir. Data: $rooms (aktif). Simpan: POST admin.blocked-dates.store. --}}
<x-app-layout>
    <x-slot name="title">Tambah Tanggal Blokir</x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-admin.page-header title="Tambah Tanggal Blokir" :back="route('admin.blocked-dates.index')" back-label="Kembali ke Daftar Tanggal Blokir" />

        <x-admin.form :action="route('admin.blocked-dates.store')" :cancel="route('admin.blocked-dates.index')">
            @include('admin.blocked-dates._form', ['blockedDate' => null])
        </x-admin.form>
    </div>
</x-app-layout>
