{{--
    Kartu berisi tabel (bisa digeser ke samping di layar sempit). Slot = baris <tr>.
    Jika empty diisi, teks itu tampil menggantikan tabel.
--}}
@props(['id', 'title', 'headings', 'empty' => null])

<section aria-labelledby="{{ $id }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm print:overflow-visible print:rounded-none print:border-0">
    <h2 id="{{ $id }}" class="border-b border-slate-200 px-4 py-3 font-semibold text-slate-900 sm:px-5 print:px-2 print:py-1">{{ $title }}</h2>
    @if ($empty)
        <p class="px-4 py-6 text-sm text-slate-500 sm:px-5">{{ $empty }}</p>
    @else
        <div role="region" aria-labelledby="{{ $id }}" tabindex="0"
             class="overflow-x-auto print:overflow-visible focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500">
            <table class="w-full min-w-[40rem] text-sm print:min-w-0 print:text-xs">
                <thead class="bg-slate-50">
                    <tr>
                        @foreach ($headings as $heading)
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold text-slate-600 sm:px-5 print:px-2 print:py-1">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-700 [&_td]:px-4 [&_td]:py-3 sm:[&_td]:px-5 print:[&_td]:px-2 print:[&_td]:py-1">
                    {{ $slot }}
                </tbody>
            </table>
        </div>
    @endif
</section>
