{{--
    Select dengan label, petunjuk, dan pesan error ($errors Laravel). Opsi diisi lewat slot.
    <x-ui.select name="organization_id" label="Organisasi" required>
        <option value="">Pilih organisasi</option>
        <option value="1" @selected(old('organization_id') == 1)>OSIS</option>
    </x-ui.select>
    required  : tampil tanda * dan atribut required
    optional  : tampil teks "(opsional)"
--}}
@props(['name', 'label', 'hint' => null, 'required' => false, 'optional' => false])

@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? "{$id}-hint " : '') . ($hasError ? "{$id}-error" : ''));
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="field-label">
        {{ $label }}
        @if ($required)<span class="text-rose-600" aria-hidden="true">*</span>@endif
        @if ($optional)<span class="font-normal text-ink-muted">(opsional)</span>@endif
    </label>

    <select id="{{ $id }}" name="{{ $name }}" @required($required)
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            {{ $attributes->except(['class', 'id'])->class(['input pr-10', 'input-invalid' => $hasError]) }}>
        {{ $slot }}
    </select>

    @if ($hint)<p id="{{ $id }}-hint" class="field-hint">{{ $hint }}</p>@endif

    @error($name)
        <p id="{{ $id }}-error" class="field-error">
            <x-ui.icon name="warning" class="mt-0.5 h-4 w-4" />
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>
