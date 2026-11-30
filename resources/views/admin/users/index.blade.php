{{-- Daftar pengguna. Data: $users (paginator). Filter: ?search=, ?role= (UserRole). --}}
<x-app-layout>
    <x-slot name="title">Pengguna</x-slot>

    @php $filtered = request()->filled('search') || request()->filled('role'); @endphp

    <div class="space-y-6">
        <x-admin.page-header title="Pengguna" :description="$users->total() . ' pengguna ' . ($filtered ? 'sesuai filter' : 'terdaftar')">
            <x-admin.button :href="route('admin.users.create')">Tambah Pengguna</x-admin.button>
        </x-admin.page-header>

        <x-admin.filters :action="route('admin.users.index')" :active="$filtered">
            <x-admin.field name="search" label="Cari nama, email, atau NIS/NIP" type="search" :value="request('search')" :use-old="false" />
            <x-admin.field name="role" label="Peran" type="select" :value="request('role')" :use-old="false" empty-option="Semua peran"
                           :options="collect(\App\Enums\UserRole::cases())->mapWithKeys(fn ($role) => [$role->value => $role->label()])" />
        </x-admin.filters>

        @if ($users->isEmpty())
            <x-admin.empty title="Belum ada pengguna" :filtered="$filtered" />
        @else
            <x-admin.list :headers="['Pengguna' => 'col-span-4', 'NIS/NIP' => 'col-span-2', 'Peran' => 'col-span-2', 'Status' => 'col-span-1', 'Aksi' => 'col-span-3 text-right']">
                @foreach ($users as $user)
                    <x-admin.row>
                        <x-admin.cell class="col-span-2 xl:col-span-4">
                            <h2 class="font-semibold text-slate-900">
                                {{ $user->name }}
                                @if ($user->is(auth()->user()))
                                    <span class="font-normal text-slate-500">(akunmu)</span>
                                @endif
                            </h2>
                            <p class="text-slate-600">{{ $user->email }}</p>
                            <p class="text-xs text-slate-500">ID Pengguna: {{ $user->id }}</p>
                        </x-admin.cell>
                        <x-admin.cell label="NIS/NIP" class="xl:col-span-2">{{ $user->identity_number ?: '—' }}</x-admin.cell>
                        <x-admin.cell label="Peran" class="xl:col-span-2">{{ $user->role->label() }}</x-admin.cell>
                        <x-admin.cell label="Status" class="col-span-2 xl:col-span-1"><x-admin.active-badge :active="$user->is_active" /></x-admin.cell>
                        <div class="col-span-2 flex flex-wrap gap-2 xl:col-span-3 xl:justify-end">
                            <x-admin.button :href="route('admin.users.show', $user)" variant="secondary"><span>Detail<span class="sr-only"> {{ $user->name }}</span></span></x-admin.button>
                            <x-admin.button :href="route('admin.users.edit', $user)" variant="secondary"><span>Edit<span class="sr-only"> {{ $user->name }}</span></span></x-admin.button>
                            @include('admin.users._delete')
                        </div>
                    </x-admin.row>
                @endforeach
            </x-admin.list>

            <x-pagination :paginator="$users" />
        @endif
    </div>
</x-app-layout>
