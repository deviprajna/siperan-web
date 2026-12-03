{{--
    Peta maket sekolah (isometrik, gaya papan permainan).

    <x-map.school-map :buildings="$buildings" />

    Harus berada di dalam scope Alpine yang menyediakan: selected, hover, select(code)
    (lihat monitoring/partials/map-page.blade.php).

    Aturan tampilan (BUKAN logika bisnis):
      - building.matches > 0  → menyala (atap biru), bisa diklik
      - building.matches == 0 → pudar (opacity + grayscale), tidak bisa diklik
      - area pendukung (Kantin, Masjid, Parkir) → penanda, tidak bisa diklik
    Angka matches dihitung server.
--}}
@props(['buildings' => []])

@php
    $byCode = collect($buildings)->keyBy(fn ($b) => (string) data_get($b, 'code'));
    $geo = (require resource_path('views/components/map/_geometry.php'))(
        $byCode->map(fn ($b) => (int) data_get($b, 'floors', 1))->all()
    );
    $stateOf = function (array $it) use ($byCode) {
        if (! $it['bookable']) {
            return 'landmark';
        }
        $b = $byCode->get($it['code']);

        return $b && (int) data_get($b, 'matches', 0) > 0 ? 'active' : 'dimmed';
    };
@endphp

<div {{ $attributes->class(['relative select-none']) }} style="aspect-ratio: {{ $geo['width'] }} / {{ $geo['height'] }}">
    <svg viewBox="0 0 {{ $geo['width'] }} {{ $geo['height'] }}" class="absolute inset-0 h-full w-full overflow-visible"
         aria-hidden="true" focusable="false">
        {{-- Papan dasar --}}
        <polygon class="map-board-left" points="{{ $geo['board']['left'] }}" />
        <polygon class="map-board-right" points="{{ $geo['board']['right'] }}" />
        <polygon class="map-board-top" points="{{ $geo['board']['top'] }}" />
        <path class="map-plaza" d="{{ $geo['board']['plaza'] }}" />
        <path class="map-grid" d="{{ $geo['board']['grid'] }}" />

        {{-- Cincin sorotan gedung terpilih --}}
        @foreach ($geo['items'] as $it)
            @if ($it['bookable'] && $stateOf($it) === 'active')
                <polygon class="map-ring" points="{{ $it['footprint'] }}"
                         x-bind:class="{ 'is-on': selected === @js($it['code']) }" />
            @endif
        @endforeach

        {{-- Bangunan & pohon, urut dari belakang ke depan --}}
        @foreach ($geo['items'] as $it)
            @if ($it['kind'] === 'tree')
                <g class="map-tree">
                    <ellipse class="map-tree-shadow" cx="{{ $it['cx'] + 5 }}" cy="{{ $it['cy'] + 1 }}" rx="12" ry="5" />
                    <line class="map-tree-trunk" x1="{{ $it['cx'] }}" y1="{{ $it['cy'] }}" x2="{{ $it['cx'] }}" y2="{{ $it['cy'] - 7 }}" />
                    <circle class="map-tree-crown" cx="{{ $it['cx'] - 5 }}" cy="{{ $it['cy'] - 12 }}" r="7" />
                    <circle class="map-tree-crown" cx="{{ $it['cx'] + 5 }}" cy="{{ $it['cy'] - 12 }}" r="7" />
                    <circle class="map-tree-crown" cx="{{ $it['cx'] }}" cy="{{ $it['cy'] - 20 }}" r="8" />
                    <circle class="map-tree-shine" cx="{{ $it['cx'] - 3 }}" cy="{{ $it['cy'] - 23 }}" r="2.5" />
                </g>
                @continue
            @endif

            @php
                $st = $stateOf($it);
                $code = $it['code'];
                $x = $it['extra'];
            @endphp
            <g class="map-item map-{{ $it['kind'] }} is-{{ $st }}" data-code="{{ $code }}"
               @if ($st === 'active')
                   x-on:click="select(@js($code))"
                   x-on:mouseenter="hover = @js($code)"
                   x-on:mouseleave="hover = null"
                   x-bind:class="{ 'is-selected': selected === @js($code), 'is-hover': hover === @js($code) }"
               @endif>

                @isset($x['minaret'])
                    <polygon class="map-face-left" points="{{ $x['minaret']['left'] }}" />
                    <polygon class="map-face-right" points="{{ $x['minaret']['right'] }}" />
                    <polygon class="map-face-top" points="{{ $x['minaret']['top'] }}" />
                    <path class="map-roof" d="{{ $x['minaretCap'] }}" />
                @endisset

                <polygon class="map-face-left" points="{{ $it['faces']['left'] }}" />
                <polygon class="map-face-right" points="{{ $it['faces']['right'] }}" />
                <polygon class="map-face-top" points="{{ $it['faces']['top'] }}" />
                @isset($it['roof'])
                    <polygon class="map-roof" points="{{ $it['roof'] }}" />
                @endisset
                @isset($it['windows'])
                    <path class="map-window" d="{{ $it['windows'] }}" />
                @endisset

                @isset($x['canopy'])
                    <polygon class="map-face-left" points="{{ $x['canopy']['left'] }}" />
                    <polygon class="map-face-right" points="{{ $x['canopy']['right'] }}" />
                    <polygon class="map-roof" points="{{ $x['canopy']['top'] }}" />
                @endisset

                @isset($x['court'])
                    <path class="map-court" d="{{ $x['court'] }}" />
                    <ellipse class="map-court" cx="{{ $x['circle']['cx'] }}" cy="{{ $x['circle']['cy'] }}"
                             rx="{{ $x['circle']['rx'] }}" ry="{{ $x['circle']['ry'] }}" />
                @endisset

                @isset($x['dome'])
                    <ellipse class="map-roof" cx="{{ $x['domeBase']['cx'] }}" cy="{{ $x['domeBase']['cy'] }}"
                             rx="{{ $x['domeBase']['rx'] }}" ry="{{ $x['domeBase']['ry'] }}" />
                    <path class="map-dome" d="{{ $x['dome'] }}" />
                @endisset

                @isset($x['stripes'])
                    <path class="map-stripes" d="{{ $x['stripes'] }}" />
                    @foreach ($x['cars'] as $car)
                        <polygon class="map-face-left" points="{{ $car['left'] }}" />
                        <polygon class="map-face-right" points="{{ $car['right'] }}" />
                        <polygon class="map-face-top" points="{{ $car['top'] }}" />
                    @endforeach
                @endisset
            </g>
        @endforeach
    </svg>

    {{-- Label melayang (elemen yang bisa diakses keyboard & pembaca layar) --}}
    @foreach ($geo['items'] as $it)
        @continue($it['kind'] === 'tree')
        @php
            $st = $stateOf($it);
            $code = $it['code'];
            $b = $byCode->get($code);
            $name = $b ? data_get($b, 'name') : ($it['name'] ?? $code);
            $floors = (int) data_get($b, 'floors', 0);
            $matches = (int) data_get($b, 'matches', 0);
        @endphp
        <div class="map-pin" style="left: {{ $it['label']['left'] }}%; top: {{ $it['label']['top'] }}%">
            @if ($st === 'landmark')
                <span class="map-pin-landmark">{{ $name }}</span>
            @else
                <button type="button" class="map-pin-card"
                        @if ($st === 'active')
                            x-on:click="select(@js($code))"
                            x-on:mouseenter="hover = @js($code)"
                            x-on:mouseleave="hover = null"
                            x-bind:aria-pressed="(selected === @js($code)).toString()"
                            aria-pressed="false"
                            aria-label="{{ $name }}, {{ $matches }} ruangan cocok. Tampilkan ruangan."
                        @else
                            disabled aria-disabled="true"
                            aria-label="{{ $name }}, tidak ada ruangan yang cocok."
                        @endif>
                    <span class="flex items-center gap-1.5">
                        <span class="font-display text-xs font-bold text-ink sm:text-sm">{{ $name }}</span>
                        <span class="floor-chip hidden sm:inline-flex">
                            {{ $floors > 0 ? $floors . ' lantai' : 'Area luar' }}
                        </span>
                    </span>
                    @if ($st === 'active')
                        <span class="map-chip map-chip-on">
                            <x-ui.icon name="check-circle" class="h-3 w-3 sm:h-3.5 sm:w-3.5" />
                            {{ $matches }} <span class="sm:hidden">cocok</span><span class="hidden sm:inline">ruangan cocok</span>
                        </span>
                    @else
                        <span class="map-chip map-chip-off">
                            <x-ui.icon name="no-symbol" class="h-3 w-3 sm:h-3.5 sm:w-3.5" />
                            <span class="sm:hidden">Tidak cocok</span><span class="hidden sm:inline">{{ $b ? 'Tidak ada yang cocok' : 'Belum ada data' }}</span>
                        </span>
                    @endif
                </button>
            @endif
        </div>
    @endforeach
</div>
