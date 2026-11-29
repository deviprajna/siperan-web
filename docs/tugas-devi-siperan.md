# Dokumen Jobdesk & Scope Kerja: Devi (Database & Foundation Engineer)

**Proyek:** SIPERAN (Sistem Peminjaman Ruangan), SMK Nusantara Mandiri (sekolah fiktif)
**Anggota Tim:** Devi
**Peran:** Database & Foundation Engineer
**Fokus Teknis:** Perancangan skema relasional, migration, data seeding, autentikasi & otorisasi berbasis role, serta CRUD data master admin.

> **Status:** Fase 1 sampai 4 sudah selesai dan sudah ada di branch `main`. Fase 5 (perubahan aturan pengajuan) adalah pekerjaan lanjutan berupa penambahan kecil. Lihat bagian 3.

---

## 1. Ringkasan Peran & Wilayah Kerja

Devi bertanggung jawab atas lapisan **Hulu (Fondasi & Data)** pada proyek SIPERAN. Devi menyiapkan seluruh infrastruktur awal database, model relasional, data dummy sekolah fiktif, mekanisme autentikasi dan akses berbasis role, hingga halaman kelola data master oleh admin sarpras.

### Deliverable Utama

1. **Database siap pakai:** seluruh 9 tabel terisi data dummy hanya dengan satu perintah (`php artisan migrate:fresh --seed`).
2. **Autentikasi & role:** login per role berfungsi dengan pembatasan middleware `EnsureRole`.
3. **Halaman CRUD admin:** pengelola data master (ruangan, jadwal, organisasi dan jabatan, tanggal blokir, pengguna) siap digunakan.
4. **Dokumentasi & testing:** dokumen spesifikasi database (`docs/db-spec.md`) dan test akses role (`RoleAccessTest.php`).

---

## 2. Daftar Kepemilikan Berkas (File Ownership)

Berkas dan direktori berikut sepenuhnya berada di bawah tanggung jawab Devi:

```text
database/migrations/                     # 9 file migration tabel utama
database/seeders/                        # Seeder data dummy, termasuk BookingSeeder dan FacilitySeeder
database/factories/                      # Factory data testing (UserFactory dan lainnya)
app/Models/                              # 9 kelas Model Eloquent
app/Enums/                               # 5 enum: UserRole, OrganizationType, OrganizationPosition, RoomType, BookingStatus
app/Http/Middleware/EnsureRole.php       # Middleware pembatasan role
app/Http/Controllers/Admin/
├── RoomController.php                   # CRUD Data Ruangan
├── ClassScheduleController.php          # CRUD Jadwal Pelajaran
├── OrganizationController.php           # CRUD Organisasi & Jabatan Siswa
├── BlockedDateController.php            # CRUD Tanggal Blokir
└── UserController.php                   # CRUD Data Pengguna
app/Http/Requests/                       # 12 Form Request untuk CRUD admin (bukan hanya StoreRoomRequest)
bootstrap/app.php                        # TERBATAS: hanya alias middleware `role` dan pemuatan routes/admin.php. Jangan ubah bagian lain
routes/admin.php                         # Route khusus kelola admin
routes/auth.php                          # Route autentikasi Breeze (registrasi publik ditutup)
tests/Feature/RoleAccessTest.php         # Test pembatasan hak akses role
tests/Unit/UserBookingEligibilityTest.php # Test aturan siapa boleh mengajukan (Fase 5)
docs/db-spec.md                          # Dokumen spesifikasi database
.env.example                             # Template konfigurasi lingkungan
```

**Berkas milik anggota lain (jangan disentuh):**

- Marsha: `app/Services/`, controller non-admin, `app/Http/Controllers/Admin/VerificationController.php`, form request booking, `app/Policies/`, `routes/web.php`, `config/siperan.php`, `docs/route-contract.md`, dan test logikanya (`BookingConflictTest`, `BookingVerificationTest`, `MonitoringStatusTest`, `AvailabilityServiceTest`).
- Elisabeth: `resources/**` (view, CSS, JavaScript), `tailwind.config.js`, `vite.config.js`, `public/images/`, `docs/wireframe/`.

