{{--
    Status aktif/nonaktif (gaya kartu checkbox desain baru).
    PENTING: input tersembunyi bernilai 0 memastikan status NONAKTIF ikut terkirim.
    Tanpa itu, checkbox yang tidak dicentang tidak terkirim sama sekali dan data tidak pernah bisa dinonaktifkan.

    <x-admin.toggle name="is_active" label="Ruangan aktif" :checked="$room?->is_active ?? true" help="..." />
--}}
@props(['name', 'label', 'checked' => false, 'help' => null])

@php
    $id = "field-{$name}";
    $isOn = filter_var(old($name, $checked), FILTER_VALIDATE_BOOLEAN);
@endphp

<div {{ $attributes->class(['min-w-0']) }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <label for="{{ $id }}" class="flex cursor-pointer items-start gap-3 rounded-tile border-2 border-paper-line bg-white px-4 py-3">
        <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="1" class="checkbox mt-0.5" autocomplete="off"
               @checked($isOn) @if ($help) aria-describedby="{{ $id }}-help" @endif>
        <span class="min-w-0">
            <span class="block text-sm font-semibold text-ink">{{ $label }}</span>
            @if ($help)
                <span id="{{ $id }}-help" class="block text-xs text-ink-muted">{{ $help }}</span>
            @endif
        </span>
    </label>
    @error($name)
        <p class="field-error"><x-ui.icon name="warning" class="mt-0.5 h-4 w-4" /><span>{{ $message }}</span></p>
    @enderror
</div>
