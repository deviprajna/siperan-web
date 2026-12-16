{{--
    Tombol aksi per baris tabel master data. Aturan tampilan:
      - Ubah selalu ada. Lihat bila $show diisi.
      - Aktifkan/Nonaktifkan (PATCH) bila $toggle diisi.
      - Hapus (modal konfirmasi) HANYA bila data tidak punya riwayat ($hasHistory = false). Jika punya riwayat → teks petunjuk.
    Server tetap menolak hapus data berriwayat (session('error')), tombol ini hanya memandu pengguna.
    Slot (opsional) = penjelasan tambahan di modal Hapus, mis. data lain yang ikut terhapus.

    <x-admin.row-actions name="ruangan" :id="$r['id']" :label="$r['name']" :show="..." :edit="..." :toggle="..." :destroy="..." :active="$r['is_active']" :has-history="$r['has_history']" />
--}}
@props(['name', 'id', 'label', 'show' => null, 'edit', 'toggle' => null, 'destroy' => null, 'active' => true, 'hasHistory' => false])

@php $modal = 'hapus-' . \Illuminate\Support\Str::slug($name) . '-' . $id; @endphp

<div {{ $attributes->class(['ml-auto flex w-[15.5rem] flex-wrap items-center justify-start gap-x-1 gap-y-0.5']) }}>
    @if ($show)<x-ui.button variant="ghost" size="sm" :href="$show">Lihat<span class="sr-only"> {{ $label }}</span></x-ui.button>@endif
    <x-ui.button variant="ghost" size="sm" :href="$edit" icon="pencil">Ubah<span class="sr-only"> {{ $label }}</span></x-ui.button>

    @if ($toggle)
        <form method="POST" action="{{ $toggle }}" class="inline">
            @csrf
            @method('PATCH')
            <x-ui.button variant="ghost" size="sm" :icon="$active ? 'no-symbol' : 'check-circle'">{{ $active ? 'Nonaktifkan' : 'Aktifkan' }}</x-ui.button>
        </form>
    @endif

    @if ($destroy)
        @if ($hasHistory)
            <span class="inline-flex items-center gap-1 px-1 text-xs font-medium text-ink-muted" title="Sudah punya riwayat pengajuan, tidak dapat dihapus. Nonaktifkan saja.">
                <x-ui.icon name="lock" class="h-3.5 w-3.5" /> Terkunci</span>
        @else
            <x-ui.button variant="ghost" size="sm" type="button" icon="x-mark" class="!text-rose-700 hover:!bg-rose-50" x-data x-on:click="$dispatch('open-modal', '{{ $modal }}')">Hapus<span class="sr-only"> {{ $label }}</span></x-ui.button>
            <x-ui.modal :name="$modal" title="Hapus {{ $name }}?" max-width="md">
                <form id="form-{{ $modal }}" method="POST" action="{{ $destroy }}">
                    @csrf
                    @method('DELETE')
                </form>
                <p class="break-words">{{ ucfirst($name) }} <strong class="text-ink">{{ $label }}</strong> akan dihapus permanen. Tindakan ini tidak bisa diurungkan.</p>
                @if (trim((string) $slot) !== '')
                    <div class="mt-3 space-y-2 break-words">{{ $slot }}</div>
                @endif
                <x-slot:footer>
                    <x-ui.button variant="secondary" type="button" x-on:click="$dispatch('close-modal', '{{ $modal }}')">Batal</x-ui.button>
                    <x-ui.button variant="danger" form="form-{{ $modal }}" icon="x-mark">Ya, hapus</x-ui.button>
                </x-slot:footer>
            </x-ui.modal>
        @endif
    @endif
</div>
