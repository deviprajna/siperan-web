{{-- Kolom form organisasi. $organization = null saat tambah. Batas input mengikuti Store/UpdateOrganizationRequest. --}}
@php
    $advisorOptions = $advisors->mapWithKeys(fn ($advisor) => [
        $advisor->id => $advisor->name . ($advisor->identity_number ? " ({$advisor->identity_number})" : ''),
    ]);
    // $advisors hanya berisi guru aktif. Pembina saat ini tetap ditampilkan supaya tidak terhapus saat form disimpan.
    if ($organization?->advisor && ! $advisorOptions->has($organization->advisor_id)) {
        $advisorOptions->put($organization->advisor_id, "{$organization->advisor->name} – bukan guru aktif");
    }
@endphp

<x-admin.field name="name" label="Nama organisasi" :value="$organization?->name" required maxlength="255" wrapper="sm:col-span-2" placeholder="Contoh: Ekskul Futsal" />
<x-admin.field name="type" label="Jenis organisasi" type="select" :value="$organization?->type?->value" required empty-option="Pilih jenis"
               :options="collect(\App\Enums\OrganizationType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])" />
<x-admin.field name="advisor_id" label="Pembina (opsional)" type="select" :value="$organization?->advisor_id"
               empty-option="Tanpa pembina" :options="$advisorOptions" help="Daftar ini berisi guru yang akunnya aktif." />
<x-admin.toggle name="is_active" label="Status organisasi" :checked="$organization?->is_active ?? true" wrapper="sm:col-span-2"
                help="Pengurus tidak dapat mengajukan peminjaman atas nama organisasi yang nonaktif." />
