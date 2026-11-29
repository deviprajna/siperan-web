# Spesifikasi Database SIPERAN

Dokumen kontrak skema database untuk proyek **SIPERAN (Sistem Peminjaman Ruangan)** — SMK Nusantara Mandiri.

## 1. Daftar Enum (String-Backed)

Seluruh enum disimpan di `app/Enums/` dan kolom di database bertipe `string(20)`.

| Enum | Nilai | Keterangan |
| :--- | :--- | :--- |
| `App\Enums\UserRole` | `siswa`, `guru`, `admin`, `kepsek` | Default kolom `users.role`: `siswa` |
| `App\Enums\OrganizationType` | `osis`, `ekskul`, `mpk`, `lainnya` | Jenis organisasi/ekstrakurikuler |
| `App\Enums\OrganizationPosition` | `ketua`, `wakil`, `sekretaris`, `bendahara`, `anggota` | `anggota` tidak dapat mengajukan peminjaman atas nama organisasi |
| `App\Enums\RoomType` | `kelas`, `lab`, `aula`, `lapangan`, `ruang_rapat` | Kategori ruangan |
| `App\Enums\BookingStatus` | `pending`, `approved`, `rejected`, `cancelled`, `finished` | Default kolom `bookings.status`: `pending` |

---

## 2. Daftar Tabel (9 Tabel Utama)

### 2.1 `users`
Menyimpan akun seluruh pengguna sistem (siswa, guru, admin sarpras, kepala sekolah).

| Kolom | Tipe | Null | Default / Constraint | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Tidak | PK, Auto Increment | |
| `name` | `varchar(255)` | Tidak | | Nama lengkap pengguna |
| `identity_number` | `varchar(50)` | Ya | `UNIQUE` | NIS / NIP (wajib untuk `siswa` dan `guru` via Form Request) |
| `email` | `varchar(255)` | Tidak | `UNIQUE` | Email login Breeze |
| `email_verified_at` | `timestamp` | Ya | | |
| `password` | `varchar(255)` | Tidak | | Hashed |
| `phone` | `varchar(20)` | Ya | | Nomor telepon/WA |
| `role` | `varchar(20)` | Tidak | `'siswa'` | Cast ke `UserRole` |
| `is_active` | `boolean` | Tidak | `true` | Penonaktifan akun tanpa menghapus riwayat |
| `remember_token` | `varchar(100)` | Ya | | |
| `created_at`, `updated_at` | `timestamp` | Ya | | |

---

### 2.2 `organizations`
Menyimpan daftar organisasi siswa dan ekstrakurikuler.

| Kolom | Tipe | Null | Default / Constraint | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Tidak | PK, Auto Increment | |
| `name` | `varchar(255)` | Tidak | | Nama organisasi/ekskul |
| `type` | `varchar(20)` | Tidak | | Cast ke `OrganizationType` |
| `advisor_id` | `bigint unsigned` | Ya | FK -> `users.id` (`nullOnDelete`) | Guru pembina |
| `is_active` | `boolean` | Tidak | `true` | |
| `created_at`, `updated_at` | `timestamp` | Ya | | |

---

### 2.3 `organization_members`
Menyimpan keanggotaan dan jabatan siswa pada organisasi per periode.

| Kolom | Tipe | Null | Default / Constraint | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Tidak | PK, Auto Increment | |
| `user_id` | `bigint unsigned` | Tidak | FK -> `users.id` (`cascadeOnDelete`) | |
| `organization_id` | `bigint unsigned` | Tidak | FK -> `organizations.id` (`cascadeOnDelete`) | |
| `position` | `varchar(20)` | Tidak | | Cast ke `OrganizationPosition` |
| `period_start` | `date` | Tidak | | Awal periode jabatan |
| `period_end` | `date` | Ya | | Akhir periode (`null` = masih berjalan) |
| `is_active` | `boolean` | Tidak | `true` | |
| `created_at`, `updated_at` | `timestamp` | Ya | | |

- **Unique Constraint**: `org_member_period_unique` pada `(user_id, organization_id, period_start)`.

---

### 2.4 `rooms`
Menyimpan data master ruangan sekolah.

