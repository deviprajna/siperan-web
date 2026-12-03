{{--
    Detail pengajuan (bookings.show). Desain referensi belum punya halaman ini; disusun dari komponen yang sama.
    Data dari BookingController@show: $booking (dengan room, organization, user, facilities, processor).
    Akses dibatasi Policy server (view). Surat: GET bookings.letter (Policy viewLetter). Batalkan: PATCH bookings.cancel.
--}}
@extends('layouts.app')

@php
    $has = fn ($name) => \Illuminate\Support\Facades\Route::has($name);
    $user = auth()->user();
    $key = $booking->status instanceof \BackedEnum ? $booking->status->value : (string) $booking->status;
    $date = $booking->booking_date?->copy()->locale('id');
    $dot = fn ($t) => str_replace(':', '.', substr((string) $t, 0, 5));
    $time = $dot($booking->start_time) . '–' . $dot($booking->end_time);
    $backUrl = $has('bookings.index') && $booking->user_id === $user->id ? route('bookings.index') : ($has('dashboard') ? route('dashboard') : url('/'));
    $letterUrl = $booking->letter_file && $has('bookings.letter') && $user->can('viewLetter', $booking) ? route('bookings.letter', $booking) : null;
    $letterName = $booking->letter_file ? basename($booking->letter_file) : null;
@endphp

@section('title', $booking->event_name)

@section('content')
<nav aria-label="Breadcrumb" class="text-sm">
    <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 font-semibold text-brand-700 underline-offset-4 hover:underline">
        <x-ui.icon name="arrow-left" class="h-4 w-4" /> {{ $booking->user_id === $user->id ? 'Pengajuan saya' : 'Kembali' }}</a>
</nav>

<div class="mt-3 flex flex-wrap items-start justify-between gap-4">
    <div class="min-w-0">
        <h1 class="break-words text-[1.75rem] font-extrabold leading-tight sm:text-3xl">{{ $booking->event_name }}</h1>
        <p class="mt-1 text-sm text-ink-soft">Diajukan {{ $booking->created_at?->copy()->locale('id')->translatedFormat('j F Y, H.i') }}</p>
    </div>
    <x-ui.booking-status-badge :status="$booking->status" size="lg" />
</div>

@if ($key === 'rejected')
    <div class="mt-5 flex gap-3 rounded-tile border-2 border-rose-300 bg-rose-50 px-4 py-3 text-rose-900" role="note">
        <x-ui.icon name="x-circle" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
        <div class="min-w-0">
            <p class="text-sm font-bold">Alasan penolakan</p>
            <p class="mt-0.5 whitespace-pre-line break-words text-sm">{{ filled($booking->reject_reason) ? $booking->reject_reason : 'Admin belum menuliskan alasan penolakan.' }}</p>
        </div>
    </div>
@endif

<div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start">
    <div class="min-w-0 space-y-5">
        <x-ui.card class="p-4 sm:p-5">
            <h2 class="font-display text-lg font-bold">Waktu dan kegiatan</h2>
            <dl class="mt-3 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-ink-muted">Tanggal</dt><dd class="mt-0.5 font-semibold text-ink">{{ $date?->translatedFormat('l, j F Y') }}</dd></div>
                <div><dt class="text-ink-muted">Jam</dt><dd class="mt-0.5 font-semibold tabular-nums text-ink">{{ $time }}</dd></div>
                <div><dt class="text-ink-muted">Organisasi</dt><dd class="mt-0.5 font-semibold text-ink">{{ $booking->organization?->name ?? 'Tanpa organisasi' }}</dd></div>
                <div><dt class="text-ink-muted">Jumlah peserta</dt><dd class="mt-0.5 font-semibold text-ink">{{ $booking->participants ? $booking->participants . ' orang' : '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-ink-muted">Tujuan</dt><dd class="mt-0.5 whitespace-pre-line break-words text-ink">{{ $booking->purpose }}</dd></div>
                @if ($booking->user_id !== $user->id)
                    <div><dt class="text-ink-muted">Pemohon</dt><dd class="mt-0.5 font-semibold text-ink">{{ $booking->user?->name ?? '—' }}</dd></div>
                @endif
                @if ($booking->processor)
                    <div><dt class="text-ink-muted">Diproses oleh</dt>
                        <dd class="mt-0.5 font-semibold text-ink">{{ $booking->processor->name }}{{ $booking->processed_at ? ', ' . $booking->processed_at->copy()->locale('id')->translatedFormat('j F Y') : '' }}</dd></div>
                @endif
            </dl>
        </x-ui.card>

        <x-ui.card class="p-4 sm:p-5">
            <h2 class="font-display text-lg font-bold">Fasilitas tambahan</h2>
            @if ($booking->facilities->isEmpty())
                <p class="mt-2 text-sm text-ink-soft">Tidak meminta fasilitas tambahan.</p>
            @else
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach ($booking->facilities as $facility)
                        <li class="rounded-full border border-paper-line bg-paper px-3 py-1 text-sm font-medium text-ink-soft">{{ $facility->name }} ({{ $facility->pivot->quantity }})</li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card class="p-4 sm:p-5">
            <h2 class="font-display text-lg font-bold">Surat permohonan</h2>
            @if (! $letterName)
                <p class="mt-2 text-sm text-ink-soft">Tidak ada berkas surat.</p>
            @else
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-tile border-2 border-paper-line bg-paper/60 px-4 py-3">
                    <span class="flex min-w-0 items-center gap-2 text-sm font-semibold text-ink">
                        <x-ui.icon name="document" class="h-5 w-5 text-brand-600" /><span class="break-all">{{ $letterName }}</span></span>
                    @if ($letterUrl)
                        <x-ui.button variant="secondary" size="sm" :href="$letterUrl" target="_blank" rel="noopener" icon="eye">Buka surat</x-ui.button>
                    @endif
                </div>
            @endif
        </x-ui.card>
    </div>

    <aside class="space-y-5 lg:sticky lg:top-24" aria-label="Ruangan dan tindakan">
        @if ($booking->room)
            <x-booking.room-summary :room="$booking->room" level="2" compact />
        @endif

        @if ($has('bookings.cancel'))
            @can('cancel', $booking)
                <x-ui.card class="p-4 sm:p-5">
                    <p class="text-sm text-ink-soft">Kegiatan tidak jadi? Batalkan supaya ruangan bisa dipakai orang lain.</p>
                    <x-ui.button variant="danger" type="button" icon="x-mark" block class="mt-3" x-data x-on:click="$dispatch('open-modal', 'batal-detail')">Batalkan pengajuan</x-ui.button>
                </x-ui.card>

                <x-ui.modal name="batal-detail" title="Batalkan pengajuan?" maxWidth="md">
                    <form id="form-batal-detail" method="POST" action="{{ route('bookings.cancel', $booking) }}">
                        @csrf
                        @method('PATCH')
                    </form>
                    <p class="break-words">Pengajuan <strong class="text-ink">{{ $booking->event_name }}</strong> pada {{ $date?->translatedFormat('j F Y') }}, {{ $time }} akan dibatalkan. Tindakan ini tidak bisa diurungkan.</p>
                    <x-slot:footer>
                        <x-ui.button variant="secondary" type="button" x-on:click="$dispatch('close-modal', 'batal-detail')">Kembali</x-ui.button>
                        <x-ui.button variant="danger" form="form-batal-detail" icon="x-mark">Ya, batalkan</x-ui.button>
                    </x-slot:footer>
                </x-ui.modal>
            @endcan
        @endif
    </aside>
</div>
@endsection