---

## 3. Rincian Tanggung Jawab & Jobdesk per Fase

### Fase 1: Fondasi & Basis Data (Selesai)

- [x] **Setup proyek & repositori:** menyiapkan proyek Laravel, memasang Laravel Breeze versi Blade, mengonfigurasi `.env.example` (MySQL Laragon, tanpa kredensial sensitif), dan membagikannya ke tim.
- [x] **Dokumen `db-spec.md`:** spesifikasi database mencakup daftar 9 tabel, kolom, tipe data, foreign key, aturan ON DELETE, dan nilai enum.
- [x] **Migration 9 tabel:** `users`, `organizations`, `organization_members`, `rooms`, `class_schedules`, `bookings`, `facilities`, `booking_facilities`, dan `blocked_dates`.
  - Menyertakan foreign key dan indeks pada `bookings (room_id, booking_date)`.
- [x] **Model & enum:** model Eloquent beserta relasinya, serta 5 enum (`BookingStatus`, `UserRole`, `OrganizationType`, `OrganizationPosition`, `RoomType`) dengan method `label()`.
- [x] **Seeder data dummy:** data awal sekolah fiktif SMK Nusantara Mandiri: ruangan, jadwal KBM Senin sampai Jumat, organisasi dan ekskul, pengguna tiap role (siswa pengurus dan anggota biasa, guru, admin sarpras, kepsek), jabatan siswa, fasilitas, tanggal blokir, serta `BookingSeeder` (6 contoh pengajuan berbagai status) dan `FacilitySeeder`.

### Fase 2: Autentikasi & Management Admin (Selesai)

- [x] **Middleware `EnsureRole`:** mengecek role pengguna setelah login, didaftarkan sebagai alias `role` di `bootstrap/app.php`.
- [x] **Penyesuaian Breeze:** registrasi publik ditutup (`/register` mengembalikan 404) karena akun dibuat oleh admin atau seeder. Login, logout, dan reset atau update password tetap berjalan.
  - Tautan "Register" di Blade dihapus oleh Elisabeth.
  - `tests/Feature/Auth/RegistrationTest.php` bawaan Breeze akan gagal dan ditangani tim, bukan Devi.
- [x] **CRUD admin (controller + Form Request):** untuk kelola data master oleh Admin Sarpras:
  - Kelola Ruangan (`RoomController`)
  - Kelola Jadwal Pelajaran (`ClassScheduleController`)
  - Kelola Organisasi & Jabatan Siswa (`OrganizationController`)
  - Kelola Tanggal Blokir (`BlockedDateController`)
  - Kelola Pengguna (`UserController`)
- [x] **Feature test akses role:** `RoleAccessTest.php` memastikan pengguna tidak dapat mengakses halaman di luar wewenang rolenya.

### Fase 3 & 4: Integrasi & Pengujian Skenario (Selesai)

- [x] **Verifikasi seeder:** database dapat di-reset dan diisi ulang kapan saja dengan `php artisan migrate:fresh --seed`.
- [x] **Pengujian skenario uji:**
  - Menguji **Kasus 4** (siswa tanpa jabatan atau anggota biasa): boleh mengajukan ruangan bertipe apa pun atas nama pribadi (`organization_id` null), selama tujuan kegiatan jelas. Tidak bisa memilih organisasi yang jabatannya tidak dimiliki.
  - Menguji **Kasus 5** (tanggal blokir): ruangan tampil abu-abu dan pengajuan ditolak sistem.
- [x] **Dokumentasi laporan:** menyusun bagian laporan akademik terkait rancangan database, ERD, dan manajemen akun.

### Fase 5: Perubahan Aturan Pengajuan (Pekerjaan Lanjutan)

> Fase 1 sampai 4 sudah selesai dan sudah ada di `main`. Fase ini hanya **penambahan kecil**. Jangan menulis ulang file yang sudah ada, jangan mengubah penamaan atau perilaku yang sudah berjalan, dan jaga diff sekecil mungkin.

