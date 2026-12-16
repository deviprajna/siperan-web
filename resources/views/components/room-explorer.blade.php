{{--
    Penjelajah ruangan: Peta Gedung + Filter + Map Ruangan.
    Dipakai oleh dashboard.blade.php (mode "dashboard") dan monitoring/index.blade.php (mode "monitoring").

    KONTRAK DATA UNTUK BACKEND (Marsha — DashboardController / MonitoringController):
        $rooms : iterable Room (atau array) yang SUDAH difilter server, tiap item punya:
                 id, code, name, type (RoomType), location, capacity,
                 status       → 'kosong' | 'jadwal' | 'dipesan' | 'blokir'  (dihitung AvailabilityService)
                 status_note  → (opsional) keterangan singkat, mis. "XI RPL 1 · Basis Data"
        Filter query string: ?date=YYYY-MM-DD&start_time=HH:MM&end_time=HH:MM&type=<RoomType>&min_capacity=N&building=A|B|C|lapangan

    Jika $rooms null → memakai DUMMY DATA di bawah agar halaman langsung bisa dilihat.
    View TIDAK menghitung bentrok/ketersediaan; status hanya dibaca dari data.
--}}
@props([
    'rooms' => null,
    'mode' => 'monitoring', // 'dashboard' | 'monitoring'
])

