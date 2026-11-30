{{-- Kolom form ruangan. $room = null saat tambah. Batas input mengikuti Store/UpdateRoomRequest. --}}
<x-admin.field name="code" label="Kode" :value="$room?->code" required maxlength="20" placeholder="Contoh: LAB-RPL1" help="Harus unik, maksimal 20 karakter." />
<x-admin.field name="name" label="Nama ruangan" :value="$room?->name" required maxlength="255" placeholder="Contoh: Lab Komputer RPL 1" />
<x-admin.field name="type" label="Jenis ruangan" type="select" :value="$room?->type?->value" required empty-option="Pilih jenis"
               :options="collect(\App\Enums\RoomType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])" />
<x-admin.field name="capacity" label="Kapasitas (orang)" type="number" :value="$room?->capacity" required min="1" max="65535" step="1" inputmode="numeric" />
<x-admin.field name="location" label="Lokasi" :value="$room?->location" required maxlength="255" wrapper="sm:col-span-2"
               placeholder="Contoh: Gedung B, Lantai 1" help="Awali dengan Gedung A, Gedung B, atau Gedung C agar ruangan masuk ke gedung yang tepat di peta. Lokasi tanpa nama gedung masuk ke Area Lapangan." />
<x-admin.field name="description" label="Deskripsi (opsional)" type="textarea" rows="4" :value="$room?->description" wrapper="sm:col-span-2" />

{{-- Foto: nama berkas ditampilkan browser, pratinjau gambar oleh Alpine --}}
<div class="min-w-0 sm:col-span-2"
     x-data="{
        preview: null,
        update(input) {
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = input.files[0] ? URL.createObjectURL(input.files[0]) : null;
        },
     }">
    <label for="field-photo" class="mb-1.5 block text-sm font-medium text-slate-700">Foto (opsional)</label>

    @if ($room?->photo)
        <div x-show="! preview" class="mb-3">
            <img src="{{ asset('storage/' . $room->photo) }}" alt="Foto {{ $room->name }} saat ini" class="h-40 w-full rounded-lg border border-slate-200 bg-slate-100 object-cover sm:w-64">
        </div>
    @endif
    <div x-show="preview" x-cloak class="mb-3">
        <img x-bind:src="preview" alt="Pratinjau foto baru" class="h-40 w-full rounded-lg border border-slate-200 bg-slate-100 object-cover sm:w-64">
    </div>

    <input id="field-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" x-on:change="update($el)"
           @error('photo') aria-invalid="true" @enderror aria-describedby="field-photo-help field-photo-error"
           class="block w-full rounded-lg border p-1 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 {{ $errors->has('photo') ? 'border-rose-400' : 'border-slate-300' }}">
    <p id="field-photo-help" class="mt-1.5 text-xs text-slate-500">
        JPG, PNG, atau WebP, maksimal 2 MB.{{ $room?->photo ? ' Biarkan kosong untuk mempertahankan foto saat ini.' : '' }}{{ $errors->any() ? ' Jika tadi sudah memilih foto, pilih lagi sebelum menyimpan.' : '' }}
    </p>
    <x-input-error id="field-photo-error" :messages="$errors->get('photo')" class="mt-1.5" />
</div>

<x-admin.toggle name="is_active" label="Status ruangan" :checked="$room?->is_active ?? true" wrapper="sm:col-span-2"
                help="Nonaktifkan ruangan yang tidak boleh dipinjam. Data dan riwayatnya tetap tersimpan." />
