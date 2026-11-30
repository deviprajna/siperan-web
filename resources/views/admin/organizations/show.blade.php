{{--
    Detail organisasi + kelola anggota. Data: $organization (dengan advisor dan members.user).
    Tambah anggota: POST admin.organizations.members.store (user_id, position, period_start, period_end).
    Hapus anggota : DELETE admin.organizations.members.destroy {organization} {member}.

    $users (opsional, dari OrganizationController@show): pengguna yang dapat dipilih (id, name, identity_number).
    Jika ada, form memakai dropdown. Jika belum ada, admin mengisi ID Pengguna (tampil di halaman Pengguna).
--}}
<x-app-layout>
    <x-slot name="title">{{ $organization->name }}</x-slot>

    @php
        $formatDate = fn ($date) => $date->locale('id')->translatedFormat('j F Y');
        $members = $organization->members->sortBy([
            fn ($a, $b) => (int) $b->is_active <=> (int) $a->is_active,
            fn ($a, $b) => strcasecmp((string) $a->user?->name, (string) $b->user?->name),
        ]);
        $userOptions = isset($users)
            ? collect($users)->mapWithKeys(fn ($user) => [$user->id => $user->name . ($user->identity_number ? " ({$user->identity_number})" : '')])
            : null;
    @endphp

    <div class="space-y-6">
        <x-admin.page-header :title="$organization->name" :description="$organization->type->label()"
                             :back="route('admin.organizations.index')" back-label="Kembali ke Daftar Organisasi">
            <x-admin.button :href="route('admin.organizations.edit', $organization)" variant="secondary">Edit</x-admin.button>
            @include('admin.organizations._delete')
        </x-admin.page-header>

        <dl aria-label="Informasi organisasi" class="grid gap-5 rounded-xl border border-slate-200 bg-white p-4 text-sm shadow-sm sm:grid-cols-3 sm:p-6">
            <div class="min-w-0">
                <dt class="text-slate-500">Pembina</dt>
                <dd class="mt-0.5 break-words font-semibold text-slate-900">{{ $organization->advisor?->name ?? 'Belum ada pembina' }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-slate-500">Data keanggotaan</dt>
                <dd class="mt-0.5 font-semibold text-slate-900">{{ $members->count() }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-slate-500">Status</dt>
                <dd class="mt-1"><x-admin.active-badge :active="$organization->is_active" /></dd>
            </div>
        </dl>

        {{-- ================= TAMBAH ANGGOTA ================= --}}
        <section aria-labelledby="judul-tambah" class="space-y-3">
            <h2 id="judul-tambah" class="font-semibold text-slate-900">Tambah Anggota</h2>

            <x-admin.form :action="route('admin.organizations.members.store', $organization)" submit="Tambah Anggota">
                @if ($userOptions !== null)
                    <x-admin.field name="user_id" label="Pengguna" type="select" required empty-option="Pilih pengguna" :options="$userOptions" />
                @else
                    <div class="min-w-0">
                        <x-admin.field name="user_id" label="ID Pengguna" type="number" required min="1" step="1" inputmode="numeric" autocomplete="off"
                                       help="Bukan NIS/NIP. Pastikan ID milik orang yang benar, lalu periksa namanya di daftar setelah disimpan." />
                        <a href="{{ route('admin.users.index') }}" target="_blank" rel="noopener"
                           class="mt-1 inline-block rounded text-sm font-medium text-indigo-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                            Cari ID di halaman Pengguna (tab baru)
                        </a>
                    </div>
                @endif
                <x-admin.field name="position" label="Jabatan" type="select" required empty-option="Pilih jabatan"
                               :options="collect(\App\Enums\OrganizationPosition::cases())->mapWithKeys(fn ($position) => [$position->value => $position->label()])"
                               help="Semua jabatan selain Anggota termasuk pengurus." />
                <x-admin.field name="period_start" label="Awal periode" type="date" required
                               help="Pengguna yang sama tidak boleh punya awal periode yang sama di organisasi ini." />
                <x-admin.field name="period_end" label="Akhir periode (opsional)" type="date" help="Kosongkan jika belum ditentukan." />
            </x-admin.form>
        </section>

        {{-- ================= DAFTAR ANGGOTA ================= --}}
        <section aria-labelledby="judul-anggota" class="space-y-3">
            <div>
                <h2 id="judul-anggota" class="font-semibold text-slate-900">Daftar Anggota</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Data anggota tidak dapat diedit. Jika ada yang salah, hapus lalu tambahkan lagi. Status Aktif tidak otomatis berubah saat periode berakhir, jadi periksa juga akhir periodenya.
                </p>
            </div>

            @if ($members->isEmpty())
                <p class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-8 text-center text-sm text-slate-500">
                    Belum ada anggota. Tambahkan lewat form di atas.
                </p>
            @else
                <x-admin.list :headers="['Nama' => 'col-span-3', 'Jabatan' => 'col-span-2', 'Periode' => 'col-span-4', 'Status' => 'col-span-1', 'Aksi' => 'col-span-2 text-right']">
                    @foreach ($members as $member)
                        @php
                            $memberName = $member->user?->name ?? '—';
                            $period = $formatDate($member->period_start) . ' – ' . ($member->period_end ? $formatDate($member->period_end) : 'belum ditentukan');
                        @endphp
                        <x-admin.row>
                            <x-admin.cell class="col-span-2 xl:col-span-3">
                                <h3 class="font-semibold text-slate-900">{{ $memberName }}</h3>
                                <p class="text-xs text-slate-500">{{ $member->user?->identity_number ?: 'Tanpa NIS/NIP' }}</p>
                            </x-admin.cell>
                            <x-admin.cell label="Jabatan" class="xl:col-span-2">{{ $member->position->label() }}</x-admin.cell>
                            <x-admin.cell label="Periode" class="col-span-2 xl:col-span-4">{{ $period }}</x-admin.cell>
                            <x-admin.cell label="Status" class="xl:col-span-1"><x-admin.active-badge :active="$member->is_active" /></x-admin.cell>
                            <div class="col-span-2 flex flex-wrap gap-2 xl:justify-end">
                                <x-admin.delete-button :id="'hapus-anggota-' . $member->id"
                                                       :action="route('admin.organizations.members.destroy', [$organization, $member])"
                                                       title="Hapus anggota?" :item="$memberName . ', ' . $member->position->label()">
                                    <p><span class="font-semibold text-slate-900">{{ $memberName }}</span> ({{ $member->position->label() }}, {{ $period }}) akan dihapus dari {{ $organization->name }}. Akun penggunanya tidak ikut terhapus.</p>
                                </x-admin.delete-button>
                            </div>
                        </x-admin.row>
                    @endforeach
                </x-admin.list>
            @endif
        </section>
    </div>
</x-app-layout>
