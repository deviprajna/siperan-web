{{--
    Kolom form tanggal blokir. $blockedDate = null saat tambah. room_id kosong = semua ruangan.
    Batas input mengikuti Store/UpdateBlockedDateRequest.
--}}
@php
    $roomOptions = $rooms->mapWithKeys(fn ($room) => [$room->id => "{$room->name} ({$room->code})"]);
    // PENTING: $rooms hanya berisi ruangan aktif. Tanpa baris ini, blokir milik ruangan nonaktif
    // akan terpilih sebagai "Semua Ruangan" dan tersimpan untuk seluruh sekolah.
    if ($blockedDate?->room && ! $roomOptions->has($blockedDate->room_id)) {
        $roomOptions->put($blockedDate->room_id, "{$blockedDate->room->name} ({$blockedDate->room->code}) – nonaktif");
    }

    $currentRoom = old('room_id', $blockedDate?->room_id);
    $currentRoom = is_scalar($currentRoom) ? (string) $currentRoom : '';
@endphp

<div class="min-w-0 sm:col-span-2" x-data="{ room: @js($currentRoom) }">
    <x-admin.field name="room_id" label="Ruangan" type="select" :value="$blockedDate?->room_id"
                   empty-option="Semua Ruangan" :options="$roomOptions" x-model="room" autocomplete="off" />
    <p x-show="room === ''" @if ($currentRoom !== '') x-cloak @endif role="status"
       class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
        <span class="font-semibold">Perhatian:</span> blokir ini akan berlaku untuk semua ruangan di sekolah.
    </p>
</div>
<x-admin.field name="start_date" label="Tanggal mulai" type="date" :value="$blockedDate?->start_date?->format('Y-m-d')" required
               :help="$blockedDate ? null : 'Tidak boleh sebelum hari ini.'" />
<x-admin.field name="end_date" label="Tanggal selesai" type="date" :value="$blockedDate?->end_date?->format('Y-m-d')" required
               help="Sama dengan tanggal mulai jika hanya satu hari." />
<x-admin.field name="reason" label="Alasan" :value="$blockedDate?->reason" required maxlength="255" wrapper="sm:col-span-2"
               placeholder="Contoh: Ujian akhir semester" />
