{{--
    Field input lengkap: label + input + petunjuk + pesan error ($errors bawaan Laravel).
    <x-ui.field name="email" type="email" label="Email sekolah" autocomplete="username" required autofocus />
    <x-ui.field name="password" type="password" label="Kata sandi" />   (otomatis ada tombol lihat/sembunyikan)
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'hint' => null,
    'icon' => null,
    'value' => null,
    'optional' => false,
])

@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? "{$id}-hint " : '') . ($hasError ? "{$id}-error" : ''));
    $isPassword = $type === 'password';
@endphp

<div {{ $attributes->only('class') }} @if ($isPassword) x-data="{ show: false }" @endif>
    {{-- Direktif ditulis di baris sendiri: Blade Laravel tidak mengenali "@endif@if" yang menempel. --}}
    <label for="{{ $id }}" class="field-label">
        {{ $label }}
        @if ($attributes->get('required'))
            <span class="text-rose-600" aria-hidden="true">*</span>
        @endif
        @if ($optional)
            <span class="font-normal text-ink-muted">(opsional)</span>
        @endif
    </label>

    <div class="relative">
        @if ($icon)
            <x-ui.icon :name="$icon" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-ink-muted" />
        @endif

        <input
            id="{{ $id }}"
            name="{{ $name }}"
            @if ($isPassword) x-bind:type="show ? 'text' : 'password'" type="password"
            @else type="{{ $type }}" value="{{ old($name, $value) }}" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            {{ $attributes->except('class')->class([
                'input',
                'input-invalid' => $hasError,
                'pl-11' => $icon,
                'pr-12' => $isPassword,
            ]) }}
        >

        @if ($isPassword)
            <button type="button" x-on:click="show = !show"
                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg p-2 text-ink-muted hover:bg-paper hover:text-ink"
                    x-bind:aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    x-bind:aria-pressed="show.toString()">
                <x-ui.icon name="eye" class="h-5 w-5" x-show="!show" />
                <x-ui.icon name="eye-slash" class="h-5 w-5" x-show="show" x-cloak />
            </button>
        @endif
    </div>

    @if ($hint)
        <p id="{{ $id }}-hint" class="field-hint">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $id }}-error" class="field-error">
            <x-ui.icon name="warning" class="mt-0.5 h-4 w-4" />
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>
