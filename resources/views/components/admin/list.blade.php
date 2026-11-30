{{--
    Daftar responsif: berkolom di desktop (grid 12 kolom), kartu di mobile.
    headers = ['Judul kolom' => 'class kolom']. Isi slot dengan <x-admin.row> dan <x-admin.cell>.
--}}
@props(['headers'])

<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="hidden grid-cols-12 gap-4 border-b border-slate-200 bg-slate-50 px-5 py-3 text-xs font-semibold text-slate-600 xl:grid" aria-hidden="true">
        @foreach ($headers as $header => $class)
            <span class="{{ $class }}">{{ $header }}</span>
        @endforeach
    </div>
    <ul role="list" class="divide-y divide-slate-200">
        {{ $slot }}
    </ul>
</div>
