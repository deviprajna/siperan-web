{{-- Form filter (GET). Slot = maksimal dua kolom filter. active = ada filter yang sedang dipakai. --}}
@props(['action', 'active' => false])

<form method="GET" action="{{ $action }}" role="search" aria-label="Filter data"
      class="grid gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto] lg:items-end">
    {{ $slot }}
    <div class="flex gap-2 sm:col-span-2 lg:col-span-1 lg:col-start-3">
        <x-admin.button type="submit" class="flex-1 lg:flex-none">Terapkan</x-admin.button>
        @if ($active)
            <x-admin.button :href="$action" variant="secondary">Reset</x-admin.button>
        @endif
    </div>
</form>