| Kolom | Tipe | Null | Default / Constraint | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Tidak | PK, Auto Increment | |
| `code` | `varchar(20)` | Tidak | `UNIQUE` | Kode ruangan (mis. `LAB-RPL1`) |
| `name` | `varchar(255)` | Tidak | | Nama ruangan |
| `type` | `varchar(20)` | Tidak | | Cast ke `RoomType` |
| `location` | `varchar(255)` | Tidak | | Lokasi gedung/lantai |
| `capacity` | `smallint unsigned` | Tidak | | Kapasitas orang |
| `description` | `text` | Ya | | Deskripsi tambahan |
| `photo` | `varchar(255)` | Ya | | Path foto ruangan |
| `is_active` | `boolean` | Tidak | `true` | |
| `created_at`, `updated_at` | `timestamp` | Ya | | |

---

### 2.5 `class_schedules`
Menyimpan jadwal KBM reguler (Senin–Jumat) untuk pengecekan bentrok otomatis.

| Kolom | Tipe | Null | Default / Constraint | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Tidak | PK, Auto Increment | |
| `room_id` | `bigint unsigned` | Tidak | FK -> `rooms.id` (`cascadeOnDelete`) | |
| `day_of_week` | `tinyint unsigned` | Tidak | | `1` = Senin s.d. `5` = Jumat |
| `start_time` | `time` | Tidak | | Jam mulai KBM |
| `end_time` | `time` | Tidak | | Jam selesai KBM |
| `class_name` | `varchar(50)` | Tidak | | Nama kelas (mis. `XI RPL 1`) |
| `subject` | `varchar(100)` | Tidak | | Mata pelajaran |
| `teacher` | `varchar(255)` | Tidak | | Nama guru pengampu |
| `academic_year` | `varchar(20)` | Tidak | | Tahun ajaran (mis. `2026/2027`) |
| `created_at`, `updated_at` | `timestamp` | Ya | | |

- **Index**: `(room_id, day_of_week)`.

---

### 2.6 `bookings`
Menyimpan pengajuan dan riwayat peminjaman ruangan.

| Kolom | Tipe | Null | Default / Constraint | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Tidak | PK, Auto Increment | |
| `user_id` | `bigint unsigned` | Tidak | FK -> `users.id` (`restrictOnDelete`) | Pemohon |
| `organization_id` | `bigint unsigned` | Ya | FK -> `organizations.id` (`nullOnDelete`) | `null` untuk guru tanpa organisasi |
| `room_id` | `bigint unsigned` | Tidak | FK -> `rooms.id` (`restrictOnDelete`) | |
| `processed_by` | `bigint unsigned` | Ya | FK -> `users.id` (`nullOnDelete`) | Admin yang memverifikasi |
| `booking_date` | `date` | Tidak | | Tanggal peminjaman (terpisah dari jam) |
| `start_time` | `time` | Tidak | | Jam mulai |
| `end_time` | `time` | Tidak | | Jam selesai |
| `event_name` | `varchar(255)` | Tidak | | Nama kegiatan |
| `purpose` | `text` | Tidak | | Tujuan/keperluan kegiatan |
| `participants` | `smallint unsigned` | Ya | | Perkiraan jumlah peserta |
| `letter_file` | `varchar(255)` | Ya | | Path file surat permohonan |
| `status` | `varchar(20)` | Tidak | `'pending'` | Cast ke `BookingStatus` |
| `reject_reason` | `text` | Ya | | Alasan penolakan |
| `processed_at` | `timestamp` | Ya | | Waktu verifikasi admin |
| `created_at`, `updated_at` | `timestamp` | Ya | | |

- **Index**: `(room_id, booking_date)` dan `(status)`.

---

### 2.7 `facilities`
Menyimpan daftar fasilitas/perlengkapan pendukung yang dapat dipinjam bersama ruangan.

| Kolom | Tipe | Null | Default / Constraint | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Tidak | PK, Auto Increment | |
| `name` | `varchar(255)` | Tidak | `UNIQUE` | Nama fasilitas (mis. `Proyektor LCD`) |
| `stock` | `smallint unsigned` | Tidak | `0` | Total stok tersedia |
| `created_at`, `updated_at` | `timestamp` | Ya | | |

---

### 2.8 `booking_facilities`
Tabel pivot jumlah fasilitas yang dipinjam pada setiap pengajuan ruangan.