**Aturan baru:**

-**Aturan baru:**

- Semua siswa dan guru boleh mengajukan ruangan bertipe apa pun, dengan atau tanpa jabatan.
- Syarat utama: tujuan kegiatan jelas. Validasi tujuan dikerjakan Marsha di Form Request booking. Admin tetap memverifikasi dan boleh menolak jika tujuan tidak jelas.
- Organisasi opsional. Mengatasnamakan organisasi hanya untuk siswa dengan jabatan aktif yang lolos `OrganizationPosition::canSubmitBooking()`. Jika tidak, `organization_id = null`.
- Admin dan kepsek tidak berubah.

**Checklist:**

- [ ] `User::canSubmitBooking()` dan `User::organizationsForBooking()` (helper lama tidak diubah)
- [ ] Method Fase 5 versi lama (`isClassroom`, `canSubmitBookingFor`, `allowedRoomTypes`) dihapus bila tidak dipakai file lain, atau dijadikan `@deprecated` bila masih dipakai
- [ ] Seeder: 1 siswa tanpa organisasi dan 1 pengajuan `pending` untuk ruangan non-kelas dengan `organization_id` null
- [ ] `tests/Unit/UserBookingEligibilityTest.php` sesuai aturan baru
- [ ] Bagian "Aturan siapa boleh mengajukan" di `docs/db-spec.md`
- [ ] Tidak ada perubahan skema

---

## 4. Aturan Keras & Catatan Penting untuk Devi

1. **Integritas skema:** dilarang mengubah struktur tabel lama secara langsung. Jika ada perubahan skema, lakukan lewat file migration baru dan informasikan ke tim.
2. **Pembagian logika:** seluruh logika bisnis ketersediaan dan verifikasi diserahkan ke Marsha (service layer). Devi fokus pada integritas data, role middleware, dan CRUD data master.
3. **Pemberitahuan kontrak:** setiap pembaruan pada `docs/db-spec.md` wajib diinformasikan ke Marsha dan Elisabeth pada hari yang sama.
4. **Pekerjaan lanjutan = tambahan kecil:** jika ada perubahan aturan setelah kode masuk `main`, jangan menulis ulang file. Ubah seminimal mungkin dan hindari mengubah penamaan atau perilaku yang sudah berjalan.
5. **Pint tidak dijalankan pada folder yang memuat file milik anggota lain** (contohnya `app/Http/Controllers/Admin/`, karena ada `VerificationController.php` milik Marsha). Sebut file satu per satu.
6. **Keamanan:** dilarang menaruh `APP_KEY`, password database, atau kredensial rahasia di kode. Gunakan `.env` lokal yang disalin dari `.env.example`. Hanya data dummy, tanpa data pribadi asli.
7. **Git:** gunakan branch sendiri lalu gabungkan ke `main` lewat pull request. Untuk pekerjaan lanjutan, buat branch baru dari `main` terbaru (misalnya `feature/devi-aturan-kelas`).

---

## 5. Catatan Serah Terima untuk Tim (Fase 5)

**Untuk Marsha:**

- Pakai `$user->canSubmitBookingFor($room)` di `BookingPolicy` dan `StoreBookingRequest`. Jangan menulis ulang aturannya.
- `organization_id` opsional untuk pengajuan ruang kelas, dan jika diisi harus milik jabatan aktif pengaju.
- Tambahkan di `docs/route-contract.md` variabel per ruangan seperti `$canBook`, supaya Elisabeth tidak menghitung aturan di Blade.
- Periksa test yang masih mengasumsikan siswa tanpa jabatan tidak bisa mengajukan sama sekali.

**Untuk Elisabeth:**

- Jangan menyembunyikan tombol ajukan untuk semua siswa tanpa jabatan, cukup untuk ruangan non-kelas, dan pakai `$canBook` dari controller.
- Dropdown organisasi diberi pilihan kosong (misalnya "Tanpa organisasi").
- Tampilkan alasan singkat di ruangan yang tidak bisa diajukan, misalnya "Hanya untuk pengurus".