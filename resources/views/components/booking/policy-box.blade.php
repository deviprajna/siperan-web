{{--
    Kotak aturan peminjaman. Angka diambil dari $rules yang dikirim BookingController (config/siperan.php),
    bukan ditulis mati:  ['open' => '07:00', 'close' => '17:00', 'min_days_before' => 2, 'max_duration_hours' => 6]
    View tidak menghitung tanggal paling awal; validasi H-2 tetap di server.

    <x-booking.policy-box :rules="$rules" :supervision="$isLab" />
--}}
@props(['rules', 'supervision' => false, 'template' => false])

@php
    $dot = fn ($t) => str_replace(':', '.', (string) $t);
    $minDays = data_get($rules, 'min_days_before');
    $maxH = data_get($rules, 'max_duration_hours');
@endphp

<section {{ $attributes->class(['card p-4 sm:p-5']) }} aria-labelledby="aturan-judul">
    <h2 id="aturan-judul" class="flex items-center gap-2 font-display text-base font-bold">
        <x-ui.icon name="shield-check" class="h-5 w-5 text-brand-600" /> Aturan peminjaman
    </h2>
    <ul class="mt-3 space-y-2.5 text-sm text-ink-soft">
        @if ($minDays !== null)
            <li class="flex gap-2.5"><x-ui.icon name="calendar" class="mt-0.5 h-4 w-4 shrink-0 text-ink-muted" />
                <span><strong class="font-semibold text-ink">Paling cepat H-{{ $minDays }}.</strong> Ajukan paling lambat {{ $minDays }} hari sebelum tanggal pemakaian.</span></li>
        @endif
        @if (data_get($rules, 'open') && data_get($rules, 'close'))
            <li class="flex gap-2.5"><x-ui.icon name="clock" class="mt-0.5 h-4 w-4 shrink-0 text-ink-muted" />
                <span><strong class="font-semibold text-ink">Jam {{ $dot(data_get($rules, 'open')) }}–{{ $dot(data_get($rules, 'close')) }}.</strong> Di luar jam itu pengajuan ditolak sistem.</span></li>
        @endif
        @if ($maxH !== null)
            <li class="flex gap-2.5"><x-ui.icon name="flag" class="mt-0.5 h-4 w-4 shrink-0 text-ink-muted" />
                <span><strong class="font-semibold text-ink">Maksimal {{ $maxH }} jam</strong> untuk satu pengajuan.</span></li>
        @endif
        @if ($supervision)
            <li class="flex gap-2.5 rounded-tile border-2 border-brand-200 bg-brand-50 px-3 py-2 text-brand-900">
                <x-ui.icon name="academic-cap" class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
                <span><strong class="font-semibold">Laboratorium wajib didampingi guru.</strong> Pastikan guru pendamping siap sebelum mengajukan.</span></li>
        @endif
    </ul>
    @if ($template)
        <a href="{{ asset('templates/surat-permohonan.pdf') }}" download="Surat-Permohonan-Peminjaman-Ruangan.pdf"
           class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 underline underline-offset-4 hover:text-brand-900">
            <x-ui.icon name="document" class="h-4 w-4 shrink-0" /> Unduh template surat permohonan (PDF)</a>
    @endif
</section>
