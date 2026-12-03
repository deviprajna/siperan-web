{{--
    Formulir tanggal blokir (create & edit). Field mengikuti Store/UpdateBlockedDateRequest:
    room_id (kosong = semua ruangan), start_date, end_date, reason. Tabel belum punya kolom is_active (ada di referensi).
--}}
@php
    $blockedDate = $blockedDate ?? null;
    $roomOptions = $rooms->mapWithKeys(fn ($r) => [$r->id => "{$r->name} ({$r->code})"]);
    // PENTING: $rooms hanya berisi ruangan aktif. Tanpa baris ini, blokir milik ruangan nonaktif
    // akan terpilih sebagai "Semua Ruangan" dan tersimpan untuk seluruh sekolah.
    if ($blockedDate?->room && ! $roomOptions->has($blockedDate->room_id)) {
        $roomOptions->put($blockedDate->room_id, "{$blockedDate->room->name} ({$blockedDate->room->code}) – nonaktif");
    }
    // old() mengembalikan null bila tadi dipilih "Semua Ruangan" → jangan kembali ke ruangan lama
    $currentRoom = old('room_id', $blockedDate?->room_id);
    $currentRoom = is_scalar($currentRoom) ? (string) $currentRoom : '';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5" x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <x-ui.card class="p-5">
        <h2 class="font-display text-lg font-bold">Data tanggal blokir</h2>
        <p class="mt-0.5 text-sm text-ink-soft">Kolom bertanda <span class="font-semibold text-rose-600">*</span> wajib diisi.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2" x-data="{ room: @js($currentRoom) }">
                <x-ui.select name="room_id" label="Ruangan" x-model="room" autocomplete="off">
                    <option value="">Semua Ruangan</option>
                    @foreach ($roomOptions as $id => $label)<option value="{{ $id }}" @selected($currentRoom === (string) $id)>{{ $label }}</option>@endforeach
                </x-ui.select>
                <div x-show="room === ''" @if ($currentRoom !== '') x-cloak @endif role="status" class="flash flash-error mt-2">
                    <x-ui.icon name="warning" class="mt-0.5 text-rose-600" />
                    <p class="flex-1"><span class="font-semibold">Perhatian:</span> blokir ini akan berlaku untuk semua ruangan di sekolah.</p>
                </div>
            </div>
            <x-ui.field name="start_date" type="date" label="Tanggal mulai" required :value="$blockedDate?->start_date?->format('Y-m-d')"
                        :hint="$blockedDate ? null : 'Tidak boleh sebelum hari ini.'" />
            <x-ui.field name="end_date" type="date" label="Tanggal selesai" required :value="$blockedDate?->end_date?->format('Y-m-d')"
                        hint="Sama dengan tanggal mulai jika hanya satu hari." />
            <x-ui.field name="reason" label="Alasan" required maxlength="255" class="sm:col-span-2" placeholder="Contoh: Ujian akhir semester" :value="$blockedDate?->reason" />
        </div>
    </x-ui.card>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
        <x-ui.button variant="secondary" :href="route('admin.blocked-dates.index')" size="lg">Batal</x-ui.button>
        <x-ui.button size="lg" icon="check" x-bind:disabled="submitting">{{ $blockedDate ? 'Simpan perubahan' : 'Simpan tanggal blokir' }}</x-ui.button>
    </div>
</form>
