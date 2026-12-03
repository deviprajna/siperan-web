{{--
    Bar filter peta (GET ke monitoring.index). Nama parameter mengikuti MonitoringController:
        date (Y-m-d), start_time & end_time (H:i), type (RoomType), min_capacity
    Nilai awal dari $filters yang dikirim controller. Batas jam dari $rules (config/siperan.php).

    <x-map.filter-bar :filters="$filters" :rules="$rules" :room-types="$roomTypes" :summary="$summary" :action="route('monitoring.index')" />

    Ini halaman PEMANTAUAN: tanggal hari ini boleh dipilih, durasi tidak dibatasi.
    Aturan pengajuan (H-2, maks. 4 jam) hanya ditampilkan sebagai keterangan; validasinya di server saat pengajuan.
--}}
@props([
    'filters' => [],
    'rules' => [],
    'roomTypes' => [],
    'summary' => '',
    'action' => null,
])

@php
    $toMin = fn (string $t) => ((int) substr($t, 0, 2)) * 60 + (int) substr($t, 3, 2);
    $fmt = fn (int $m) => sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
    $dot = fn (string $t) => str_replace(':', '.', $t);

    $open = $toMin((string) data_get($rules, 'open', '07:00'));
    $close = $toMin((string) data_get($rules, 'close', '17:00'));
    $slots = [];
    for ($m = $open; $m <= $close; $m += 30) {
        $slots[] = $fmt($m);
    }

    // Nilai dari server ($filters); nilai berbentuk array diabaikan
    $value = fn (string $key, $default = '') => is_scalar($v = data_get($filters, $key)) && $v !== '' ? (string) $v : $default;
    $date = $value('date');
    $start = substr($value('start_time', $slots[0]), 0, 5);
    $end = substr($value('end_time', end($slots)), 0, 5);
    $type = $value('type');
    $capacity = $value('min_capacity');
    $action ??= url()->current();
@endphp

<form method="GET" action="{{ $action }}" role="search" aria-label="Filter ruangan"
      {{ $attributes->class(['card p-4 sm:p-5']) }}
      x-data="{
          open: false,
          start: @js($start),
          end: @js($end),
          type: @js($type),
          m(t) { const [h, i] = t.split(':'); return h * 60 + Number(i) },
          okEnd(t) { return this.m(t) > this.m(this.start) },
          fixEnd() {
              if (this.okEnd(this.end)) return;
              const first = [...this.$refs.end.options].find(o => this.okEnd(o.value));
              if (first) this.end = first.value;
          },
      }">

    {{-- Ringkasan + tombol buka (seluler) --}}
    <div class="flex items-center justify-between gap-3 lg:hidden">
        <div class="min-w-0">
            <p class="font-display text-sm font-bold text-ink">Filter ruangan</p>
            <p class="truncate text-xs text-ink-muted">{{ $summary }}</p>
        </div>
        <button type="button" class="btn btn-secondary btn-sm shrink-0 whitespace-nowrap" x-on:click="open = !open"
                x-bind:aria-expanded="open.toString()" aria-controls="filter-fields">
            <x-ui.icon name="sliders" class="h-4 w-4" />
            <span x-text="open ? 'Tutup' : 'Ubah filter'">Ubah filter</span>
        </button>
    </div>

    <div id="filter-fields" class="mt-4 hidden gap-4 sm:grid-cols-2 lg:mt-0 lg:grid lg:grid-cols-[1.25fr_0.85fr_0.85fr_1.1fr_0.8fr_auto] lg:items-end"
         x-bind:class="open ? '!grid' : ''">

        <div>
            <label for="f-date" class="field-label">Tanggal</label>
            <input id="f-date" type="date" name="date" class="input" value="{{ $date }}" aria-describedby="filter-aturan" required>
        </div>

        <div>
            <label for="f-start" class="field-label">Jam mulai</label>
            <select id="f-start" name="start_time" class="input pr-10" x-model="start" x-on:change="fixEnd()">
                @foreach (array_slice($slots, 0, -1) as $s)
                    <option value="{{ $s }}" @selected($s === $start)>{{ $dot($s) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="f-end" class="field-label">Jam selesai</label>
            <select id="f-end" name="end_time" class="input pr-10" x-ref="end" x-model="end">
                @foreach (array_slice($slots, 1) as $s)
                    <option value="{{ $s }}" @selected($s === $end) @disabled($toMin($s) <= $toMin($start))
                            x-bind:disabled="!okEnd(@js($s))">{{ $dot($s) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="f-type" class="field-label">Jenis ruangan</label>
            <select id="f-type" name="type" class="input pr-10" x-model="type">
                <option value="">Semua jenis</option>
                @foreach ($roomTypes as $optionValue => $label)
                    <option value="{{ $optionValue }}" @selected((string) $optionValue === $type)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="f-capacity" class="field-label">Kapasitas min.</label>
            <input id="f-capacity" type="number" name="min_capacity" class="input" min="1" step="1" inputmode="numeric"
                   placeholder="Bebas" value="{{ $capacity }}">
        </div>

        <div class="flex gap-3 sm:col-span-2 lg:col-span-1">
            <x-ui.button variant="secondary" :href="$action" icon="arrow-path" class="flex-1 py-3 lg:flex-none">Atur ulang</x-ui.button>
            <x-ui.button icon="sliders" class="flex-1 py-3 lg:flex-none">Terapkan</x-ui.button>
        </div>

        <p id="filter-aturan" class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-muted sm:col-span-2 lg:col-span-6">
            @if (data_get($rules, 'min_days_before') !== null)
                <span class="inline-flex items-center gap-1.5"><x-ui.icon name="calendar" class="h-3.5 w-3.5" /> Pengajuan paling cepat H-{{ data_get($rules, 'min_days_before') }}</span>
            @endif
            <span class="inline-flex items-center gap-1.5"><x-ui.icon name="clock" class="h-3.5 w-3.5" /> {{ $dot($fmt($open)) }}–{{ $dot($fmt($close)) }}@if (data_get($rules, 'max_duration_hours')), maksimal {{ data_get($rules, 'max_duration_hours') }} jam per pengajuan @endif</span>
            <span class="inline-flex items-center gap-1.5 font-semibold text-brand-700" x-show="type === 'lab'" x-cloak>
                <x-ui.icon name="academic-cap" class="h-3.5 w-3.5" /> Pemakaian lab wajib didampingi guru
            </span>
        </p>
    </div>
</form>
