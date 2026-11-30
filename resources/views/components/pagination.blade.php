{{-- Navigasi halaman berbahasa Indonesia. Pemakaian: <x-pagination :paginator="$rooms" /> --}}
@props(['paginator' => null])

@if ($paginator?->hasPages())
    @php
        $link = 'rounded-lg border border-slate-300 bg-white px-3 py-2 font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
        $hasTotal = $paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    @endphp
    <nav aria-label="Navigasi halaman" {{ $attributes->merge(['class' => 'flex items-center justify-between gap-3 text-sm']) }}>
        <div>
            @if ($paginator->previousPageUrl())
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $link }}">Sebelumnya</a>
            @endif
        </div>
        <span class="text-center text-slate-600">
            Halaman {{ $paginator->currentPage() }}{{ $hasTotal ? " dari {$paginator->lastPage()}" : '' }}
        </span>
        <div>
            @if ($paginator->nextPageUrl())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $link }}">Berikutnya</a>
            @endif
        </div>
    </nav>
@endif
