{{--
    Legenda status ruangan. Wajib ditampilkan di setiap halaman yang memakai <x-room-status-badge>.
    Pemakaian: <x-room-status-legend />, <x-room-status-legend compact /> (sebaris), <x-room-status-legend stacked /> (kolom sempit)
--}}
@props(['compact' => false, 'stacked' => false])

@php
    $items = [
        ['status' => 'kosong', 'desc' => 'Ruangan dapat diajukan'],
        ['status' => 'jadwal', 'desc' => 'Dipakai kegiatan belajar mengajar'],
        ['status' => 'dipesan', 'desc' => 'Sudah ada pengajuan / disetujui'],
        ['status' => 'blokir', 'desc' => 'Tanggal diblokir atau ruangan nonaktif'],
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white p-3 sm:p-4']) }}
     role="note" aria-label="Legenda status ruangan">
    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Keterangan Status</p>

    <ul class="{{ $compact ? 'flex flex-wrap gap-2' : ($stacked ? 'space-y-2.5' : 'grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4') }}">
        @foreach ($items as $item)
            <li class="{{ $stacked ? 'flex flex-col items-start gap-1' : 'flex items-start gap-2' }}">
                <x-room-status-badge :status="$item['status']" size="sm" />
                @unless ($compact)
                    <span class="pt-0.5 text-xs text-slate-500">{{ $item['desc'] }}</span>
                @endunless
            </li>
        @endforeach
    </ul>
</div>
