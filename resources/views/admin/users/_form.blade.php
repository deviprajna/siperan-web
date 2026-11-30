{{--
    Kolom form pengguna. $user = null saat tambah. Batas input mengikuti Store/UpdateUserRequest.
    Password wajib saat tambah. Saat edit, kosong = tidak diubah. Password tidak pernah ditampilkan kembali.
--}}
<x-admin.field name="name" label="Nama lengkap" :value="$user?->name" required maxlength="255" autocomplete="off" wrapper="sm:col-span-2" />
<x-admin.field name="role" label="Peran" type="select" :value="$user?->role?->value" required empty-option="Pilih peran"
               :options="collect(\App\Enums\UserRole::cases())->mapWithKeys(fn ($role) => [$role->value => $role->label()])" />
<x-admin.field name="identity_number" label="NIS/NIP" :value="$user?->identity_number" maxlength="50" autocomplete="off"
               help="Wajib untuk siswa (NIS) dan guru (NIP). Harus unik." />
<x-admin.field name="email" label="Email" type="email" :value="$user?->email" required maxlength="255" autocomplete="off"
               placeholder="nama@smknm.sch.id" help="Dipakai untuk masuk. Harus unik." />
<x-admin.field name="phone" label="Telepon (opsional)" type="tel" :value="$user?->phone" maxlength="20" autocomplete="off" />
<x-admin.field name="password" :label="$user ? 'Password baru (opsional)' : 'Password'" type="password" :required="$user === null"
               autocomplete="new-password" wrapper="sm:col-span-2"
               :help="$user ? 'Minimal 8 karakter. Kosongkan jika password tidak diubah.' : 'Minimal 8 karakter.'" />
<x-admin.toggle name="is_active" label="Status akun" :checked="$user?->is_active ?? true" wrapper="sm:col-span-2"
                help="Jika pengguna punya riwayat peminjaman, nonaktifkan akunnya, jangan dihapus. Riwayatnya tetap tersimpan." />
