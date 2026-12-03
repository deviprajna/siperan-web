{{--
    Modal Detail / Setujui / Tolak untuk satu pengajuan. Dipakai di index (detailUrl = halaman detail) dan show.
    Variabel: $booking (dengan room, organization, user), $rejectTarget (old('rejected_booking_id')), $detailUrl (opsional).
--}}
@php
    $id = $booking->id;
    $dot = fn ($t) => str_replace(':', '.', substr((string) $t, 0, 5));
    $when = $booking->booking_date?->copy()->locale('id')->translatedFormat('l, j F Y') . ', ' . $dot($booking->start_time) . '–' . $dot($booking->end_time);
    $isTarget = $rejectTarget === (string) $id && $errors->has('reject_reason');
    $letterUrl = $booking->letter_file && \Illuminate\Support\Facades\Route::has('bookings.letter') ? route('bookings.letter', $booking) : null;
    $room = $booking->room;
    $identityLabel = match ($booking->user?->role?->value) { 'siswa' => 'NIS', 'guru' => 'NIP', default => 'NIS/NIP' };
    $detailUrl ??= null;
@endphp

{{-- Detail (data dari daftar; fasilitas & pratinjau surat ada di halaman detail) --}}
<x-ui.modal name="detail-{{ $id }}" title="Detail pengajuan" max-width="xl">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="break-words font-display text-xl font-bold leading-snug text-ink">{{ $booking->event_name }}</p>
            <p class="mt-0.5 text-sm">{{ $room?->name }} ({{ $room?->code }}) · {{ $when }}</p>
        </div>
        <x-ui.booking-status-badge :status="$booking->status" size="lg" />
    </div>

    <dl class="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2">
        <div><dt class="text-xs font-semibold text-ink-muted">Pemohon</dt><dd class="font-semibold text-ink">{{ $booking->user?->name ?? '—' }}</dd>
            <dd class="text-xs">{{ $booking->user?->role?->label() }}{{ $booking->user?->identity_number ? ' · ' . $identityLabel . ' ' . $booking->user->identity_number : '' }}</dd></div>
        <div><dt class="text-xs font-semibold text-ink-muted">Telepon</dt><dd class="font-semibold text-ink">{{ $booking->user?->phone ?: '—' }}</dd></div>
        <div><dt class="text-xs font-semibold text-ink-muted">Organisasi</dt><dd class="font-semibold text-ink">{{ $booking->organization?->name ?? 'Tanpa organisasi' }}</dd></div>
        <div><dt class="text-xs font-semibold text-ink-muted">Jumlah peserta</dt><dd class="font-semibold text-ink">{{ $booking->participants ? $booking->participants . ' orang' : '—' }}@if ($room) <span class="font-normal text-ink-muted">(kapasitas {{ $room->capacity }})</span>@endif</dd></div>
        <div class="sm:col-span-2"><dt class="text-xs font-semibold text-ink-muted">Tujuan kegiatan</dt><dd class="whitespace-pre-line break-words text-ink">{{ $booking->purpose }}</dd></div>
        <div><dt class="text-xs font-semibold text-ink-muted">Diajukan</dt><dd class="font-semibold text-ink">{{ $booking->created_at?->copy()->locale('id')->diffForHumans() }}</dd></div>
    </dl>

    <div class="mt-5">
        <p class="text-xs font-semibold text-ink-muted">Surat permohonan</p>
        @if ($booking->letter_file)
            <div class="mt-1.5 flex flex-wrap items-center gap-3 rounded-tile border-2 border-paper-line bg-white px-4 py-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border-2 border-paper-line bg-paper text-brand-600"><x-ui.icon name="document" class="h-5 w-5" /></span>
                <p class="min-w-0 flex-1 break-all text-sm font-semibold text-ink">{{ basename($booking->letter_file) }}</p>
                @if ($letterUrl)
                    <x-ui.button variant="secondary" size="sm" :href="$letterUrl" target="_blank" rel="noopener" icon="eye">Buka</x-ui.button>
                    <x-ui.button variant="secondary" size="sm" :href="$letterUrl" download icon="arrow-down-tray">Unduh</x-ui.button>
                @endif
            </div>
        @else
            <p class="mt-1 text-ink-muted">Pemohon belum mengunggah surat.</p>
        @endif
    </div>

    @if ($detailUrl)
        <a href="{{ $detailUrl }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-700 underline-offset-4 hover:underline">
            Detail lengkap, fasilitas, dan pratinjau surat <x-ui.icon name="chevron-right" class="h-4 w-4" /></a>
    @endif

    <x-slot:footer>
        <x-ui.button variant="secondary" type="button" x-on:click="$dispatch('close-modal', 'detail-{{ $id }}')">Tutup</x-ui.button>
        <x-ui.button variant="danger" type="button" icon="x-mark" x-on:click="$dispatch('close-modal', 'detail-{{ $id }}'); $dispatch('open-modal', 'tolak-{{ $id }}')">Tolak</x-ui.button>
        <x-ui.button variant="success" type="button" icon="check" x-on:click="$dispatch('close-modal', 'detail-{{ $id }}'); $dispatch('open-modal', 'setuju-{{ $id }}')">Setujui</x-ui.button>
    </x-slot:footer>
