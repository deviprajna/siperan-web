{{--
    Beranda semua peran. Data dari DashboardController:
      $stats          : ['pending', 'approved', 'rejected', 'rooms_available']  (dihitung server;
                        Siswa/Guru = pengajuan milik sendiri, Admin/Kepsek = semua pengajuan)
      $recentBookings : 5 pengajuan terbaru (dengan room & organization)

    Catatan: desain referensi memakai peta di beranda, tetapi DashboardController tidak mengirim data ruangan.
    Peta ada di monitoring.index ("Peta ruangan").
--}}
@php
    $user = auth()->user();
    $roleKey = $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role;
    $isStaff = in_array($roleKey, ['admin', 'kepsek'], true);
    $has = fn ($name) => \Illuminate\Support\Facades\Route::has($name);
    $stats = (array) ($stats ?? []);
    $recentBookings = collect($recentBookings ?? []);
    $firstName = \Illuminate\Support\Str::of($user->name)->before(' ');
    $dot = fn ($t) => str_replace(':', '.', substr((string) $t, 0, 5));
    $canSubmit = $user->can('create', \App\Models\Booking::class);

    $cards = [
        ['key' => 'pending', 'label' => 'Menunggu verifikasi', 'icon' => 'clock', 'tone' => 'border-amber-200 bg-amber-50 text-amber-900', 'iconTone' => 'text-amber-600'],
        ['key' => 'approved', 'label' => 'Disetujui', 'icon' => 'check-circle', 'tone' => 'border-emerald-200 bg-emerald-50 text-emerald-900', 'iconTone' => 'text-emerald-600'],
        ['key' => 'rejected', 'label' => 'Ditolak', 'icon' => 'x-circle', 'tone' => 'border-rose-200 bg-rose-50 text-rose-900', 'iconTone' => 'text-rose-600'],
        ['key' => 'rooms_available', 'label' => 'Ruangan tersedia sekarang', 'icon' => 'building', 'tone' => 'border-brand-200 bg-brand-50 text-brand-900', 'iconTone' => 'text-brand-600'],
    ];
@endphp

@extends($roleKey === 'admin' ? 'layouts.admin' : 'layouts.app')

@section('title', 'Beranda')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-semibold text-brand-700">Halo, {{ $firstName }}</p>
            <h1 class="mt-1 text-[1.75rem] font-extrabold leading-tight sm:text-3xl">Beranda</h1>
            <p class="mt-1 text-sm text-ink-soft">
                {{ $isStaff ? 'Ringkasan semua pengajuan peminjaman ruangan.' : 'Ringkasan pengajuan Anda dan ketersediaan ruangan.' }}
            </p>
        </div>
        <div class="flex flex-wrap gap-3">
            @if ($roleKey === 'admin' && $has('admin.verifications.index'))
                <x-ui.button :href="route('admin.verifications.index')" icon="shield-check">Periksa pengajuan</x-ui.button>
            @endif
            @if ($roleKey !== 'admin' && $has('monitoring.index'))
                <x-ui.button :href="route('monitoring.index')" icon="map" :variant="$isStaff ? 'secondary' : 'primary'">Cari ruangan</x-ui.button>
            @endif
            @if ($isStaff && $has('reports.index'))
                <x-ui.button :href="route('reports.index')" icon="chart" variant="secondary">Lihat laporan</x-ui.button>
            @endif
        </div>
    </div>

    {{-- Ringkasan angka (semua dari server) --}}
    <dl class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Ringkasan">
        @foreach ($cards as $c)
            <div class="flex min-w-0 items-start gap-3 rounded-panel border-2 p-4 shadow-extrude-sm [--extrude:#DCE3EF] {{ $c['tone'] }}">
                <x-ui.icon :name="$c['icon']" class="mt-0.5 h-5 w-5 {{ $c['iconTone'] }}" />
                <div class="min-w-0">
                    <dt class="text-sm font-semibold">{{ $c['label'] }}</dt>
                    <dd class="mt-0.5 font-display text-3xl font-extrabold tabular-nums">{{ $stats[$c['key']] ?? '—' }}</dd>
                </div>
            </div>
        @endforeach
    </dl>

    @unless ($isStaff || $canSubmit)
        <div class="flash flash-info mt-5">
            <x-ui.icon name="info" class="mt-0.5 text-brand-600" />
            <p class="flex-1">Anda dapat melihat ketersediaan ruangan. Akun Anda tidak dapat membuat pengajuan.</p>
        </div>
    @endunless

    {{-- Pengajuan terbaru --}}
    <x-ui.card class="mt-6 overflow-hidden">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-paper-line px-4 py-3 sm:px-5">
            <h2 class="font-display text-lg font-bold">{{ $isStaff ? 'Pengajuan terbaru' : 'Pengajuan terbaru Anda' }}</h2>
            @if (! $isStaff && $has('bookings.index'))
                <a href="{{ route('bookings.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 underline-offset-4 hover:underline">
                    Lihat semua <x-ui.icon name="chevron-right" class="h-4 w-4" /></a>
            @endif
        </header>

        @if ($recentBookings->isEmpty())
            <div class="flex flex-col items-center gap-3 px-6 py-10 text-center">
                <span class="grid h-12 w-12 place-items-center rounded-2xl border-2 border-paper-line bg-paper text-ink-muted"><x-ui.icon name="document" class="h-6 w-6" /></span>
                <p class="font-display font-bold">Belum ada pengajuan</p>
                @if ($canSubmit && $has('monitoring.index'))
                    <p class="max-w-sm text-sm text-ink-soft">Cari ruangan yang tersedia di peta, lalu isi pengajuan.</p>
                @endif
            </div>
        @else
            <ul class="divide-y-2 divide-paper-line">
                @foreach ($recentBookings as $booking)
                    @php
                        $date = $booking->booking_date?->copy()->locale('id');
                        $showUrl = $has('bookings.show') && $user->can('view', $booking) ? route('bookings.show', $booking) : null;
                    @endphp
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 sm:px-5">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-ink">
                                @if ($showUrl)
                                    <a href="{{ $showUrl }}" class="underline-offset-4 hover:underline">{{ $booking->event_name }}</a>
                                @else
                                    {{ $booking->event_name }}
                                @endif
                            </p>
                            <p class="text-sm text-ink-soft">
                                {{ $booking->room?->name ?? '—' }}
                                · {{ $date?->translatedFormat('l, j F Y') }}, {{ $dot($booking->start_time) }}–{{ $dot($booking->end_time) }}
                                · {{ $booking->organization?->name ?? 'Tanpa organisasi' }}
                            </p>
                        </div>
                        <x-ui.booking-status-badge :status="$booking->status" />
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
@endsection
