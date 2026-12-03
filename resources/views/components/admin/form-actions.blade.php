{{-- Baris tombol bawah formulir master data. <x-admin.form-actions :cancel="$r('admin.rooms.index')" label="Simpan ruangan" /> --}}
@props(['cancel', 'label' => 'Simpan'])

<div {{ $attributes->class(['flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end']) }}>
    <x-ui.button variant="secondary" :href="$cancel" size="lg">Batal</x-ui.button>
    <x-ui.button size="lg" icon="check">{{ $label }}</x-ui.button>
</div>
