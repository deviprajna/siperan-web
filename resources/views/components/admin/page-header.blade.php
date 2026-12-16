{{--
    Judul halaman admin + slot tombol aksi di kanan.
    <x-admin.page-header title="Ruangan" subtitle="Kelola data ruangan.">
        <x-ui.button href="..." icon="plus">Tambah ruangan</x-ui.button>
    </x-admin.page-header>

    `description` = nama lama untuk `subtitle` (masih dipakai view sebelum Tahap 3); keduanya diterima.
--}}
@props(['title', 'subtitle' => null, 'description' => null, 'back' => null, 'backLabel' => 'Kembali'])

@php $subtitle ??= $description; @endphp

<div {{ $attributes->class(['mb-6']) }}>
    @if ($back)
        <a href="{{ $back }}" class="mb-2 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 underline-offset-4 hover:underline">
            <x-ui.icon name="arrow-left" class="h-4 w-4" /> {{ $backLabel }}</a>
    @endif
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="break-words text-[1.75rem] font-extrabold leading-tight sm:text-3xl">{{ $title }}</h1>
            @if ($subtitle)<p class="mt-1 text-sm text-ink-soft">{{ $subtitle }}</p>@endif
        </div>
        @if (trim((string) $slot) !== '')
            <div class="flex flex-wrap items-center gap-3">{{ $slot }}</div>
        @endif
    </div>
</div>
