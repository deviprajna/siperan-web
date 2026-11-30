{{-- Edit pengguna. Data: $user. Simpan: PUT admin.users.update. --}}
<x-app-layout>
    <x-slot name="title">Edit Pengguna</x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-admin.page-header title="Edit Pengguna" :description="$user->name" :back="route('admin.users.index')" back-label="Kembali ke Daftar Pengguna" />

        @if ($user->is(auth()->user()))
            <div role="note" class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <span class="font-semibold">Ini akunmu sendiri.</span>
                Jika kamu mengganti peran atau menonaktifkan akun ini, kamu akan kehilangan akses ke halaman admin.
            </div>
        @endif

        <x-admin.form :action="route('admin.users.update', $user)" method="PUT" submit="Simpan Perubahan" :cancel="route('admin.users.index')">
            @include('admin.users._form')
        </x-admin.form>
    </div>
</x-app-layout>
