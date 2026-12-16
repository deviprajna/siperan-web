{{-- Navigasi halaman berbahasa Indonesia (gaya desain baru). Pemakaian: <x-pagination :paginator="$rooms" /> --}}
@props(['paginator' => null])

@if ($paginator?->hasPages())
    @php $hasTotal = $paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator; @endphp
    <nav aria-label="Navigasi halaman" {{ $attributes->merge(['class' => 'flex items-center justify-between gap-3 text-sm print:hidden']) }}>
        <div>
            @if ($paginator->previousPageUrl())
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-secondary btn-sm">
                    <x-ui.icon name="arrow-left" class="h-4 w-4" /> Sebelumnya</a>
            @endif
        </div>
        <span class="text-center font-semibold text-ink-soft">
            Halaman {{ $paginator->currentPage() }}{{ $hasTotal ? " dari {$paginator->lastPage()}" : '' }}
        </span>
        <div>
            @if ($paginator->nextPageUrl())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-secondary btn-sm">
                    Berikutnya <x-ui.icon name="chevron-right" class="h-4 w-4" /></a>
            @endif
        </div>
    </nav>
@endif
