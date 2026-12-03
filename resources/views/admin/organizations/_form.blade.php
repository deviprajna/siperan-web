{{--
    Formulir organisasi (create & edit). Field mengikuti Store/UpdateOrganizationRequest: name, type, advisor_id (opsional), is_active.
    Tabel belum punya kolom deskripsi (ada di referensi).
--}}
@php
    $organization = $organization ?? null;
    $advisorOptions = $advisors->mapWithKeys(fn ($a) => [$a->id => $a->name . ($a->identity_number ? " ({$a->identity_number})" : '')]);
    // $advisors hanya guru aktif. Pembina saat ini tetap ditampilkan supaya tidak terhapus saat form disimpan.
    if ($organization?->advisor && ! $advisorOptions->has($organization->advisor_id)) {
        $advisorOptions->put($organization->advisor_id, "{$organization->advisor->name} – bukan guru aktif");
    }
    $current = fn (string $key, $default) => is_scalar($v = old($key, $default)) ? (string) $v : '';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5" x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <x-ui.card class="p-5">
        <h2 class="font-display text-lg font-bold">Data organisasi</h2>
        <p class="mt-0.5 text-sm text-ink-soft">Kolom bertanda <span class="font-semibold text-rose-600">*</span> wajib diisi.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-ui.field name="name" label="Nama organisasi" required maxlength="255" class="sm:col-span-2" placeholder="Contoh: Ekskul Futsal" :value="$organization?->name" />
            <x-ui.select name="type" label="Jenis organisasi" required>
                <option value="">Pilih jenis</option>
                @foreach (\App\Enums\OrganizationType::cases() as $t)<option value="{{ $t->value }}" @selected($current('type', $organization?->type?->value) === $t->value)>{{ $t->label() }}</option>@endforeach
            </x-ui.select>
            <x-ui.select name="advisor_id" label="Guru pembina" optional hint="Daftar ini berisi guru yang akunnya aktif.">
                <option value="">Tanpa pembina</option>
                @foreach ($advisorOptions as $id => $label)<option value="{{ $id }}" @selected($current('advisor_id', $organization?->advisor_id) === (string) $id)>{{ $label }}</option>@endforeach
            </x-ui.select>
        </div>
    </x-ui.card>

    <x-ui.card class="p-5">
        <x-admin.toggle name="is_active" label="Organisasi aktif" :checked="$organization?->is_active ?? true"
                        help="Pengurus tidak dapat mengajukan atas nama organisasi yang nonaktif. Riwayatnya tetap tersimpan." />
    </x-ui.card>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
        <x-ui.button variant="secondary" :href="route('admin.organizations.index')" size="lg">Batal</x-ui.button>
        <x-ui.button size="lg" icon="check" x-bind:disabled="submitting">{{ $organization ? 'Simpan perubahan' : 'Simpan organisasi' }}</x-ui.button>
    </div>
</form>
