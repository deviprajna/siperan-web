{{--
    Verifikasi pengajuan (admin.verifications.index).
    Data dari Admin\VerificationController@index: $bookings = pengajuan PENDING (paginate 10, dengan room, organization, user).

    Tampilan referensi memakai halaman terpisah per ruangan (route verifications.room) dan ringkasan bulanan;
    keduanya BELUM TERHUBUNG. Di sini pemohon dikelompokkan per ruangan (tampilan saja) dalam satu halaman.
    Setujui/Tolak: PATCH admin.verifications.approve / reject (reject_reason wajib, divalidasi VerifyBookingRequest).
    `rejected_booking_id` hanya dipakai untuk membuka lagi modal yang benar saat validasi gagal.
--}}
@extends('layouts.admin')

@php
    $paginator = $bookings instanceof \Illuminate\Contracts\Pagination\Paginator ? $bookings : null;
    $items = collect($paginator ? $paginator->items() : ($bookings ?? []));
    $total = $paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $paginator->total() : $items->count();
    $pendingCount = $total; // lencana menu Verifikasi di layout admin
    $onePage = ! $paginator?->hasPages();

    $groups = $items->groupBy('room_id')->map(fn ($g) => ['room' => $g->first()->room, 'bookings' => $g->sortBy([['booking_date', 'asc'], ['start_time', 'asc']])->values()])
        ->sortByDesc(fn ($g) => $g['bookings']->count())->values();
    $rejectTarget = is_scalar(old('rejected_booking_id')) ? (string) old('rejected_booking_id') : '';
@endphp

@section('title', 'Verifikasi pengajuan')

@section('content')
<x-admin.page-header title="Verifikasi pengajuan" subtitle="Periksa pengajuan peminjaman yang masuk, ruangan demi ruangan." />

<section aria-label="Ringkasan">
    <ul class="grid gap-4 sm:grid-cols-2">
        <li class="rounded-panel border-2 border-amber-300 bg-amber-50 px-5 py-4 text-amber-900 shadow-extrude-sm">
            <div class="flex items-center gap-2 text-sm font-semibold"><x-ui.icon name="clock" class="h-5 w-5 text-amber-600" /> Menunggu verifikasi</div>
            <p class="mt-2 font-display text-4xl font-extrabold leading-none">{{ $total }}</p>
        </li>
        <li class="rounded-panel border-2 border-brand-200 bg-brand-50 px-5 py-4 text-brand-900 shadow-extrude-sm">
            <div class="flex items-center gap-2 text-sm font-semibold"><x-ui.icon name="building" class="h-5 w-5 text-brand-600" /> {{ $onePage ? 'Ruangan dengan pengajuan' : 'Ruangan di halaman ini' }}</div>
            <p class="mt-2 font-display text-4xl font-extrabold leading-none">{{ $groups->count() }}</p>
        </li>
    </ul>
</section>

<div class="flash flash-info mt-5" role="note">
    <x-ui.icon name="info" class="mt-0.5 text-brand-600" />
    <p class="flex-1"><span class="font-semibold">Ketersediaan ruangan diperbarui otomatis.</span> Setelah pengajuan disetujui, ruangan tampil <em>Sudah Dipesan</em> di peta dan kalender tanpa perlu diubah manual.</p>
</div>

@if ($groups->isEmpty())
    <x-ui.card class="mt-6 flex flex-col items-center gap-3 px-6 py-12 text-center">
        <span class="grid h-14 w-14 place-items-center rounded-2xl border-2 border-emerald-200 bg-emerald-50 text-emerald-600"><x-ui.icon name="check-circle" class="h-7 w-7" /></span>
        <h2 class="font-display text-lg font-bold">Semua pengajuan sudah diperiksa</h2>
        <p class="max-w-sm text-sm text-ink-soft">Tidak ada pengajuan yang menunggu verifikasi saat ini.</p>
    </x-ui.card>
