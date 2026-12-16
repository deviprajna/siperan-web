{{--
    Modal (Alpine). Dibuka lewat event window:
        <x-ui.button type="button" x-data x-on:click="$dispatch('open-modal', 'tolak-12')">Tolak</x-ui.button>

        <x-ui.modal name="tolak-12" title="Tolak pengajuan">
            ... isi / form ...
            <x-slot:footer>
                <x-ui.button variant="secondary" type="button" x-on:click="$dispatch('close-modal', 'tolak-12')">Batal</x-ui.button>
                <x-ui.button variant="danger">Tolak pengajuan</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

    Di mobile modal muncul sebagai bottom-sheet; di desktop di tengah layar.
--}}
@props(['name', 'title', 'maxWidth' => 'lg', 'footer' => null])

@php
    $width = ['sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-md', 'lg' => 'sm:max-w-lg', 'xl' => 'sm:max-w-2xl'][$maxWidth] ?? 'sm:max-w-lg';
@endphp

<div x-data="{ open: false }"
     x-on:open-modal.window="if ($event.detail === @js($name)) open = true"
     x-on:close-modal.window="if ($event.detail === @js($name)) open = false"
     x-on:keydown.escape.window="open = false"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6"
     role="dialog" aria-modal="true" aria-labelledby="modal-{{ $name }}-title">

    <div x-show="open" x-transition.opacity class="absolute inset-0 bg-ink/50 backdrop-blur-[2px]" x-on:click="open = false"></div>

    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="translate-y-6 opacity-0"
         x-transition:enter-end="translate-y-0 opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         x-trap.noscroll="open"
         class="card-raised relative w-full {{ $width }} rounded-b-none sm:rounded-panel">

        <header class="flex items-center justify-between gap-4 border-b-2 border-paper-line px-5 py-4">
            <h2 id="modal-{{ $name }}-title" class="text-lg font-semibold">{{ $title }}</h2>
            <button type="button" x-on:click="open = false" class="rounded-lg p-1.5 text-ink-muted hover:bg-paper hover:text-ink" aria-label="Tutup">
                <x-ui.icon name="x-mark" />
            </button>
        </header>

        <div class="max-h-[70vh] overflow-y-auto px-5 py-5 text-sm text-ink-soft">
            {{ $slot }}
        </div>

        @if ($footer)
            <footer class="flex flex-col-reverse gap-3 border-t-2 border-paper-line bg-paper/60 px-5 py-4 sm:flex-row sm:justify-end">
                {{ $footer }}
            </footer>
        @endif
    </div>
</div>
