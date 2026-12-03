{{--
    Logo SIPERAN untuk desain baru. Gambar logo memakai logo yang SUDAH ADA di proyek
    (<x-application-logo>, resources/views/components/application-logo.blade.php); file itu tidak diubah.

    <x-ui.logo />                       → logo + nama + tagline
    <x-ui.logo :tagline="false" />      → logo + nama
    <x-ui.logo inverse />               → teks putih untuk latar gelap (sidebar admin)
--}}
@props(['tagline' => true, 'inverse' => false])

<div {{ $attributes->class(['flex items-center gap-3']) }}>
    <x-application-logo class="h-11 w-11 shrink-0 rounded-[10px] {{ $inverse ? 'ring-2 ring-white/25' : '' }}" />
    <span class="leading-tight">
        <span @class(['block font-display text-xl font-extrabold tracking-tight', 'text-white' => $inverse, 'text-ink' => ! $inverse])>SIPERAN</span>
        @if ($tagline)
            <span @class(['block text-xs font-medium', 'text-brand-100' => $inverse, 'text-ink-muted' => ! $inverse])>Sistem Peminjaman Ruangan</span>
        @endif
    </span>
</div>
