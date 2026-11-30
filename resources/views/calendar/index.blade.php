{{--
    Kalender Ketersediaan Ruangan — Langkah 3.

    KONTRAK UNTUK BACKEND (Marsha):
    1. Halaman : GET calendar.show {room} → view('calendar.index', ['room' => $room])
                 Query opsional: date, start_time, end_time, building (untuk tombol kembali).
                 $room : model Room (id, code, name, type, location, capacity, is_active).
    2. JSON    : GET calendar.events {room} ?start=<ISO8601>&end=<ISO8601>
                 Balasan: array langsung, atau dibungkus { "data": [...] }:
                 [
                   { "id": "jadwal-1",  "type": "jadwal",  "title": "XI RPL 1 · Pemrograman Web",
                     "start": "2026-12-07T07:30:00", "end": "2026-12-07T09:30:00", "note": "Nama guru" },
                   { "id": "booking-9", "type": "dipesan", "title": "Rapat OSIS",
                     "start": "2026-12-08T13:00:00", "end": "2026-12-08T15:00:00" },
                   { "id": "blokir-2",  "type": "blokir",  "title": "Perawatan perangkat",
                     "start": "2026-12-10", "end": "2026-12-12", "allDay": true }
                 ]
                 - type  : 'jadwal' | 'dipesan' | 'blokir'. "note" opsional.
                 - Waktu : jam lokal sekolah TANPA akhiran "Z" atau offset, supaya jam tidak bergeser.
                 - allDay: "end" EKSKLUSIF. Blokir 10–11 Des → end = 2026-12-12 (end_date + 1 hari).
                 - Jadwal mingguan juga boleh: "daysOfWeek": [1], "startTime": "07:30", "endTime": "09:30"
                   (1–5 = Senin–Jumat, sama dengan class_schedules.day_of_week).
    3. Form    : GET bookings.create ?room_id=&date=&start_time=&end_time=

    Tanpa $room / tanpa route calendar.events → DUMMY DATA. View & JS tidak mengecek bentrok.
--}}
<x-app-layout>
    @php
        $roomData = $room ?? null;
        $isDummyRoom = $roomData === null;

        if ($isDummyRoom) {
            /* DUMMY DATA — hapus setelah controller Marsha mengirim $room */
            $roomData = [
                'id' => 5, 'code' => 'LAB-RPL1', 'name' => 'Lab Komputer RPL 1', 'type' => 'lab',
                'location' => 'Gedung B, Lantai 1', 'capacity' => 40, 'is_active' => true,
            ];
            /* END DUMMY DATA */
        }

        $roomId = data_get($roomData, 'id');
        $roomName = data_get($roomData, 'name');
        $type = data_get($roomData, 'type');
        $type = $type instanceof \App\Enums\RoomType ? $type : \App\Enums\RoomType::tryFrom((string) $type);
        $isLab = $type === \App\Enums\RoomType::Lab;

        // Ruangan contoh tidak boleh memanggil endpoint ruangan asli.
        $eventsUrl = ! $isDummyRoom && \Illuminate\Support\Facades\Route::has('calendar.events')
            ? route('calendar.events', ['room' => $roomId])
            : null;

        $dummyEvents = [];
        if ($eventsUrl === null) {
            /* DUMMY DATA — tidak dipakai lagi begitu route calendar.events tersedia */
            $monday = now()->startOfWeek();
            $day = fn (int $offset) => $monday->copy()->addDays($offset)->toDateString();

            $dummyEvents = [
                ['id' => 'jadwal-1', 'type' => 'jadwal', 'title' => 'XI RPL 1 · Pemrograman Web', 'note' => 'Budi Santoso, S.Kom.', 'daysOfWeek' => [1], 'startTime' => '07:30', 'endTime' => '09:30'],
                ['id' => 'jadwal-2', 'type' => 'jadwal', 'title' => 'XII RPL 1 · Pemrograman Mobile', 'note' => 'Ahmad Fauzi, S.T.', 'daysOfWeek' => [1], 'startTime' => '10:00', 'endTime' => '12:00'],
                ['id' => 'jadwal-3', 'type' => 'jadwal', 'title' => 'X RPL 1 · Dasar Pemrograman', 'note' => 'Budi Santoso, S.Kom.', 'daysOfWeek' => [3], 'startTime' => '07:30', 'endTime' => '09:30'],
                ['id' => 'booking-1', 'type' => 'dipesan', 'title' => 'Rapat OSIS', 'start' => $day(1) . 'T13:00:00', 'end' => $day(1) . 'T15:00:00'],
                ['id' => 'booking-2', 'type' => 'dipesan', 'title' => 'Latihan Lomba LKS', 'start' => $day(3) . 'T09:00:00', 'end' => $day(3) . 'T12:00:00'],
                ['id' => 'blokir-1', 'type' => 'blokir', 'title' => 'Perawatan perangkat', 'start' => $day(4), 'end' => $day(5), 'allDay' => true],
            ];
            /* END DUMMY DATA */
        }

        // Nilai awal input: isian lama → query string. Nilai berbentuk array diabaikan.
        $initial = function (string $key) {
            $value = old($key, request()->query($key));

            return is_string($value) ? $value : '';
        };
        $date = $initial('date');
        $startTime = $initial('start_time');
        $endTime = $initial('end_time');

        $backRoute = collect(['monitoring.index', 'dashboard'])
            ->first(fn ($name) => \Illuminate\Support\Facades\Route::has($name));
        $backUrl = $backRoute
            ? route($backRoute, array_filter([
                'building' => $initial('building'),
                'date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
            ]))
            : url('/');

        // Hanya mengatur tampilan tombol; hak pengajuan tetap divalidasi server.
        $user = auth()->user();
        $canContinue = $user && ($user->hasRole('guru') || $user->isActiveOfficer());
        $hasBookingForm = \Illuminate\Support\Facades\Route::has('bookings.create');

        $input = 'block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
        $label = 'mb-1.5 block text-sm font-medium text-slate-700';
    @endphp

    <x-slot name="title">Kalender {{ $roomName }}</x-slot>

    <div class="space-y-6">
        {{-- ================= HEADER RUANGAN ================= --}}
        <div>
            <a href="{{ $backUrl }}"
               class="mb-3 inline-flex items-center gap-1 rounded text-sm font-medium text-indigo-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15l-5-5 5-5" /></svg>
                Kembali ke Map Ruangan
            </a>

            <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <p class="font-mono text-xs font-medium text-slate-500">{{ data_get($roomData, 'code') }}</p>
                    <div class="mt-0.5 flex flex-wrap items-center gap-2">
                        <h1 class="break-words text-2xl font-bold tracking-tight text-slate-900">{{ $roomName }}</h1>
                        @if (data_get($roomData, 'is_active') === false)
                            <x-room-status-badge status="nonaktif" label="Nonaktif" />
                        @endif
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-3">
                    @foreach ([
                        'Jenis' => $type?->label() ?? '—',
                        'Kapasitas' => data_get($roomData, 'capacity') . ' orang',
                        'Lokasi' => data_get($roomData, 'location'),
                    ] as $term => $value)
                        <div class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2 sm:block">
                            <dt class="text-xs text-slate-500">{{ $term }}</dt>
                            <dd class="font-semibold text-slate-800 sm:mt-0.5">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>

        @if ($isDummyRoom || $eventsUrl === null)
            <div class="rounded-xl border border-dashed border-amber-300 bg-amber-50/70 px-4 py-3 text-sm text-amber-900">
                <span class="font-semibold">Mode pratinjau.</span>
                {{ $isDummyRoom ? 'Data ruangan dan isi kalender' : 'Isi kalender' }} di bawah masih contoh dan belum terhubung ke server. Jangan dipakai untuk menentukan ketersediaan.
            </div>
        @endif

        {{-- ================= KETENTUAN ================= --}}
        <section aria-labelledby="judul-ketentuan" class="rounded-xl border border-indigo-100 bg-indigo-50/70 p-4 sm:p-5">
            <h2 id="judul-ketentuan" class="font-semibold text-indigo-950">Ketentuan Peminjaman</h2>
            <ul class="mt-3 grid gap-3 text-sm sm:grid-cols-2 xl:grid-cols-4">
                @foreach ([
                    ['title' => 'Minimal H-2', 'desc' => 'Ajukan paling lambat 2 hari sebelum tanggal pemakaian.'],
                    ['title' => '07.00–17.00', 'desc' => 'Peminjaman hanya pada jam operasional.'],
                    ['title' => 'Maksimal 4 jam', 'desc' => 'Batas durasi untuk setiap pengajuan.'],
                    ['title' => 'Khusus Lab', 'desc' => 'Wajib dengan pendampingan guru.', 'highlight' => $isLab],
                ] as $rule)
                    @php $highlight = $rule['highlight'] ?? false; @endphp
                    <li class="rounded-lg bg-white p-3 ring-1 {{ $highlight ? 'ring-2 ring-indigo-500' : 'ring-indigo-100' }}">
                        <p class="font-semibold text-slate-900">{{ $rule['title'] }}</p>
                        <p class="mt-0.5 text-slate-600">{{ $rule['desc'] }}</p>
                        @if ($highlight)
                            <p class="mt-1 text-xs font-semibold text-indigo-700">Berlaku untuk ruangan ini</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- ================= KALENDER + PEMILIH WAKTU ================= --}}
        <div data-room-calendar data-events-url="{{ $eventsUrl }}" class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
            @if ($eventsUrl === null)
                {{-- DUMMY DATA: JSON contoh, formatnya sama dengan kontrak calendar.events --}}
                <script type="application/json" data-calendar-dummy>{!! json_encode($dummyEvents, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) !!}</script>
            @endif

            <section aria-labelledby="judul-kalender" class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <h2 id="judul-kalender" class="font-semibold text-slate-900">Kalender Ketersediaan</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Klik slot untuk mengisi tanggal dan jam mulai, atau seret untuk memilih rentang jam. Di layar sentuh, tahan sebentar sebelum menyeret.
                </p>

                <ul class="mt-3 flex flex-wrap items-center gap-2" aria-label="Legenda kalender">
                    <li><x-room-status-badge status="jadwal" size="sm" /></li>
                    <li><x-room-status-badge status="dipesan" size="sm" /></li>
                    <li><x-room-status-badge status="blokir" label="Tanggal Blokir" size="sm" /></li>
                    <li class="text-xs text-slate-500">Tanpa warna = tidak ada data pada waktu itu</li>
                </ul>

                <div data-calendar-error hidden role="alert"
                     class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    <p class="font-semibold">Kalender gagal dimuat</p>
                    <p class="mt-0.5">Data mungkin tidak lengkap. Kalender yang kosong belum tentu berarti ruangan tersedia.</p>
                    <div class="mt-3 flex flex-wrap gap-4">
                        <button type="button" data-calendar-retry class="rounded font-semibold underline focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">Coba lagi</button>
                        <a href="{{ request()->fullUrl() }}" class="rounded font-semibold underline focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">Muat ulang halaman</a>
                    </div>
                </div>

                <p data-calendar-loading role="status" class="mt-4 text-sm text-slate-500">Memuat kalender…</p>
                <noscript><p class="mt-2 text-sm text-slate-600">Aktifkan JavaScript untuk melihat kalender.</p></noscript>

                <div data-calendar class="siperan-calendar mt-4"></div>

                <p data-calendar-pick role="status" class="mt-3 text-sm font-medium text-indigo-700"></p>

                {{-- Detail event yang diklik (diisi calendar.js) --}}
                <div aria-live="polite">
                    <div data-calendar-detail hidden class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0 break-words">
                                <p data-detail-status class="text-xs font-semibold text-slate-600"></p>
                                <p data-detail-title class="mt-0.5 font-semibold text-slate-900"></p>
                                <p data-detail-time class="mt-0.5 text-slate-600"></p>
                                <p data-detail-note class="text-slate-500"></p>
                            </div>
                            <button type="button" data-detail-close
                                    class="shrink-0 rounded px-2 py-1 font-medium text-slate-600 hover:bg-slate-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <section data-calendar-picker aria-labelledby="judul-waktu"
                     class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 xl:sticky xl:top-24">
                <h2 id="judul-waktu" class="font-semibold text-slate-900">Pilih Tanggal & Waktu</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $canContinue ? 'Ketersediaan dan ketentuan diperiksa server saat pengajuan dikirim.' : 'Ubah tanggal untuk berpindah di kalender.' }}
                </p>

                <form method="GET" action="{{ $canContinue && $hasBookingForm ? route('bookings.create') : $backUrl }}"
                      @unless ($canContinue && $hasBookingForm) onsubmit="return false" @endunless
                      class="mt-4 space-y-4">
                    <input type="hidden" name="room_id" value="{{ $roomId }}">

                    <div>
                        <label for="pick-date" class="{{ $label }}">Tanggal</label>
                        <input id="pick-date" type="date" name="date" value="{{ $date }}" required class="{{ $input }}">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        {{-- min/max hanya petunjuk input; validasi resmi di server --}}
                        <div class="min-w-0">
                            <label for="pick-start" class="{{ $label }}">Jam mulai</label>
                            <input id="pick-start" type="time" name="start_time" value="{{ $startTime }}" min="07:00" max="17:00" required class="{{ $input }}">
                        </div>
                        <div class="min-w-0">
                            <label for="pick-end" class="{{ $label }}">Jam selesai</label>
                            <input id="pick-end" type="time" name="end_time" value="{{ $endTime }}" min="07:00" max="17:00" required class="{{ $input }}">
                        </div>
                    </div>

                    @if ($canContinue)
                        <button type="submit" @disabled(! $hasBookingForm)
                                class="flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-600">
                            Lanjut ke Formulir Pengajuan
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5l5 5-5 5" /></svg>
                        </button>
                        @unless ($hasBookingForm)
                            <p class="text-xs text-slate-500">Formulir pengajuan segera tersedia.</p>
                        @endunless
                    @else
                        <div role="note" class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900">
                            <p class="font-semibold">Kamu hanya dapat melihat ketersediaan</p>
                            <p class="mt-1">
                                @if ($user?->hasRole('siswa'))
                                    Pengajuan hanya untuk guru atau siswa pengurus organisasi yang aktif. Jika kamu pengurus tetapi melihat pesan ini, hubungi Admin Sarpras untuk memeriksa data jabatanmu.
                                @else
                                    Pengajuan ruangan hanya untuk guru atau siswa pengurus organisasi yang aktif.
                                @endif
                            </p>
                        </div>
                    @endif
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