@else
    <section class="mt-8" aria-labelledby="ruangan-judul">
        <h2 id="ruangan-judul" class="font-display text-xl font-bold">Ruangan dengan pengajuan masuk</h2>
        <p class="mt-0.5 text-sm text-ink-soft">Urut dari yang paling banyak menunggu. Pilih ruangan untuk melompat ke daftar pemohonnya.</p>
        <ul class="mt-4 space-y-3">
            @foreach ($groups as $g)
                <li>
                    <a href="#ruangan-{{ $g['room']?->id }}"
                       class="card flex flex-wrap items-center gap-x-6 gap-y-3 px-5 py-4 transition-colors hover:border-brand-300 hover:bg-brand-50/30">
                        <span class="floor-chip whitespace-nowrap text-sm font-bold">{{ $g['room']?->code }}</span>
                        <div class="min-w-0 flex-1 basis-56">
                            <p class="font-display text-lg font-bold leading-snug">{{ $g['room']?->name ?? '—' }}</p>
                            <p class="text-sm text-ink-soft">{{ $g['room']?->location }} · {{ $g['room']?->type?->label() }}</p>
                        </div>
                        <div class="text-sm text-ink-soft">
                            <p class="text-xs text-ink-muted">Kegiatan terdekat</p>
                            <p class="font-semibold text-ink">{{ $g['bookings']->first()->booking_date?->copy()->locale('id')->translatedFormat('l, j F Y') }}</p>
                        </div>
                        <span class="badge badge-lg border-amber-300 bg-amber-50 text-amber-900"><x-ui.icon name="clock" class="h-4 w-4" /> {{ $g['bookings']->count() }} menunggu</span>
                        <span class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700">Lihat pemohon <x-ui.icon name="chevron-down" class="h-4 w-4" /></span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    @foreach ($groups as $g)
        @php $room = $g['room']; @endphp
        <section id="ruangan-{{ $room?->id }}" class="mt-10 scroll-mt-24" aria-labelledby="judul-ruangan-{{ $room?->id }}">
            <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 id="judul-ruangan-{{ $room?->id }}" class="font-display text-xl font-bold">{{ $room?->name ?? '—' }}</h2>
                    <p class="text-sm text-ink-soft">{{ collect([$room?->code, $room?->location, $room?->type?->label(), $room ? 'kapasitas ' . $room->capacity . ' orang' : null])->filter()->implode(' · ') }}</p>
                </div>
                <span class="badge badge-lg border-amber-300 bg-amber-50 text-amber-900"><x-ui.icon name="clock" class="h-4 w-4" /> {{ $g['bookings']->count() }} menunggu</span>
            </div>

            <x-ui.card class="overflow-hidden">
                <p class="border-b-2 border-paper-line px-4 py-2 text-xs text-ink-muted lg:hidden">Geser tabel ke samping untuk melihat status dan tombol tindakan.</p>
                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Pemohon {{ $room?->name }}">
                    <table class="tbl min-w-[52rem]">
                        <thead>
                            <tr><th scope="col">Pemohon</th><th scope="col">Kegiatan</th><th scope="col">Jadwal</th><th scope="col">Status</th><th scope="col" class="text-right">Tindakan</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($g['bookings'] as $b)
                                <tr>
                                    <td>
                                        <p class="font-semibold text-ink">{{ $b->user?->name ?? '—' }}</p>
                                        <p class="text-xs text-ink-muted">{{ $b->user?->role?->label() }}{{ $b->organization ? ' · ' . $b->organization->name : '' }}</p>
                                    </td>
                                    <td class="max-w-[14rem]">
                                        <p class="line-clamp-2 font-semibold" title="{{ $b->event_name }}">{{ $b->event_name }}</p>
                                        <p class="text-xs text-ink-muted">Diajukan {{ $b->created_at?->copy()->locale('id')->diffForHumans() }}</p>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <p class="font-semibold">{{ $b->booking_date?->copy()->locale('id')->translatedFormat('D, j M Y') }}</p>
                                        <p class="text-xs text-ink-muted">{{ str_replace(':', '.', substr($b->start_time, 0, 5)) }}–{{ str_replace(':', '.', substr($b->end_time, 0, 5)) }}{{ $b->participants ? ' · ' . $b->participants . ' orang' : '' }}</p>
                                    </td>
                                    <td><x-ui.booking-status-badge :status="$b->status" /></td>
                                    <td>
                                        <div class="flex flex-nowrap items-center justify-end gap-1.5">
                                            <x-ui.button variant="secondary" size="sm" type="button" icon="eye" x-data x-on:click="$dispatch('open-modal', 'detail-{{ $b->id }}')">Detail<span class="sr-only"> {{ $b->event_name }}</span></x-ui.button>
                                            <x-ui.button variant="success" size="sm" type="button" icon="check" x-data x-on:click="$dispatch('open-modal', 'setuju-{{ $b->id }}')">Setujui<span class="sr-only"> {{ $b->event_name }}</span></x-ui.button>
                                            <x-ui.button variant="danger" size="sm" type="button" icon="x-mark" x-data x-on:click="$dispatch('open-modal', 'tolak-{{ $b->id }}')">Tolak<span class="sr-only"> {{ $b->event_name }}</span></x-ui.button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </section>
    @endforeach

    <x-pagination :paginator="$paginator" class="mt-6" />

    {{-- ============ Modal per pengajuan (di luar tabel) ============ --}}
    @foreach ($items as $b)
        @include('admin.verifications._modals', ['booking' => $b, 'rejectTarget' => $rejectTarget, 'detailUrl' => route('admin.verifications.show', $b)])
    @endforeach
@endif
@endsection
