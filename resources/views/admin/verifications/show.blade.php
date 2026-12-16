{{--
    Detail satu pengajuan untuk Admin (admin.verifications.show).
    Data dari Admin\VerificationController@show: $booking (dengan room, organization, user, facilities, processor).
    Surat: GET bookings.letter (Policy viewLetter). Setujui/Tolak memakai modal yang sama dengan halaman daftar.
--}}
@extends('layouts.admin')

@php
    $key = $booking->status instanceof \BackedEnum ? $booking->status->value : (string) $booking->status;
    $isPending = $key === 'pending';
    $dot = fn ($t) => str_replace(':', '.', substr((string) $t, 0, 5));
    $when = $booking->booking_date?->copy()->locale('id')->translatedFormat('l, j F Y') . ', ' . $dot($booking->start_time) . '–' . $dot($booking->end_time);
    $letterUrl = $booking->letter_file && \Illuminate\Support\Facades\Route::has('bookings.letter') ? route('bookings.letter', $booking) : null;
    $ext = strtolower(pathinfo((string) $booking->letter_file, PATHINFO_EXTENSION));
    $isImage = in_array($ext, ['jpg', 'jpeg', 'png'], true);
    $rejectTarget = is_scalar(old('rejected_booking_id')) ? (string) old('rejected_booking_id') : '';
    $identityLabel = match ($booking->user?->role?->value) { 'siswa' => 'NIS', 'guru' => 'NIP', default => 'NIS/NIP' };
@endphp

@section('title', 'Detail pengajuan')

@section('content')
<x-admin.page-header :title="$booking->event_name" :subtitle="($booking->room?->name ?? '—') . ' · ' . $when"
                     :back="route('admin.verifications.index')" back-label="Kembali ke verifikasi">
    <x-ui.booking-status-badge :status="$booking->status" size="lg" />
    @if ($isPending)
        <x-ui.button variant="danger" type="button" icon="x-mark" x-data x-on:click="$dispatch('open-modal', 'tolak-{{ $booking->id }}')">Tolak</x-ui.button>
        <x-ui.button variant="success" type="button" icon="check" x-data x-on:click="$dispatch('open-modal', 'setuju-{{ $booking->id }}')">Setujui</x-ui.button>
    @endif
</x-admin.page-header>

@if ($key === 'rejected')
    <div class="mb-5 flex gap-3 rounded-tile border-2 border-rose-300 bg-rose-50 px-4 py-3 text-rose-900" role="note">
        <x-ui.icon name="x-circle" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
        <div><p class="text-sm font-bold">Alasan penolakan</p><p class="mt-0.5 whitespace-pre-line break-words text-sm">{{ $booking->reject_reason }}</p></div>
    </div>
@endif

<div class="grid grid-cols-[minmax(0,1fr)] gap-5 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start">
    <div class="min-w-0 space-y-5">
        <x-ui.card class="p-5">
            <h2 class="font-display text-lg font-bold">Pemohon dan kegiatan</h2>
            <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-xs font-semibold text-ink-muted">Pemohon</dt><dd class="font-semibold text-ink">{{ $booking->user?->name ?? '—' }}</dd>
                    <dd class="text-xs text-ink-soft">{{ $booking->user?->role?->label() }}{{ $booking->user?->identity_number ? ' · ' . $identityLabel . ' ' . $booking->user->identity_number : '' }}</dd></div>
                <div><dt class="text-xs font-semibold text-ink-muted">Telepon</dt><dd class="font-semibold text-ink">{{ $booking->user?->phone ?: '—' }}</dd></div>
                <div><dt class="text-xs font-semibold text-ink-muted">Organisasi</dt><dd class="font-semibold text-ink">{{ $booking->organization?->name ?? 'Tanpa organisasi' }}</dd></div>
                <div><dt class="text-xs font-semibold text-ink-muted">Jumlah peserta</dt><dd class="font-semibold text-ink">{{ $booking->participants ? $booking->participants . ' orang' : '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-semibold text-ink-muted">Tujuan kegiatan</dt><dd class="whitespace-pre-line break-words text-ink">{{ $booking->purpose }}</dd></div>
                <div><dt class="text-xs font-semibold text-ink-muted">Diajukan</dt><dd class="font-semibold text-ink">{{ $booking->created_at?->copy()->locale('id')->translatedFormat('j F Y, H.i') }}</dd></div>
                @if ($booking->processor)
                    <div><dt class="text-xs font-semibold text-ink-muted">Diproses oleh</dt><dd class="font-semibold text-ink">{{ $booking->processor->name }}</dd></div>
                @endif
            </dl>
            <h3 class="mt-6 font-display text-base font-bold">Fasilitas dipinjam</h3>
            @if ($booking->facilities->isEmpty())
                <p class="mt-1 text-sm text-ink-muted">Tidak meminjam fasilitas tambahan.</p>
            @else
                <ul class="mt-2 flex flex-wrap gap-1.5">
                    @foreach ($booking->facilities as $f)
                        <li class="rounded-full border border-paper-line bg-paper px-2.5 py-1 text-xs font-semibold text-ink-soft">{{ $f->name }} × {{ $f->pivot->quantity }}</li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card class="p-5">
            <h2 class="font-display text-lg font-bold">Surat permohonan</h2>
            @if (! $booking->letter_file)
                <p class="mt-1 text-sm text-ink-muted">Pemohon belum mengunggah surat.</p>
            @else
                <div class="mt-3 overflow-hidden rounded-tile border-2 border-paper-line">
                    @if ($letterUrl && $isImage)
                        <a href="{{ $letterUrl }}" target="_blank" rel="noopener" class="block bg-paper p-3">
                            <img src="{{ $letterUrl }}" alt="Pratinjau surat {{ basename($booking->letter_file) }}" class="mx-auto max-h-96 rounded-md border border-paper-line bg-white"></a>
                    @elseif ($letterUrl && $ext === 'pdf')
                        <iframe src="{{ $letterUrl }}" title="Pratinjau surat permohonan" class="h-96 w-full bg-paper"></iframe>
                    @endif
                    <div class="flex flex-wrap items-center gap-3 bg-white px-4 py-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border-2 border-paper-line bg-paper text-brand-600"><x-ui.icon name="document" class="h-5 w-5" /></span>
                        <p class="min-w-0 flex-1 break-all text-sm font-semibold text-ink">{{ basename($booking->letter_file) }}</p>
                        @if ($letterUrl)
                            <x-ui.button variant="secondary" size="sm" :href="$letterUrl" target="_blank" rel="noopener" icon="eye">Buka</x-ui.button>
                            <x-ui.button variant="secondary" size="sm" :href="$letterUrl" download icon="arrow-down-tray">Unduh</x-ui.button>
                        @endif
                    </div>
                </div>
            @endif
        </x-ui.card>
    </div>

    <aside class="space-y-4">
        @if ($booking->room)
            <x-booking.room-summary :room="$booking->room" level="2" compact />
        @endif
        @unless ($isPending)
            <p class="text-sm text-ink-muted">Pengajuan yang sudah diproses tidak bisa diubah dari sini.</p>
        @endunless
    </aside>
</div>

@if ($isPending)
    @include('admin.verifications._modals', ['booking' => $booking, 'rejectTarget' => $rejectTarget, 'detailUrl' => null])
@endif
@endsection
