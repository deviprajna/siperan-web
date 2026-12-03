{{--
    Riwayat pengajuan milik pengguna (bookings.index).
    Data dari BookingController@index: $bookings = pengajuan milik user (paginate 10, dengan room & organization).
    Batalkan: PATCH bookings.cancel — tombol tampil bila Policy server mengizinkan (@can('cancel')).

    BELUM TERHUBUNG: saringan status + jumlah per status (desain referensi) butuh ?status= dan $counts dari controller.
--}}
@extends('layouts.app')

@php
    $has = fn ($name) => \Illuminate\Support\Facades\Route::has($name);
    $paginator = $bookings instanceof \Illuminate\Contracts\Pagination\Paginator ? $bookings : null;
    $items = collect($paginator ? $paginator->items() : ($bookings ?? []));
    $dot = fn ($t) => str_replace(':', '.', substr((string) $t, 0, 5));
    $mapUrl = $has('monitoring.index') ? route('monitoring.index') : ($has('dashboard') ? route('dashboard') : url('/'));
    $canSubmit = (bool) auth()->user()?->can('create', \App\Models\Booking::class);
@endphp

@section('title', 'Pengajuan saya')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-[1.75rem] font-extrabold leading-tight sm:text-3xl">Pengajuan saya</h1>
        <p class="mt-1 text-sm text-ink-soft">Pantau status setiap pengajuan peminjaman ruangan.</p>
    </div>
    @if ($canSubmit)
        <x-ui.button :href="$mapUrl" icon="map">Cari ruangan</x-ui.button>
    @endif
</div>

@if ($items->isEmpty())
    <x-ui.card class="mt-5 flex flex-col items-center gap-3 px-6 py-12 text-center">
        <span class="grid h-14 w-14 place-items-center rounded-2xl border-2 border-paper-line bg-paper text-ink-muted"><x-ui.icon name="document" class="h-7 w-7" /></span>
        <h2 class="font-display text-lg font-bold">{{ $paginator?->currentPage() > 1 ? 'Tidak ada pengajuan di halaman ini' : 'Belum ada pengajuan' }}</h2>
        <p class="max-w-sm text-sm text-ink-soft">Cari ruangan yang tersedia di peta, lalu isi pengajuan.</p>
        <x-ui.button :href="$mapUrl" icon="map" variant="secondary">Cari ruangan</x-ui.button>
    </x-ui.card>
