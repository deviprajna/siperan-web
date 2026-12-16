{{--
    Formulir jadwal (create & edit). Field mengikuti Store/UpdateClassScheduleRequest:
    room_id, day_of_week (1–5), start_time & end_time (H:i), class_name, subject, teacher, academic_year.
--}}
@php
    $classSchedule = $classSchedule ?? null;
    $roomOptions = $rooms->mapWithKeys(fn ($r) => [$r->id => "{$r->name} ({$r->code})"]);
    // $rooms hanya berisi ruangan aktif. Ruangan jadwal ini tetap ditampilkan supaya tidak hilang saat disimpan.
    if ($classSchedule?->room && ! $roomOptions->has($classSchedule->room_id)) {
        $roomOptions->put($classSchedule->room_id, "{$classSchedule->room->name} ({$classSchedule->room->code}) – nonaktif");
    }
    $current = fn (string $key, $default) => is_scalar($v = old($key, $default)) ? (string) $v : '';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5" x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <x-ui.card class="p-5">
        <h2 class="font-display text-lg font-bold">Data jadwal</h2>
        <p class="mt-0.5 text-sm text-ink-soft">Kolom bertanda <span class="font-semibold text-rose-600">*</span> wajib diisi.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-ui.select name="room_id" label="Ruangan" required>
                <option value="">Pilih ruangan</option>
                @foreach ($roomOptions as $id => $label)<option value="{{ $id }}" @selected($current('room_id', $classSchedule?->room_id) === (string) $id)>{{ $label }}</option>@endforeach
            </x-ui.select>
            <x-ui.select name="day_of_week" label="Hari" required>
                <option value="">Pilih hari</option>
                @foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat'] as $n => $label)
                    <option value="{{ $n }}" @selected($current('day_of_week', $classSchedule?->day_of_week) === (string) $n)>{{ $label }}</option>
                @endforeach
            </x-ui.select>
            {{-- Database menyimpan HH:MM:SS, sedangkan server hanya menerima HH:MM --}}
            <x-ui.field name="start_time" type="time" label="Jam mulai" required :value="substr((string) $classSchedule?->start_time, 0, 5)" />
            <x-ui.field name="end_time" type="time" label="Jam selesai" required :value="substr((string) $classSchedule?->end_time, 0, 5)" hint="Harus setelah jam mulai." />
            <x-ui.field name="class_name" label="Kelas" required maxlength="50" placeholder="Contoh: XI RPL 1" :value="$classSchedule?->class_name" />
            <x-ui.field name="subject" label="Mata pelajaran" required maxlength="100" placeholder="Contoh: Basis Data" :value="$classSchedule?->subject" />
            <x-ui.field name="teacher" label="Guru pengampu" required maxlength="255" :value="$classSchedule?->teacher" />
            <x-ui.field name="academic_year" label="Tahun ajaran" required maxlength="20" placeholder="Contoh: 2026/2027" :value="$classSchedule?->academic_year" />
        </div>
    </x-ui.card>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
        <x-ui.button variant="secondary" :href="route('admin.class-schedules.index')" size="lg">Batal</x-ui.button>
        <x-ui.button size="lg" icon="check" x-bind:disabled="submitting">{{ $classSchedule ? 'Simpan perubahan' : 'Simpan jadwal' }}</x-ui.button>
    </div>
</form>
