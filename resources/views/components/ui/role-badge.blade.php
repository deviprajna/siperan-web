{{--
    Badge peran pengguna (App\Enums\UserRole). Sengaja memakai warna brand,
    bukan warna status, agar tidak tertukar dengan status ruangan.

    <x-ui.role-badge :role="$user->role" :officer="$user->isActiveOfficer()" />
--}}
@props(['role' => null, 'officer' => false])

@php
    $key = $role instanceof \BackedEnum ? $role->value : (string) $role;
    $map = [
        'siswa' => ['Siswa', 'academic-cap'],
        'guru' => ['Guru', 'briefcase'],
        'admin' => ['Admin Sarpras', 'key'],
        'kepsek' => ['Kepala Sekolah', 'star'],
    ];
    [$text, $icon] = $map[$key] ?? [$key !== '' ? ucfirst($key) : 'Pengguna', 'users'];

    if (is_object($role) && method_exists($role, 'label')) {
        $text = $role->label();
    }
    if ($key === 'siswa' && $officer) {
        $text .= ' pengurus';
    }
@endphp

<span {{ $attributes->class(['badge border-brand-200 bg-brand-50 text-brand-800']) }} data-role="{{ $key }}">
    <x-ui.icon :name="$icon" class="h-3.5 w-3.5" />
    <span>{{ $text }}</span>
</span>
