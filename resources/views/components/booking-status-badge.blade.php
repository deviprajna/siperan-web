{{--
    Badge status pengajuan (BookingStatus): pending, approved, rejected, cancelled, finished.
    Label teks diambil dari App\Enums\BookingStatus::label() agar konsisten dengan backend.

    Pemakaian:
        <x-booking-status-badge :status="$booking->status" />
        <x-booking-status-badge status="pending" size="sm" />
--}}
@props([
    'status' => null,
    'size' => 'md',
])

@php
    $enum = $status instanceof \App\Enums\BookingStatus
        ? $status
        : \App\Enums\BookingStatus::tryFrom(strtolower(trim((string) ($status instanceof \BackedEnum ? $status->value : $status))));

    $styles = [
        'pending' => ['class' => 'bg-amber-50 text-amber-800 ring-amber-600/30', 'icon' => 'clock'],
        'approved' => ['class' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/25', 'icon' => 'check'],
        'rejected' => ['class' => 'bg-rose-50 text-rose-800 ring-rose-600/25', 'icon' => 'x'],
        'cancelled' => ['class' => 'bg-slate-100 text-slate-700 ring-slate-500/25', 'icon' => 'slash'],
        'finished' => ['class' => 'bg-indigo-50 text-indigo-800 ring-indigo-600/25', 'icon' => 'flag'],
    ];

    $style = $enum
        ? $styles[$enum->value]
        : ['class' => 'bg-slate-50 text-slate-600 ring-slate-400/30', 'icon' => null];

    $text = $enum?->label() ?? 'Status Tidak Diketahui';

    $sizes = [
        'sm' => 'px-2 py-0.5 text-[11px] gap-1',
        'md' => 'px-2.5 py-1 text-xs gap-1.5',
        'lg' => 'px-3 py-1.5 text-sm gap-2',
    ];
@endphp

<span {{ $attributes->merge([
    'class' => 'inline-flex items-center whitespace-nowrap rounded-full font-semibold ring-1 ring-inset ' . $style['class'] . ' ' . ($sizes[$size] ?? $sizes['md']),
]) }}
      data-booking-status="{{ $enum?->value ?? 'unknown' }}">
    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"
         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        @switch($style['icon'])
            @case('clock')
                <circle cx="10" cy="10" r="7" /><path d="M10 6.5V10l2.5 1.5" />
                @break
            @case('check')
                <path d="M4.5 10.5l3.5 3.5 7.5-8" />
                @break
            @case('x')
                <path d="M5.5 5.5l9 9M14.5 5.5l-9 9" />
                @break
            @case('slash')
                <circle cx="10" cy="10" r="7" /><path d="M5 15L15 5" />
                @break
            @case('flag')
                <path d="M5 17V3.5M5 4h9l-2 3.5 2 3.5H5" />
                @break
            @default
                <circle cx="10" cy="10" r="7" /><path d="M10 13.5h.01M10 6.5v4" />
        @endswitch
    </svg>
    <span>{{ $text }}</span>
</span>
