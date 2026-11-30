{{-- Edit jadwal. Data: $classSchedule, $rooms (aktif). Simpan: PUT admin.class-schedules.update. --}}
<x-app-layout>
    <x-slot name="title">Edit Jadwal Pelajaran</x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-admin.page-header title="Edit Jadwal Pelajaran" :description="$classSchedule->subject . ' · ' . $classSchedule->class_name"
                             :back="route('admin.class-schedules.index')" back-label="Kembali ke Daftar Jadwal" />

        <x-admin.form :action="route('admin.class-schedules.update', $classSchedule)" method="PUT" submit="Simpan Perubahan"
                      :cancel="route('admin.class-schedules.index')">
            @include('admin.class-schedules._form')
        </x-admin.form>
    </div>
</x-app-layout>
