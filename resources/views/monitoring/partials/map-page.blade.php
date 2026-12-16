{{--
    Isi halaman peta ruangan (monitoring.index).

    Data dari MonitoringController:
      $rooms     : [id, code, name, type, type_label, location, capacity, status_color, status_label, status_note]
                   status_color (green|red|yellow|gray) DIHITUNG SERVER (AvailabilityService).
      $filters   : [type, min_capacity, date, start_time, end_time] yang sedang dipakai
      $roomTypes : [value => label]

    Pengelompokan per gedung di bawah ini HANYA untuk tampilan peta:
      - gedung & lantai dibaca dari teks `location` ("Gedung B, Lantai 2"); tanpa "Gedung X" → Area Lapangan
      - "tersedia" (menyala) = status_color "green" dari server; tidak ada cek bentrok di view.
    BELUM TERHUBUNG: tabel rooms belum punya kolom gedung/lantai, dan controller belum mengirim $buildings
    (bentuk yang diharapkan desain: lihat _ui-referensi/docs/wireframe/README-part2.md).
--}}
@php
    $rooms = collect($rooms ?? []);
    $filters = (array) ($filters ?? []);
    $roomTypes = (array) ($roomTypes ?? []);
    // Aturan dari config/siperan.php (MonitoringController belum mengirim $rules)
    $rules = (array) ($rules ?? [
        'open' => config('siperan.operating_hours.start'),
        'close' => config('siperan.operating_hours.end'),
        'min_days_before' => config('siperan.min_days_before'),
        'max_duration_hours' => config('siperan.max_duration_hours'),
    ]);
    $canSubmit = (bool) auth()->user()?->can('create', \App\Models\Booking::class);

    $colorKey = ['green' => 'tersedia', 'red' => 'jadwal', 'yellow' => 'dipesan', 'gray' => 'tidak_tersedia'];
    $place = function (string $location): array {
        if (preg_match('/Gedung\s+([A-Z0-9]+)/i', $location, $m)) {
            $code = strtoupper($m[1]);
            $name = 'Gedung ' . $code;
        } else {
            [$code, $name] = ['LAP', 'Area Lapangan'];
        }
        $floor = preg_match('/Lantai\s+(\d+)/i', $location, $f) ? (int) $f[1] : 0;

        return [$code, $name, $floor];
    };

    $buildings = $rooms
        ->map(function ($room) use ($place) {
            [$code, $name, $floor] = $place((string) data_get($room, 'location'));

            return [
                'id' => data_get($room, 'id'),
                'code' => data_get($room, 'code'),
                'name' => data_get($room, 'name'),
                'type' => data_get($room, 'type'),
                'type_label' => data_get($room, 'type_label'),
                'capacity' => data_get($room, 'capacity'),
                'status' => data_get($room, 'status_color'),
                'status_label' => data_get($room, 'status_label'),
                'status_note' => data_get($room, 'status_note'),
                'matches' => data_get($room, 'status_color') === 'green',
                'floor' => $floor,
                'building_code' => $code,
                'building_name' => $name,
            ];
        })
        ->groupBy('building_code')
        ->map(function ($group, $code) use ($colorKey) {
            $summary = collect($colorKey)->mapWithKeys(fn ($key, $color) => [$key => $group->where('status', $color)->count()])->all();

            return [
                'code' => (string) $code,
                'name' => $group->first()['building_name'],
                'description' => $group->pluck('type_label')->filter()->unique()->implode(', '),
                'floors' => $code === 'LAP' ? 0 : max(1, (int) $group->max('floor')),
                'total' => $group->count(),
                'matches' => $group->where('matches', true)->count(),
                'summary' => $summary,
                'rooms' => $group->values()->all(),
            ];
        })
        ->sortBy(fn ($b) => ($b['code'] === 'LAP' ? '~' : '') . $b['code'], SORT_NATURAL)
        ->values();

    // Teks ringkasan filter (tampilan saja)
    $dot = fn ($t) => str_replace(':', '.', substr((string) $t, 0, 5));
    $dateValue = is_string($filters['date'] ?? null) ? $filters['date'] : null;
    $dateLabel = $dateValue ? rescue(fn () => \Illuminate\Support\Carbon::parse($dateValue)->locale('id')->translatedFormat('l, j F Y'), $dateValue, false) : '';
    $timeLabel = $dot($filters['start_time'] ?? '') . '–' . $dot($filters['end_time'] ?? '');
    $summaryText = collect([
        trim($dateLabel . ', ' . $timeLabel, ', –'),
        filled($filters['type'] ?? null) ? ($roomTypes[$filters['type']] ?? null) : null,
        filled($filters['min_capacity'] ?? null) ? 'min. ' . $filters['min_capacity'] . ' orang' : null,
    ])->filter()->implode(', ');

    // Diteruskan ke formulir pengajuan (nama field mengikuti StoreBookingRequest)
    $bookingQuery = array_filter([
        'booking_date' => $dateValue,
        'start_time' => $filters['start_time'] ?? null,
        'end_time' => $filters['end_time'] ?? null,
    ], fn ($v) => is_string($v) && $v !== '');

    $resetUrl = \Illuminate\Support\Facades\Route::has('monitoring.index') ? route('monitoring.index') : url()->current();

    // Gedung yang dibuka di awal (?gedung=B), murni tampilan
    $initial = request()->query('gedung');
    $initial = is_string($initial) && $buildings->contains('code', strtoupper($initial)) ? strtoupper($initial) : null;
