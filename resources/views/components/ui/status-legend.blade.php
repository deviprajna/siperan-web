{{--
    Legenda status ruangan. Wajib tampil di setiap peta/daftar/kalender ruangan.
    <x-ui.status-legend />            -> horizontal
    <x-ui.status-legend stacked />    -> vertikal
--}}
@props(['stacked' => false])

<div {{ $attributes->class(['flex gap-2', 'flex-col items-start' => $stacked, 'flex-wrap items-center' => ! $stacked]) }}
     role="list" aria-label="Keterangan status ruangan">
    <span class="sr-only">Keterangan status ruangan:</span>
    @foreach (['tersedia', 'jadwal', 'dipesan', 'tidak_tersedia'] as $s)
        <span role="listitem"><x-ui.room-status-badge :status="$s" /></span>
    @endforeach
</div>
