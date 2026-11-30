{{-- Tambah organisasi. Data: $advisors (guru aktif). Simpan: POST admin.organizations.store. --}}
<x-app-layout>
    <x-slot name="title">Tambah Organisasi</x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-admin.page-header title="Tambah Organisasi" description="Anggota ditambahkan dari halaman detail setelah organisasi disimpan."
                             :back="route('admin.organizations.index')" back-label="Kembali ke Daftar Organisasi" />

        <x-admin.form :action="route('admin.organizations.store')" :cancel="route('admin.organizations.index')">
            @include('admin.organizations._form', ['organization' => null])
        </x-admin.form>
    </div>
</x-app-layout>
