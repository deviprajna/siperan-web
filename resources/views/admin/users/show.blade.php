{{-- Detail pengguna. Data: $user (dengan organizationMemberships.organization dan bookings). --}}
<x-app-layout>
    <x-slot name="title">{{ $user->name }}</x-slot>

    @php
        $formatDate = fn ($date) => $date->locale('id')->translatedFormat('j F Y');
        $formatTime = fn ($time) => str_replace(':', '.', substr((string) $time, 0, 5));
        $memberships = $user->organizationMemberships->sortByDesc('period_start');
        $bookings = $user->bookings->sortByDesc('booking_date');
        $hasBookings = $bookings->isNotEmpty();
    @endphp

    <div class="space-y-6">
        <x-admin.page-header :title="$user->name" :description="$user->role->label()" :back="route('admin.users.index')" back-label="Kembali ke Daftar Pengguna">
            <x-admin.button :href="route('admin.users.edit', $user)" variant="secondary">Edit</x-admin.button>
            @unless ($hasBookings)
                @include('admin.users._delete')
            @endunless
        </x-admin.page-header>

        @if ($hasBookings)
            <div role="note" class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <span class="font-semibold">Akun ini tidak dapat dihapus</span> karena punya riwayat peminjaman.
                @if (! $user->is_active)
                    Akun ini sudah nonaktif, dan riwayatnya tetap tersimpan.
                @elseif ($user->is(auth()->user()))
                    Ini akun yang sedang kamu pakai.
                @else
                    Jika sudah tidak dipakai, nonaktifkan lewat tombol Edit.
                @endif
            </div>
        @endif

        <dl aria-label="Informasi pengguna" class="grid gap-5 rounded-xl border border-slate-200 bg-white p-4 text-sm shadow-sm sm:grid-cols-2 sm:p-6 lg:grid-cols-3">
            @foreach ([
                'ID Pengguna' => $user->id,
                'NIS/NIP' => $user->identity_number ?: '—',
                'Peran' => $user->role->label(),
                'Email' => $user->email,
                'Telepon' => $user->phone ?: '—',
            ] as $term => $value)
                <div class="min-w-0">
                    <dt class="text-slate-500">{{ $term }}</dt>
                    <dd class="mt-0.5 break-words font-semibold text-slate-900">{{ $value }}</dd>
                </div>
            @endforeach
            <div class="min-w-0">
                <dt class="text-slate-500">Status akun</dt>
                <dd class="mt-1"><x-admin.active-badge :active="$user->is_active" /></dd>
            </div>
        </dl>

        <x-admin.table id="judul-keanggotaan" :title="'Keanggotaan Organisasi (' . $memberships->count() . ')'"
                       :headings="['Organisasi', 'Jabatan', 'Awal periode', 'Akhir periode', 'Status']"
                       :empty="$memberships->isEmpty() ? 'Belum menjadi anggota organisasi.' : null">
            @foreach ($memberships as $membership)
                <tr>
                    <td class="font-medium">{{ $membership->organization?->name ?? '—' }}</td>
                    <td>{{ $membership->position->label() }}</td>
                    <td class="whitespace-nowrap">{{ $formatDate($membership->period_start) }}</td>
                    <td class="whitespace-nowrap">{{ $membership->period_end ? $formatDate($membership->period_end) : 'Belum ditentukan' }}</td>
                    <td><x-admin.active-badge :active="$membership->is_active" /></td>
                </tr>
            @endforeach
        </x-admin.table>

        <x-admin.table id="judul-peminjaman" :title="'Riwayat Peminjaman (' . $bookings->count() . ')'"
                       :headings="['Kegiatan', 'Tanggal', 'Jam', 'Status']"
                       :empty="$hasBookings ? null : 'Belum ada riwayat peminjaman.'">
            @foreach ($bookings as $booking)
                <tr>
                    <td class="break-words font-medium">{{ $booking->event_name }}</td>
                    <td class="whitespace-nowrap">{{ $formatDate($booking->booking_date) }}</td>
                    <td class="whitespace-nowrap tabular-nums">{{ $formatTime($booking->start_time) }}–{{ $formatTime($booking->end_time) }}</td>
                    <td><x-booking-status-badge :status="$booking->status" /></td>
                </tr>
            @endforeach
        </x-admin.table>
    </div>
</x-app-layout>
