{{--
    Formulir pengajuan peminjaman (bookings.create → POST bookings.store, multipart).

    Data dari BookingController@create:
      $rooms         : ruangan aktif (Room)
      $organizations : organisasi yang boleh diwakili pengguna ($user->organizationsForBooking(), dengan pivot position)
      $facilities    : Facility (id, name, stock)
      $rules         : ['open', 'close', 'min_days_before', 'max_duration_hours'] dari config/siperan.php

    Isian awal dari query (?room_id=&booking_date=&start_time=&end_time=), dikirim dari peta / kalender.
    Field POST mengikuti StoreBookingRequest: room_id, booking_date, start_time, end_time, organization_id (opsional),
    event_name, purpose, participants (opsional), facilities[<facility_id>] = jumlah, letter_file.
    Semua aturan (H-2, jam operasional, durasi, bentrok, hak organisasi) divalidasi server.
--}}
@extends('layouts.app')

@php
    $has = fn ($name) => \Illuminate\Support\Facades\Route::has($name);
    $rooms = collect($rooms ?? []);
    $organizations = collect($organizations ?? []);
    $facilities = collect($facilities ?? []);
    $rules = (array) ($rules ?? []);
    $dot = fn ($t) => str_replace(':', '.', (string) $t);

    // Isian lama (setelah validasi gagal) → query string. Nilai berbentuk array diabaikan.
    $initial = function (string $key) {
        $value = old($key, request()->query($key));

        return is_scalar($value) ? (string) $value : '';
    };
    $roomId = $initial('room_id');
    $room = $roomId !== '' ? $rooms->firstWhere('id', (int) $roomId) : null;
    $isLab = $room && $room->type === \App\Enums\RoomType::Lab;

    $oldFacilities = old('facilities');
    $oldFacilities = is_array($oldFacilities) ? $oldFacilities : [];

    // Aturan surat dari config/siperan.php (validasi tetap di StoreBookingRequest)
    $letterTypes = (array) config('siperan.letter.mimes', []);
    $letterMb = round(((int) config('siperan.letter.max_kb', 0)) / 1024, 1);
    $letterAccept = collect($letterTypes)->map(fn ($t) => '.' . $t)->implode(',');

    $calendarUrl = $has('calendar.index') ? route('calendar.index', array_filter([
        'room_id' => $room?->id, 'booking_date' => $initial('booking_date'), 'start_time' => $initial('start_time'), 'end_time' => $initial('end_time'),
    ])) : null;
    $mapUrl = $has('monitoring.index') ? route('monitoring.index') : ($has('dashboard') ? route('dashboard') : url('/'));
    $cancelUrl = $calendarUrl ?? $mapUrl;
@endphp

@section('title', 'Formulir pengajuan')

@section('content')
<nav aria-label="Breadcrumb" class="text-sm">
    <ol class="flex flex-wrap items-center gap-1.5 text-ink-muted">
        <li><a href="{{ $mapUrl }}" class="inline-flex items-center gap-1.5 font-semibold text-brand-700 underline-offset-4 hover:underline">
            <x-ui.icon name="map" class="h-4 w-4" /> Peta ruangan</a></li>
        @if ($room && $calendarUrl)
            <li aria-hidden="true"><x-ui.icon name="chevron-right" class="h-3.5 w-3.5" /></li>
            <li><a href="{{ $calendarUrl }}" class="font-semibold text-brand-700 underline-offset-4 hover:underline">{{ $room->name }}</a></li>
        @endif
        <li aria-hidden="true"><x-ui.icon name="chevron-right" class="h-3.5 w-3.5" /></li>
        <li class="font-semibold text-ink" aria-current="page">Formulir pengajuan</li>
    </ol>
</nav>

<h1 class="mt-3 text-[1.75rem] font-extrabold leading-tight sm:text-3xl">Formulir pengajuan</h1>
<p class="mt-1 text-sm text-ink-soft">Isi data kegiatan. Pengajuan akan diperiksa admin sebelum disetujui. Kolom bertanda <span class="font-semibold text-rose-600">*</span> wajib diisi.</p>

