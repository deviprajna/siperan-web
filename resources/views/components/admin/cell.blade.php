{{-- Satu sel di dalam <x-admin.row>. Label terlihat di mobile; di desktop hanya untuk pembaca layar. --}}
@props(['label' => null])

<div {{ $attributes->merge(['class' => 'min-w-0 break-words text-sm text-slate-700']) }}>
    @if ($label)
        <p class="text-xs text-slate-500 xl:sr-only">{{ $label }}</p>
    @endif
    {{ $slot }}
</div>
