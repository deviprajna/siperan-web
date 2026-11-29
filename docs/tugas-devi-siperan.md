# 📋 Document Jobdesk & Scope Kerja: Devi (Database & Foundation Engineer)
**Proyek:** SIPERAN (Sistem Peminjaman Ruangan)  
**Anggota Tim:** Devi  
**Peran:** Database & Foundation Engineer  
**Fokus Teknis:** Perancangan skema relasional, migration, data seeding, autentikasi & otorisasi berbasis role, serta CRUD data master admin.  

---

## 🎯 1. Ringkasan Peran & Wilayah Kerja
Devi bertanggung jawab atas lapisan **Hulu (Fondasi & Data)** pada proyek SIPERAN [1, 2]. Devi menyiapkan seluruh infrastruktur awal database, model relasional, data dummy sekolah fiktif, mekanisme autentikasi/akses berbasis role, hingga halaman kelola data master oleh admin sarpras [1, 3].

### **Deliverable Utama**
1. **Database Siap Pakai**: Seluruh 9 tabel terisi data dummy hanya dengan satu perintah (`php artisan migrate:fresh --seed`) [3, 6].
2. **Autentikasi & Role**: Login per role berfungsi dengan pembatasan middleware `EnsureRole` [3, 5, 6].
3. **Halaman CRUD Admin**: Halaman pengelola data master (ruangan, jadwal, organisasi, tanggal blokir, pengguna) siap digunakan [3, 5, 6].
4. **Dokumentasi & Testing**: Dokumen spesifikasi database (`docs/db-spec.md`) dan unit/feature test akses role (`RoleAccessTest.php`) [4, 7].

---

## 📁 2. Daftar Kepemilikan Berkas (File Ownership)
Berikut adalah berkas dan direktori yang sepenuhnya berada di bawah tanggung jawab Devi [4]:

```text
database/migrations/                     # 9 file migration tabel utama
database/seeders/                        # File seeder data dummy
database/factories/                      # Factory data testing
app/Models/                              # Seluruh kelas Model Eloquent
app/Enums/                               # Enums (Role, Status, Position, RoomType)
app/Http/Middleware/EnsureRole.php       # Middleware pembatasan role
app/Http/Controllers/Admin/
├── RoomController.php                   # CRUD Data Ruangan
├── ClassScheduleController.php          # CRUD Jadwal Pelajaran
├── OrganizationController.php          # CRUD Organisasi & Jabatan Siswa
├── BlockedDateController.php            # CRUD Tanggal Blokir
└── UserController.php                   # CRUD Data Pengguna
app/Http/Requests/StoreRoomRequest.php   # Validasi form data ruangan
routes/admin.php                         # Route khusus kelola admin
routes/auth.php                          # Route autentikasi Breeze
tests/Feature/RoleAccessTest.php         # Test pembatasan hak akses role
docs/db-spec.md                          # Dokumen spesifikasi database
.env.example                             # Template konfigurasi lingkungan
```

---

## 🛠️ 3. Rincian Tanggung Jawab & Jobdesk per Fase

### **Fase 1: Fondasi & Basis Data**
- [x] **Setup Proyek & Repositori**: Menyiapkan instalasi proyek Laravel, memasang Laravel Breeze versi Blade, mengonfigurasi `.env.example`, dan membagikannya ke tim [5].
- [x] **Dokumen db-spec.md**: Menulis spesifikasi database mencakup daftar 9 tabel, kolom, tipe data, foreign key, serta nilai enum [4, 7, 12].
- [x] **Migration 9 Tabel**: Menulis migration untuk tabel `users`, `organizations`, `organization_members`, `rooms`, `class_schedules`, `bookings`, `facilities`, `booking_facilities`, dan `blocked_dates` [5].
  - *Catatan Khusus*: Wajib menyertakan foreign key dan indeks pada tabel `bookings(room_id, booking_date)` untuk optimasi query [5, 14].
- [x] **Model & Enums**: Menyiapkan model Eloquent beserta relasinya, serta enum `BookingStatus`, `UserRole`, `OrganizationPosition`, dan `RoomType` [5].
- [x] **Seeder Data Dummy**: Menyiapkan data awal sekolah fiktif (SMK Nusantara Mandiri) yang mencakup data ruangan, jadwal KBM, organisasi/ekskul, pengguna tiap role (siswa pengurus, guru, admin sarpras, kepsek), jabatan siswa, fasilitas, dan tanggal blokir [5].

### **Fase 2: Autentikasi & Management Admin**
- [x] **Middleware `EnsureRole`**: Membuat middleware untuk mengecek role pengguna setelah login [5].
- [x] **Penyesuaian Breeze**: Menyesuaikan auth Breeze (menghapus registrasi bebas publik karena akun dibuat oleh admin/seeder) [5].
- [x] **CRUD Admin Controllers**: Membuat controller & validasi Form Request untuk kelola data master oleh Admin Sarpras:
  - Kelola Ruangan (`RoomController`)
  - Kelola Jadwal Pelajaran (`ClassScheduleController`)
  - Kelola Organisasi & Jabatan Siswa (`OrganizationController`)
  - Kelola Tanggal Blokir (`BlockedDateController`)
  - Kelola Pengguna (`UserController`) [5].
- [x] **Feature Test Akses Role**: Menulis `RoleAccessTest.php` untuk memastikan pengguna tidak dapat mengakses halaman di luar wewenang rolenya [4, 7].

### **Fase 3 & 4: Integrasi & Pengujian Skenario**
- [x] **Verifikasi Seeder**: Memastikan database dapat di-reset dan diisi ulang kapan saja menggunakan perintah `php artisan migrate:fresh --seed` [6].
- [x] **Pengujian Skenario Uji**: 
  - Menguji **Kasus 4** (Siswa tanpa jabatan / anggota biasa: hanya melihat status, tombol ajukan tersembunyi) [7, 14].
  - Menguji **Kasus 5** (Tanggal blokir: ruangan tampil abu-abu dan pengajuan ditolak sistem) [7, 14].
- [x] **Dokumentasi Laporan**: Menyusun bagian Laporan Akademik terkait rancangan database, ERD, dan manajemen akun [17].

---

## 📌 4. Aturan Keras & Catatan Penting untuk Devi
1. **Integritas Skema**: Dilarang mengubah struktur tabel lama secara langsung setelah Fase 1. Jika ada perubahan skema, lakukan via file migration baru dan informasikan ke tim [6, 15].
2. **Penyimpanan Kode**: Seluruh logika bisnis ketersediaan atau verifikasi serahkan ke Marsha (Service Layer), Devi fokus pada integritas data, role middleware, dan CRUD data master [6, 16].
3. **Pemberitahuan Kontrak**: Setiap pembaruan pada `docs/db-spec.md` wajib diinformasikan ke Marsha dan Elisabeth pada hari yang sama [12, 17].
