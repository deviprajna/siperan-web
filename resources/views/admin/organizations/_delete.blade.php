{{-- Tombol hapus organisasi ($organization). Dipakai di index dan show. --}}
<x-admin.delete-button :id="'hapus-organisasi-' . $organization->id" :action="route('admin.organizations.destroy', $organization)"
                       title="Hapus organisasi?" :item="$organization->name">
    <p><span class="font-semibold text-slate-900">{{ $organization->name }}</span> akan dihapus permanen, <span class="font-semibold text-slate-900">termasuk semua data keanggotaannya</span>. Akun penggunanya tidak ikut terhapus.</p>
    <p>Organisasi yang punya riwayat peminjaman tidak dapat dihapus. Nonaktifkan saja lewat tombol Edit.</p>
</x-admin.delete-button>