@else
    <ul class="mt-5 space-y-4" aria-label="Daftar pengajuan">
        @foreach ($items as $b)
            @php
                $key = $b->status instanceof \BackedEnum ? $b->status->value : (string) $b->status;
                $date = $b->booking_date?->copy()->locale('id');
                $created = $b->created_at?->copy()->locale('id');
                $showUrl = $has('bookings.show') ? route('bookings.show', $b) : null;
                $retryUrl = $has('calendar.index') ? route('calendar.index', ['room_id' => $b->room_id]) : null;
                $time = $dot($b->start_time) . '–' . $dot($b->end_time);
            @endphp
            <li>
                <article @class(['card p-4 sm:p-5', 'opacity-75' => $key === 'cancelled']) aria-labelledby="bk-{{ $b->id }}">
                    <div class="flex gap-4">
                        @if ($date)
                            <div class="hidden w-16 shrink-0 flex-col items-center rounded-tile border-2 border-paper-line bg-paper py-2 sm:flex" aria-hidden="true">
                                <span class="text-[11px] font-semibold text-ink-muted">{{ $date->translatedFormat('M') }}</span>
                                <span class="font-display text-2xl font-extrabold leading-none">{{ $date->format('j') }}</span>
                                <span class="mt-0.5 text-[11px] text-ink-muted">{{ $date->translatedFormat('D') }}</span>
                            </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                                <h2 id="bk-{{ $b->id }}" class="min-w-0 break-words font-display text-lg font-bold leading-snug">
                                    @if ($showUrl)
                                        <a href="{{ $showUrl }}" class="underline-offset-4 hover:underline">{{ $b->event_name }}</a>
                                    @else
                                        {{ $b->event_name }}
                                    @endif
                                </h2>
                                <x-ui.booking-status-badge :status="$b->status" size="lg" />
                            </div>

                            <dl class="mt-2 grid gap-x-6 gap-y-1.5 text-sm text-ink-soft sm:grid-cols-2">
                                <div class="flex min-w-0 items-center gap-2"><x-ui.icon name="building" class="h-4 w-4 shrink-0 text-ink-muted" /><dt class="sr-only">Ruangan</dt>
                                    <dd class="min-w-0 truncate">{{ $b->room?->name ?? '—' }}{{ $b->room?->code ? ' (' . $b->room->code . ')' : '' }}</dd></div>
                                <div class="flex items-center gap-2"><x-ui.icon name="calendar" class="h-4 w-4 shrink-0 text-ink-muted" /><dt class="sr-only">Waktu</dt>
                                    <dd>{{ $date?->translatedFormat('l, j F Y') }}, {{ $time }}</dd></div>
                                <div class="flex items-center gap-2"><x-ui.icon name="flag" class="h-4 w-4 shrink-0 text-ink-muted" /><dt class="sr-only">Organisasi</dt>
                                    <dd>{{ $b->organization?->name ?? 'Tanpa organisasi' }}</dd></div>
                                @if ($b->participants)
                                    <div class="flex items-center gap-2"><x-ui.icon name="users" class="h-4 w-4 shrink-0 text-ink-muted" /><dt class="sr-only">Peserta</dt>
                                        <dd>{{ $b->participants }} peserta</dd></div>
                                @endif
                            </dl>
                            @if ($created)
                                <p class="mt-2 text-xs text-ink-muted">Diajukan {{ $created->diffForHumans() }}</p>
                            @endif
                        </div>
                    </div>

                    {{-- Alasan penolakan: tampil jelas, bukan tooltip --}}
                    @if ($key === 'rejected')
                        <div class="mt-4 flex gap-3 rounded-tile border-2 border-rose-300 bg-rose-50 px-4 py-3 text-rose-900" role="note">
                            <x-ui.icon name="x-circle" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
                            <div class="min-w-0">
                                <p class="text-sm font-bold">Alasan penolakan</p>
                                <p class="mt-0.5 whitespace-pre-line break-words text-sm">{{ filled($b->reject_reason) ? $b->reject_reason : 'Admin belum menuliskan alasan penolakan.' }}</p>
                            </div>
                        </div>
                        @if ($retryUrl && $canSubmit)
                            <div class="mt-3 flex justify-end">
                                <x-ui.button variant="secondary" size="sm" :href="$retryUrl" icon="calendar">Ajukan ulang</x-ui.button>
                            </div>
                        @endif
                    @endif

                    @if ($key === 'approved')
                        <p class="mt-4 flex items-center gap-2 rounded-tile border-2 border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-900">
                            <x-ui.icon name="check-circle" class="h-5 w-5 shrink-0 text-emerald-600" /> Disetujui. Ruangan siap dipakai sesuai jadwal di atas.</p>
                    @endif

                    {{-- Batalkan: hanya bila Policy server mengizinkan --}}
                    @if ($has('bookings.cancel'))
                        @can('cancel', $b)
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t-2 border-paper-line pt-3">
                                <p class="flex items-center gap-2 text-sm text-ink-soft">
                                    <x-ui.icon name="clock" class="h-4 w-4 text-amber-600" />
                                    {{ $key === 'pending' ? 'Menunggu diperiksa admin. Masih bisa dibatalkan.' : 'Masih bisa dibatalkan bila kegiatan tidak jadi.' }}
                                </p>
                                <x-ui.button variant="danger" size="sm" type="button" icon="x-mark" x-data x-on:click="$dispatch('open-modal', 'batal-{{ $b->id }}')">
                                    Batalkan<span class="sr-only"> {{ $b->event_name }}</span></x-ui.button>
                            </div>

                            <x-ui.modal name="batal-{{ $b->id }}" title="Batalkan pengajuan?" maxWidth="md">
                                <form id="form-batal-{{ $b->id }}" method="POST" action="{{ route('bookings.cancel', $b) }}">
                                    @csrf
                                    @method('PATCH')
                                </form>
                                <p class="break-words">Pengajuan <strong class="text-ink">{{ $b->event_name }}</strong> pada {{ $date?->translatedFormat('j F Y') }}, {{ $time }} akan dibatalkan. Tindakan ini tidak bisa diurungkan.</p>
                                <x-slot:footer>
                                    <x-ui.button variant="secondary" type="button" x-on:click="$dispatch('close-modal', 'batal-{{ $b->id }}')">Kembali</x-ui.button>
                                    <x-ui.button variant="danger" form="form-batal-{{ $b->id }}" icon="x-mark">Ya, batalkan</x-ui.button>
                                </x-slot:footer>
                            </x-ui.modal>
                        @endcan
                    @endif
                </article>
            </li>
        @endforeach
    </ul>

    <x-pagination :paginator="$paginator" class="mt-6" />
@endif
@endsection