@endphp

<div x-data="{
        selected: @js($initial),
        hover: null,
        select(code) {
            this.selected = code;
            this.hover = null;
            if (code && window.innerWidth < 1024) {
                this.$nextTick(() => this.$refs.panel.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            }
        },
     }"
     x-on:keydown.escape.window="selected = null">

    <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
        <div>
            <h1 class="text-[1.75rem] font-extrabold leading-tight sm:text-3xl">Peta ruangan</h1>
            <p class="mt-1 text-sm text-ink-soft">Atur tanggal dan jam, lalu pilih gedung yang menyala.</p>
        </div>
    </div>

    @unless ($canSubmit)
        <div class="flash flash-info mt-4">
            <x-ui.icon name="info" class="mt-0.5 text-brand-600" />
            <p class="flex-1">Anda dapat melihat ketersediaan ruangan. Akun Anda tidak dapat membuat pengajuan.</p>
        </div>
    @endunless

    <x-map.filter-bar class="mt-5" :filters="$filters" :rules="$rules" :room-types="$roomTypes" :summary="$summaryText"
                      :action="$resetUrl" />

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_23rem] xl:grid-cols-[minmax(0,1fr)_25rem]">
        <section class="card-raised overflow-hidden" aria-labelledby="peta-judul">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-paper-line px-4 py-3 sm:px-5">
                <div>
                    <h2 id="peta-judul" class="font-display text-lg font-bold">Peta sekolah</h2>
                    <p class="text-xs text-ink-muted">{{ trim($dateLabel . ', ' . $timeLabel, ', –') }}</p>
                </div>
                <x-ui.status-legend />
            </header>

            {{-- Seluler: peta lebih lebar dari layar dan bisa digeser; mulai di tengah --}}
            <div class="surface-grid overflow-x-auto overscroll-x-contain" x-init="$el.scrollLeft = ($el.scrollWidth - $el.clientWidth) / 2">
                <x-map.school-map :buildings="$buildings" class="mx-auto min-w-[600px] px-3 pb-2 pt-3 sm:min-w-0 sm:px-4" />
            </div>
            <p class="flex items-center gap-1.5 border-t-2 border-paper-line bg-paper/60 px-4 py-2 text-xs text-ink-muted sm:hidden">
                <x-ui.icon name="cursor" class="h-3.5 w-3.5" /> Geser peta ke samping untuk melihat seluruh sekolah.
            </p>

            <footer class="flex flex-wrap items-center gap-x-5 gap-y-2 border-t-2 border-paper-line px-4 py-3 text-xs text-ink-soft sm:px-5">
                <span class="inline-flex items-center gap-2">
                    <span class="h-3 w-3 rounded-[4px] bg-brand-600 ring-2 ring-brand-200" aria-hidden="true"></span>
                    Atap biru: ada ruangan tersedia, bisa dipilih
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="h-3 w-3 rounded-[4px] bg-slate-300 opacity-50" aria-hidden="true"></span>
                    Pudar: tidak ada yang tersedia
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="h-3 w-3 rounded-[4px] border border-slate-300 bg-white" aria-hidden="true"></span>
                    Putih: area pendukung
                </span>
            </footer>
        </section>

        <aside x-ref="panel" class="card scroll-mt-24 p-4 sm:p-5 lg:sticky lg:top-24" aria-label="Gedung dan ruangan">
            <x-map.building-panel :buildings="$buildings" :booking-query="$bookingQuery" :reset-url="$resetUrl" :can-submit="$canSubmit" />
        </aside>
    </div>
</div>
