{{--
    Kerangka form create/edit admin: CSRF, method, kartu, tombol simpan (anti klik ganda), dan batal.
    Tanpa cancel, tombol Batal tidak tampil. Atribut lain (mis. enctype) diteruskan ke <form>.
--}}
@props(['action', 'cancel' => null, 'method' => 'POST', 'submit' => 'Simpan'])

<form method="POST" action="{{ $action }}"
      x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false"
      {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm']) }}>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="p-4 sm:p-6">
        <p class="mb-4 text-sm text-slate-500">Kolom bertanda <span class="font-semibold text-rose-600">*</span> wajib diisi.</p>
        <div class="grid gap-5 sm:grid-cols-2">
            {{ $slot }}
        </div>
    </div>

    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-4 py-3.5 sm:flex-row sm:justify-end sm:px-6">
        @if ($cancel)
            <x-admin.button :href="$cancel" variant="secondary">Batal</x-admin.button>
        @endif
        <x-admin.button type="submit" x-bind:disabled="submitting">{{ $submit }}</x-admin.button>
    </div>
</form>
