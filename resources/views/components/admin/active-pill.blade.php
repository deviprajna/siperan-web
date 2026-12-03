{{-- Status aktif/nonaktif data master: warna + ikon + teks. <x-admin.active-pill :active="$room['is_active']" /> --}}
@props(['active' => true])

@if ($active)
    <span {{ $attributes->class(['badge border-emerald-300 bg-emerald-50 text-emerald-800']) }}><x-ui.icon name="check-circle" class="h-3.5 w-3.5" /><span>Aktif</span></span>
@else
    <span {{ $attributes->class(['badge border-slate-300 bg-slate-100 text-slate-700']) }}><x-ui.icon name="no-symbol" class="h-3.5 w-3.5" /><span>Nonaktif</span></span>
@endif
