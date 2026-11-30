{{-- Kolom form jadwal. $classSchedule = null saat tambah. Batas input mengikuti Store/UpdateClassScheduleRequest. --}}
@php
    $roomOptions = $rooms->mapWithKeys(fn ($room) => [$room->id => "{$room->name} ({$room->code})"]);
    // $rooms hanya berisi ruangan aktif. Ruangan jadwal ini tetap ditampilkan supaya pilihannya tidak hilang saat disimpan.
    if ($classSchedule?->room && ! $roomOptions->has($classSchedule->room_id)) {
        $roomOptions->put($classSchedule->room_id, "{$classSchedule->room->name} ({$classSchedule->room->code}) – nonaktif");
    }
@endphp

<x-admin.field name="room_id" label="Ruangan" type="select" :value="$classSchedule?->room_id" required
               empty-option="Pilih ruangan" :options="$roomOptions" />
<x-admin.field name="day_of_week" label="Hari" type="select" :value="$classSchedule?->day_of_week" required
               empty-option="Pilih hari" :options="[1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat']" />
{{-- Database menyimpan HH:MM:SS, sedangkan server hanya menerima HH:MM --}}
<x-admin.field name="start_time" label="Jam mulai" type="time" :value="substr((string) $classSchedule?->start_time, 0, 5)" required />
<x-admin.field name="end_time" label="Jam selesai" type="time" :value="substr((string) $classSchedule?->end_time, 0, 5)" required help="Harus setelah jam mulai." />
<x-admin.field name="class_name" label="Kelas" :value="$classSchedule?->class_name" required maxlength="50" placeholder="Contoh: XI RPL 1" />
<x-admin.field name="subject" label="Mata pelajaran" :value="$classSchedule?->subject" required maxlength="100" placeholder="Contoh: Basis Data" />
<x-admin.field name="teacher" label="Guru pengampu" :value="$classSchedule?->teacher" required maxlength="255" />
<x-admin.field name="academic_year" label="Tahun ajaran" :value="$classSchedule?->academic_year" required maxlength="20" placeholder="Contoh: 2026/2027" />