@php
    $isDummy = $rooms === null;

    // Nilai query string; nilai kosong atau berbentuk array diganti nilai bawaan.
    $query = function (string $key, string $default = '') {
        $value = request()->query($key);

        return is_string($value) && $value !== '' ? $value : $default;
    };

    $filters = [
        'date' => $query('date', now()->toDateString()),
        'start_time' => $query('start_time'),
        'end_time' => $query('end_time'),
        'type' => $query('type'),
        'min_capacity' => $query('min_capacity'),
    ];

    if ($isDummy) {
        /* DUMMY DATA — hapus setelah controller Marsha mengirim $rooms beserta status */
        $rooms = [
            ['id' => 1, 'code' => 'KLS-X1', 'name' => 'Ruang Kelas X RPL 1', 'type' => 'kelas', 'location' => 'Gedung A, Lantai 1', 'capacity' => 36, 'status' => 'jadwal', 'status_note' => 'X RPL 1 · Pemrograman Dasar'],
            ['id' => 2, 'code' => 'KLS-X2', 'name' => 'Ruang Kelas X RPL 2', 'type' => 'kelas', 'location' => 'Gedung A, Lantai 1', 'capacity' => 36, 'status' => 'kosong', 'status_note' => null],
            ['id' => 3, 'code' => 'KLS-XI1', 'name' => 'Ruang Kelas XI RPL 1', 'type' => 'kelas', 'location' => 'Gedung A, Lantai 2', 'capacity' => 36, 'status' => 'jadwal', 'status_note' => 'XI RPL 1 · Basis Data'],
            ['id' => 4, 'code' => 'KLS-XII1', 'name' => 'Ruang Kelas XII RPL 1', 'type' => 'kelas', 'location' => 'Gedung A, Lantai 3', 'capacity' => 36, 'status' => 'kosong', 'status_note' => null],
            ['id' => 10, 'code' => 'RR-01', 'name' => 'Ruang Rapat Utama', 'type' => 'ruang_rapat', 'location' => 'Gedung A, Lantai 1', 'capacity' => 20, 'status' => 'dipesan', 'status_note' => 'Rapat OSIS · 09.00–11.00'],
            ['id' => 5, 'code' => 'LAB-RPL1', 'name' => 'Lab Komputer RPL 1', 'type' => 'lab', 'location' => 'Gedung B, Lantai 1', 'capacity' => 40, 'status' => 'jadwal', 'status_note' => 'XI RPL 2 · Pemrograman Web'],
            ['id' => 6, 'code' => 'LAB-RPL2', 'name' => 'Lab Komputer RPL 2', 'type' => 'lab', 'location' => 'Gedung B, Lantai 2', 'capacity' => 40, 'status' => 'kosong', 'status_note' => null],
            ['id' => 7, 'code' => 'LAB-MM', 'name' => 'Lab Multimedia', 'type' => 'lab', 'location' => 'Gedung B, Lantai 2', 'capacity' => 30, 'status' => 'blokir', 'status_note' => 'Perawatan perangkat'],
            ['id' => 8, 'code' => 'AULA', 'name' => 'Aula Utama', 'type' => 'aula', 'location' => 'Gedung C', 'capacity' => 200, 'status' => 'kosong', 'status_note' => null],
            ['id' => 9, 'code' => 'LAP-01', 'name' => 'Lapangan Basket', 'type' => 'lapangan', 'location' => 'Area Outdoor', 'capacity' => 100, 'status' => 'dipesan', 'status_note' => 'Latihan Ekskul Basket'],
        ];

        // DUMMY: tiru filter server untuk jenis & kapasitas supaya pratinjau terasa nyata.
        // (Tanggal/jam tidak ditiru — status hanya boleh dihitung server.)
        $rooms = array_values(array_filter($rooms, fn ($r) =>
            ($filters['type'] === '' || $r['type'] === $filters['type'])
            && ($filters['min_capacity'] === '' || $r['capacity'] >= (int) $filters['min_capacity'])
        ));
        /* END DUMMY DATA */
    }

    // Normalisasi tampilan (model atau array → array seragam). Tidak ada logika ketersediaan.
    $items = collect($rooms)->map(function ($room) {
        $get = fn ($key) => is_array($room) ? ($room[$key] ?? null) : data_get($room, $key);

        $type = $get('type');
        $typeEnum = $type instanceof \App\Enums\RoomType ? $type : \App\Enums\RoomType::tryFrom((string) $type);
        $location = (string) $get('location');

        // Pengelompokan gedung dari teks lokasi (murni tampilan)
        $building = $get('building');
        if (! $building) {
            $building = preg_match('/Gedung\s+([A-Z])/i', $location, $m) ? strtoupper($m[1]) : 'lapangan';
        }

        $status = $get('status');

        return [
            'id' => $get('id'),
            'code' => $get('code'),
            'name' => $get('name'),
            'type' => $typeEnum?->value,
            'type_label' => $typeEnum?->label() ?? '—',
            'location' => $location,
            'capacity' => (int) $get('capacity'),
            'status' => $status instanceof \BackedEnum ? $status->value : $status,
            'status_note' => $get('status_note'),
            'building' => $building,
        ];
    })->values();

    // Meta gedung (tampilan). Urutan = urutan di peta.
    $buildingMeta = [
        'A' => ['name' => 'Gedung A', 'subtitle' => 'Kelas & Ruang Rapat'],
        'B' => ['name' => 'Gedung B', 'subtitle' => 'Laboratorium Jurusan'],
        'C' => ['name' => 'Gedung C', 'subtitle' => 'Aula Serbaguna'],
        'lapangan' => ['name' => 'Area Lapangan', 'subtitle' => 'Lapangan Olahraga'],
    ];

    $statusKeys = ['kosong', 'jadwal', 'dipesan', 'blokir'];
    $countStatuses = fn ($group) => collect($statusKeys)->mapWithKeys(fn ($s) => [$s => $group->where('status', $s)->count()])->all();

    $buildings = collect($buildingMeta)->map(function ($meta, $key) use ($items, $countStatuses) {
        $group = $items->where('building', $key);
        return $meta + ['key' => $key, 'total' => $group->count(), 'counts' => $countStatuses($group)];
    });

    $totals = ['total' => $items->count()] + $countStatuses($items);
    $visibleCounts = $buildings->mapWithKeys(fn ($b) => [$b['key'] => $b['total']])->put('', $items->count());

    $requested = $query('building');
    $initialBuilding = array_key_exists($requested, $buildingMeta)
        ? $requested
        : ($mode === 'dashboard' ? null : '');

    $filterDate = rescue(fn () => \Illuminate\Support\Carbon::parse($filters['date']), now(), false);
    $contextLabel = $filterDate->locale('id')->translatedFormat('l, j F Y')
        . ($filters['start_time'] && $filters['end_time'] ? ' · ' . $filters['start_time'] . '–' . $filters['end_time'] : ' · sepanjang hari');
@endphp

