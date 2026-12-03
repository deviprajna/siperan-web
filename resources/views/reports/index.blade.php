{{--
    Laporan Peminjaman (Admin Sarpras & Kepala Sekolah).

    KONTRAK UNTUK BACKEND (Marsha — ReportController):
    GET reports.index, middleware auth + role:admin,kepsek → view('reports.index', [
        'bookings' => Booking::with(['room', 'user', 'organization', 'processor'])-> ...filter... ->get(),
        'summary'  => [
            'total' => 6,          // semua status, termasuk menunggu dan dibatalkan
            'approved' => 2, 'rejected' => 1, 'finished' => 1,
            'busiest_room' => ['name' => 'Aula Utama', 'count' => 2],   // null jika tidak ada data
        ],
        'rooms'    => Room::orderBy('name')->get(),   // termasuk ruangan nonaktif, karena riwayatnya tetap ada
        'filters'  => [...],       // filter yang BENAR-BENAR dipakai, termasuk nilai bawaan dari server
    ])
    Query / isi $filters:
        period = 'month' → month (YYYY-MM)
        period = 'range' → start_date, end_date (YYYY-MM-DD)
        room_id          → opsional, kosong = semua ruangan
    Tanpa tanggal = semua tanggal. $summary harus memakai filter yang sama dengan $bookings.
    Gunakan get(), bukan paginate(), supaya cetakan berisi semua data.

    Tanpa $bookings → DUMMY DATA. Semua angka dihitung server; view hanya menampilkan.
--}}
<x-app-layout>
    <x-slot name="title">Laporan Peminjaman</x-slot>

    @push('styles')
        <style>
            @page { size: A4 landscape; margin: 12mm; }
        </style>
    @endpush

    @php
        $source = $bookings ?? null;
        $isDummy = $source === null;
        $stats = $summary ?? [];
        $roomList = $rooms ?? [];

        if ($isDummy) {
            /* DUMMY DATA — hapus setelah controller Marsha mengirim $bookings, $summary, $rooms, dan $filters */
            $dummy = fn (int $days, string $start, string $end, string $room, string $user, ?string $organization, string $event, string $status, ?string $admin) => [
                'booking_date' => now()->addDays($days)->toDateString(), 'start_time' => $start, 'end_time' => $end,
                'room' => ['name' => $room], 'user' => ['name' => $user],
                'organization' => $organization ? ['name' => $organization] : null,
                'event_name' => $event, 'status' => $status,
                'processor' => $admin ? ['name' => $admin] : null,
            ];

            $source = [
                $dummy(5, '09:00', '11:00', 'Aula Utama', 'Andi Contoh', 'OSIS', 'Rapat Classmeeting', 'approved', 'Admin Contoh'),
                $dummy(4, '13:00', '15:00', 'Lab Komputer RPL 1', 'Guru Contoh', null, 'Pembinaan Lomba LKS', 'approved', 'Admin Contoh'),
                $dummy(3, '10:00', '12:00', 'Ruang Rapat Utama', 'Dewi Contoh', 'MPK', 'Rapat Evaluasi', 'rejected', 'Admin Contoh'),
                $dummy(2, '13:00', '15:00', 'Aula Utama', 'Sari Contoh', 'PMR', 'Pelatihan Pertolongan Pertama', 'pending', null),
                $dummy(1, '15:00', '17:00', 'Lapangan Basket', 'Guru Contoh', null, 'Latihan Basket', 'cancelled', null),
                $dummy(-3, '08:00', '10:00', 'Ruang Kelas X RPL 2', 'Andi Contoh', 'OSIS', 'Pertemuan Pengurus', 'finished', 'Admin Contoh'),
            ];
            $stats = ['total' => 6, 'approved' => 2, 'rejected' => 1, 'finished' => 1, 'busiest_room' => ['name' => 'Aula Utama', 'count' => 2]];
            $roomList = [['id' => 8, 'name' => 'Aula Utama'], ['id' => 5, 'name' => 'Lab Komputer RPL 1'], ['id' => 10, 'name' => 'Ruang Rapat Utama']];
            /* END DUMMY DATA */
        }

        $formatDate = fn ($value, string $format = 'j F Y') => $value
            ? rescue(fn () => \Illuminate\Support\Carbon::parse($value)->locale('id')->translatedFormat($format), '—', false)
            : '—';
        $formatTime = fn ($value) => str_replace(':', '.', substr((string) $value, 0, 5));

        // Filter dari server; jika tidak dikirim, pakai query string. Nilai berbentuk array diabaikan.
        $activeFilters = $filters ?? request()->query();
        $filter = function (string $key) use ($activeFilters) {
            $value = data_get($activeFilters, $key);

            return is_scalar($value) ? (string) $value : '';
        };
        $period = $filter('period') === 'range' ? 'range' : 'month';
        $month = $filter('month');
        $startDate = $filter('start_date');
        $endDate = $filter('end_date');
        $roomId = $filter('room_id');

        $periodLabel = match (true) {
            $period === 'month' && $month !== '' => $formatDate("{$month}-01", 'F Y'),
            $period === 'range' && $startDate !== '' && $endDate !== '' => $formatDate($startDate) . ' – ' . $formatDate($endDate),
            $period === 'range' && $startDate !== '' => 'Mulai ' . $formatDate($startDate),
            $period === 'range' && $endDate !== '' => 'Sampai ' . $formatDate($endDate),
            default => 'Semua tanggal',
        };
        $selectedRoom = collect($roomList)->first(fn ($room) => (string) data_get($room, 'id') === $roomId);
        $roomLabel = $roomId === '' ? 'Semua ruangan' : (data_get($selectedRoom, 'name') ?? 'Ruangan terpilih');
        $hasFilter = $month . $startDate . $endDate . $roomId !== '';

        $paginator = $source instanceof \Illuminate\Contracts\Pagination\Paginator ? $source : null;
        $rows = collect($paginator ? $paginator->items() : $source);

        $action = \Illuminate\Support\Facades\Route::has('reports.index') ? route('reports.index') : url()->current();
        $busiest = data_get($stats, 'busiest_room');
        $cards = [
            ['label' => 'Total', 'key' => 'total', 'note' => 'Semua status', 'class' => 'border-slate-200 bg-white text-slate-900'],
            ['label' => 'Disetujui', 'key' => 'approved', 'note' => null, 'class' => 'border-emerald-200 bg-emerald-50 text-emerald-900'],
            ['label' => 'Ditolak', 'key' => 'rejected', 'note' => null, 'class' => 'border-rose-200 bg-rose-50 text-rose-900'],
            ['label' => 'Selesai', 'key' => 'finished', 'note' => null, 'class' => 'border-indigo-200 bg-indigo-50 text-indigo-900'],
        ];
        $input = 'block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
        $label = 'mb-1.5 block text-sm font-medium text-slate-700';
    @endphp

    {{-- Kop laporan (hanya saat dicetak). Di luar space-y supaya tidak menambah jarak di layar. --}}
    <div class="mb-3 hidden border-b-2 border-slate-800 pb-2 text-center print:block">
        <p class="text-lg font-bold">SMK Nusantara Mandiri</p>
        <p class="text-sm">SIPERAN · Sistem Peminjaman Ruangan</p>
    </div>

    <div class="space-y-6 print:space-y-3">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 print:text-xl">Laporan Peminjaman Ruangan</h1>
                <p class="mt-1 break-words text-sm text-slate-600">Periode: {{ $periodLabel }} · Ruangan: {{ $roomLabel }}</p>
            </div>
            <x-admin.button variant="secondary" class="shrink-0 self-start print:hidden sm:self-auto" x-data x-on:click="window.print()">
                Cetak Laporan
            </x-admin.button>
        </div>

        @if ($isDummy)
            {{-- Sengaja ikut tercetak supaya data contoh tidak dikira laporan resmi --}}
            <div class="rounded-xl border border-dashed border-amber-300 bg-amber-50/70 px-4 py-3 text-sm text-amber-900">
                <span class="font-semibold">Mode pratinjau: DATA CONTOH.</span> Bukan laporan resmi. Filter belum mengubah angka dan isi tabel.
            </div>
        @endif

        {{-- ================= FILTER ================= --}}
        <form method="GET" action="{{ $action }}" role="search" aria-label="Filter laporan" x-data="{ period: @js($period) }"
              class="grid gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm print:hidden sm:grid-cols-2 xl:grid-cols-[12rem_1fr_1fr_auto] xl:items-end">
            <div class="min-w-0">
                <label for="filter-period" class="{{ $label }}">Jenis periode</label>
                <select id="filter-period" name="period" x-model="period" autocomplete="off" class="{{ $input }}">
                    <option value="month" @selected($period === 'month')>Bulan</option>
                    <option value="range" @selected($period === 'range')>Rentang tanggal</option>
                </select>
            </div>

            {{-- Input yang disembunyikan juga dinonaktifkan supaya tidak ikut terkirim --}}
            <div class="min-w-0" x-show="period === 'month'" @if ($period !== 'month') x-cloak @endif>
                <label for="filter-month" class="{{ $label }}">Bulan</label>
                <input id="filter-month" type="month" name="month" value="{{ $month }}" placeholder="YYYY-MM" pattern="\d{4}-\d{2}"
                       @disabled($period !== 'month') x-bind:disabled="period !== 'month'" class="{{ $input }}">
            </div>
            <div class="grid min-w-0 gap-4 min-[420px]:grid-cols-2" x-show="period === 'range'" @if ($period !== 'range') x-cloak @endif>
                <div class="min-w-0">
                    <label for="filter-start" class="{{ $label }}">Dari tanggal</label>
                    <input id="filter-start" type="date" name="start_date" value="{{ $startDate }}"
                           @disabled($period !== 'range') x-bind:disabled="period !== 'range'" class="{{ $input }}">
                </div>
                <div class="min-w-0">
                    <label for="filter-end" class="{{ $label }}">Sampai tanggal</label>
                    <input id="filter-end" type="date" name="end_date" value="{{ $endDate }}"
                           @disabled($period !== 'range') x-bind:disabled="period !== 'range'" class="{{ $input }}">
                </div>
            </div>

            <div class="min-w-0">
                <label for="filter-room" class="{{ $label }}">Ruangan</label>
                <select id="filter-room" name="room_id" class="{{ $input }}">
                    <option value="">Semua ruangan</option>
                    @foreach ($roomList as $room)
                        <option value="{{ data_get($room, 'id') }}" @selected($roomId === (string) data_get($room, 'id'))>{{ data_get($room, 'name') }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2">
                <x-admin.button type="submit" class="flex-1 xl:flex-none">Tampilkan</x-admin.button>
                @if ($hasFilter)
                    <x-admin.button :href="$action" variant="secondary">Reset</x-admin.button>
                @endif
            </div>
        </form>

        {{-- ================= RINGKASAN ================= --}}
        <dl aria-label="Ringkasan laporan" class="grid grid-cols-2 gap-3 lg:grid-cols-5 print:grid-cols-5 print:gap-2">
            @foreach ($cards as $card)
                <div class="min-w-0 rounded-xl border p-4 shadow-sm print:p-2 {{ $card['class'] }}">
                    <dt class="text-sm font-semibold">{{ $card['label'] }}</dt>
                    <dd class="mt-1 text-2xl font-bold tabular-nums print:text-lg">{{ data_get($stats, $card['key'], '—') }}</dd>
                    @if ($card['note'])
                        <dd class="text-xs text-slate-500">{{ $card['note'] }}</dd>
                    @endif
                </div>
            @endforeach
            <div class="col-span-2 min-w-0 rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-900 shadow-sm lg:col-span-1 print:col-span-1 print:p-2">
                <dt class="text-sm font-semibold">Ruangan Teramai</dt>
                <dd class="mt-1 break-words text-lg font-bold print:text-sm">{{ data_get($busiest, 'name') ?? '—' }}</dd>
                @if (data_get($busiest, 'count') !== null)
                    <dd class="text-xs">{{ data_get($busiest, 'count') }} pengajuan</dd>
                @endif
            </div>
        </dl>

        {{-- ================= TABEL ================= --}}
        @if ($paginator?->hasPages())
            <p role="note" class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Tabel ini hanya memuat halaman {{ $paginator->currentPage() }}. Hasil cetak juga hanya berisi halaman ini.
            </p>
        @endif

        <x-admin.table id="judul-laporan" title="Daftar Peminjaman"
                       :headings="['Tanggal & jam', 'Ruangan', 'Pemohon', 'Kegiatan', 'Status', 'Diproses oleh']"
                       :empty="$rows->isEmpty() ? 'Tidak ada peminjaman pada periode dan ruangan ini.' : null">
            @foreach ($rows as $booking)
                <tr>
                    <td class="whitespace-nowrap">
                        <span class="block font-medium text-slate-900">{{ $formatDate(data_get($booking, 'booking_date'), 'j M Y') }}</span>
                        <span class="tabular-nums">{{ $formatTime(data_get($booking, 'start_time')) }}–{{ $formatTime(data_get($booking, 'end_time')) }}</span>
                    </td>
                    <td>{{ data_get($booking, 'room.name') ?? '—' }}</td>
                    <td>
                        <span class="block font-medium text-slate-900">{{ data_get($booking, 'user.name') ?? '—' }}</span>
                        <span class="text-xs text-slate-500">{{ data_get($booking, 'organization.name') ?? 'Tanpa organisasi' }}</span>
                    </td>
                    <td class="break-words">{{ data_get($booking, 'event_name') }}</td>
                    <td><x-booking-status-badge :status="data_get($booking, 'status')" size="sm" /></td>
                    <td>{{ data_get($booking, 'processor.name') ?? '—' }}</td>
                </tr>
            @endforeach
        </x-admin.table>

        <x-pagination :paginator="$paginator" class="print:hidden" />
    </div>
</x-app-layout>
