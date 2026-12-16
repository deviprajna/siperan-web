{{--
    Pengingat: data yang sudah punya riwayat pengajuan tidak dihapus, cukup dinonaktifkan.
    <x-admin.deactivate-note item="ruangan" />
--}}
@props(['item' => 'data'])

<div {{ $attributes->class(['flash flash-info']) }} role="note">
    <x-ui.icon name="info" class="mt-0.5 text-brand-600" />
    <p class="flex-1"><span class="font-semibold">Nonaktifkan, jangan hapus.</span>
        Bila {{ $item }} ini sudah punya riwayat pengajuan, tombol Hapus tidak tersedia. Nonaktifkan agar tidak muncul untuk pengguna, riwayatnya tetap tersimpan.</p>
</div>
