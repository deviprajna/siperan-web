{{--
    Ketersediaan ruangan (route calendar.index, CalendarController).
    Data dari controller: $rooms (ruangan aktif). Ruangan terpilih lewat ?room_id= (dicari dari $rooms, tampilan saja).
    Kalender memuat JSON dari calendar.events (?start=&end=&room_id=) lewat resources/js/calendar.js.

    "Pilihan Anda" mengirim GET ke bookings.create dengan room_id, booking_date, start_time, end_time
    (nama field StoreBookingRequest) supaya formulir terisi otomatis.

    BELUM TERHUBUNG (desain referensi rooms/show): pemilih jam per slot butuh $days/slots/max_end dari server
    dan route rooms.show. Sementara memakai kalender FullCalendar + isian jam bebas; validasi tetap di server.
--}}
@extends('layouts.app')

@php
    $has = fn ($name) => \Illuminate\Support\Facades\Route::has($name);
    $rooms = collect($rooms ?? []);
    $roomId = request()->query('room_id');
    $room = is_scalar($roomId) ? $rooms->firstWhere('id', (int) $roomId) : null;

    $rules = [
        'open' => config('siperan.operating_hours.start'),
        'close' => config('siperan.operating_hours.end'),
        'min_days_before' => config('siperan.min_days_before'),
        'max_duration_hours' => config('siperan.max_duration_hours'),
    ];
    $canSubmit = (bool) auth()->user()?->can('create', \App\Models\Booking::class);
    $isLab = $room && $room->type === \App\Enums\RoomType::Lab;

    $eventsUrl = $has('calendar.events') ? route('calendar.events', array_filter(['room_id' => $room?->id])) : null;
    $mapUrl = $has('monitoring.index') ? route('monitoring.index') : ($has('dashboard') ? route('dashboard') : url('/'));

    // Nilai awal pemilih waktu (mis. dari tombol "Ajukan ulang"); hanya isian awal, bukan validasi
    $initial = fn (string $key) => is_string($v = old($key, request()->query($key))) ? $v : '';
@endphp

@section('title', $room ? 'Jadwal ' . $room->name : 'Kalender ruangan')

