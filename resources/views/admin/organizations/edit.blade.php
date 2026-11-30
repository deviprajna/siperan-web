{{-- Edit organisasi. Data: $organization, $advisors (guru aktif). Simpan: PUT admin.organizations.update. --}}
<x-app-layout>
    <x-slot name="title">Edit Organisasi</x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-admin.page-header title="Edit Organisasi" :description="$organization->name"
                             :back="route('admin.organizations.index')" back-label="Kembali ke Daftar Organisasi" />

        <x-admin.form :action="route('admin.organizations.update', $organization)" method="PUT" submit="Simpan Perubahan"
                      :cancel="route('admin.organizations.index')">
            @include('admin.organizations._form')
        </x-admin.form>
    </div>
</x-app-layout>