<div x-data="{
        building: @js($initialBuilding),
        counts: @js($visibleCounts),
        meta: @js(collect($buildingMeta)->map(fn ($m) => $m['name'])),
        choose(key) {
            this.building = key;
            const url = new URL(window.location);
            key === null ? url.searchParams.delete('building') : url.searchParams.set('building', key);
            window.history.replaceState({}, '', url);
            if (@js($mode === 'dashboard')) this.$nextTick(() => this.$refs.roomMap?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        },
        get visible() { return this.counts[this.building ?? ''] ?? 0 },
        get heading() { return this.building ? this.meta[this.building] : 'Semua Ruangan' },
     }"
     {{ $attributes->merge(['class' => 'space-y-6']) }}>

    @if ($isDummy)
        <div class="flex items-start gap-3 rounded-xl border border-dashed border-amber-300 bg-amber-50/70 px-4 py-3 text-sm text-amber-900">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-500" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                <circle cx="10" cy="10" r="7.5" /><path d="M10 6v4.5M10 13.5h.01" />
            </svg>
            <p><span class="font-semibold">Mode pratinjau.</span> Data ruangan dan status di bawah masih contoh dan belum terhubung ke server.</p>
        </div>
    @endif

    {{-- ================= PETA GEDUNG + LEGENDA ================= --}}
    <section aria-labelledby="judul-peta" class="grid gap-6 {{ $mode === 'dashboard' ? 'lg:grid-cols-3' : '' }}">
        <div class="{{ $mode === 'dashboard' ? 'lg:col-span-2' : '' }}">
            <x-building-map :buildings="$buildings" :mode="$mode" :total="$totals['total']" />
        </div>

        @if ($mode === 'dashboard')
            <div class="space-y-4">
                {{-- Ringkasan seluruh sekolah --}}
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Ringkasan Hari Ini</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $contextLabel }}</p>
                    <p class="mt-3 text-3xl font-bold text-slate-900">{{ $totals['total'] }} <span class="text-base font-medium text-slate-500">ruangan</span></p>
                    <ul class="mt-4 space-y-2">
                        @foreach ($statusKeys as $s)
                            <li class="flex items-center justify-between gap-3">
                                <x-room-status-badge :status="$s" size="sm" />
                                <span class="text-sm font-semibold tabular-nums text-slate-700">{{ $totals[$s] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <x-room-status-legend stacked />
            </div>
        @endif
    </section>

    {{-- ================= MAP RUANGAN ================= --}}
    <section x-ref="roomMap" aria-labelledby="judul-map-ruangan" class="scroll-mt-24 space-y-4"
             @if ($mode === 'dashboard') x-show="building !== null" x-cloak x-transition.opacity.duration.200ms @endif>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                @if ($mode === 'dashboard')
                    <button type="button" x-on:click="choose(null); window.scrollTo({ top: 0, behavior: 'smooth' })"
                            class="mb-1 inline-flex items-center gap-1 rounded text-sm font-medium text-indigo-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15l-5-5 5-5" /></svg>
                        Kembali ke Peta Gedung
                    </button>
                @endif
                <h2 id="judul-map-ruangan" class="text-lg font-semibold text-slate-900">
                    Map Ruangan · <span x-text="heading">Semua Ruangan</span>
                </h2>
                <p class="text-sm text-slate-500">
                    <span x-text="visible">{{ $items->count() }}</span> ruangan · status untuk {{ $contextLabel }}
                </p>
            </div>

            @if ($mode === 'dashboard' && \Illuminate\Support\Facades\Route::has('monitoring.index'))
                <a x-bind:href="'{{ route('monitoring.index') }}' + (building ? '?building=' + building : '')"
                   href="{{ route('monitoring.index') }}"
                   class="inline-flex items-center gap-1.5 self-start rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50 sm:self-auto">
                    Buka Map Ruangan
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5l5 5-5 5" /></svg>
                </a>
            @endif
        </div>

        {{-- Chip gedung (pilih cepat) --}}
        <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0" role="tablist" aria-label="Pilih gedung">
            <div class="flex w-max gap-2">
                @foreach (collect(['' => ['name' => 'Semua']])->merge($buildingMeta) as $key => $meta)
                    <button type="button" role="tab"
                            x-on:click="choose(@js((string) $key))"
                            x-bind:aria-selected="(building ?? '') === @js((string) $key)"
                            x-bind:class="(building ?? '') === @js((string) $key) ? 'bg-indigo-600 text-white ring-indigo-600' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'"
                            class="inline-flex items-center gap-2 whitespace-nowrap rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 ring-inset transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                        {{ $meta['name'] }}
                        <span class="rounded-full bg-black/5 px-1.5 text-xs tabular-nums" x-text="counts[@js((string) $key)] ?? 0">{{ $visibleCounts[(string) $key] ?? 0 }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <x-room-filter-bar :filters="$filters" />

        @if ($mode === 'monitoring')
            <x-room-status-legend compact />
        @endif

        {{-- Grid kartu ruangan --}}
        <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3" role="list">
            @foreach ($items as $room)
                <li x-show="!building || building === @js($room['building'])" x-transition.opacity.duration.150ms>
                    <x-room-card :room="$room" :filters="$filters" />
                </li>
            @endforeach
        </ul>

        {{-- Kosong --}}
        <div x-show="visible === 0" x-cloak
             class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <svg class="mx-auto h-10 w-10 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">
                <path d="M4 20V5h10v15M14 10h6v10M2.5 20h19" />
            </svg>
            <p class="mt-3 font-semibold text-slate-700">Tidak ada ruangan yang cocok</p>
            <p class="mt-1 text-sm text-slate-500">Coba ganti gedung atau longgarkan filter jenis dan kapasitas.</p>
        </div>
    </section>
</div>
