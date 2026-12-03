{{--
    Unggah berkas dengan area klik besar + nama berkas terpilih. Validasi jenis/ukuran tetap di server.
    <x-ui.file-upload name="letter_file" label="Surat pengajuan" accept=".pdf,.jpg,.jpeg,.png"
                      hint="PDF, JPG, atau PNG. Maksimal 2 MB." required />
--}}
@props(['name', 'label', 'hint' => null, 'required' => false, 'optional' => false, 'accept' => null])

@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? "{$id}-hint " : '') . ($hasError ? "{$id}-error" : ''));
@endphp

<div {{ $attributes->only('class') }} x-data="{ file: null, size: '' }">
    <label for="{{ $id }}" class="field-label">
        {{ $label }}
        @if ($required)<span class="text-rose-600" aria-hidden="true">*</span>@endif
        @if ($optional)<span class="font-normal text-ink-muted">(opsional)</span>@endif
    </label>

    <label for="{{ $id }}"
           @class([
               'flex cursor-pointer items-center gap-4 rounded-tile border-2 border-dashed bg-paper/60 px-4 py-4 transition-colors hover:border-brand-400 hover:bg-brand-50/50',
               'border-paper-line' => ! $hasError,
               'border-rose-400 bg-rose-50/40' => $hasError,
           ])>
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border-2 border-paper-line bg-white text-brand-600">
            <x-ui.icon name="document" class="h-5 w-5" />
        </span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-semibold text-ink" x-text="file ?? 'Pilih berkas surat'">Pilih berkas surat</span>
            <span class="block text-xs text-ink-muted" x-text="file ? size : 'Klik untuk memilih dari perangkat'">Klik untuk memilih dari perangkat</span>
        </span>
        <span class="btn btn-secondary btn-sm pointer-events-none shrink-0" aria-hidden="true">Pilih</span>
    </label>

    <input id="{{ $id }}" name="{{ $name }}" type="file" class="sr-only" @required($required)
           @if ($accept) accept="{{ $accept }}" @endif
           @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
           @if ($hasError) aria-invalid="true" @endif
           x-on:change="const f = $event.target.files[0]; file = f ? f.name : null; size = f ? (f.size / 1048576).toFixed(2).replace('.', ',') + ' MB' : ''">

    @if ($hint)<p id="{{ $id }}-hint" class="field-hint">{{ $hint }}</p>@endif

    @error($name)
        <p id="{{ $id }}-error" class="field-error">
            <x-ui.icon name="warning" class="mt-0.5 h-4 w-4" />
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>
