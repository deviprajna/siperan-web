{{--
    Formulir Pengajuan — Langkah 4.

    KONTRAK UNTUK BACKEND (Marsha):
    1. Halaman: GET bookings.create ?room_id=&date=&start_time=&end_time=
       → view('bookings.create', [
             'room'           => Room dari room_id (null = tampilkan "Pilih ruangan dulu"),
             'facilities'     => Facility::orderBy('name')->get(),        // id, name, stock
             'organizations'  => (opsional) default: $user->organizationsForBooking(),
             'letterRequired' => (opsional, bool) true jika surat wajib diunggah,
         ])
    2. Simpan: POST bookings.store (multipart/form-data)
         room_id, booking_date (Y-m-d), start_time & end_time (H:i), organization_id (boleh null),
         event_name, purpose, participants, letter_file (PDF/JPG),
         facilities[<facility_id>] = jumlah   → hanya fasilitas yang dicentang yang terkirim.
       Contoh menyimpan: $booking->facilities()->sync(
           collect($facilities)->map(fn ($qty) => ['quantity' => $qty])->all()
       );
       Error fasilitas memakai key "facilities.<facility_id>", mis. facilities.3.
    3. Validasi gagal → back()->withErrors()->withInput(). Isian dipulihkan, kecuali berkas (batasan browser).

    Selama route bookings.store belum ada: DUMMY DATA dipakai dan formulir TIDAK bisa dikirim.
    Setelah route ada, data dummy tidak pernah dipakai.
    required/min/max di HTML hanya petunjuk input; validasi resmi tetap di server.
--}}
<x-app-layout>
    <x-slot name="title">Formulir Pengajuan</x-slot>

    @php
        $user = auth()->user();
        $isPreview = ! \Illuminate\Support\Facades\Route::has('bookings.store');

        $roomData = $room ?? null;
        $facilityList = $facilities ?? null;

        if ($isPreview) {
            /* DUMMY DATA — tidak dipakai lagi begitu route bookings.store tersedia */
            $roomData ??= [
                'id' => 5, 'code' => 'LAB-RPL1', 'name' => 'Lab Komputer RPL 1', 'type' => 'lab',
                'location' => 'Gedung B, Lantai 1', 'capacity' => 40,
            ];
            $facilityList ??= [
                ['id' => 1, 'name' => 'Proyektor LCD', 'stock' => 5],
                ['id' => 2, 'name' => 'Layar Proyektor', 'stock' => 5],
                ['id' => 3, 'name' => 'Sound System Portable', 'stock' => 3],
                ['id' => 4, 'name' => 'Microphone Wireless', 'stock' => 6],
                ['id' => 5, 'name' => 'Kursi Lipat', 'stock' => 100],
                ['id' => 6, 'name' => 'Meja Lipat', 'stock' => 30],
            ];
            /* END DUMMY DATA */
        }

        // Hanya mengatur tampilan; hak pengajuan tetap divalidasi server.
        $isTeacher = $user->hasRole('guru');
        $canSubmit = $isTeacher || $user->isActiveOfficer();
        $organizationRequired = ! $isTeacher;
        $letterIsRequired = (bool) ($letterRequired ?? false);

        // Isian lama (session) → query string dari kalender. Nilai berbentuk array diabaikan.
        $initial = function (string $field, ?string $queryKey = null) {
            $value = old($field, $queryKey ? request()->query($queryKey) : null);

            return is_scalar($value) ? (string) $value : '';
        };
        $date = $initial('booking_date', 'date');
        $startTime = $initial('start_time', 'start_time');
        $endTime = $initial('end_time', 'end_time');

        $roomId = data_get($roomData, 'id');
        $capacity = data_get($roomData, 'capacity');
        $type = data_get($roomData, 'type');
        $type = $type instanceof \App\Enums\RoomType ? $type : \App\Enums\RoomType::tryFrom((string) $type);

        $organizationList = collect($canSubmit ? ($organizations ?? $user->organizationsForBooking()) : [])->unique('id')->values();
        // Pengurus dengan satu organisasi: langsung terpilih.
        $defaultOrganization = $organizationRequired && $organizationList->count() === 1
            ? data_get($organizationList->first(), 'id')
            : null;
        $selectedOrganization = old('organization_id', $defaultOrganization);
        $selectedOrganization = is_scalar($selectedOrganization) ? (string) $selectedOrganization : '';

        $oldFacilities = old('facilities');
        $oldFacilities = is_array($oldFacilities) ? $oldFacilities : [];

        $mapUrl = collect(['monitoring.index', 'dashboard'])
            ->filter(fn ($name) => \Illuminate\Support\Facades\Route::has($name))
            ->map(fn ($name) => route($name))
            ->first() ?? url('/');

        $backToCalendar = $roomId && \Illuminate\Support\Facades\Route::has('calendar.show');
        $backUrl = $backToCalendar
            ? route('calendar.show', ['room' => $roomId] + array_filter(['date' => $date, 'start_time' => $startTime, 'end_time' => $endTime]))
            : $mapUrl;

        $label = 'mb-1.5 block text-sm font-medium text-slate-700';
        $card = 'rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6';
        $inputClass = fn (string $field) => 'block w-full rounded-lg text-sm shadow-sm placeholder:text-slate-400 '
            . ($errors->has($field)
                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500'
                : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500');
    @endphp

    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <a href="{{ $backUrl }}"
               class="mb-2 inline-flex items-center gap-1 rounded text-sm font-medium text-indigo-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15l-5-5 5-5" /></svg>
                {{ $backToCalendar ? 'Kembali ke Kalender' : 'Kembali ke Map Ruangan' }}
            </a>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Formulir Pengajuan Ruangan</h1>
            <p class="mt-1 text-sm text-slate-500">
                Lengkapi data kegiatan. Kolom bertanda <span class="font-semibold text-rose-600">*</span> wajib diisi.
            </p>
        </div>

        @if (! $canSubmit)
            <div role="note" class="rounded-xl border border-sky-200 bg-sky-50 p-5 text-sm text-sky-900">
                <p class="font-semibold">Kamu belum dapat mengajukan peminjaman</p>
                <p class="mt-1">Pengajuan hanya untuk guru atau siswa pengurus organisasi yang aktif. Kamu tetap dapat melihat ketersediaan ruangan.</p>
                <a href="{{ $mapUrl }}" class="mt-3 inline-block rounded font-semibold underline focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500">Lihat map ruangan</a>
            </div>
        @elseif (! $roomData)
            <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <p class="font-semibold text-slate-700">Pilih ruangan dulu</p>
                <p class="mt-1 text-sm text-slate-500">Buka map ruangan, pilih ruangan, lalu tentukan tanggal dan jamnya.</p>
                <a href="{{ $mapUrl }}" class="mt-4 inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                    Buka Map Ruangan
                </a>
            </div>
        @else
            @if ($isPreview)
                <div class="rounded-xl border border-dashed border-amber-300 bg-amber-50/70 px-4 py-3 text-sm text-amber-900">
                    <span class="font-semibold">Mode pratinjau.</span>
                    Data ruangan atau fasilitas bisa berupa contoh, jadi formulir ini belum dapat dikirim.
                </div>
            @endif

            <form method="POST" action="{{ $isPreview ? '#' : route('bookings.store') }}" enctype="multipart/form-data"
                  @if ($isPreview) onsubmit="return false" @endif
                  x-data="{ submitting: false }"
                  x-on:submit="submitting = {{ $isPreview ? 'false' : 'true' }}"
                  x-on:pageshow.window="submitting = false"
                  class="space-y-6">
                @csrf
                <input type="hidden" name="room_id" value="{{ $roomId }}">

                {{-- ================= RUANGAN & WAKTU ================= --}}
                <section aria-labelledby="judul-waktu" class="{{ $card }}">
                    <h2 id="judul-waktu" class="font-semibold text-slate-900">Ruangan & Waktu</h2>

                    <div class="mt-4 flex flex-col gap-3 rounded-lg bg-slate-50 p-4 ring-1 sm:flex-row sm:items-center sm:justify-between {{ $errors->has('room_id') ? 'ring-rose-400' : 'ring-slate-200' }}">
                        <div class="min-w-0">
                            <p class="font-mono text-xs font-medium text-slate-500">{{ data_get($roomData, 'code') }}</p>
                            <p class="break-words font-semibold text-slate-900">{{ data_get($roomData, 'name') }}</p>
                            <p class="text-sm text-slate-600">
                                {{ collect([$type?->label(), data_get($roomData, 'location'), $capacity ? "{$capacity} orang" : null])->filter()->implode(' · ') }}
                            </p>
                        </div>
                        <a href="{{ $mapUrl }}" class="shrink-0 self-start rounded text-sm font-medium text-indigo-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 sm:self-auto">
                            Ganti ruangan
                        </a>
                    </div>
                    <x-input-error :messages="$errors->get('room_id')" class="mt-1.5" />

                    @if ($type === \App\Enums\RoomType::Lab)
                        <p class="mt-3 rounded-lg bg-indigo-50 px-3 py-2 text-sm text-indigo-900">
                            <span class="font-semibold">Khusus Lab:</span> wajib dengan pendampingan guru.
                        </p>
                    @endif

                    <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3">
                        <div class="col-span-2 min-w-0 sm:col-span-1">
                            <label for="booking_date" class="{{ $label }}">Tanggal <span class="text-rose-600" aria-hidden="true">*</span></label>
                            <input id="booking_date" type="date" name="booking_date" value="{{ $date }}" required
                                   @error('booking_date') aria-invalid="true" @enderror
                                   aria-describedby="bantuan-waktu booking_date-error" class="{{ $inputClass('booking_date') }}">
                            <x-input-error id="booking_date-error" :messages="$errors->get('booking_date')" class="mt-1.5" />
                        </div>
                        <div class="min-w-0">
                            <label for="start_time" class="{{ $label }}">Jam mulai <span class="text-rose-600" aria-hidden="true">*</span></label>
                            <input id="start_time" type="time" name="start_time" value="{{ $startTime }}" min="07:00" max="17:00" required
                                   @error('start_time') aria-invalid="true" @enderror
                                   aria-describedby="bantuan-waktu start_time-error" class="{{ $inputClass('start_time') }}">
                            <x-input-error id="start_time-error" :messages="$errors->get('start_time')" class="mt-1.5" />
                        </div>
                        <div class="min-w-0">
                            <label for="end_time" class="{{ $label }}">Jam selesai <span class="text-rose-600" aria-hidden="true">*</span></label>
                            <input id="end_time" type="time" name="end_time" value="{{ $endTime }}" min="07:00" max="17:00" required
                                   @error('end_time') aria-invalid="true" @enderror
                                   aria-describedby="bantuan-waktu end_time-error" class="{{ $inputClass('end_time') }}">
                            <x-input-error id="end_time-error" :messages="$errors->get('end_time')" class="mt-1.5" />
                        </div>
                    </div>
                    <p id="bantuan-waktu" class="mt-2 text-xs text-slate-500">Minimal H-2, pukul 07.00–17.00, maksimal 4 jam.</p>
                </section>

                {{-- ================= KEGIATAN ================= --}}
                <section aria-labelledby="judul-kegiatan" class="{{ $card }}">
                    <h2 id="judul-kegiatan" class="font-semibold text-slate-900">Data Kegiatan</h2>

                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div class="min-w-0 sm:col-span-2">
                            <label for="organization_id" class="{{ $label }}">
                                Organisasi
                                @if ($organizationRequired)
                                    <span class="text-rose-600" aria-hidden="true">*</span>
                                @else
                                    <span class="font-normal text-slate-500">(opsional)</span>
                                @endif
                            </label>
                            <select id="organization_id" name="organization_id" @required($organizationRequired)
                                    @error('organization_id') aria-invalid="true" @enderror
                                    aria-describedby="bantuan-organisasi organization_id-error" class="{{ $inputClass('organization_id') }}">
                                <option value="">{{ $organizationRequired ? 'Pilih organisasi' : 'Tanpa organisasi' }}</option>
                                @foreach ($organizationList as $organization)
                                    @php
                                        $position = data_get($organization, 'pivot.position');
                                        $position = $position instanceof \App\Enums\OrganizationPosition
                                            ? $position
                                            : \App\Enums\OrganizationPosition::tryFrom((string) $position);
                                    @endphp
                                    <option value="{{ data_get($organization, 'id') }}" @selected($selectedOrganization === (string) data_get($organization, 'id'))>
                                        {{ data_get($organization, 'name') }}{{ $position ? " ({$position->label()})" : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <p id="bantuan-organisasi" class="mt-1.5 text-xs text-slate-500">
                                @if (! $organizationRequired)
                                    Biarkan "Tanpa organisasi" jika kegiatan tidak mewakili organisasi.
                                @elseif ($organizationList->isEmpty())
                                    Tidak ada organisasi yang dapat dipilih. Hubungi Admin Sarpras untuk memeriksa data jabatanmu.
                                @else
                                    Hanya organisasi tempat kamu menjadi pengurus aktif.
                                @endif
                            </p>
                            <x-input-error id="organization_id-error" :messages="$errors->get('organization_id')" class="mt-1.5" />
                        </div>

                        <div class="min-w-0">
                            <label for="participants" class="{{ $label }}">Jumlah peserta</label>
                            <input id="participants" type="number" name="participants" value="{{ $initial('participants') }}" min="1" step="1" inputmode="numeric"
                                   @error('participants') aria-invalid="true" @enderror
                                   aria-describedby="bantuan-peserta participants-error" class="{{ $inputClass('participants') }}">
                            <p id="bantuan-peserta" class="mt-1.5 text-xs text-slate-500">
                                Perkiraan jumlah orang.{{ $capacity ? " Kapasitas ruangan: {$capacity}." : '' }}
                            </p>
                            <x-input-error id="participants-error" :messages="$errors->get('participants')" class="mt-1.5" />
                        </div>

                        <div class="min-w-0 sm:col-span-3">
                            <label for="event_name" class="{{ $label }}">Nama kegiatan <span class="text-rose-600" aria-hidden="true">*</span></label>
                            <input id="event_name" type="text" name="event_name" value="{{ $initial('event_name') }}" maxlength="255" required
                                   placeholder="Contoh: Rapat Kerja OSIS"
                                   @error('event_name') aria-invalid="true" @enderror
                                   aria-describedby="event_name-error" class="{{ $inputClass('event_name') }}">
                            <x-input-error id="event_name-error" :messages="$errors->get('event_name')" class="mt-1.5" />
                        </div>

                        <div class="min-w-0 sm:col-span-3">
                            <label for="purpose" class="{{ $label }}">Tujuan kegiatan <span class="text-rose-600" aria-hidden="true">*</span></label>
                            <textarea id="purpose" name="purpose" rows="4" required
                                      placeholder="Jelaskan tujuan dan gambaran singkat kegiatan"
                                      @error('purpose') aria-invalid="true" @enderror
                                      aria-describedby="purpose-error" class="{{ $inputClass('purpose') }}">{{ $initial('purpose') }}</textarea>
                            <x-input-error id="purpose-error" :messages="$errors->get('purpose')" class="mt-1.5" />
                        </div>
                    </div>
                </section>

                {{-- ================= FASILITAS ================= --}}
                <section aria-labelledby="judul-fasilitas" class="{{ $card }}">
                    <h2 id="judul-fasilitas" class="font-semibold text-slate-900">
                        Fasilitas Tambahan <span class="text-sm font-normal text-slate-500">(opsional)</span>
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Centang yang dibutuhkan, lalu isi jumlahnya. Angka stok adalah total milik sekolah, belum tentu semuanya tersedia pada waktu yang kamu pilih.
                    </p>
                    <x-input-error :messages="$errors->get('facilities')" class="mt-2" />

                    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                        @forelse ($facilityList ?? [] as $facility)
                            @php
                                $facilityId = data_get($facility, 'id');
                                $facilityName = data_get($facility, 'name');
                                $stock = (int) data_get($facility, 'stock');
                                $outOfStock = $stock < 1;
                                $checked = ! $outOfStock && array_key_exists($facilityId, $oldFacilities);
                                $quantity = $checked ? $oldFacilities[$facilityId] : 1;
                                $facilityErrors = $errors->get("facilities.{$facilityId}");
                            @endphp
                            <li x-data="{ checked: @js($checked) }"
                                x-bind:class="checked && 'bg-indigo-50/60'"
                                class="min-w-0 rounded-lg border p-3 {{ $facilityErrors ? 'border-rose-400' : 'border-slate-200' }}">
                                <div class="flex items-center justify-between gap-3">
                                    <label for="facility-{{ $facilityId }}" class="flex min-w-0 items-start gap-3 {{ $outOfStock ? 'cursor-not-allowed' : 'cursor-pointer' }}">
                                        {{-- Tanpa atribut name: yang dikirim hanya jumlahnya --}}
                                        <input id="facility-{{ $facilityId }}" type="checkbox" x-model="checked" autocomplete="off"
                                               @checked($checked) @disabled($outOfStock)
                                               class="mt-0.5 rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500 disabled:bg-slate-100">
                                        <span class="min-w-0">
                                            <span class="block break-words text-sm font-medium {{ $outOfStock ? 'text-slate-500' : 'text-slate-800' }}">{{ $facilityName }}</span>
                                            <span class="block text-xs text-slate-500">{{ $outOfStock ? 'Stok habis' : "Total stok: {$stock}" }}</span>
                                        </span>
                                    </label>

                                    <div class="w-20 shrink-0">
                                        <label for="facility-qty-{{ $facilityId }}" class="sr-only">Jumlah {{ $facilityName }}</label>
                                        <input id="facility-qty-{{ $facilityId }}" type="number" name="facilities[{{ $facilityId }}]"
                                               value="{{ is_scalar($quantity) ? $quantity : '' }}"
                                               min="1" max="{{ max($stock, 1) }}" step="1" inputmode="numeric" required
                                               @disabled(! $checked) x-bind:disabled="! checked"
                                               @if ($facilityErrors) aria-invalid="true" @endif
                                               aria-describedby="facility-error-{{ $facilityId }}"
                                               class="{{ $inputClass("facilities.{$facilityId}") }} text-center disabled:bg-slate-100 disabled:text-slate-400">
                                    </div>
                                </div>
                                <x-input-error id="facility-error-{{ $facilityId }}" :messages="$facilityErrors" class="mt-1.5" />
                            </li>
                        @empty
                            <li class="text-sm text-slate-500 sm:col-span-2">Belum ada fasilitas yang dapat dipilih.</li>
                        @endforelse
                    </ul>
                </section>

                {{-- ================= SURAT PERMOHONAN ================= --}}
                <section aria-labelledby="judul-surat" class="{{ $card }}"
                         x-data="{
                            fileName: '',
                            fileSize: '',
                            update(input) {
                                const file = input.files[0];
                                this.fileName = file ? file.name : '';
                                this.fileSize = file
                                    ? (file.size < 1048576
                                        ? Math.max(1, Math.round(file.size / 1024)) + ' KB'
                                        : (file.size / 1048576).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' MB')
                                    : '';
                            },
                            clear() {
                                this.$refs.letter.value = '';
                                this.update(this.$refs.letter);
                                this.$refs.letter.focus();
                            },
                         }"
                         x-init="update($refs.letter)">
                    <h2 id="judul-surat" class="font-semibold text-slate-900">
                        Surat Permohonan
                        @if ($letterIsRequired)
                            <span class="text-rose-600" aria-hidden="true">*</span>
                        @endif
                    </h2>
                    <p id="bantuan-surat" class="mt-1 text-sm text-slate-500">Unggah satu berkas berformat PDF atau JPG.</p>

                    @if ($errors->any())
                        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
                            Jika tadi sudah memilih berkas, pilih lagi sebelum mengirim ulang. Browser tidak menyimpan pilihan berkas.
                        </p>
                    @endif

                    <div class="mt-4">
                        <input id="letter_file" x-ref="letter" type="file" name="letter_file"
                               accept=".pdf,.jpg,.jpeg,application/pdf,image/jpeg"
                               x-on:change="update($el)" @required($letterIsRequired)
                               @error('letter_file') aria-invalid="true" @enderror
                               aria-describedby="bantuan-surat letter_file-error" class="peer sr-only">
                        <label for="letter_file"
                               class="flex cursor-pointer flex-col items-center gap-1 rounded-xl border-2 border-dashed px-4 py-6 text-center transition hover:border-indigo-400 hover:bg-indigo-50/40 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2 {{ $errors->has('letter_file') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }}">
                            <svg class="h-7 w-7 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 16V5M8 9l4-4 4 4M5 15v3a2 2 0 002 2h10a2 2 0 002-2v-3" />
                            </svg>
                            <span class="text-sm font-semibold text-indigo-600" x-text="fileName ? 'Ganti berkas surat' : 'Pilih berkas surat'">Pilih berkas surat</span>
                        </label>
                    </div>

                    <div aria-live="polite">
                        <div x-show="fileName" x-cloak class="mt-3 flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2.5 ring-1 ring-slate-200">
                            <div class="min-w-0">
                                <p class="break-all text-sm font-medium text-slate-800" x-text="fileName"></p>
                                <p class="text-xs text-slate-500" x-text="fileSize"></p>
                            </div>
                            <button type="button" x-on:click="clear()"
                                    class="shrink-0 rounded px-2 py-1 text-sm font-medium text-rose-700 hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                                Hapus<span class="sr-only"> berkas surat</span>
                            </button>
                        </div>
                    </div>
                    <x-input-error id="letter_file-error" :messages="$errors->get('letter_file')" class="mt-2" />
                </section>

                {{-- ================= AKSI ================= --}}
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                    @if ($isPreview)
                        <p class="text-center text-xs text-slate-500 sm:mr-auto sm:text-left">Pengiriman pengajuan segera tersedia.</p>
                    @endif
                    <a href="{{ $backUrl }}"
                       class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-center text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                        Batal
                    </a>
                    <button type="submit" @disabled($isPreview)
                            @unless ($isPreview) x-bind:disabled="submitting" @endunless
                            class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-600">
                        <span x-text="submitting ? 'Mengirim…' : 'Kirim Pengajuan'">Kirim Pengajuan</span>
                    </button>
                </div>
            </form>
        @endif
    </div>
</x-app-layout>
