<x-guest-layout>
    <div class="mb-6">
        <div class="mb-4 flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="5" y="10.5" width="14" height="9.5" rx="2" /><path d="M8 10.5V8a4 4 0 018 0v2.5M12 14.5v2" />
            </svg>
        </div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Lupa Password</h1>
        <p class="mt-1 text-sm leading-relaxed text-slate-500">
            Masukkan email akun kamu. Kami akan mengirimkan tautan untuk membuat password baru.
        </p>
    </div>

    @if (session('status'))
        <div role="status" class="mb-5 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4.5 10.5l3.5 3.5 7.5-8" />
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ \Illuminate\Support\Facades\Route::has('password.email') ? route('password.email') : '#' }}" class="space-y-5" novalidate>
        @csrf

        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                   placeholder="nama@smknm.sch.id"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                   class="block w-full rounded-lg border-slate-300 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500 @error('email') border-rose-400 focus:border-rose-500 focus:ring-rose-500 @enderror">
            @error('email')
                <p id="email-error" class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
                class="flex w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
            Kirim Tautan Reset Password
        </button>
    </form>

    @if (\Illuminate\Support\Facades\Route::has('login'))
        <div class="mt-6 border-t border-slate-100 pt-5 text-center">
            <a href="{{ route('login') }}"
               class="inline-flex items-center gap-1.5 rounded text-sm font-medium text-slate-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 15l-5-5 5-5" />
                </svg>
                Kembali ke halaman masuk
            </a>
        </div>
    @endif
</x-guest-layout>
