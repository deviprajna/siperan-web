{{--
    Peta gedung sekolah (dipakai di dalam <x-room-explorer>, memakai state Alpine `building` & `choose()` milik induk).
    $buildings: koleksi ['key','name','subtitle','total','counts' => [kosong,jadwal,dipesan,blokir]]
    mode "dashboard" → denah lokasi; mode "monitoring" → baris ringkas.
--}}
@props(['buildings', 'mode' => 'dashboard', 'total' => 0])

@php
    $statusStyle = [
        'kosong' => ['bar' => 'bg-emerald-500', 'dot' => 'bg-emerald-500', 'label' => 'Kosong'],
        'jadwal' => ['bar' => 'bg-rose-500', 'dot' => 'bg-rose-500', 'label' => 'Jadwal'],
        'dipesan' => ['bar' => 'bg-amber-400', 'dot' => 'bg-amber-400', 'label' => 'Dipesan'],
        'blokir' => ['bar' => 'bg-slate-400', 'dot' => 'bg-slate-400', 'label' => 'Blokir'],
    ];

    // Posisi pada denah (md ke atas). Grid 6 kolom × 3 baris.
    $placement = [
        'A' => 'md:col-span-4 md:row-span-1',
        'B' => 'md:col-span-2 md:row-span-2',
        'C' => 'md:col-span-2 md:row-span-1',
        'lapangan' => 'md:col-span-2 md:row-span-1',
    ];

    $isDashboard = $mode === 'dashboard';
@endphp

<div class="rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
        <div>
            <h2 id="judul-peta" class="font-semibold text-slate-900">Peta Gedung Sekolah</h2>
            <p class="text-xs text-slate-500">
                {{ $isDashboard ? 'Pilih gedung untuk melihat ruangan beserta statusnya.' : 'Pilih gedung untuk menyaring map ruangan.' }}
            </p>
        </div>
        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ $total }} ruangan</span>
    </div>

    <div @class([
            'p-3 sm:p-4',
            'bg-[radial-gradient(theme(colors.slate.200)_1px,transparent_1px)] [background-size:16px_16px]' => $isDashboard,
        ])>
        <div @class([
                'grid gap-3',
                'grid-cols-1 sm:grid-cols-2 md:grid-cols-6 md:grid-rows-[auto_auto]' => $isDashboard,
                'grid-cols-2 lg:grid-cols-4' => ! $isDashboard,
            ])>
            @foreach ($buildings as $b)
                @php
                    $isField = $b['key'] === 'lapangan';
                    $key = (string) $b['key'];
                @endphp

                <button type="button"
                        x-on:click="choose(building === @js($key) ? @js($isDashboard ? null : '') : @js($key))"
                        x-bind:aria-pressed="building === @js($key)"
                        x-bind:class="building === @js($key) ? 'ring-2 ring-indigo-500 ring-offset-2 shadow-md' : 'hover:-translate-y-0.5 hover:shadow-md'"
                        @class([
                            'group relative flex min-w-0 flex-col overflow-hidden rounded-xl border text-left shadow-sm transition duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2',
                            'border-emerald-200 bg-emerald-50' => $isField,
                            'border-slate-200 bg-white' => ! $isField,
                            $placement[$key] ?? '' => $isDashboard,
                            'min-h-[9.5rem]' => $isDashboard,
                        ])
                        aria-label="{{ $b['name'] }}, {{ $b['subtitle'] }}, {{ $b['total'] }} ruangan">

                    {{-- Atap / garis lapangan --}}
                    @if ($isField)
                        <svg class="pointer-events-none absolute inset-0 h-full w-full text-emerald-200/80" preserveAspectRatio="none" viewBox="0 0 200 100" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true">
                            <rect x="8" y="8" width="184" height="84" rx="4" /><path d="M100 8v84" /><circle cx="100" cy="50" r="14" />
                        </svg>
                    @else
                        <span class="h-1.5 w-full bg-gradient-to-r from-indigo-500 to-indigo-400" aria-hidden="true"></span>
                    @endif

                    <span class="relative flex flex-1 flex-col gap-3 p-3.5 sm:p-4">
                        <span class="flex items-start gap-3">
                            <span @class([
                                    'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-base font-bold',
                                    'bg-emerald-600 text-white' => $isField,
                                    'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-100' => ! $isField,
                                ]) aria-hidden="true">
                                @if ($isField)
                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10" cy="10" r="7" /><path d="M3 10h14M10 3c2.5 2 2.5 12 0 14M10 3c-2.5 2-2.5 12 0 14" /></svg>
                                @else
                                    {{ $key }}
                                @endif
                            </span>
                            <span class="min-w-0">
                                <span class="block font-semibold text-slate-900">{{ $b['name'] }}</span>
                                <span class="block text-xs text-slate-500">{{ $b['subtitle'] }}</span>
                            </span>
                            <span class="ml-auto shrink-0 text-xs font-semibold tabular-nums text-slate-500">{{ $b['total'] }}&nbsp;ruang</span>
                        </span>

                        {{-- Komposisi status (warna + teks) --}}
                        @if ($b['total'] > 0)
                            <span class="mt-auto block space-y-2">
                                <span class="flex h-1.5 w-full overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                    @foreach ($statusStyle as $s => $st)
                                        @if ($b['counts'][$s] > 0)
                                            <span class="{{ $st['bar'] }}" style="width: {{ $b['counts'][$s] / $b['total'] * 100 }}%"></span>
                                        @endif
                                    @endforeach
                                </span>
                                <span class="flex flex-wrap gap-x-3 gap-y-1 text-[11px] font-medium text-slate-600">
                                    @foreach ($statusStyle as $s => $st)
                                        @if ($b['counts'][$s] > 0)
                                            <span class="inline-flex items-center gap-1">
                                                <span class="h-2 w-2 rounded-full {{ $st['dot'] }}" aria-hidden="true"></span>
                                                <span class="tabular-nums">{{ $b['counts'][$s] }}</span> {{ $st['label'] }}
                                            </span>
                                        @endif
                                    @endforeach
                                </span>
                            </span>
                        @else
                            <span class="mt-auto text-xs text-slate-400">Tidak ada ruangan sesuai filter</span>
                        @endif
                    </span>

                    @if ($isDashboard)
                        <span class="relative flex items-center justify-between border-t px-3.5 py-2 text-xs font-medium sm:px-4 {{ $isField ? 'border-emerald-200/70 text-emerald-800' : 'border-slate-100 text-indigo-600' }}">
                            <span x-text="building === @js($key) ? 'Sedang dilihat' : 'Lihat ruangan'">Lihat ruangan</span>
                            <svg class="h-4 w-4 transition group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5l5 5-5 5" /></svg>
                        </span>
                    @endif
                </button>
            @endforeach

            @if ($isDashboard)
                {{-- Penanda gerbang (dekoratif) --}}
                <div class="flex items-center sm:col-span-2 justify-center gap-2 rounded-lg border border-dashed border-slate-300 bg-white/70 py-2 text-[11px] font-medium uppercase tracking-wider text-slate-400 md:col-span-6" aria-hidden="true">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M3 17V8l7-4 7 4v9M7 17v-5h6v5" /></svg>
                    Gerbang Utama
                </div>
            @endif
        </div>
    </div>
</div>
