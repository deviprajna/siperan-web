{{--
    Modal ringan berbasis Alpine.js. Kompatibel dengan API Breeze (name, show, maxWidth, focusable,
    event 'open-modal' / 'close-modal'), ditambah judul, deskripsi, tombol tutup, dan slot footer.

    Pemakaian:
        <button x-data x-on:click="$dispatch('open-modal', 'detail-pengajuan-12')">Detail</button>

        <x-modal name="detail-pengajuan-12" title="Detail Pengajuan" description="Aula Utama · 12 Des 2026" maxWidth="xl">
            ...isi...
            <x-slot name="footer">
                <button x-on:click="$dispatch('close')">Tutup</button>
            </x-slot>
        </x-modal>

    Di dalam modal, `$dispatch('close')` menutup modal tersebut.
--}}
@props([
    'name',
    'show' => false,
    'maxWidth' => '2xl',
    'title' => null,
    'description' => null,
])

@php
    $maxWidthClass = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
        '3xl' => 'sm:max-w-3xl',
        '4xl' => 'sm:max-w-4xl',
    ][$maxWidth] ?? 'sm:max-w-2xl';

    $titleId = 'modal-title-' . \Illuminate\Support\Str::slug($name);
@endphp

<div
    x-data="{
        show: @js($show),
        focusables() {
            let selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])'
            return [...$el.querySelectorAll(selector)].filter(el => ! el.hasAttribute('disabled'))
        },
        firstFocusable() { return this.focusables()[0] },
        lastFocusable() { return this.focusables().slice(-1)[0] },
        nextFocusable() { return this.focusables()[this.nextFocusableIndex()] || this.firstFocusable() },
        prevFocusable() { return this.focusables()[this.prevFocusableIndex()] || this.lastFocusable() },
        nextFocusableIndex() { return (this.focusables().indexOf(document.activeElement) + 1) % (this.focusables().length + 1) },
        prevFocusableIndex() { return Math.max(0, this.focusables().indexOf(document.activeElement)) - 1 },
    }"
    x-init="$watch('show', value => {
        if (value) {
            document.body.classList.add('overflow-y-hidden');
            {{ $attributes->has('focusable') ? 'setTimeout(() => firstFocusable()?.focus(), 100)' : '' }}
        } else {
            document.body.classList.remove('overflow-y-hidden');
        }
    })"
    x-on:open-modal.window="$event.detail == '{{ $name }}' ? show = true : null"
    x-on:close-modal.window="$event.detail == '{{ $name }}' ? show = false : null"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="show = false"
    x-on:keydown.tab.prevent="$event.shiftKey || nextFocusable().focus()"
    x-on:keydown.shift.tab.prevent="prevFocusable().focus()"
    x-show="show"
    class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0 sm:py-12"
    style="display: {{ $show ? 'block' : 'none' }};"
    role="dialog"
    aria-modal="true"
    @if ($title) aria-labelledby="{{ $titleId }}" @endif
>
    {{-- Latar gelap --}}
    <div
        x-show="show"
        class="fixed inset-0 bg-slate-900/50 backdrop-blur-[2px]"
        x-on:click="show = false"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        aria-hidden="true"
    ></div>

    {{-- Panel --}}
    <div
        x-show="show"
        {{ $attributes->except('focusable')->merge(['class' => 'relative mb-6 w-full overflow-hidden rounded-xl bg-white shadow-xl ring-1 ring-slate-900/5 sm:mx-auto ' . $maxWidthClass]) }}
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
    >
        @if ($title)
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <h2 id="{{ $titleId }}" class="text-base font-semibold text-slate-900">{{ $title }}</h2>
                    @if ($description)
                        <p class="mt-0.5 text-sm text-slate-500">{{ $description }}</p>
                    @endif
                </div>
                <button type="button" x-on:click="show = false"
                        class="-mr-1 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                    <span class="sr-only">Tutup</span>
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M5.5 5.5l9 9M14.5 5.5l-9 9" />
                    </svg>
                </button>
            </div>

            <div class="px-5 py-5 sm:px-6">
                {{ $slot }}
            </div>
        @else
            {{-- Tanpa judul: isi bebas (kompatibel dengan pemakaian Breeze lama) --}}
            {{ $slot }}
        @endif

        @isset($footer)
            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3.5 sm:flex-row sm:justify-end sm:px-6">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
