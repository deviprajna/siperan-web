{{--
    Badge status PENGAJUAN (App\Enums\BookingStatus).

    Pemakaian:
        <x-ui.booking-status-badge :status="$booking->status" />   (enum)
        <x-ui.booking-status-badge status="pending" />              (string)

    Teks diambil dari $status->label() bila enum tersedia (kontrak Devi),
    fallback ke teks bawaan di bawah.
--}}
@props(['status' => null, 'size' => 'md'])

@php
    $map = [
        'pending'   => ['text' => 'Menunggu Verifikasi', 'icon' => 'clock',        'class' => 'border-amber-300 bg-amber-50 text-amber-900'],
        'approved'  => ['text' => 'Disetujui',           'icon' => 'check-circle', 'class' => 'border-emerald-300 bg-emerald-50 text-emerald-800'],
        'rejected'  => ['text' => 'Ditolak',             'icon' => 'x-circle',     'class' => 'border-rose-300 bg-rose-50 text-rose-800'],
        'cancelled' => ['text' => 'Dibatalkan',          'icon' => 'no-symbol',    'class' => 'border-slate-300 bg-slate-100 text-slate-700'],
        'finished'  => ['text' => 'Selesai',             'icon' => 'flag',         'class' => 'border-brand-200 bg-brand-50 text-brand-800'],
    ];

    $key = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $cfg = $map[$key] ?? ['text' => 'Tidak diketahui', 'icon' => 'question', 'class' => 'border-slate-300 bg-white text-slate-600'];
    $text = (is_object($status) && method_exists($status, 'label')) ? $status->label() : $cfg['text'];
@endphp

<span {{ $attributes->class(['badge', 'badge-lg' => $size === 'lg', $cfg['class']]) }} data-booking-status="{{ $key }}">
    <x-ui.icon :name="$cfg['icon']" :class="$size === 'lg' ? 'h-4 w-4' : 'h-3.5 w-3.5'" />
    <span>{{ $text }}</span>
</span>
