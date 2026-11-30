{{-- Daftar tanggal blokir. Data: $blockedDates (paginator), $rooms (aktif). Filter: ?room_id=. --}}
<x-app-layout>
    <x-slot name="title">Tanggal Blokir</x-slot>

    @php
        $filtered = request()->filled('room_id');
        $formatDate = fn ($date) => $date->locale('id')->translatedFormat('j F Y');

        $roomOptions = $rooms->mapWithKeys(fn ($room) => [$room->id => "{$room->name} ({$room->code})"]);
        $roomId = request('room_id');
        if (is_string($roomId) && $roomId !== '' && ! $roomOptions->has($roomId)) {
            $roomOptions->put($roomId, ($blockedDates->first()?->room?->name ?? 'Ruangan terpilih') . ' (nonaktif)');
        }
    @endphp

    <div class="space-y-6">
        <x-admin.page-header title="Tanggal Blokir" :description="$blockedDates->total() . ' tanggal blokir ' . ($filtered ? 'sesuai filter' : 'terdaftar')">
            <x-admin.button :href="route('admin.blocked-dates.create')">Tambah Tanggal Blokir</x-admin.button>
        </x-admin.page-header>

        <x-admin.filters :action="route('admin.blocked-dates.index')" :active="$filtered">
            <x-admin.field name="room_id" label="Ruangan" type="select" :value="$roomId" :use-old="false" wrapper="sm:col-span-2"
                           empty-option="Tampilkan semua data" :options="$roomOptions"
                           help="Jika memilih satu ruangan, blokir yang berlaku untuk semua ruangan tidak ikut tampil." />
        </x-admin.filters>

        @if ($blockedDates->isEmpty())
            <x-admin.empty title="Belum ada tanggal blokir" :filtered="$filtered" />
        @else
            <x-admin.list :headers="['Ruangan' => 'col-span-3', 'Mulai' => 'col-span-2', 'Selesai' => 'col-span-2', 'Alasan' => 'col-span-3', 'Aksi' => 'col-span-2 text-right']">
                @foreach ($blockedDates as $blockedDate)
                    @php
                        $roomName = $blockedDate->room_id === null ? 'Semua Ruangan' : ($blockedDate->room?->name ?? '—');
                        $start = $formatDate($blockedDate->start_date);
                        $end = $formatDate($blockedDate->end_date);
                        $period = $start === $end ? $start : "{$start} – {$end}";
                    @endphp
                    <x-admin.row>
                        <x-admin.cell class="col-span-2 xl:col-span-3">
                            <h2 class="font-semibold text-slate-900">{{ $roomName }}</h2>
                        </x-admin.cell>
                        <x-admin.cell label="Mulai" class="xl:col-span-2">{{ $start }}</x-admin.cell>
                        <x-admin.cell label="Selesai" class="xl:col-span-2">{{ $end }}</x-admin.cell>
                        <x-admin.cell label="Alasan" class="col-span-2 xl:col-span-3">{{ $blockedDate->reason }}</x-admin.cell>
                        <div class="col-span-2 flex flex-wrap gap-2 xl:justify-end">
                            <x-admin.button :href="route('admin.blocked-dates.edit', $blockedDate)" variant="secondary"><span>Edit<span class="sr-only"> blokir {{ $roomName }}, {{ $period }}</span></span></x-admin.button>
                            <x-admin.delete-button :id="'hapus-blokir-' . $blockedDate->id" :action="route('admin.blocked-dates.destroy', $blockedDate)"
                                                   title="Hapus tanggal blokir?" :item="'blokir ' . $roomName . ', ' . $period">
                                <p>Blokir <span class="font-semibold text-slate-900">{{ $roomName }}</span> pada {{ $period }} ({{ $blockedDate->reason }}) akan dihapus permanen.</p>
                            </x-admin.delete-button>
                        </div>
                    </x-admin.row>
                @endforeach
            </x-admin.list>

            <x-pagination :paginator="$blockedDates" />
        @endif
    </div>
</x-app-layout>
