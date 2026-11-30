{{-- Tombol hapus pengguna ($user). Disembunyikan untuk akun yang sedang dipakai. Dipakai di index dan show. --}}
@unless ($user->is(auth()->user()))
    <x-admin.delete-button :id="'hapus-pengguna-' . $user->id" :action="route('admin.users.destroy', $user)"
                           title="Hapus pengguna?" :item="$user->name">
        <p class="rounded-lg bg-amber-50 px-3 py-2 text-amber-900">
            <span class="font-semibold">Sebaiknya nonaktifkan</span> lewat tombol Edit. Pengguna yang punya riwayat peminjaman tidak dapat dihapus.
        </p>
        <p>Akun <span class="font-semibold text-slate-900">{{ $user->name }}</span> akan dihapus permanen, <span class="font-semibold text-slate-900">termasuk semua data keanggotaan organisasinya</span>.</p>
        <p>Jika akun ini tercatat sebagai pembina organisasi atau pemroses pengajuan, catatan itu akan dikosongkan.</p>
    </x-admin.delete-button>
@endunless
