{{--
    Ringkasan ruangan terpilih. $room = model Room atau array dari controller:
    code, name, location, type (RoomType) atau type_label, capacity, description, facilities[] (opsional).
    Tabel rooms belum punya kolom gedung/lantai, jadi yang ditampilkan adalah `location`.

    <x-booking.room-summary :room="$room" />
--}}
@props(['room', 'compact' => false, 'level' => 1])

@php
    $type = data_get($room, 'type');
    $typeLabel = data_get($room, 'type_label') ?? (is_object($type) && method_exists($type, 'label') ? $type->label() : null);
    $facilities = collect(data_get($room, 'facilities', []));
@endphp

<section {{ $attributes->class(['card p-4 sm:p-5']) }} aria-labelledby="ruangan-judul">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            @if (data_get($room, 'location'))
                <p class="text-sm font-semibold text-ink-soft">{{ data_get($room, 'location') }}</p>
            @endif
            <h{{ $level }} id="ruangan-judul" class="mt-0.5 break-words text-2xl font-extrabold leading-tight">{{ data_get($room, 'name') }}</h{{ $level }}>
        </div>
        @if (data_get($room, 'code'))
            <span class="floor-chip shrink-0 text-sm font-bold">{{ data_get($room, 'code') }}</span>
        @endif
    </div>

    <dl class="mt-3 flex flex-wrap gap-x-5 gap-y-1.5 text-sm text-ink-soft">
        @if ($typeLabel)
            <div class="flex items-center gap-1.5"><x-ui.icon name="squares" class="h-4 w-4 text-ink-muted" /><dt class="sr-only">Jenis</dt><dd>{{ $typeLabel }}</dd></div>
        @endif
        @if (data_get($room, 'capacity'))
            <div class="flex items-center gap-1.5"><x-ui.icon name="users" class="h-4 w-4 text-ink-muted" /><dt class="sr-only">Kapasitas</dt><dd>{{ data_get($room, 'capacity') }} orang</dd></div>
        @endif
    </dl>

    @unless ($compact)
        @if (data_get($room, 'description'))
            <p class="mt-3 whitespace-pre-line text-sm text-ink-soft">{{ data_get($room, 'description') }}</p>
        @endif
        @if ($facilities->isNotEmpty())
            <p class="mt-4 text-xs font-semibold text-ink-muted">Fasilitas yang bisa dipinjam</p>
            <ul class="mt-1.5 flex flex-wrap gap-1.5">
                @foreach ($facilities as $f)
                    <li class="rounded-full border border-paper-line bg-paper px-2.5 py-1 text-xs font-medium text-ink-soft">{{ data_get($f, 'name') }}</li>
                @endforeach
            </ul>
        @endif
    @endunless
</section>
