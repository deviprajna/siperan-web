{{-- Tampilan saat daftar kosong. filtered = kosong karena filter. --}}
@props(['title', 'filtered' => false])

<div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
    <p class="font-semibold text-slate-700">{{ $filtered ? 'Tidak ada data yang cocok' : $title }}</p>
    <p class="mt-1 text-sm text-slate-500">
        {{ $filtered ? 'Ubah atau reset filter untuk melihat data lain.' : 'Gunakan tombol Tambah untuk membuat data baru.' }}
    </p>
</div>
