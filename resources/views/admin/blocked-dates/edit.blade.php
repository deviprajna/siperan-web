{{-- Edit tanggal blokir. Data: $blockedDate, $rooms (aktif). Simpan: PUT admin.blocked-dates.update. --}}
<x-app-layout>
    <x-slot name="title">Edit Tanggal Blokir</x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-admin.page-header title="Edit Tanggal Blokir" :description="$blockedDate->reason"
                             :back="route('admin.blocked-dates.index')" back-label="Kembali ke Daftar Tanggal Blokir" />

        <x-admin.form :action="route('admin.blocked-dates.update', $blockedDate)" method="PUT" submit="Simpan Perubahan"
                      :cancel="route('admin.blocked-dates.index')">
            @include('admin.blocked-dates._form')
        </x-admin.form>
    </div>
</x-app-layout>
