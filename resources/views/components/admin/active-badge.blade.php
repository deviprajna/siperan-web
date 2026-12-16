{{-- Status data master (is_active): warna + teks. Bukan status ketersediaan ruangan. --}}
@props(['active' => false])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset '
    . ($active ? 'bg-emerald-50 text-emerald-800 ring-emerald-600/25' : 'bg-slate-100 text-slate-700 ring-slate-500/25')]) }}>
    <span class="h-2 w-2 shrink-0 rounded-full {{ $active ? 'bg-emerald-500' : 'bg-slate-400' }}" aria-hidden="true"></span>
    {{ $active ? 'Aktif' : 'Nonaktif' }}
</span>
