{{--
    Formulir ruangan (create & edit). Field mengikuti Store/UpdateRoomRequest:
    code, name, type, location, capacity, description, photo (gambar, maks. 2 MB), is_active.
    Tabel rooms belum punya kolom gedung/lantai/pendampingan/fasilitas (ada di desain referensi) → belum terhubung.
--}}
@php $room = $room ?? null; @endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-5"
      x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <x-ui.card class="p-5">
        <h2 class="font-display text-lg font-bold">Data ruangan</h2>
        <p class="mt-0.5 text-sm text-ink-soft">Kolom bertanda <span class="font-semibold text-rose-600">*</span> wajib diisi.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-ui.field name="code" label="Kode ruangan" required maxlength="20" :value="$room?->code" hint="Harus unik, maksimal 20 karakter." />
            <x-ui.field name="name" label="Nama ruangan" required maxlength="255" :value="$room?->name" />
            <x-ui.select name="type" label="Jenis ruangan" required>
                <option value="">Pilih jenis</option>
                @foreach (\App\Enums\RoomType::cases() as $t)
                    <option value="{{ $t->value }}" @selected((string) old('type', $room?->type?->value) === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.field name="capacity" type="number" label="Kapasitas (orang)" required min="1" max="65535" inputmode="numeric" :value="$room?->capacity" />
            <x-ui.field name="location" label="Lokasi" required maxlength="255" class="sm:col-span-2" :value="$room?->location"
                        placeholder="Contoh: Gedung B, Lantai 1"
                        hint="Tulis “Gedung A/B/C, Lantai N” agar ruangan masuk ke gedung dan lantai yang tepat di peta. Lokasi tanpa nama gedung masuk ke Area Lapangan." />
        </div>
        <x-ui.textarea name="description" label="Deskripsi" optional rows="3" class="mt-4" :value="$room?->description" />
    </x-ui.card>

    {{-- Foto: pratinjau gambar baru oleh Alpine --}}
    <x-ui.card class="p-5" x-data="{ preview: null, update(input) { if (this.preview) URL.revokeObjectURL(this.preview); this.preview = input.files[0] ? URL.createObjectURL(input.files[0]) : null; } }">
        <h2 class="font-display text-lg font-bold">Foto <span class="text-sm font-normal text-ink-muted">(opsional)</span></h2>
        @if ($room?->photo)
            <img x-show="! preview" src="{{ asset('storage/' . $room->photo) }}" alt="Foto {{ $room->name }} saat ini" class="mt-3 h-40 w-full rounded-tile border-2 border-paper-line bg-paper object-cover sm:w-64">
        @endif
        <img x-show="preview" x-cloak x-bind:src="preview" alt="Pratinjau foto baru" class="mt-3 h-40 w-full rounded-tile border-2 border-paper-line bg-paper object-cover sm:w-64">
        <label for="field-photo" class="field-label mt-3">Pilih foto</label>
        <input id="field-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" x-on:change="update($el)"
               @error('photo') aria-invalid="true" @enderror aria-describedby="field-photo-hint"
               @class(['input py-2 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700', 'input-invalid' => $errors->has('photo')])>
        <p id="field-photo-hint" class="field-hint">JPG, PNG, atau WebP, maksimal 2 MB.{{ $room?->photo ? ' Biarkan kosong untuk mempertahankan foto saat ini.' : '' }}{{ $errors->any() ? ' Jika tadi sudah memilih foto, pilih lagi sebelum menyimpan.' : '' }}</p>
        @error('photo')<p class="field-error"><x-ui.icon name="warning" class="mt-0.5 h-4 w-4" /><span>{{ $message }}</span></p>@enderror
    </x-ui.card>

    <x-ui.card class="p-5">
        <x-admin.toggle name="is_active" label="Ruangan aktif" :checked="$room?->is_active ?? true"
                        help="Ruangan nonaktif tidak bisa dipinjam dan tampil Tidak Tersedia di peta. Riwayat pengajuan tetap tersimpan." />
    </x-ui.card>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
        <x-ui.button variant="secondary" :href="route('admin.rooms.index')" size="lg">Batal</x-ui.button>
        <x-ui.button size="lg" icon="check" x-bind:disabled="submitting">{{ $room ? 'Simpan perubahan' : 'Simpan ruangan' }}</x-ui.button>
    </div>
</form>
