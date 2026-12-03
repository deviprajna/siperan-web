{{--
    Tombol hapus + modal konfirmasi. Slot = penjelasan di modal.
    id harus unik per halaman; item = nama data untuk pembaca layar.
--}}
@props(['id', 'action', 'title', 'item'])

<div class="contents">
    <x-admin.button variant="danger-outline" x-data x-on:click="$dispatch('open-modal', '{{ $id }}')">
        <span>Hapus<span class="sr-only"> {{ $item }}</span></span>
    </x-admin.button>

    <x-modal :name="$id" :title="$title" maxWidth="md" focusable>
        <div class="space-y-3 break-words text-left text-sm text-slate-600">{{ $slot }}</div>

        <x-slot name="footer">
            <x-admin.button variant="secondary" x-on:click="$dispatch('close')">Kembali</x-admin.button>
            <form method="POST" action="{{ $action }}"
                  x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
                @csrf
                @method('DELETE')
                <x-admin.button type="submit" variant="danger" class="w-full" x-bind:disabled="submitting">Ya, hapus</x-admin.button>
            </form>
        </x-slot>
    </x-modal>
</div>
