{{--
    Kartu dasar. raised = kedalaman lebih tinggi (untuk panel utama/form auth).
    <x-ui.card class="p-6">...</x-ui.card>
    <x-ui.card raised>
        <x-slot:header>Judul</x-slot:header>
        ...
    </x-ui.card>
--}}
@props(['raised' => false, 'header' => null])

<section {{ $attributes->class([$raised ? 'card-raised' : 'card']) }}>
    @if ($header)
        <header class="border-b-2 border-paper-line px-5 py-4 font-display text-lg font-semibold">
            {{ $header }}
        </header>
    @endif
    {{ $slot }}
</section>
