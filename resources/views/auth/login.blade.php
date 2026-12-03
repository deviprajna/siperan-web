<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Masuk ke Akun</h1>
        <p class="mt-1 text-sm text-slate-500">Gunakan email dan password akun sekolah kamu.</p>
    </div>

    {{-- Status (mis. setelah reset password berhasil) --}}
    @if (session('status'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ \Illuminate\Support\Facades\Route::has('login') ? route('login') : '#' }}" class="space-y-5" novalidate>
        @csrf

        {{-- Email --}}
        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   placeholder="nama@smknm.sch.id"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                   class="block w-full rounded-lg border-slate-300 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500 @error('email') border-rose-400 focus:border-rose-500 focus:ring-rose-500 @enderror">
            @error('email')
                <p id="email-error" class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Password --}}
        <div x-data="{ visible: false }">
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                @if (\Illuminate\Support\Facades\Route::has('password.request'))
                    <a href="{{ route('password.request') }}"
                       class="rounded text-sm font-medium text-indigo-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                        Lupa password?
                    </a>
                @endif
            </div>
            <div class="relative">
                <input id="password" x-bind:type="visible ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password"
                       placeholder="••••••••"
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                       class="block w-full rounded-lg border-slate-300 pr-11 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500 @error('password') border-rose-400 focus:border-rose-500 focus:ring-rose-500 @enderror">
                <button type="button" x-on:click="visible = !visible"
                        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-slate-400 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        x-bind:aria-label="visible ? 'Sembunyikan password' : 'Tampilkan password'" aria-label="Tampilkan password">
                    <svg x-show="!visible" class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M2 10s3-5.5 8-5.5S18 10 18 10s-3 5.5-8 5.5S2 10 2 10z" /><circle cx="10" cy="10" r="2.5" />
                    </svg>
                    <svg x-show="visible" x-cloak class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true">
                        <path d="M3 3l14 14M8.2 5a7.6 7.6 0 011.8-.5c5 0 8 5.5 8 5.5a13 13 0 01-2.3 2.9M5.3 6.4A13.5 13.5 0 002 10s3 5.5 8 5.5a7.4 7.4 0 003.5-.9M8.3 8.3a2.5 2.5 0 003.4 3.4" />
                    </svg>
                </button>
            </div>
            @error('password')
                <p id="password-error" class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Ingat saya --}}
        <label for="remember" class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-600">
            <input id="remember" type="checkbox" name="remember" @checked(old('remember'))
                   class="rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
            <span>Ingat saya di perangkat ini</span>
        </label>

        <button type="submit"
                class="flex w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
            Masuk
        </button>
    </form>

    <p class="mt-6 border-t border-slate-100 pt-5 text-center text-xs leading-relaxed text-slate-500">
        Akun dibuat oleh Admin Sarpras. Belum punya akun atau akun tidak aktif?<br class="hidden sm:inline">
        Hubungi Admin Sarpras sekolah.
    </p>

    {{-- DUMMY DATA: akun seeder, hanya tampil di lingkungan lokal --}}
    @if (app()->environment('local'))
        <x-slot name="below">
            <details class="rounded-xl border border-dashed border-slate-300 bg-white/60 px-4 py-3 text-xs text-slate-600">
                <summary class="cursor-pointer font-semibold text-slate-700">Akun uji coba (lokal)</summary>
                <ul class="mt-2 space-y-1 font-mono">
                    <li>Admin: admin@smknm.sch.id</li>
                    <li>Guru: siti.rahmawati@smknm.sch.id</li>
                    <li>Siswa: anisa.putri@smknm.sch.id</li>
                    <li class="pt-1 font-sans text-slate-500">Password: <span class="font-mono">password</span></li>
                </ul>
            </details>
        </x-slot>
    @endif
</x-guest-layout>
