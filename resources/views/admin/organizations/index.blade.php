{{-- Daftar organisasi. Data: $organizations (paginator, dengan advisor & members_count). Filter: ?search=, ?type= (OrganizationType). --}}
<x-app-layout>
    <x-slot name="title">Organisasi</x-slot>

    @php $filtered = request()->filled('search') || request()->filled('type'); @endphp

    <div class="space-y-6">
        <x-admin.page-header title="Organisasi" :description="$organizations->total() . ' organisasi ' . ($filtered ? 'sesuai filter' : 'terdaftar')">
            <x-admin.button :href="route('admin.organizations.create')">Tambah Organisasi</x-admin.button>
        </x-admin.page-header>

        <x-admin.filters :action="route('admin.organizations.index')" :active="$filtered">
            <x-admin.field name="search" label="Cari nama organisasi" type="search" :value="request('search')" :use-old="false" placeholder="Contoh: OSIS" />
            <x-admin.field name="type" label="Jenis organisasi" type="select" :value="request('type')" :use-old="false" empty-option="Semua jenis"
                           :options="collect(\App\Enums\OrganizationType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])" />
        </x-admin.filters>

        @if ($organizations->isEmpty())
            <x-admin.empty title="Belum ada organisasi" :filtered="$filtered" />
        @else
            <x-admin.list :headers="['Organisasi' => 'col-span-3', 'Pembina' => 'col-span-3', 'Anggota' => 'col-span-1', 'Status' => 'col-span-2', 'Aksi' => 'col-span-3 text-right']">
                @foreach ($organizations as $organization)
                    <x-admin.row>
                        <x-admin.cell class="col-span-2 xl:col-span-3">
                            <h2 class="font-semibold text-slate-900">{{ $organization->name }}</h2>
                            <p class="text-xs text-slate-500">{{ $organization->type->label() }}</p>
                        </x-admin.cell>
                        <x-admin.cell label="Pembina" class="col-span-2 xl:col-span-3">{{ $organization->advisor?->name ?? 'Belum ada pembina' }}</x-admin.cell>
                        <x-admin.cell label="Anggota" class="xl:col-span-1">{{ $organization->members_count }}<span class="xl:sr-only"> orang</span></x-admin.cell>
                        <x-admin.cell label="Status" class="xl:col-span-2"><x-admin.active-badge :active="$organization->is_active" /></x-admin.cell>
                        <div class="col-span-2 flex flex-wrap gap-2 xl:col-span-3 xl:justify-end">
                            <x-admin.button :href="route('admin.organizations.show', $organization)" variant="secondary"><span>Detail<span class="sr-only"> {{ $organization->name }}</span></span></x-admin.button>
                            <x-admin.button :href="route('admin.organizations.edit', $organization)" variant="secondary"><span>Edit<span class="sr-only"> {{ $organization->name }}</span></span></x-admin.button>
                            @include('admin.organizations._delete')
                        </div>
                    </x-admin.row>
                @endforeach
            </x-admin.list>

            <x-pagination :paginator="$organizations" />
        @endif
    </div>
</x-app-layout>