</x-ui.modal>

{{-- Setujui --}}
<x-ui.modal name="setuju-{{ $id }}" title="Setujui pengajuan?" max-width="md">
    <form id="form-setuju-{{ $id }}" method="POST" action="{{ route('admin.verifications.approve', $booking) }}">
        @csrf
        @method('PATCH')
    </form>
    <p class="break-words">Pengajuan <strong class="text-ink">{{ $booking->event_name }}</strong> dari {{ $booking->user?->name }} untuk {{ $when }} akan disetujui.</p>
    <div class="mt-4 flex gap-3 rounded-tile border-2 border-brand-200 bg-brand-50 px-4 py-3 text-brand-900" role="note">
        <x-ui.icon name="info" class="mt-0.5 h-5 w-5 shrink-0 text-brand-600" />
        <p class="text-sm"><span class="font-semibold">Ketersediaan ruangan diperbarui otomatis.</span> Setelah disetujui, {{ $room?->name }} tampil <em>Sudah Dipesan</em> pada jam tersebut. Server memeriksa bentrok sekali lagi sebelum menyimpan.</p>
    </div>
    <x-slot:footer>
        <x-ui.button variant="secondary" type="button" x-on:click="$dispatch('close-modal', 'setuju-{{ $id }}')">Batal</x-ui.button>
        <x-ui.button variant="success" form="form-setuju-{{ $id }}" icon="check">Ya, setujui</x-ui.button>
    </x-slot:footer>
</x-ui.modal>

{{-- Tolak: alasan wajib --}}
<x-ui.modal name="tolak-{{ $id }}" title="Tolak pengajuan" max-width="md">
    <form id="form-tolak-{{ $id }}" method="POST" action="{{ route('admin.verifications.reject', $booking) }}" novalidate
          x-data="{ reason: @js($isTarget && is_string(old('reject_reason')) ? old('reject_reason') : '') }">
        @csrf
        @method('PATCH')
        <input type="hidden" name="rejected_booking_id" value="{{ $id }}">
        <p class="break-words">Tolak <strong class="text-ink">{{ $booking->event_name }}</strong> dari {{ $booking->user?->name }}.</p>
        <label for="reject_reason_{{ $id }}" class="field-label mt-4">Alasan penolakan <span class="text-rose-600" aria-hidden="true">*</span></label>
        <textarea id="reject_reason_{{ $id }}" name="reject_reason" rows="4" required x-model="reason"
                  aria-describedby="reject_hint_{{ $id }}{{ $isTarget ? ' reject_error_' . $id : '' }}" @if ($isTarget) aria-invalid="true" @endif
                  @class(['input min-h-[7rem] resize-y', 'input-invalid' => $isTarget])></textarea>
        <p id="reject_hint_{{ $id }}" class="field-hint">Wajib diisi (minimal 5 karakter). Alasan ini ditampilkan kepada pemohon agar bisa memperbaiki atau mengajukan ulang.</p>
        @if ($isTarget)
            <p id="reject_error_{{ $id }}" class="field-error"><x-ui.icon name="warning" class="mt-0.5 h-4 w-4" /><span>{{ $errors->first('reject_reason') }}</span></p>
        @endif
    </form>
    <x-slot:footer>
        <x-ui.button variant="secondary" type="button" x-on:click="$dispatch('close-modal', 'tolak-{{ $id }}')">Batal</x-ui.button>
        <x-ui.button variant="danger" form="form-tolak-{{ $id }}" icon="x-mark">Tolak pengajuan</x-ui.button>
    </x-slot:footer>
</x-ui.modal>

@if ($isTarget)
    <div x-data x-init="$nextTick(() => $dispatch('open-modal', 'tolak-{{ $id }}'))" class="hidden"></div>
@endif
