{{-- Tombol hapus ruangan ($room). Dipakai di index dan show. --}}
<x-admin.delete-button :id="'hapus-ruangan-' . $room->id" :action="route('admin.rooms.destroy', $room)"
                       title="Hapus ruangan?" :item="$room->name">
    <p><span class="font-semibold text-slate-900">{{ $room->name }}</span> akan dihapus permanen, <span class="font-semibold text-slate-900">termasuk jadwal pelajaran dan tanggal blokir</span> khusus ruangan ini.</p>
    <p>Ruangan yang punya riwayat peminjaman tidak dapat dihapus. Nonaktifkan saja lewat tombol Edit.</p>
</x-admin.delete-button>
