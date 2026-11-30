{{--
    Tombol/tautan admin. Ada href → <a>, selain itu <button>.
    variant: primary | secondary | danger | danger-outline
--}}
@props(['href' => null, 'variant' => 'primary', 'type' => 'button'])

@php
    $variants = [
        'primary' => 'border-transparent bg-indigo-600 text-white hover:bg-indigo-700 focus-visible:ring-indigo-500',
        'secondary' => 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50 focus-visible:ring-indigo-500',
        'danger' => 'border-transparent bg-rose-600 text-white hover:bg-rose-700 focus-visible:ring-rose-500',
        'danger-outline' => 'border-rose-300 bg-white text-rose-700 hover:bg-rose-50 focus-visible:ring-rose-500',
    ];
    $classes = 'inline-flex items-center justify-center rounded-lg border px-3 py-2 text-sm font-semibold shadow-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 '
        . ($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
