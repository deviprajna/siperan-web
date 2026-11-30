{{-- Edit ruangan. Data: $room. Simpan: PUT admin.rooms.update. --}}
<x-app-layout>
    <x-slot name="title">Edit Ruangan</x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-admin.page-header title="Edit Ruangan" :description="$room->name" :back="route('admin.rooms.index')" back-label="Kembali ke Daftar Ruangan" />

        <x-admin.form :action="route('admin.rooms.update', $room)" method="PUT" submit="Simpan Perubahan"
                      :cancel="route('admin.rooms.index')" enctype="multipart/form-data">
            @include('admin.rooms._form')
        </x-admin.form>
    </div>
</x-app-layout>
