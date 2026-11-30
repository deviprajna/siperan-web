{{-- Daftar ruangan. Data: $rooms (paginator). Filter: ?search=, ?type= (RoomType). --}}
<x-app-layout>
    <x-slot name="title">Ruangan</x-slot>

    @php $filtered = request()->filled('search') || request()->filled('type'); @endphp

    <div class="space-y-6">
        <x-admin.page-header title="Ruangan" :description="$rooms->total() . ' ruangan ' . ($filtered ? 'sesuai filter' : 'terdaftar')">
            <x-admin.button :href="route('admin.rooms.create')">Tambah Ruangan</x-admin.button>
        </x-admin.page-header>

        <x-admin.filters :action="route('admin.rooms.index')" :active="$filtered">
            <x-admin.field name="search" label="Cari nama atau kode" type="search" :value="request('search')" :use-old="false" placeholder="Contoh: Aula" />
            <x-admin.field name="type" label="Jenis ruangan" type="select" :value="request('type')" :use-old="false" empty-option="Semua jenis"
                           :options="collect(\App\Enums\RoomType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])" />
        </x-admin.filters>

        @if ($rooms->isEmpty())
            <x-admin.empty title="Belum ada ruangan" :filtered="$filtered" />
        @else
            <x-admin.list :headers="['Ruangan' => 'col-span-3', 'Jenis' => 'col-span-2', 'Lokasi' => 'col-span-2', 'Kapasitas' => 'col-span-1', 'Status' => 'col-span-1', 'Aksi' => 'col-span-3 text-right']">
                @foreach ($rooms as $room)
                    <x-admin.row>
                        <x-admin.cell class="col-span-2 xl:col-span-3">
                            <h2 class="font-semibold text-slate-900">{{ $room->name }}</h2>
                            <p class="font-mono text-xs text-slate-500">{{ $room->code }}</p>
                        </x-admin.cell>
                        <x-admin.cell label="Jenis" class="xl:col-span-2">{{ $room->type->label() }}</x-admin.cell>
                        <x-admin.cell label="Lokasi" class="xl:col-span-2">{{ $room->location }}</x-admin.cell>
                        <x-admin.cell label="Kapasitas" class="xl:col-span-1">{{ $room->capacity }}<span class="xl:sr-only"> orang</span></x-admin.cell>
                        <x-admin.cell label="Status" class="xl:col-span-1"><x-admin.active-badge :active="$room->is_active" /></x-admin.cell>
                        <div class="col-span-2 flex flex-wrap gap-2 xl:col-span-3 xl:justify-end">
                            <x-admin.button :href="route('admin.rooms.show', $room)" variant="secondary"><span>Detail<span class="sr-only"> {{ $room->name }}</span></span></x-admin.button>
                            <x-admin.button :href="route('admin.rooms.edit', $room)" variant="secondary"><span>Edit<span class="sr-only"> {{ $room->name }}</span></span></x-admin.button>
                            @include('admin.rooms._delete')
                        </div>
                    </x-admin.row>
                @endforeach
            </x-admin.list>

            <x-pagination :paginator="$rooms" />
        @endif
    </div>
</x-app-layout>
