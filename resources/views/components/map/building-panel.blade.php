{{--
    Panel samping peta: daftar gedung (saat belum memilih) atau daftar ruangan gedung terpilih.
    Berbagi state Alpine (selected, hover, select) dengan <x-map.school-map>.

    <x-map.building-panel :buildings="$buildings" :booking-query="$bookingQuery" :reset-url="..." :can-submit="$canSubmit" />

    $bookingQuery = tanggal & jam terpilih dengan nama field formulir (booking_date, start_time, end_time),
    diteruskan ke bookings.create supaya formulir terisi otomatis.
--}}
@props([
    'buildings' => [],
    'bookingQuery' => [],
    'resetUrl' => null,
    'canSubmit' => false,
])

@php
    $buildings = collect($buildings);
    $activeCount = $buildings->filter(fn ($b) => (int) data_get($b, 'matches', 0) > 0)->count();
    $roomsMatching = $buildings->sum(fn ($b) => (int) data_get($b, 'matches', 0));
    $statusOrder = ['tersedia' => 'Tersedia', 'jadwal' => 'Terisi jadwal', 'dipesan' => 'Sudah dipesan', 'tidak_tersedia' => 'Tidak tersedia'];
    $has = fn ($name) => \Illuminate\Support\Facades\Route::has($name);
    $bookingUrl = fn ($room) => $has('bookings.create') ? route('bookings.create', ['room_id' => data_get($room, 'id')] + $bookingQuery) : null;
    $calendarUrl = fn ($room) => $has('calendar.index') ? route('calendar.index', ['room_id' => data_get($room, 'id')]) : null;
    $floorsLabel = fn ($n) => (int) $n > 0 ? (int) $n . ' lantai' : 'Area luar';
@endphp

<div {{ $attributes }}>
    {{-- ========== Daftar gedung ========== --}}
    <div x-show="!selected">
        <h2 class="font-display text-lg font-bold">Daftar gedung</h2>
        <p class="mt-1 text-sm text-ink-soft" aria-live="polite">
            <span class="font-semibold text-ink">{{ $roomsMatching }} ruangan tersedia</span> di {{ $activeCount }} gedung untuk waktu yang dipilih.
        </p>

        @if ($buildings->isEmpty())
            <div class="flash flash-info mt-4">
                <x-ui.icon name="info" class="mt-0.5 text-brand-600" />
                <div class="flex-1">
                    <p>Tidak ada ruangan dengan jenis atau kapasitas ini.</p>
                    @if ($resetUrl)
                        <a href="{{ $resetUrl }}" class="mt-1 inline-block font-semibold text-brand-700 underline-offset-4 hover:underline">Atur ulang filter</a>
                    @endif
                </div>
            </div>
        @elseif ($roomsMatching === 0)
            <div class="flash flash-info mt-4">
                <x-ui.icon name="info" class="mt-0.5 text-brand-600" />
                <div class="flex-1">
                    <p>Tidak ada ruangan yang tersedia pada waktu ini. Coba ubah tanggal atau jam.</p>
                    @if ($resetUrl)
                        <a href="{{ $resetUrl }}" class="mt-1 inline-block font-semibold text-brand-700 underline-offset-4 hover:underline">Atur ulang filter</a>
                    @endif
                </div>
            </div>
        @endif

        <ul class="mt-4 space-y-3">
            @foreach ($buildings as $b)
                @php
                    $code = (string) data_get($b, 'code');
                    $matches = (int) data_get($b, 'matches', 0);
                    $summary = (array) data_get($b, 'summary', []);
                @endphp
                <li>
                    {{-- Gedung tanpa ruangan tersedia tetap bisa dibuka untuk melihat status tiap ruangan --}}
                    <button type="button" @class(['bld-row', 'opacity-80' => $matches === 0]) x-on:click="select(@js($code))"
                            x-on:mouseenter="hover = @js($code)" x-on:mouseleave="hover = null">
                        <span class="flex items-start justify-between gap-3">
                            <span class="min-w-0">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="font-display font-bold text-ink">{{ data_get($b, 'name') }}</span>
                                    <span class="floor-chip">{{ $floorsLabel(data_get($b, 'floors')) }}</span>
                                </span>
                                <span class="mt-0.5 block text-xs text-ink-muted">{{ data_get($b, 'description') }}</span>
                            </span>
                            <x-ui.icon name="chevron-right" class="mt-1 h-4 w-4 text-brand-600" />
                        </span>

                        <span class="mt-2.5 flex flex-wrap gap-1.5">
                            @if ($matches > 0)
                                <span class="map-chip map-chip-on">
                                    <x-ui.icon name="check-circle" class="h-3.5 w-3.5" />
                                    {{ $matches }} dari {{ data_get($b, 'total', 0) }} ruangan tersedia
                                </span>
                            @else
                                <span class="map-chip map-chip-off">
                                    <x-ui.icon name="no-symbol" class="h-3.5 w-3.5" /> Tidak ada yang tersedia
                                </span>
                            @endif
                        </span>
                        <span class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($statusOrder as $key => $text)
                                @if (($summary[$key] ?? 0) > 0)
                                    <x-ui.room-status-badge :status="$key" :label="$summary[$key] . ' ' . strtolower($text)" />
                                @endif
                            @endforeach
                        </span>
                    </button>
                </li>
            @endforeach
        </ul>
    </div>

    {{-- ========== Ruangan per gedung ========== --}}
    @foreach ($buildings as $b)
        @php
            $code = (string) data_get($b, 'code');
            $matches = (int) data_get($b, 'matches', 0);
        @endphp

        <div x-show="selected === @js($code)" x-cloak>
            <button type="button" x-on:click="select(null)"
                    class="inline-flex items-center gap-1.5 rounded text-sm font-semibold text-brand-700 underline-offset-4 hover:underline">
                <x-ui.icon name="arrow-left" class="h-4 w-4" /> Semua gedung
            </button>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <h2 class="font-display text-xl font-bold">{{ data_get($b, 'name') }}</h2>
                <span class="floor-chip">{{ $floorsLabel(data_get($b, 'floors')) }}</span>
            </div>
            <p class="mt-0.5 text-sm text-ink-soft">{{ data_get($b, 'description') }}</p>
            <p class="mt-3 text-sm text-ink-soft">
                <span class="font-semibold text-ink">{{ $matches }} dari {{ data_get($b, 'total', 0) }} ruangan</span>
                tersedia pada waktu yang dipilih. Ruangan lain ditampilkan pudar.
            </p>

            @foreach (collect(data_get($b, 'rooms', []))->groupBy(fn ($r) => (int) data_get($r, 'floor', 0))->sortKeysDesc() as $floor => $rooms)
                <h3 class="mb-2 mt-5 text-xs font-semibold text-ink-muted">{{ $floor > 0 ? 'Lantai ' . $floor : 'Area luar / lantai tidak tercatat' }}</h3>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                    @foreach ($rooms as $room)
                        <x-map.room-tile :room="$room" :booking-url="$bookingUrl($room)" :calendar-url="$calendarUrl($room)" :can-submit="$canSubmit" />
                    @endforeach
                </div>
            @endforeach
        </div>
    @endforeach
</div>
