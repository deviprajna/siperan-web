{{--
    Verifikasi Pengajuan (khusus Admin Sarpras).
    Langkah 1: daftar ruangan yang punya pengajuan. Langkah 2 (?room=ID): daftar pemohon ruangan itu.

    KONTRAK UNTUK BACKEND (Marsha — VerificationController). Semua route wajib middleware auth + role:admin.
    1. GET admin.verifications.index → view('admin.verifications.index', [
           'summary'         => ['pending' => 4, 'approved' => 6, 'rejected' => 2],
           'pendingBookings' => Booking::where('status', BookingStatus::Pending)
               ->with(['room', 'organization', 'facilities', 'user.organizationMemberships'])
               ->oldest()->get(),   // HANYA pending, tanpa paginate (dikelompokkan per ruangan di view)
       ])
    2. PATCH admin.verifications.approve {booking}
    3. PATCH admin.verifications.reject  {booking}, field: reject_reason (wajib)
       - Approve & reject: cek lagi di server bahwa status masih pending. Approve: cek ulang bentrok.
       - Selesai → back()->with('success' / 'error', ...) supaya admin tetap di ruangan yang sama.
       - Validasi gagal → back()->withErrors()->withInput(). Modal Tolak terbuka lagi berkat input
         verification_booking_id (hanya untuk tampilan; jangan dipakai menentukan pengajuan yang diproses).
    4. GET admin.verifications.letter {booking} → tampilkan berkas (inline); ?download=1 → unduh.
       Berkas diambil dari $booking->letter_file, bukan dari path kiriman browser.

    Tanpa $pendingBookings → DUMMY DATA, dan semua aksi nonaktif. View tidak menghitung bentrok/ketersediaan.
--}}
<x-app-layout>
    <x-slot name="title">Verifikasi Pengajuan</x-slot>

    @php
        $source = $pendingBookings ?? null;
        $isDummy = $source === null;
        $counts = $summary ?? [];

        if ($isDummy) {
            /* DUMMY DATA — hapus setelah controller Marsha mengirim $summary dan $pendingBookings */
            $counts = ['pending' => 4, 'approved' => 6, 'rejected' => 2];

            $dummy = fn (int $id, array $room, array $user, ?array $organization, int $days, string $start, string $end, string $event, int $participants, array $facilities, ?string $letter) => [
                'id' => $id,
                'room' => $room,
                'user' => $user + ['organization_memberships' => $organization ? [['organization_id' => $organization['id'], 'position' => $organization['position'], 'is_active' => true]] : []],
                'organization_id' => $organization['id'] ?? null,
                'organization' => $organization,
                'booking_date' => now()->addDays($days)->toDateString(), 'start_time' => $start, 'end_time' => $end,
                'event_name' => $event, 'purpose' => "Contoh tujuan untuk kegiatan {$event}.", 'participants' => $participants,
                'facilities' => collect($facilities)->map(fn ($quantity, $name) => ['name' => $name, 'pivot' => ['quantity' => $quantity]])->values()->all(),
                'letter_file' => $letter, 'created_at' => now()->subDay(),
            ];

            $aula = ['id' => 8, 'code' => 'AULA', 'name' => 'Aula Utama', 'location' => 'Gedung C'];
            $lab = ['id' => 5, 'code' => 'LAB-RPL1', 'name' => 'Lab Komputer RPL 1', 'location' => 'Gedung B, Lantai 1'];
            $rapat = ['id' => 10, 'code' => 'RR-01', 'name' => 'Ruang Rapat Utama', 'location' => 'Gedung A, Lantai 1'];

            $source = [
                $dummy(1, $aula, ['name' => 'Andi Contoh', 'role' => 'siswa', 'identity_number' => '12345', 'phone' => '0800-0000-0001'], ['id' => 1, 'name' => 'OSIS', 'position' => 'ketua'], 5, '09:00', '11:00', 'Rapat Classmeeting', 50, ['Proyektor LCD' => 1, 'Sound System Portable' => 1], 'letters/contoh-surat-osis.pdf'),
                $dummy(2, $aula, ['name' => 'Sari Contoh', 'role' => 'siswa', 'identity_number' => '12346', 'phone' => '0800-0000-0002'], ['id' => 2, 'name' => 'PMR', 'position' => 'sekretaris'], 6, '13:00', '15:00', 'Pelatihan Pertolongan Pertama', 40, [], 'letters/contoh-surat-pmr.jpg'),
                $dummy(3, $lab, ['name' => 'Guru Contoh', 'role' => 'guru', 'identity_number' => '1980010100', 'phone' => null], null, 7, '13:00', '15:00', 'Pembinaan Lomba LKS', 12, ['Extension Cable 10m' => 2], null),
                $dummy(4, $rapat, ['name' => 'Dewi Contoh', 'role' => 'siswa', 'identity_number' => '12347', 'phone' => '0800-0000-0003'], ['id' => 3, 'name' => 'MPK', 'position' => 'wakil'], 8, '10:00', '12:00', 'Rapat Evaluasi', 15, [], null),
            ];
            /* END DUMMY DATA */
        }

        $formatDate = fn ($value, string $format) => $value
            ? rescue(fn () => \Illuminate\Support\Carbon::parse($value)->locale('id')->translatedFormat($format), '—', false)
            : '—';
        $formatTime = fn ($value) => str_replace(':', '.', substr((string) $value, 0, 5));
        $toEnum = fn (string $enum, $value) => $value instanceof $enum ? $value : $enum::tryFrom((string) $value);

        // Normalisasi tampilan (model atau array).
        $items = collect($source)->map(function ($booking) use ($formatDate, $formatTime, $toEnum) {
            $role = $toEnum(\App\Enums\UserRole::class, data_get($booking, 'user.role'));
            $organizationId = data_get($booking, 'organization_id');

            // Jabatan di organisasi yang diwakili; jika ada beberapa periode, utamakan yang aktif dan terbaru.
            $memberships = data_get($booking, 'user.organizationMemberships') ?? data_get($booking, 'user.organization_memberships');
            $membership = $organizationId
                ? collect($memberships)
                    ->filter(fn ($member) => (int) data_get($member, 'organization_id') === (int) $organizationId)
                    ->sortByDesc(fn ($member) => [(int) data_get($member, 'is_active'), (string) data_get($member, 'period_start')])
                    ->first()
                : null;

            $letter = data_get($booking, 'letter_file');

            return [
                'id' => data_get($booking, 'id'),
                'room_id' => (string) data_get($booking, 'room.id'),
                'room' => data_get($booking, 'room.name') ?? '—',
                'room_code' => data_get($booking, 'room.code'),
                'room_location' => data_get($booking, 'room.location'),
                'requester' => data_get($booking, 'user.name') ?? '—',
                'role' => $role?->label() ?? '—',
                'identity_label' => match ($role) {
                    \App\Enums\UserRole::Siswa => 'NIS',
                    \App\Enums\UserRole::Guru => 'NIP',
                    default => 'NIS/NIP',
                },
                'identity' => data_get($booking, 'user.identity_number') ?: '—',
                'phone' => data_get($booking, 'user.phone') ?: '—',
                'organization' => data_get($booking, 'organization.name') ?? 'Tanpa organisasi',
                'position' => $toEnum(\App\Enums\OrganizationPosition::class, data_get($membership, 'position'))?->label() ?? '—',
                'event' => data_get($booking, 'event_name'),
                'purpose' => data_get($booking, 'purpose') ?: '—',
                'participants' => data_get($booking, 'participants'),
                'date' => $formatDate(data_get($booking, 'booking_date'), 'l, j F Y'),
                'time' => $formatTime(data_get($booking, 'start_time')) . '–' . $formatTime(data_get($booking, 'end_time')),
                'submitted' => $formatDate(data_get($booking, 'created_at'), 'j F Y'),
                'facilities' => collect(data_get($booking, 'facilities'))->map(fn ($facility) => [
                    'name' => data_get($facility, 'name'),
                    'quantity' => data_get($facility, 'pivot.quantity'),
                ]),
                'letter' => filled($letter),
                'letter_name' => filled($letter) ? basename((string) $letter) : null,
                'letter_type' => strtolower(pathinfo((string) $letter, PATHINFO_EXTENSION)),
            ];
        })->values();

        // Pengelompokan per ruangan (murni tampilan).
        $rooms = $items->groupBy('room_id')
            ->map(fn ($group, $id) => [
                'id' => (string) $id,
                'name' => $group->first()['room'],
                'code' => $group->first()['room_code'],
                'location' => $group->first()['room_location'],
                'bookings' => $group,
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);

        // Pengajuan yang gagal ditolak karena validasi → modalnya dibuka lagi.
        $failedId = $errors->has('reject_reason') && is_scalar(old('verification_booking_id'))
            ? (string) old('verification_booking_id')
            : null;
        $failedItem = $failedId !== null ? $items->first(fn ($item) => (string) $item['id'] === $failedId) : null;

        $requestedRoom = request()->query('room');
        $selectedRoom = $rooms->get($failedItem['room_id'] ?? (is_string($requestedRoom) ? $requestedRoom : ''));

        $hasRoute = fn (string $name) => ! $isDummy && \Illuminate\Support\Facades\Route::has("admin.verifications.{$name}");
        $canApprove = $hasRoute('approve');
        $canReject = $hasRoute('reject');
        $canViewLetter = $hasRoute('letter');

        $cards = [
            ['label' => 'Menunggu', 'value' => data_get($counts, 'pending', $items->count()), 'class' => 'border-amber-200 bg-amber-50 text-amber-900'],
            ['label' => 'Disetujui', 'value' => data_get($counts, 'approved', '—'), 'class' => 'border-emerald-200 bg-emerald-50 text-emerald-900'],
            ['label' => 'Ditolak', 'value' => data_get($counts, 'rejected', '—'), 'class' => 'border-rose-200 bg-rose-50 text-rose-900'],
        ];

        $buttonBase = 'rounded-lg px-3 py-2 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2';
        $secondaryButton = "{$buttonBase} border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 focus-visible:ring-indigo-500";
        $approveButton = "{$buttonBase} bg-emerald-700 text-white hover:bg-emerald-800 focus-visible:ring-emerald-600";
        $rejectButton = "{$buttonBase} border border-rose-300 bg-white text-rose-700 hover:bg-rose-50 focus-visible:ring-rose-500";
        $disabledButton = 'disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-600 disabled:hover:bg-slate-200';
    @endphp

    <div class="space-y-6">
        <div>
            @if ($selectedRoom)
                <a href="{{ url()->current() }}"
                   class="mb-2 inline-flex items-center gap-1 rounded text-sm font-medium text-indigo-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15l-5-5 5-5" /></svg>
                    Kembali ke Daftar Ruangan
                </a>
                <h1 class="break-words text-2xl font-bold tracking-tight text-slate-900">Permintaan Peminjaman: {{ $selectedRoom['name'] }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ collect([$selectedRoom['code'], $selectedRoom['location'], $selectedRoom['bookings']->count() . ' permintaan menunggu'])->filter()->implode(' · ') }}
                </p>
            @else
                <p class="text-sm font-medium text-indigo-600">Panel Admin Sarpras</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Verifikasi Pengajuan</h1>
                <p class="mt-1 text-sm text-slate-500">Pilih ruangan untuk memeriksa pemohon, lalu setujui atau tolak pengajuannya.</p>
            @endif
        </div>

        @if ($isDummy)
            <div class="rounded-xl border border-dashed border-amber-300 bg-amber-50/70 px-4 py-3 text-sm text-amber-900">
                <span class="font-semibold">Mode pratinjau.</span> Angka dan pengajuan di bawah hanya contoh. Setujui, Tolak, dan surat belum dapat digunakan.
            </div>
        @endif

        @unless ($selectedRoom)
            <dl class="grid gap-3 sm:grid-cols-3" aria-label="Ringkasan pengajuan">
                @foreach ($cards as $card)
                    <div class="flex items-center justify-between rounded-xl border p-4 shadow-sm sm:block sm:p-5 {{ $card['class'] }}">
                        <dt class="text-sm font-semibold">{{ $card['label'] }}</dt>
                        <dd class="text-2xl font-bold tabular-nums sm:mt-1 sm:text-3xl">{{ $card['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        @endunless

        <div role="note" class="flex items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 px-4 py-3 text-sm text-indigo-950">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-indigo-500" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                <circle cx="10" cy="10" r="7.5" /><path d="M10 9v4.5M10 6.5h.01" />
            </svg>
            <p>Status ketersediaan ruangan diperbarui otomatis oleh sistem setelah pengajuan diproses. Admin tidak perlu mengubahnya secara manual.</p>
        </div>

        @if ($selectedRoom)
            {{-- ================= LANGKAH 2: DAFTAR PEMOHON ================= --}}
            <section aria-label="Daftar pemohon {{ $selectedRoom['name'] }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="hidden grid-cols-12 gap-4 border-b border-slate-200 bg-slate-50 px-5 py-3 text-xs font-semibold text-slate-600 lg:grid" aria-hidden="true">
                    <span class="col-span-4">Pemohon & organisasi</span>
                    <span class="col-span-2">Tanggal</span>
                    <span class="col-span-2">Jam</span>
                    <span class="col-span-4 text-right">Aksi</span>
                </div>

                <ul role="list" class="divide-y divide-slate-200">
                    @foreach ($selectedRoom['bookings'] as $item)
                        <li class="grid grid-cols-2 gap-3 p-4 sm:p-5 lg:grid-cols-12 lg:items-center lg:gap-4">
                            <div class="col-span-2 min-w-0 lg:col-span-4">
                                <h2 class="break-words font-semibold text-slate-900">{{ $item['requester'] }}</h2>
                                <p class="break-words text-sm text-slate-600">{{ $item['organization'] }}</p>
                            </div>
                            <div class="min-w-0 text-sm lg:col-span-2">
                                <p class="text-xs text-slate-500 lg:sr-only">Tanggal</p>
                                <p class="font-medium text-slate-800">{{ $item['date'] }}</p>
                            </div>
                            <div class="min-w-0 text-sm lg:col-span-2">
                                <p class="text-xs text-slate-500 lg:sr-only">Jam</p>
                                <p class="font-medium tabular-nums text-slate-800">{{ $item['time'] }}</p>
                            </div>
                            <div class="col-span-2 grid grid-cols-3 gap-2 lg:col-span-4 lg:flex lg:justify-end">
                                @foreach ([
                                    ['modal' => 'detail', 'label' => 'Detail', 'class' => $secondaryButton],
                                    ['modal' => 'setujui', 'label' => 'Setujui', 'class' => $approveButton],
                                    ['modal' => 'tolak', 'label' => 'Tolak', 'class' => $rejectButton],
                                ] as $action)
                                    <button type="button" x-data class="{{ $action['class'] }}"
                                            x-on:click="$dispatch('open-modal', '{{ $action['modal'] }}-{{ $item['id'] }}')">
                                        {{ $action['label'] }}<span class="sr-only"> pengajuan {{ $item['requester'] }}, {{ $item['event'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @elseif ($rooms->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <p class="font-semibold text-slate-700">Tidak ada pengajuan yang menunggu</p>
                <p class="mt-1 text-sm text-slate-500">Pengajuan baru akan muncul di sini.</p>
            </div>
        @else
            {{-- ================= LANGKAH 1: DAFTAR RUANGAN ================= --}}
            <section aria-labelledby="judul-ruangan">
                <h2 id="judul-ruangan" class="font-semibold text-slate-900">Ruangan yang Sedang Diajukan</h2>
                <ul role="list" class="mt-3 divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    @foreach ($rooms as $room)
                        <li>
                            <a href="{{ url()->current() . '?' . http_build_query(['room' => $room['id']]) }}"
                               class="group flex items-center justify-between gap-4 p-4 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500 sm:px-5">
                                <span class="min-w-0">
                                    <span class="block break-words font-semibold text-slate-900 group-hover:text-indigo-700">{{ $room['name'] }}</span>
                                    <span class="block text-sm text-slate-500">{{ collect([$room['code'], $room['location']])->filter()->implode(' · ') }}</span>
                                </span>
                                <span class="flex shrink-0 items-center gap-3">
                                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/30">
                                        {{ $room['bookings']->count() }} permintaan
                                    </span>
                                    <svg class="h-4 w-4 text-slate-400 transition group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5l5 5-5 5" /></svg>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    {{-- ================= MODAL (di luar wadah space-y supaya posisinya tidak bergeser) ================= --}}
    @foreach ($selectedRoom['bookings'] ?? [] as $item)
        @php
            $id = $item['id'];
            $schedule = "{$item['date']}, {$item['time']}";
            $letterUrl = $canViewLetter && $item['letter'] ? route('admin.verifications.letter', ['booking' => $id]) : null;
            $isImage = in_array($item['letter_type'], ['jpg', 'jpeg'], true);
            $isPdf = $item['letter_type'] === 'pdf';
            $reopen = $failedItem && $failedItem['id'] === $id;
        @endphp

        {{-- Detail --}}
        <x-modal name="detail-{{ $id }}" title="Detail Pengajuan" :description="$item['room'] . ' · ' . $schedule" maxWidth="3xl" focusable>
            <div class="space-y-6 text-sm">
                @foreach ([
                    'Data Pengaju' => [
                        'Nama' => $item['requester'],
                        'Peran' => $item['role'],
                        $item['identity_label'] => $item['identity'],
                        'Telepon' => $item['phone'],
                        'Organisasi' => $item['organization'],
                        'Jabatan' => $item['position'],
                    ],
                    'Data Kegiatan' => [
                        'Nama kegiatan' => $item['event'],
                        'Jumlah peserta' => $item['participants'] ? $item['participants'] . ' orang' : '—',
                        'Tanggal & jam' => $schedule,
                        'Diajukan' => $item['submitted'],
                    ],
                ] as $heading => $fields)
                    <section>
                        <h3 class="font-semibold text-slate-900">{{ $heading }}</h3>
                        <dl class="mt-2 grid gap-x-6 gap-y-3 rounded-lg bg-slate-50 p-4 sm:grid-cols-2">
                            @foreach ($fields as $term => $value)
                                <div class="min-w-0">
                                    <dt class="text-xs text-slate-500">{{ $term }}</dt>
                                    <dd class="break-words font-medium text-slate-800">{{ $value }}</dd>
                                </div>
                            @endforeach
                            @if ($heading === 'Data Kegiatan')
                                <div class="min-w-0 sm:col-span-2">
                                    <dt class="text-xs text-slate-500">Tujuan</dt>
                                    <dd class="whitespace-pre-line break-words font-medium text-slate-800">{{ $item['purpose'] }}</dd>
                                </div>
                            @endif
                        </dl>
                    </section>
                @endforeach

                <section>
                    <h3 class="font-semibold text-slate-900">Fasilitas</h3>
                    @if ($item['facilities']->isEmpty())
                        <p class="mt-2 text-slate-500">Tidak meminta fasilitas tambahan.</p>
                    @else
                        <ul class="mt-2 flex flex-wrap gap-2">
                            @foreach ($item['facilities'] as $facility)
                                <li class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-700">{{ $facility['name'] }} ({{ $facility['quantity'] }})</li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section>
                    <h3 class="font-semibold text-slate-900">Surat Permohonan</h3>
                    @if (! $item['letter'])
                        <p class="mt-2 text-slate-500">Pemohon tidak mengunggah surat.</p>
                    @else
                        <div class="mt-2 flex flex-col gap-3 rounded-lg bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="min-w-0 break-all font-medium text-slate-800">{{ $item['letter_name'] }}</p>
                            @if ($letterUrl)
                                <div class="flex shrink-0 gap-4">
                                    <a href="{{ $letterUrl }}" target="_blank" rel="noopener" class="rounded font-semibold text-indigo-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">Buka<span class="sr-only"> surat di tab baru</span></a>
                                    <a href="{{ $letterUrl . '?download=1' }}" class="rounded font-semibold text-indigo-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">Unduh<span class="sr-only"> surat</span></a>
                                </div>
                            @else
                                <p class="shrink-0 text-slate-500">Pratinjau dan unduhan belum tersedia.</p>
                            @endif
                        </div>

                        @if ($letterUrl && ($isImage || $isPdf))
                            {{-- Berkas baru dimuat saat modal dibuka --}}
                            <div x-data="{ opened: false, failed: false }"
                                 x-on:open-modal.window="if ($event.detail === 'detail-{{ $id }}') opened = true"
                                 class="mt-3">
                                <template x-if="opened && ! failed">
                                    @if ($isImage)
                                        <img src="{{ $letterUrl }}" alt="Pratinjau surat permohonan {{ $item['requester'] }}"
                                             x-on:error="failed = true"
                                             class="mx-auto max-h-[28rem] rounded-lg border border-slate-200 object-contain">
                                    @else
                                        <iframe src="{{ $letterUrl }}" title="Pratinjau surat permohonan {{ $item['requester'] }}"
                                                class="h-80 w-full rounded-lg border border-slate-200 bg-slate-100 sm:h-[28rem]"></iframe>
                                    @endif
                                </template>
                                <p x-show="failed" x-cloak role="alert" class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">Pratinjau gagal dimuat. Coba buka atau unduh surat.</p>
                                @if ($isPdf)
                                    <p class="mt-2 text-xs text-slate-500">Jika pratinjau tidak tampil, gunakan Buka atau Unduh.</p>
                                @endif
                            </div>
                        @endif
                    @endif
                </section>
            </div>

            <x-slot name="footer">
                <button type="button" x-on:click="$dispatch('close')" class="{{ $secondaryButton }}">Tutup</button>
            </x-slot>
        </x-modal>

        {{-- Setujui --}}
        <div x-data="{ submitting: false }" x-on:pageshow.window="submitting = false">
            <x-modal name="setujui-{{ $id }}" title="Setujui pengajuan?" maxWidth="md" focusable>
                <p class="break-words text-sm text-slate-600">
                    Setujui <span class="font-semibold text-slate-900">{{ $item['event'] }}</span> dari {{ $item['requester'] }}
                    ({{ $item['organization'] }}) di {{ $item['room'] }} pada {{ $schedule }}?
                </p>
                @unless ($canApprove)
                    <p class="mt-3 text-sm text-slate-500">Persetujuan belum tersedia.</p>
                @endunless

                <x-slot name="footer">
                    <button type="button" x-on:click="$dispatch('close')" class="{{ $secondaryButton }}">Kembali</button>
                    @if ($canApprove)
                        <form method="POST" action="{{ route('admin.verifications.approve', ['booking' => $id]) }}" x-on:submit="submitting = true">
                            @csrf
                            @method('PATCH')
                            <button type="submit" x-bind:disabled="submitting" class="{{ $approveButton }} {{ $disabledButton }} w-full">Ya, setujui</button>
                        </form>
                    @else
                        <button type="button" disabled class="{{ $approveButton }} {{ $disabledButton }}">Ya, setujui</button>
                    @endif
                </x-slot>
            </x-modal>
        </div>

        {{-- Tolak: alasan wajib diisi (divalidasi lagi di server) --}}
        <div x-data="{ submitting: false, reason: @js($reopen && is_string(old('reject_reason')) ? old('reject_reason') : '') }"
             x-on:pageshow.window="submitting = false">
            <x-modal name="tolak-{{ $id }}" title="Tolak pengajuan?" maxWidth="lg" :show="$reopen" focusable>
                <p class="break-words text-sm text-slate-600">
                    <span class="font-semibold text-slate-900">{{ $item['event'] }}</span> dari {{ $item['requester'] }}, {{ $schedule }}.
                </p>

                <form id="form-tolak-{{ $id }}" method="POST" class="mt-4"
                      action="{{ $canReject ? route('admin.verifications.reject', ['booking' => $id]) : '#' }}"
                      @if ($canReject)
                          x-on:submit="reason.trim() ? submitting = true : $event.preventDefault()"
                      @else
                          onsubmit="return false"
                      @endif>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="verification_booking_id" value="{{ $id }}">

                    <label for="alasan-{{ $id }}" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Alasan penolakan <span class="text-rose-600">(wajib diisi)</span>
                    </label>
                    <textarea id="alasan-{{ $id }}" name="reject_reason" rows="4" required x-model="reason"
                              placeholder="Contoh: Ruangan sedang disterilkan"
                              @if ($reopen) aria-invalid="true" autofocus @endif
                              aria-describedby="bantuan-alasan-{{ $id }} error-alasan-{{ $id }}"
                              class="block w-full rounded-lg text-sm shadow-sm placeholder:text-slate-400 {{ $reopen ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500' : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500' }}"></textarea>
                    <p id="bantuan-alasan-{{ $id }}" class="mt-1.5 text-xs text-slate-500">Alasan ini akan tampil di riwayat pemohon.</p>
                    @if ($reopen)
                        <x-input-error id="error-alasan-{{ $id }}" :messages="$errors->get('reject_reason')" class="mt-1.5" />
                    @endif
                </form>
                @unless ($canReject)
                    <p class="mt-3 text-sm text-slate-500">Penolakan belum tersedia.</p>
                @endunless

                <x-slot name="footer">
                    <button type="button" x-on:click="$dispatch('close')" class="{{ $secondaryButton }}">Kembali</button>
                    <button type="submit" form="form-tolak-{{ $id }}"
                            @if ($canReject) x-bind:disabled="submitting || ! reason.trim()" @else disabled @endif
                            class="{{ $buttonBase }} {{ $disabledButton }} bg-rose-600 text-white hover:bg-rose-700 focus-visible:ring-rose-500">
                        Konfirmasi Tolak
                    </button>
                </x-slot>
            </x-modal>
        </div>
    @endforeach
</x-app-layout>
