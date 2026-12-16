{{-- Satu baris di dalam <x-admin.list>. --}}
<li {{ $attributes->merge(['class' => 'grid grid-cols-2 gap-3 p-4 sm:p-5 xl:grid-cols-12 xl:items-center xl:gap-4']) }}>
    {{ $slot }}
</li>
