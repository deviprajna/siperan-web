{{-- Detail ruangan. Data: $room (dengan relasi classSchedules dan blockedDates). --}}
<x-app-layout>
    <x-slot name="title">{{ $room->name }}</x-slot>

    @php
        $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat'];
        $formatTime = fn ($time) => str_replace(':', '.', substr((string) $time, 0, 5));
        $schedules = $room->classSchedules->sortBy([['day_of_week', 'asc'], ['start_time', 'asc']]);
        $blockedDates = $room->blockedDates->sortByDesc('start_date');

        $card = 'overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm';
        $cardHeader = 'flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3 sm:px-5';
        $link = 'rounded text-sm font-medium text-indigo-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
        $scroll = 'overflow-x-auto focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500';
        $th = 'whitespace-nowrap px-4 py-3 text-left text-xs font-semibold text-slate-600 sm:px-5';
        $td = 'px-4 py-3 align-top text-slate-700 sm:px-5';
    @endphp

    <div class="space-y-6">
        <x-admin.page-header :title="$room->name" :description="$room->code" :back="route('admin.rooms.index')" back-label="Kembali ke Daftar Ruangan">
            <x-admin.button :href="route('admin.rooms.edit', $room)" variant="secondary">Edit</x-admin.button>
            @include('admin.rooms._delete')
        </x-admin.page-header>

        <section aria-label="Informasi ruangan" class="{{ $card }} {{ $room->photo ? 'lg:grid lg:grid-cols-3' : '' }}">
            @if ($room->photo)
                <img src="{{ asset('storage/' . $room->photo) }}" alt="Foto {{ $room->name }}" class="h-56 w-full bg-slate-100 object-cover lg:h-full lg:max-h-80">
            @endif
            <dl class="grid grid-cols-2 gap-5 p-4 text-sm sm:p-6 {{ $room->photo ? 'lg:col-span-2' : 'lg:grid-cols-4' }}">
                <div class="min-w-0">
                    <dt class="text-slate-500">Jenis</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $room->type->label() }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-slate-500">Kapasitas</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $room->capacity }} orang</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-slate-500">Lokasi</dt>
                    <dd class="mt-0.5 break-words font-semibold text-slate-900">{{ $room->location }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-slate-500">Status</dt>
                    <dd class="mt-1"><x-admin.active-badge :active="$room->is_active" /></dd>
                </div>
                <div class="col-span-full min-w-0">
                    <dt class="text-slate-500">Deskripsi</dt>
                    <dd class="mt-0.5 whitespace-pre-line break-words text-slate-800">{{ filled($room->description) ? $room->description : 'Tidak ada deskripsi.' }}</dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="judul-jadwal" class="{{ $card }}">
            <div class="{{ $cardHeader }}">
                <h2 id="judul-jadwal" class="font-semibold text-slate-900">Jadwal Pelajaran ({{ $schedules->count() }})</h2>
                <a href="{{ route('admin.class-schedules.index', ['room_id' => $room->id]) }}" class="{{ $link }}">Kelola jadwal</a>
            </div>
            @if ($schedules->isEmpty())
                <p class="px-4 py-6 text-sm text-slate-500 sm:px-5">Belum ada jadwal pelajaran untuk ruangan ini.</p>
            @else
                <div class="{{ $scroll }}" role="region" aria-labelledby="judul-jadwal" tabindex="0">
                    <table class="w-full min-w-[44rem] text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                @foreach (['Hari', 'Jam', 'Kelas', 'Mata pelajaran', 'Guru', 'Tahun ajaran'] as $heading)
                                    <th scope="col" class="{{ $th }}">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($schedules as $schedule)
                                <tr>
                                    <td class="{{ $td }} font-medium">{{ $days[$schedule->day_of_week] ?? '—' }}</td>
                                    <td class="{{ $td }} whitespace-nowrap tabular-nums">{{ $formatTime($schedule->start_time) }}–{{ $formatTime($schedule->end_time) }}</td>
                                    <td class="{{ $td }}">{{ $schedule->class_name }}</td>
                                    <td class="{{ $td }}">{{ $schedule->subject }}</td>
                                    <td class="{{ $td }}">{{ $schedule->teacher }}</td>
                                    <td class="{{ $td }} whitespace-nowrap">{{ $schedule->academic_year }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section aria-labelledby="judul-blokir" class="{{ $card }}">
            <div class="{{ $cardHeader }}">
                <h2 id="judul-blokir" class="font-semibold text-slate-900">Tanggal Blokir Khusus Ruangan Ini ({{ $blockedDates->count() }})</h2>
                <a href="{{ route('admin.blocked-dates.index') }}" class="{{ $link }}">Lihat semua tanggal blokir</a>
            </div>
            @if ($blockedDates->isEmpty())
                <p class="px-4 py-6 text-sm text-slate-500 sm:px-5">Belum ada tanggal blokir khusus untuk ruangan ini.</p>
            @else
                <div class="{{ $scroll }}" role="region" aria-labelledby="judul-blokir" tabindex="0">
                    <table class="w-full min-w-[32rem] text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                @foreach (['Mulai', 'Selesai', 'Alasan'] as $heading)
                                    <th scope="col" class="{{ $th }}">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($blockedDates as $blockedDate)
                                <tr>
                                    <td class="{{ $td }} whitespace-nowrap">{{ $blockedDate->start_date->locale('id')->translatedFormat('j F Y') }}</td>
                                    <td class="{{ $td }} whitespace-nowrap">{{ $blockedDate->end_date->locale('id')->translatedFormat('j F Y') }}</td>
                                    <td class="{{ $td }} break-words">{{ $blockedDate->reason }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p class="border-t border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600 sm:px-5">
                Blokir untuk "Semua Ruangan" juga berlaku di sini, tetapi tidak tercantum dalam tabel ini.
            </p>
        </section>
    </div>
</x-app-layout>
