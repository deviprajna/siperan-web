{{--
    Formulir pengguna (create & edit). Field mengikuti Store/UpdateUserRequest:
    name, identity_number (wajib untuk siswa & guru), email, phone, password (wajib saat tambah; kosong = tidak diubah), role, is_active.
    Password tidak pernah ditampilkan kembali.
--}}
@php
    $user = $user ?? null;
    $current = fn (string $key, $default) => is_scalar($v = old($key, $default)) ? (string) $v : '';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5" x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <x-ui.card class="p-5">
        <h2 class="font-display text-lg font-bold">Data akun</h2>
        <p class="mt-0.5 text-sm text-ink-soft">Kolom bertanda <span class="font-semibold text-rose-600">*</span> wajib diisi.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-ui.field name="name" label="Nama lengkap" required maxlength="255" autocomplete="off" class="sm:col-span-2" :value="$user?->name" />
            <x-ui.select name="role" label="Peran" required>
                <option value="">Pilih peran</option>
                @foreach (\App\Enums\UserRole::cases() as $r)<option value="{{ $r->value }}" @selected($current('role', $user?->role?->value) === $r->value)>{{ $r->label() }}</option>@endforeach
            </x-ui.select>
            <x-ui.field name="identity_number" label="NIS/NIP" maxlength="50" autocomplete="off" :value="$user?->identity_number" hint="Wajib untuk siswa (NIS) dan guru (NIP). Harus unik." />
            <x-ui.field name="email" type="email" label="Email" required maxlength="255" autocomplete="off" :value="$user?->email" placeholder="nama@smknm.sch.id" hint="Dipakai untuk masuk. Harus unik." />
            <x-ui.field name="phone" type="tel" label="Telepon" optional maxlength="20" autocomplete="off" :value="$user?->phone" />
            <x-ui.field name="password" type="password" :label="$user ? 'Kata sandi baru' : 'Kata sandi'" :required="$user === null" :optional="$user !== null"
                        autocomplete="new-password" class="sm:col-span-2"
                        :hint="$user ? 'Minimal 8 karakter. Kosongkan jika tidak diubah.' : 'Minimal 8 karakter.'" />
        </div>
    </x-ui.card>

    <x-ui.card class="p-5">
        <x-admin.toggle name="is_active" label="Akun aktif" :checked="$user?->is_active ?? true"
                        help="Akun nonaktif tidak bisa masuk (403). Jika pengguna punya riwayat peminjaman, nonaktifkan akunnya, jangan dihapus." />
    </x-ui.card>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
        <x-ui.button variant="secondary" :href="route('admin.users.index')" size="lg">Batal</x-ui.button>
        <x-ui.button size="lg" icon="check" x-bind:disabled="submitting">{{ $user ? 'Simpan perubahan' : 'Simpan pengguna' }}</x-ui.button>
    </div>
</form>
