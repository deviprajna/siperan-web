{{-- Tambah jadwal. Data: $rooms (aktif). Simpan: POST admin.class-schedules.store. --}}
<x-app-layout>
    <x-slot name="title">Tambah Jadwal Pelajaran</x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-admin.page-header title="Tambah Jadwal Pelajaran" :back="route('admin.class-schedules.index')" back-label="Kembali ke Daftar Jadwal" />

        <x-admin.form :action="route('admin.class-schedules.store')" :cancel="route('admin.class-schedules.index')">
            @include('admin.class-schedules._form', ['classSchedule' => null])
        </x-admin.form>
    </div>
</x-app-layout>
