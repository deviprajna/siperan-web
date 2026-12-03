{{--
    Textarea dengan label, petunjuk, dan pesan error.
    <x-ui.textarea name="purpose" label="Tujuan kegiatan" rows="4" required hint="Jelaskan secara singkat." />
--}}
@props(['name', 'label', 'hint' => null, 'required' => false, 'optional' => false, 'value' => null])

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

    <textarea id="{{ $id }}" name="{{ $name }}" @required($required)
              @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
              @if ($hasError) aria-invalid="true" @endif
              {{ $attributes->except(['class', 'id'])->class(['input min-h-[7rem] resize-y', 'input-invalid' => $hasError]) }}>{{ old($name, $value) }}</textarea>

    @if ($hint)<p id="{{ $id }}-hint" class="field-hint">{{ $hint }}</p>@endif

    @error($name)
        <p id="{{ $id }}-error" class="field-error">
            <x-ui.icon name="warning" class="mt-0.5 h-4 w-4" />
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>
