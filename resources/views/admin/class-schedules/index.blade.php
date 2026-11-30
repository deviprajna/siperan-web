{{-- Daftar jadwal pelajaran. Data: $schedules (paginator), $rooms (aktif). Filter: ?room_id=, ?day= (1–5). --}}
<x-app-layout>
    <x-slot name="title">Jadwal Pelajaran</x-slot>

    @php
        $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat'];
        $formatTime = fn ($time) => str_replace(':', '.', substr((string) $time, 0, 5));
        $filtered = request()->filled('room_id') || request()->filled('day');

        $roomOptions = $rooms->mapWithKeys(fn ($room) => [$room->id => "{$room->name} ({$room->code})"]);
        // Filter dari halaman detail bisa menunjuk ruangan nonaktif yang tidak ada di $rooms.
        $roomId = request('room_id');
        if (is_string($roomId) && $roomId !== '' && ! $roomOptions->has($roomId)) {
            $roomOptions->put($roomId, ($schedules->first()?->room?->name ?? 'Ruangan terpilih') . ' (nonaktif)');
        }
    @endphp

    <div class="space-y-6">
        <x-admin.page-header title="Jadwal Pelajaran" :description="$schedules->total() . ' jadwal ' . ($filtered ? 'sesuai filter' : 'terdaftar')">
            <x-admin.button :href="route('admin.class-schedules.create')">Tambah Jadwal</x-admin.button>
        </x-admin.page-header>

        <x-admin.filters :action="route('admin.class-schedules.index')" :active="$filtered">
            <x-admin.field name="room_id" label="Ruangan" type="select" :value="$roomId" :use-old="false" empty-option="Semua ruangan" :options="$roomOptions" />
            <x-admin.field name="day" label="Hari" type="select" :value="request('day')" :use-old="false" empty-option="Semua hari" :options="$days" />
        </x-admin.filters>

        @if ($schedules->isEmpty())
            <x-admin.empty title="Belum ada jadwal pelajaran" :filtered="$filtered" />
        @else
            <x-admin.list :headers="['Hari & jam' => 'col-span-2', 'Ruangan' => 'col-span-2', 'Kelas & mata pelajaran' => 'col-span-3', 'Guru' => 'col-span-2', 'Tahun ajaran' => 'col-span-1', 'Aksi' => 'col-span-2 text-right']">
                @foreach ($schedules as $schedule)
                    @php
                        $day = $days[$schedule->day_of_week] ?? '—';
                        $time = $formatTime($schedule->start_time) . '–' . $formatTime($schedule->end_time);
                        $summary = "{$schedule->subject}, {$schedule->class_name}, {$day} {$time}";
                    @endphp
                    <x-admin.row>
                        <x-admin.cell label="Hari & jam" class="xl:col-span-2">
                            <p class="font-semibold text-slate-900">{{ $day }}</p>
                            <p class="tabular-nums">{{ $time }}</p>
                        </x-admin.cell>
                        <x-admin.cell label="Ruangan" class="xl:col-span-2">{{ $schedule->room?->name ?? '—' }}</x-admin.cell>
                        <x-admin.cell label="Kelas & mata pelajaran" class="col-span-2 xl:col-span-3">
                            <h2 class="font-semibold text-slate-900">{{ $schedule->subject }}</h2>
                            <p>{{ $schedule->class_name }}</p>
                        </x-admin.cell>
                        <x-admin.cell label="Guru" class="xl:col-span-2">{{ $schedule->teacher }}</x-admin.cell>
                        <x-admin.cell label="Tahun ajaran" class="xl:col-span-1">{{ $schedule->academic_year }}</x-admin.cell>
                        <div class="col-span-2 flex flex-wrap gap-2 xl:justify-end">
                            <x-admin.button :href="route('admin.class-schedules.edit', $schedule)" variant="secondary"><span>Edit<span class="sr-only"> {{ $summary }}</span></span></x-admin.button>
                            <x-admin.delete-button :id="'hapus-jadwal-' . $schedule->id" :action="route('admin.class-schedules.destroy', $schedule)"
                                                   title="Hapus jadwal?" :item="$summary">
                                <p>Jadwal <span class="font-semibold text-slate-900">{{ $summary }}</span> di {{ $schedule->room?->name ?? 'ruangan ini' }} akan dihapus permanen.</p>
                            </x-admin.delete-button>
                        </div>
                    </x-admin.row>
                @endforeach
            </x-admin.list>

            <x-pagination :paginator="$schedules" />
        @endif
    </div>
</x-app-layout>
