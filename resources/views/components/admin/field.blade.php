{{--
    Kolom form admin: label + input/select/textarea + bantuan + error server.
    Atribut lain (maxlength, min, placeholder, x-model, dst.) diteruskan ke input.

    type="select" : isi :options="[nilai => label]"; empty-option = teks pilihan kosong (nilai "").
    :use-old="false" : untuk form filter (GET), supaya tidak memakai old() dan error validasi.
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'options' => [],
    'emptyOption' => null,
    'help' => null,
    'required' => false,
    'useOld' => true,
    'wrapper' => '',
])

@php
    $id = "field-{$name}";
    $messages = $useOld ? $errors->get($name) : [];
    // Jika kolom tadi dikosongkan, old() mengembalikan null, bukan nilai lama dari database.
    $current = $useOld ? old($name, $value) : $value;
    $current = is_scalar($current) ? (string) $current : '';

    $control = $attributes->merge([
        'id' => $id,
        'name' => $name,
        'aria-describedby' => trim(($help ? "{$id}-help " : '') . ($messages ? "{$id}-error" : '')) ?: null,
        'aria-invalid' => $messages ? 'true' : null,
        'class' => 'block w-full rounded-lg text-sm shadow-sm placeholder:text-slate-400 ' . ($messages
            ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500'
            : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500'),
    ]);
@endphp

<div class="min-w-0 {{ $wrapper }}">
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-slate-700">
        {{ $label }}
        @if ($required)
            <span class="text-rose-600" aria-hidden="true">*</span>
        @endif
    </label>

    @if ($type === 'select')
        <select {{ $control }} @required($required)>
            @if ($emptyOption !== null)
                <option value="">{{ $emptyOption }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected($current === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea {{ $control }} @required($required)>{{ $current }}</textarea>
    @else
        <input type="{{ $type }}" value="{{ $current }}" {{ $control }} @required($required)>
    @endif

    @if ($help)
        <p id="{{ $id }}-help" class="mt-1.5 text-xs text-slate-500">{{ $help }}</p>
    @endif
    <x-input-error id="{{ $id }}-error" :messages="$messages" class="mt-1.5" />
</div>