| Kolom | Tipe | Null | Default / Constraint | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Tidak | PK, Auto Increment | |
| `booking_id` | `bigint unsigned` | Tidak | FK -> `bookings.id` (`cascadeOnDelete`) | |
| `facility_id` | `bigint unsigned` | Tidak | FK -> `facilities.id` (`restrictOnDelete`) | |
| `quantity` | `smallint unsigned` | Tidak | | Jumlah unit yang dipinjam |
| `created_at`, `updated_at` | `timestamp` | Ya | | |

- **Unique Constraint**: `(booking_id, facility_id)`.

---

### 2.9 `blocked_dates`
Menyimpan rentang tanggal pemblokiran ruangan (hari libur, ujian, perawatan).

| Kolom | Tipe | Null | Default / Constraint | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Tidak | PK, Auto Increment | |
| `room_id` | `bigint unsigned` | Ya | FK -> `rooms.id` (`cascadeOnDelete`) | `null` = berlaku untuk semua ruangan |
| `start_date` | `date` | Tidak | | Tanggal mulai blokir |
| `end_date` | `date` | Tidak | | Tanggal selesai blokir |
| `reason` | `varchar(255)` | Tidak | | Alasan pemblokiran |
| `created_at`, `updated_at` | `timestamp` | Ya | | |

- **Index**: `(room_id, start_date, end_date)`.

---

## 3. Ringkasan Relasi Model Eloquent

- `User`: `advisedOrganizations()` (HasMany), `organizationMemberships()` (HasMany), `organizations()` (BelongsToMany via `organization_members`), `bookings()` (HasMany), `processedBookings()` (HasMany). Helper: `hasRole(...)`, `isActiveOfficer()`, `canSubmitBooking()`, `organizationsForBooking()`.
- `Organization`: `advisor()` (BelongsTo `User`), `members()` (HasMany `OrganizationMember`), `users()` (BelongsToMany `User`), `bookings()` (HasMany `Booking`).
- `OrganizationMember`: `user()` (BelongsTo), `organization()` (BelongsTo).
- `Room`: `classSchedules()` (HasMany), `bookings()` (HasMany), `blockedDates()` (HasMany).
- `ClassSchedule`: `room()` (BelongsTo).
- `Booking`: `user()` (BelongsTo), `organization()` (BelongsTo), `room()` (BelongsTo), `processor()` (BelongsTo `User`), `bookingFacilities()` (HasMany), `facilities()` (BelongsToMany via `booking_facilities`).
- `Facility`: `bookingFacilities()` (HasMany), `bookings()` (BelongsToMany via `booking_facilities`).
- `BookingFacility`: `booking()` (BelongsTo), `facility()` (BelongsTo).
- `BlockedDate`: `room()` (BelongsTo).

---

## 4. Aturan Siapa Boleh Mengajukan Peminjaman

- **Tidak ada perubahan skema**: kolom `bookings.organization_id` sudah `nullable` sejak migrasi awal.
- **Semua `siswa` dan `guru`** boleh mengajukan peminjaman untuk **semua tipe ruangan** (`kelas`, `lab`, `aula`, `lapangan`, `ruang_rapat`), baik memiliki jabatan organisasi maupun tidak (`User::canSubmitBooking()`).
- **Kasus 4 (baru)**: siswa tanpa jabatan maupun anggota biasa (`anggota`) tetap diperbolehkan meminjam semua tipe ruangan **atas nama pribadi** (`organization_id = null`).
- **Mengatasnamakan organisasi**: bersifat opsional dan hanya diizinkan apabila pengguna memiliki keanggotaan aktif (`is_active = true`, `period_end` `null` atau belum lewat, organisasi aktif) dengan jabatan yang lolos `OrganizationPosition::canSubmitBooking()` (diperoleh melalui `User::organizationsForBooking()`).
- **Role `admin` dan `kepsek`**: tidak mengajukan peminjaman ruangan (`canSubmitBooking()` mengembalikan `false`, perilaku lama tetap).
- **Kejelasan tujuan kegiatan**: syarat utama peminjaman adalah tujuan kegiatan (`purpose`) yang jelas; validasi dan pemeriksaan kejelasan tujuan dilakukan di lapisan booking (Form Request / verifikasi admin), bukan di lapisan model atau database.
