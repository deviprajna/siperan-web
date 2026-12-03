{{--
    Tombol timbul (3D). Otomatis jadi <a> bila diberi href.
    <x-ui.button>Masuk</x-ui.button>
    <x-ui.button variant="secondary" href="{{ route('login') }}">Kembali</x-ui.button>
    <x-ui.button variant="danger" size="sm" icon="x-mark">Tolak</x-ui.button>

    variant: primary | secondary | success | danger | ghost
    size   : sm | md | lg
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'icon' => null,
    'block' => false,
    'type' => 'submit',
])

@php
    // Nama kelas ditulis lengkap (bukan 'btn-' . $variant) supaya tidak dibuang Tailwind saat build.
    $variants = [
        'primary' => 'btn-primary',
        'secondary' => 'btn-secondary',
        'success' => 'btn-success',
        'danger' => 'btn-danger',
        'ghost' => 'btn-ghost',
    ];
    $classes = [
        'btn',
        $variants[$variant] ?? 'btn-primary',
        'btn-sm' => $size === 'sm',
        'btn-lg' => $size === 'lg',
        'btn-block' => $block,
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-ui.icon :name="$icon" class="h-4 w-4" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-ui.icon :name="$icon" class="h-4 w-4" />@endif
        {{ $slot }}
    </button>
@endif