<div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start">

    <form method="POST" action="{{ $has('bookings.store') ? route('bookings.store') : url()->current() }}" enctype="multipart/form-data"
          class="min-w-0 space-y-5" aria-label="Formulir pengajuan peminjaman"
          x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
        @csrf

        {{-- Ruangan & waktu --}}
        <x-ui.card class="p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-display text-lg font-bold">Ruangan dan waktu</h2>
                @if ($calendarUrl)
                    <a href="{{ $calendarUrl }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 underline-offset-4 hover:underline">
                        <x-ui.icon name="calendar" class="h-4 w-4" /> Cek jadwal ruangan</a>
                @endif
            </div>

            <div class="mt-4 grid gap-4">
                <x-ui.select name="room_id" label="Ruangan" required
                             :hint="$room ? $room->location . ' · ' . $room->type->label() . ' · kapasitas ' . $room->capacity . ' orang' : 'Pilih ruangan yang akan dipinjam.'">
                    <option value="">Pilih ruangan</option>
                    @foreach ($rooms as $r)
                        <option value="{{ $r->id }}" @selected($roomId === (string) $r->id)>{{ $r->name }} ({{ $r->code }})</option>
                    @endforeach
                </x-ui.select>

                <div class="grid gap-4 sm:grid-cols-3">
                    <x-ui.field name="booking_date" type="date" label="Tanggal" required :value="$initial('booking_date')" />
                    <x-ui.field name="start_time" type="time" label="Jam mulai" required :value="substr($initial('start_time'), 0, 5)"
                                min="{{ $rules['open'] ?? '' }}" max="{{ $rules['close'] ?? '' }}" />
                    <x-ui.field name="end_time" type="time" label="Jam selesai" required :value="substr($initial('end_time'), 0, 5)"
                                min="{{ $rules['open'] ?? '' }}" max="{{ $rules['close'] ?? '' }}" />
                </div>
            </div>
            <p id="aturan-waktu" class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-muted">
                @isset($rules['min_days_before'])
                    <span class="inline-flex items-center gap-1.5"><x-ui.icon name="calendar" class="h-3.5 w-3.5" /> Paling cepat H-{{ $rules['min_days_before'] }}</span>
                @endisset
                @if (isset($rules['open'], $rules['close']))
                    <span class="inline-flex items-center gap-1.5"><x-ui.icon name="clock" class="h-3.5 w-3.5" /> {{ $dot($rules['open']) }}–{{ $dot($rules['close']) }}@isset($rules['max_duration_hours']), maksimal {{ $rules['max_duration_hours'] }} jam @endisset</span>
                @endif
            </p>
        </x-ui.card>

        {{-- Kegiatan --}}
        <x-ui.card class="p-4 sm:p-5">
            <h2 class="font-display text-lg font-bold">Kegiatan</h2>
            <div class="mt-4 grid gap-4">
                <x-ui.select name="organization_id" label="Organisasi" optional
                             :hint="$organizations->isEmpty() ? 'Anda belum menjadi pengurus aktif organisasi, jadi pengajuan atas nama pribadi.' : 'Pilih bila kegiatan atas nama organisasi.'">
                    <option value="">Tanpa organisasi (atas nama pribadi)</option>
                    @foreach ($organizations as $org)
                        @php
                            $position = $org->pivot?->position;
                            $position = $position instanceof \App\Enums\OrganizationPosition ? $position : \App\Enums\OrganizationPosition::tryFrom((string) $position);
                        @endphp
                        <option value="{{ $org->id }}" @selected((string) old('organization_id') === (string) $org->id)>
                            {{ $org->name }}{{ $position ? ' (' . $position->label() . ')' : '' }}
                        </option>
                    @endforeach
                </x-ui.select>

                <x-ui.field name="event_name" label="Nama kegiatan" required maxlength="255" placeholder="Contoh: Pelatihan Jaringan Dasar" />

                <x-ui.textarea name="purpose" label="Tujuan kegiatan" rows="4" required
                               hint="Jelaskan apa yang akan dilakukan dan siapa pesertanya (minimal 10 karakter)." />

                <x-ui.field name="participants" type="number" label="Jumlah peserta" optional min="1" inputmode="numeric" class="sm:max-w-[16rem]"
                            :hint="$room ? 'Kapasitas ruangan ' . $room->capacity . ' orang.' : null" />
            </div>
        </x-ui.card>

        {{-- Fasilitas --}}
        @if ($facilities->isNotEmpty())
            <x-ui.card class="p-4 sm:p-5">
                <h2 class="font-display text-lg font-bold">Fasilitas tambahan <span class="text-sm font-normal text-ink-muted">(opsional)</span></h2>
                <p class="mt-0.5 text-sm text-ink-soft">Centang yang diperlukan, lalu isi jumlahnya. Angka stok adalah total milik sekolah.</p>
                <x-input-error :messages="$errors->get('facilities')" class="mt-2" />
                <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($facilities as $f)
                        @php
                            $checked = array_key_exists($f->id, $oldFacilities);
                            $qty = $checked && is_scalar($oldFacilities[$f->id]) ? $oldFacilities[$f->id] : 1;
                            $qtyErr = $errors->has("facilities.{$f->id}");
                        @endphp
                        <li x-data="{ on: @js($checked) }"
                            class="rounded-tile border-2 px-4 py-3 transition-colors"
                            x-bind:class="on ? 'border-brand-300 bg-brand-50/60' : 'border-paper-line bg-white'">
                            <div class="flex items-center gap-3">
                                {{-- Checkbox tanpa name: yang dikirim hanya facilities[id] = jumlah --}}
                                <input id="fac-{{ $f->id }}" type="checkbox" class="checkbox" x-model="on" autocomplete="off" @checked($checked)>
                                <label for="fac-{{ $f->id }}" class="min-w-0 flex-1 cursor-pointer">
                                    <span class="block text-sm font-semibold text-ink">{{ $f->name }}</span>
                                    <span class="block text-xs text-ink-muted">Stok {{ $f->stock }}</span>
                                </label>
                                <div class="flex items-center gap-2" x-show="on" @unless ($checked) x-cloak @endunless>
                                    <label for="qty-{{ $f->id }}" class="text-xs font-semibold text-ink-soft">Jumlah</label>
                                    <input id="qty-{{ $f->id }}" type="number" name="facilities[{{ $f->id }}]" min="1" max="{{ max(1, $f->stock) }}" inputmode="numeric"
                                           value="{{ $qty }}" @disabled(! $checked) x-bind:disabled="!on"
                                           @class(['input !w-20 !px-3 !py-2 text-center', 'input-invalid' => $qtyErr])>
                                </div>
                            </div>
                            @error("facilities.{$f->id}")<p class="field-error ml-8"><x-ui.icon name="warning" class="mt-0.5 h-4 w-4" /><span>{{ $message }}</span></p>@enderror
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endif

        {{-- Surat --}}
        <x-ui.card class="p-4 sm:p-5">
            <h2 class="font-display text-lg font-bold">Surat permohonan</h2>
            <div class="mt-3 rounded-tile border-2 border-brand-200 bg-brand-50 p-3 sm:p-4">
                <x-ui.button variant="secondary" size="sm" icon="document" :href="asset('templates/surat-permohonan.pdf')"
                             download="Surat-Permohonan-Peminjaman-Ruangan.pdf">Unduh Template Surat Permohonan (PDF)</x-ui.button>
                <p class="mt-2 text-xs text-ink-soft">Isi template, minta tanda tangan pemohon dan pembina/guru pendamping, lalu unggah kembali di bawah ini.</p>
            </div>
            <x-ui.file-upload class="mt-4" name="letter_file" label="Berkas surat" :accept="$letterAccept" required
                              :hint="strtoupper(implode(', ', $letterTypes)) . '. Maksimal ' . str_replace('.', ',', (string) $letterMb) . ' MB.' . ($errors->any() ? ' Jika tadi sudah memilih berkas, pilih lagi sebelum mengirim.' : '')" />
        </x-ui.card>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
            <x-ui.button variant="secondary" :href="$cancelUrl" size="lg">Batal</x-ui.button>
            <x-ui.button size="lg" icon="check" x-bind:disabled="submitting">Kirim pengajuan</x-ui.button>
        </div>
    </form>

    {{-- Samping: ruangan + aturan --}}
    <aside class="space-y-5 lg:sticky lg:top-24" aria-label="Ringkasan dan aturan">
        @if ($room)
            <x-booking.room-summary :room="$room" level="2" compact />
        @endif
        <x-booking.policy-box :rules="$rules" :supervision="$isLab" />
    </aside>
</div>
@endsection
