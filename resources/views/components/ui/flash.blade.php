{{--
    Banner flash global. Dipasang SEKALI di layout (app & guest).
    Menangani: session('success') hijau, session('error') merah,
    session('status') info (dipakai fitur reset kata sandi Laravel),
    dan $errors->any() (ringkasan error validasi).

    <x-ui.flash />                     -> tampil semua
    <x-ui.flash :validation="false" /> -> tanpa ringkasan validasi (mis. form auth sudah punya error per-field)
--}}
@props(['validation' => true])

@php
    // Kode status internal Breeze ditangani halamannya sendiri, bukan banner.
    $status = session('status');
    $status = in_array($status, ['profile-updated', 'password-updated', 'verification-link-sent'], true) ? null : $status;
@endphp

<div {{ $attributes->class(['space-y-3']) }} aria-live="polite">
    @if (session('success'))
        <div class="flash flash-success" role="status" x-data="{ open: true }" x-show="open" x-transition.opacity>
            <x-ui.icon name="check-circle" class="mt-0.5 text-emerald-600" />
            <p class="flex-1"><span class="font-semibold">Berhasil.</span> {{ session('success') }}</p>
            <button type="button" x-on:click="open = false" class="rounded-md p-1 hover:bg-emerald-100" aria-label="Tutup pesan">
                <x-ui.icon name="x-mark" class="h-4 w-4" />
            </button>
        </div>
    @endif

    @if (session('error'))
        <div class="flash flash-error" role="alert" x-data="{ open: true }" x-show="open" x-transition.opacity>
            <x-ui.icon name="x-circle" class="mt-0.5 text-rose-600" />
            <p class="flex-1"><span class="font-semibold">Gagal.</span> {{ session('error') }}</p>
            <button type="button" x-on:click="open = false" class="rounded-md p-1 hover:bg-rose-100" aria-label="Tutup pesan">
                <x-ui.icon name="x-mark" class="h-4 w-4" />
            </button>
        </div>
    @endif

    @if ($status)
        <div class="flash flash-info" role="status">
            <x-ui.icon name="info" class="mt-0.5 text-brand-600" />
            <p class="flex-1">{{ $status }}</p>
        </div>
    @endif

    @if ($validation && $errors->any())
        <div class="flash flash-error" role="alert">
            <x-ui.icon name="warning" class="mt-0.5 text-rose-600" />
            <div class="flex-1">
                <p class="font-semibold">Periksa kembali isian berikut:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
</div>
