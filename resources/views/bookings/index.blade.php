{{--
    Riwayat Pengajuan milik user.

    KONTRAK UNTUK BACKEND (Marsha):
    1. Halaman: GET bookings.index → view('bookings.index', ['bookings' => ...])
         $bookings = $request->user()->bookings()->with(['room', 'organization'])->latest()->paginate(10);
       WAJIB dibatasi ke pengajuan milik user di controller; view tidak menyaring kepemilikan.
       Collection biasa (tanpa paginate) juga bisa dipakai.
    2. Batalkan: PATCH bookings.cancel {booking} → redirect dengan session('success') / session('error').
       Kepemilikan dan status pending wajib dicek lagi di server (BookingPolicy).

    Tanpa $bookings → DUMMY DATA, dan tombol konfirmasi pembatalan nonaktif.
--}}
<x-app-layout>
    <x-slot name="title">Riwayat Pengajuan</x-slot>

    @php
        $bookingList = $bookings ?? null;
        $isDummy = $bookingList === null;

        if ($isDummy) {
            /* DUMMY DATA — hapus setelah controller Marsha mengirim $bookings */
            $dummy = fn (int $id, string $status, string $room, int $days, string $start, string $end, string $event, ?string $organization, ?string $reason = null) => [
                'id' => $id, 'status' => $status, 'event_name' => $event, 'reject_reason' => $reason,
                'booking_date' => now()->addDays($days)->toDateString(), 'start_time' => $start, 'end_time' => $end,
                'room' => ['name' => $room], 'organization' => $organization ? ['name' => $organization] : null,
                'created_at' => now()->addDays(min($days, 0) - 4),
            ];

            $bookingList = collect([
                $dummy(1, 'pending', 'Aula Utama', 5, '09:00:00', '11:00:00', 'Rapat Classmeeting', 'OSIS'),
                $dummy(2, 'approved', 'Lab Komputer RPL 1', 4, '13:00:00', '15:00:00', 'Latihan Lomba LKS', null),
                $dummy(3, 'rejected', 'Ruang Rapat Utama', 3, '10:00:00', '12:00:00', 'Diskusi Program Kerja', 'OSIS', 'Ruangan sedang disterilkan. Silakan ajukan tanggal lain.'),
                $dummy(4, 'cancelled', 'Lapangan Basket', 2, '15:00:00', '17:00:00', 'Latihan Basket', null),
                $dummy(5, 'finished', 'Ruang Kelas X RPL 2', -3, '14:00:00', '16:00:00', 'Pertemuan Ekskul', 'OSIS'),
            ]);
            /* END DUMMY DATA */
        }

        $formatDate = fn ($value, string $format) => $value
            ? rescue(fn () => \Illuminate\Support\Carbon::parse($value)->locale('id')->translatedFormat($format), '—', false)
            : '—';
        $formatTime = fn ($value) => str_replace(':', '.', substr((string) $value, 0, 5));

        // Normalisasi tampilan (model atau array).
        $paginator = $bookingList instanceof \Illuminate\Contracts\Pagination\Paginator ? $bookingList : null;
        $items = collect($paginator ? $paginator->items() : $bookingList)->map(function ($booking) use ($formatDate, $formatTime) {
            $status = data_get($booking, 'status');

            return [
                'id' => data_get($booking, 'id'),
                'status' => $status instanceof \App\Enums\BookingStatus ? $status : \App\Enums\BookingStatus::tryFrom((string) $status),
                'event' => data_get($booking, 'event_name'),
                'room' => data_get($booking, 'room.name') ?? '—',
                'organization' => data_get($booking, 'organization.name') ?? 'Tanpa organisasi',
                'date' => $formatDate(data_get($booking, 'booking_date'), 'l, j F Y'),
                'time' => $formatTime(data_get($booking, 'start_time')) . '–' . $formatTime(data_get($booking, 'end_time')),
                'submitted' => $formatDate(data_get($booking, 'created_at'), 'j M Y'),
                'reason' => data_get($booking, 'reject_reason'),
            ];
        });

        $pending = $items->where('status', \App\Enums\BookingStatus::Pending);
        $canCancel = ! $isDummy && \Illuminate\Support\Facades\Route::has('bookings.cancel');

        // Hanya mengatur tampilan; hak pengajuan tetap divalidasi server.
        $user = auth()->user();
        $canSubmit = $user->hasRole('guru') || $user->isActiveOfficer();
        $mapUrl = collect(['monitoring.index', 'dashboard'])
            ->filter(fn ($name) => \Illuminate\Support\Facades\Route::has($name))
            ->map(fn ($name) => route($name))
            ->first();
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Riwayat Pengajuan Saya</h1>
                <p class="mt-1 text-sm text-slate-500">Pantau status pengajuanmu. Pengajuan yang masih menunggu verifikasi dapat dibatalkan.</p>
            </div>
            @if ($canSubmit && $mapUrl)
                <a href="{{ $mapUrl }}"
                   class="shrink-0 self-start rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 sm:self-auto">
                    Ajukan Ruangan
                </a>
            @endif
        </div>

        @if ($isDummy)
            <div class="rounded-xl border border-dashed border-amber-300 bg-amber-50/70 px-4 py-3 text-sm text-amber-900">
                <span class="font-semibold">Mode pratinjau.</span> Riwayat di bawah hanya contoh, bukan pengajuanmu.
            </div>
        @endif

        @if ($items->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <p class="font-semibold text-slate-700">{{ $paginator?->currentPage() > 1 ? 'Tidak ada pengajuan di halaman ini' : 'Belum ada pengajuan' }}</p>
                <p class="mt-1 text-sm text-slate-500">Pengajuan yang kamu kirim akan muncul di sini.</p>
            </div>
        @else
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                {{-- Judul kolom visual (desktop); tiap baris punya label sendiri untuk pembaca layar --}}
                <div class="hidden grid-cols-12 gap-4 border-b border-slate-200 bg-slate-50 px-5 py-3 text-xs font-semibold text-slate-600 lg:grid" aria-hidden="true">
                    <span class="col-span-4">Kegiatan & ruangan</span>
                    <span class="col-span-3">Tanggal & jam</span>
                    <span class="col-span-2">Organisasi</span>
                    <span class="col-span-3">Status & aksi</span>
                </div>

                <ul role="list" class="divide-y divide-slate-200">
                    @foreach ($items as $item)
                        <li class="p-4 sm:p-5">
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-center lg:gap-4">
                                <div class="min-w-0 sm:col-span-2 lg:col-span-4">
                                    <h2 class="break-words font-semibold text-slate-900">{{ $item['event'] }}</h2>
                                    <p class="break-words text-sm text-slate-600">{{ $item['room'] }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">Diajukan {{ $item['submitted'] }}</p>
                                </div>

                                <div class="min-w-0 text-sm lg:col-span-3">
                                    <p class="text-xs text-slate-500 lg:sr-only">Tanggal & jam</p>
                                    <p class="font-medium text-slate-800">{{ $item['date'] }}</p>
                                    <p class="tabular-nums text-slate-600">{{ $item['time'] }}</p>
                                </div>

                                <div class="min-w-0 text-sm lg:col-span-2">
                                    <p class="text-xs text-slate-500 lg:sr-only">Organisasi</p>
                                    <p class="break-words text-slate-700">{{ $item['organization'] }}</p>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-2 lg:col-span-3">
                                    <x-booking-status-badge :status="$item['status']" />

                                    @if ($item['status'] === \App\Enums\BookingStatus::Pending)
                                        <button type="button" x-data
                                                x-on:click="$dispatch('open-modal', 'batalkan-{{ $item['id'] }}')"
                                                class="rounded-lg border border-rose-300 bg-white px-3 py-1.5 text-sm font-semibold text-rose-700 hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                                            Batalkan<span class="sr-only"> pengajuan {{ $item['event'] }}</span>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if ($item['status'] === \App\Enums\BookingStatus::Rejected)
                                <div class="mt-4 rounded-r-lg border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                                    <p class="font-semibold">Alasan penolakan</p>
                                    <p class="mt-0.5 whitespace-pre-line break-words">{{ filled($item['reason']) ? $item['reason'] : 'Alasan belum dicantumkan. Hubungi Admin Sarpras untuk penjelasan.' }}</p>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-pagination :paginator="$paginator" />
    </div>

    {{-- Modal diletakkan di luar wadah space-y supaya posisinya tidak bergeser --}}
    @foreach ($pending as $item)
        <x-modal name="batalkan-{{ $item['id'] }}" title="Batalkan pengajuan?" maxWidth="md" focusable>
            <p class="break-words text-sm text-slate-600">
                Pengajuan <span class="font-semibold text-slate-900">{{ $item['event'] }}</span>
                di {{ $item['room'] }} pada {{ $item['date'] }}, {{ $item['time'] }}, akan dibatalkan.
                Untuk meminjam lagi, kamu perlu membuat pengajuan baru.
            </p>
            @unless ($canCancel)
                <p class="mt-3 text-sm text-slate-500">Pembatalan belum tersedia{{ $isDummy ? ' untuk data contoh' : '' }}.</p>
            @endunless

            <x-slot name="footer">
                <button type="button" x-on:click="$dispatch('close')"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                    Kembali
                </button>

                @if ($canCancel)
                    <form method="POST" action="{{ route('bookings.cancel', ['booking' => $item['id']]) }}"
                          x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
                        @csrf
                        @method('PATCH')
                        <button type="submit" x-bind:disabled="submitting"
                                class="w-full rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                            Ya, batalkan
                        </button>
                    </form>
                @else
                    <button type="button" disabled class="cursor-not-allowed rounded-lg bg-slate-200 px-4 py-2 text-sm font-semibold text-slate-600">
                        Ya, batalkan
                    </button>
                @endif
            </x-slot>
        </x-modal>
    @endforeach
</x-app-layout>
