{{-- Keadaan kosong daftar admin. Variabel: $title, $filtered (bool). --}}
<x-ui.card class="flex flex-col items-center gap-3 px-6 py-12 text-center">
    <span class="grid h-14 w-14 place-items-center rounded-2xl border-2 border-paper-line bg-paper text-ink-muted"><x-ui.icon name="document" class="h-7 w-7" /></span>
    <h2 class="font-display text-lg font-bold">{{ $title }}</h2>
    <p class="max-w-sm text-sm text-ink-soft">{{ $filtered ? 'Ubah atau atur ulang filter untuk melihat data lain.' : 'Gunakan tombol Tambah untuk membuat data baru.' }}</p>
</x-ui.card>
