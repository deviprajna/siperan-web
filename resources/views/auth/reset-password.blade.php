{{-- Buat password baru. Dibuka dari tautan email "Lupa password". Simpan: POST password.store. --}}
<x-guest-layout>
    <x-slot name="title">Buat Password Baru</x-slot>

    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Buat Password Baru</h1>
        <p class="mt-1 text-sm text-slate-500">Masukkan password baru untuk akunmu.</p>
    </div>

    <form method="POST" action="{{ \Illuminate\Support\Facades\Route::has('password.store') ? route('password.store') : '#' }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-admin.field name="email" label="Email" type="email" :value="$request->query('email')" required autocomplete="username" />
        <x-admin.field name="password" label="Password baru" type="password" required autofocus autocomplete="new-password" help="Minimal 8 karakter." />
        <x-admin.field name="password_confirmation" label="Ulangi password baru" type="password" required autocomplete="new-password" />

        <x-admin.button type="submit" class="w-full py-2.5">Simpan Password Baru</x-admin.button>
    </form>
</x-guest-layout>
