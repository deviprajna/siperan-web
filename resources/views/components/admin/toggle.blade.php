{{--
    Sakelar aktif/nonaktif. Input tersembunyi bernilai 0 memastikan status nonaktif ikut terkirim.
    Pemakaian: <x-admin.toggle name="is_active" label="Status ruangan" :checked="$room->is_active" help="..." />
--}}
@props(['name', 'label', 'checked' => false, 'help' => null, 'wrapper' => ''])

@php
    $id = "field-{$name}";
    $isOn = filter_var(old($name, $checked), FILTER_VALIDATE_BOOLEAN);
@endphp

<div class="min-w-0 {{ $wrapper }}" x-data="{ on: @js($isOn) }">
    <input type="hidden" name="{{ $name }}" value="0">
    <label for="{{ $id }}" class="flex cursor-pointer items-center justify-between gap-4 rounded-lg border border-slate-200 bg-slate-50 p-4">
        <span class="min-w-0">
            <span class="block text-sm font-medium text-slate-800">
                {{ $label }}: <span x-text="on ? 'Aktif' : 'Nonaktif'">{{ $isOn ? 'Aktif' : 'Nonaktif' }}</span>
            </span>
            @if ($help)
                <span id="{{ $id }}-help" class="mt-0.5 block text-xs text-slate-500">{{ $help }}</span>
            @endif
        </span>
        {{-- relative: input sr-only tetap berada di dalam sakelar, sehingga fokus tidak membuat halaman melompat --}}
        <span class="relative shrink-0">
            <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="1" x-model="on" autocomplete="off"
                   @checked($isOn) @if ($help) aria-describedby="{{ $id }}-help" @endif class="peer sr-only">
            <span aria-hidden="true"
                  class="relative block h-6 w-11 rounded-full bg-slate-400 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition after:content-[''] peer-checked:bg-emerald-600 peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2"></span>
        </span>
    </label>
    <x-input-error :messages="$errors->get($name)" class="mt-1.5" />
</div>