@section('content')
    <nav aria-label="Breadcrumb" class="text-sm">
        <ol class="flex flex-wrap items-center gap-1.5 text-ink-muted">
            <li><a href="{{ $mapUrl }}" class="inline-flex items-center gap-1.5 font-semibold text-brand-700 underline-offset-4 hover:underline">
                <x-ui.icon name="map" class="h-4 w-4" /> Peta ruangan</a></li>
            <li aria-hidden="true"><x-ui.icon name="chevron-right" class="h-3.5 w-3.5" /></li>
            <li class="font-semibold text-ink" aria-current="page">{{ $room?->name ?? 'Kalender ruangan' }}</li>
        </ol>
    </nav>

    <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-[1.75rem] font-extrabold leading-tight sm:text-3xl">{{ $room ? 'Jadwal ' . $room->name : 'Kalender ruangan' }}</h1>
            <p class="mt-1 text-sm text-ink-soft">Lihat jadwal pelajaran, pemesanan, dan tanggal blokir sebelum mengajukan.</p>
        </div>

        {{-- Pilih ruangan --}}
        <form method="GET" action="{{ url()->current() }}" class="flex w-full flex-wrap items-end gap-3 sm:w-auto" role="search" aria-label="Pilih ruangan">
            <div class="min-w-0 flex-1 sm:w-72 sm:flex-none">
                <label for="pilih-ruangan" class="field-label">Ruangan</label>
                <select id="pilih-ruangan" name="room_id" class="input pr-10" onchange="this.form.submit()">
                    <option value="">Semua ruangan</option>
                    @foreach ($rooms as $r)
                        <option value="{{ $r->id }}" @selected($room?->id === $r->id)>{{ $r->name }} ({{ $r->code }})</option>
                    @endforeach
                </select>
            </div>
            <noscript><x-ui.button variant="secondary">Tampilkan</x-ui.button></noscript>
        </form>
    </div>

    @unless ($canSubmit)
        <div class="flash flash-info mt-4">
            <x-ui.icon name="info" class="mt-0.5 text-brand-600" />
            <p class="flex-1">Anda hanya dapat melihat ketersediaan. Akun Anda tidak dapat membuat pengajuan.</p>
        </div>
    @endunless

    <div data-room-calendar data-events-url="{{ $eventsUrl }}" data-show-room="{{ $room ? '0' : '1' }}"
         data-open="{{ $rules['open'] }}" data-close="{{ $rules['close'] }}"
         class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">

        {{-- Kolom kiri: kalender --}}
        <section class="card min-w-0 p-4 sm:p-5" aria-labelledby="kal-judul">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="kal-judul" class="font-display text-lg font-bold">{{ $room ? 'Kalender ruangan' : 'Kalender semua ruangan' }}</h2>
                <ul class="flex flex-wrap items-center gap-2" aria-label="Keterangan warna kalender">
                    <li><x-ui.room-status-badge status="jadwal" /></li>
                    <li><x-ui.room-status-badge status="dipesan" /></li>
                    <li><x-ui.room-status-badge status="tidak_tersedia" /></li>
                </ul>
            </div>
            <p class="mt-2 text-sm text-ink-soft">
                @if ($room && $canSubmit)
                    Klik slot untuk mengisi tanggal dan jam mulai, atau seret untuk memilih rentang jam. Di layar sentuh, tahan sebentar sebelum menyeret.
                @else
                    Waktu tanpa warna belum punya jadwal, pemesanan, atau blokir.
                @endif
            </p>

            <div data-calendar-error hidden role="alert" class="flash flash-error mt-4">
                <x-ui.icon name="warning" class="mt-0.5 text-rose-600" />
                <div class="flex-1">
                    <p class="font-semibold">Kalender gagal dimuat.</p>
                    <p class="mt-0.5">Kalender yang kosong belum tentu berarti ruangan tersedia.</p>
                    <div class="mt-2 flex flex-wrap gap-4">
                        <button type="button" data-calendar-retry class="font-semibold underline">Coba lagi</button>
                        <a href="{{ request()->fullUrl() }}" class="font-semibold underline">Muat ulang halaman</a>
                    </div>
                </div>
            </div>

            <p data-calendar-loading role="status" class="mt-4 text-sm text-ink-muted">Memuat kalender…</p>
            <noscript><p class="mt-2 text-sm text-ink-soft">Aktifkan JavaScript untuk melihat kalender.</p></noscript>

            <div data-calendar class="siperan-calendar mt-4"></div>

            <p data-calendar-pick role="status" class="mt-3 text-sm font-semibold text-brand-700"></p>

            {{-- Detail kegiatan yang diklik (diisi calendar.js) --}}
            <div aria-live="polite">
                <div data-calendar-detail hidden class="mt-3 rounded-tile border-2 border-paper-line bg-paper/60 p-4 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 break-words">
                            <p data-detail-status class="text-xs font-semibold text-ink-soft"></p>
                            <p data-detail-title class="mt-0.5 font-semibold text-ink"></p>
                            <p data-detail-time class="mt-0.5 text-ink-soft"></p>
                            <p data-detail-note class="text-ink-muted"></p>
                        </div>
                        <button type="button" data-detail-close class="btn btn-ghost btn-sm shrink-0">Tutup</button>
                    </div>
                </div>
            </div>
        </section>

        {{-- Kolom kanan: ruangan + aturan + pilihan --}}
        <div class="space-y-5 lg:sticky lg:top-24">
            @if ($room)
                <x-booking.room-summary :room="$room" level="2" />
            @else
                <x-ui.card class="p-4 sm:p-5">
                    <h2 class="font-display text-base font-bold">Pilih ruangan</h2>
                    <p class="mt-1 text-sm text-ink-soft">Pilih ruangan di atas untuk melihat jadwalnya saja{{ $canSubmit ? ' dan mengajukan peminjaman' : '' }}.</p>
                </x-ui.card>
            @endif

            <x-booking.policy-box :rules="$rules" :supervision="$isLab" template />

            @if ($room && $canSubmit && $has('bookings.create'))
                <section data-calendar-picker class="card-raised p-4 sm:p-5" aria-labelledby="pilihan-judul">
                    <h2 id="pilihan-judul" class="font-display text-base font-bold">Pilihan Anda</h2>
                    <form method="GET" action="{{ route('bookings.create') }}" class="mt-3 space-y-4">
                        <input type="hidden" name="room_id" value="{{ $room->id }}">
                        <div>
                            <label for="pick-date" class="field-label">Tanggal</label>
                            <input id="pick-date" type="date" name="booking_date" value="{{ $initial('booking_date') }}" required class="input">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="min-w-0">
                                <label for="pick-start" class="field-label">Jam mulai</label>
                                <input id="pick-start" type="time" name="start_time" value="{{ $initial('start_time') }}" min="{{ $rules['open'] }}" max="{{ $rules['close'] }}" required class="input !px-3">
                            </div>
                            <div class="min-w-0">
                                <label for="pick-end" class="field-label">Jam selesai</label>
                                <input id="pick-end" type="time" name="end_time" value="{{ $initial('end_time') }}" min="{{ $rules['open'] }}" max="{{ $rules['close'] }}" required class="input !px-3">
                            </div>
                        </div>
                        <x-ui.button block icon="document">Lanjut ke Formulir Pengajuan</x-ui.button>
                    </form>
                    <p class="mt-2 text-center text-xs text-ink-muted">Ketersediaan dan aturan diperiksa server saat pengajuan dikirim.</p>
                </section>
            @elseif ($room && ! $canSubmit)
                <button type="button" class="btn btn-secondary btn-block" disabled>
                    <x-ui.icon name="lock" class="h-4 w-4" /> Akun Anda tidak dapat mengajukan
                </button>
            @endif
        </div>
    </div>
@endsection
