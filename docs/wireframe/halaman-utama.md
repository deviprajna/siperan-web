# Wireframe SIPERAN (Ide Elisabeth + Penyesuaian PDF & Kontrak Devi)
Sekolah Fiktif: SMK Nusantara Mandiri (RPL, TKJ, Akuntansi, Multimedia)
Branch Kerja: `feature/elisabeth-ui`

## Aturan Dasar Tampilan
- **Header Global:** Nama Pengguna + Peran Aktif (`UserRole->label()`) + menu navigasi sesuai role + tombol Logout.
- **Notifikasi Global:** Banner hijau untuk `session('success')` dan banner merah untuk `session('error')` (mis. saat gagal hapus data yang punya riwayat booking: "Nonaktifkan saja").
- **Status Ruangan (Warna + Teks Wajib):**
  - `[Hijau] Kosong`
  - `[Merah] Terisi Jadwal Pelajaran`
  - `[Kuning] Sudah Dipesan`
  - `[Abu-abu] Tidak Tersedia (Blokir / Nonaktif)`
- **Batas Tampilan:** View tidak menghitung cek bentrok atau logika bisnis (semua divalidasi server).

---

## 1. Halaman Login (`auth.login`)
(Berlaku untuk Siswa, Guru, Admin Sarpras, dan Kepala Sekolah. Tanpa `/register`.)

+---------------------------------------------------------------+
| [Logo] SIPERAN — SMK Nusantara Mandiri                        |
|                                                               |
|                    Masuk ke Akun SIPERAN                      |
|  Email    : [ _____________________________________________ ] |
|  Password : [ _____________________________________________ ] |
|  [ ] Ingat saya                                               |
|                                                               |
|                      [     Masuk     ]                        |
|                                                               |
|                     [ Forgot Password? ]                      |
+---------------------------------------------------------------+

---

## 2. Alur User Siswa & Guru

### Langkah 1: Dashboard — Peta Gedung Sekolah
+---------------------------------------------------------------+
| SIPERAN | [Map Ruangan] [Riwayat Pengajuan]                   |
|                              Andi Pratama (Siswa) | [Logout]  |
+---------------------------------------------------------------+
| [Banner session('success') / session('error')]                |
|                                                               |
| Pilih Gedung untuk Melihat Ruangan:                           |
| +-----------------------------+ +---------------------------+ |
| |   PETA GEDUNG SEKOLAH       | | LEGENDA STATUS            | |
| |  [ Gedung A: Kelas & Rapat ]| | [Hijau]  Kosong           | |
| |  [ Gedung B: Lab Jurusan   ]| | [Merah]  Jadwal Pelajaran | |
| |  [ Gedung C: Aula          ]| | [Kuning] Sudah Dipesan    | |
| |  [ Area Lapangan           ]| | [Abu]    Blokir/Nonaktif  | |
| +-----------------------------+ +---------------------------+ |
+---------------------------------------------------------------+
                                |
                    (Klik salah satu gedung)
                                v
### Langkah 2: Map Ruangan Lengkap (Monitoring)
+---------------------------------------------------------------+
| <- Kembali ke Peta Gedung | Gedung C / Semua Ruangan          |
+---------------------------------------------------------------+
| Filter: Tanggal [YYYY-MM-DD] Jam [09:00]-[11:00]              |
|         Jenis (`RoomType`): [Semua v] Kapasitas: [Min __]     |
|                                            [ Terapkan Filter ]|
|                                                               |
| +---------------------------+ +-----------------------------+ |
| | Aula Serbaguna (Kap. 200) | | Lab RPL 1 (Kap. 36)         | |
| | Status: [Hijau: Kosong]   | | Status: [Merah: Jadwal]     | |
| | [ Pilih Ruangan -> ]      | | [ Lihat Kalender -> ]       | |
| +---------------------------+ +-----------------------------+ |
| +---------------------------+ +-----------------------------+ |
| | Ruang Rapat (Kap. 30)     | | Lab Multimedia (Kap. 36)    | |
| | Status: [Kuning: Dipesan] | | Status: [Abu: Diblokir]     | |
| | [ Lihat Kalender -> ]     | | [ Lihat Info ]              | |
| +---------------------------+ +-----------------------------+ |
+---------------------------------------------------------------+
                                |
                       (Klik ruangan)
                                v
### Langkah 3: Page Tanggal & Waktu (Kalender Ketersediaan)
+---------------------------------------------------------------+
| <- Kembali ke Map Ruangan | Ruangan: Aula Serbaguna           |
+---------------------------------------------------------------+
| Ketentuan Peminjaman (Usulan PDF):                            |
| - Minimal pengajuan H-2 sebelum tanggal pemakaian             |
| - Jam operasional: 07.00 - 17.00 | Durasi maksimal: 4 jam     |
| - Khusus Lab: wajib dengan pendampingan guru                  |
+---------------------------------------------------------------+
| +-----------------------------------------------------------+ |
| |           [ FullCalendar (`calendar.js`) ]                | |
| | Menampilkan: Jadwal (Merah), Booking (Kuning),            | |
| |              Tanggal Blokir (Abu-abu)                     | |
| +-----------------------------------------------------------+ |
|                                                               |
| Pilih Tanggal & Waktu:                                        |
| Tanggal: [ YYYY-MM-DD ] | Mulai: [ 09:00 ] | Selesai: [11:00] |
|                                                               |
|             [ Lanjut ke Formulir Pengajuan -> ]               |
| *(Tombol ini hanya tampil untuk Guru atau Siswa Pengurus      |
|   aktif `$user->isActiveOfficer()`. Siswa biasa hanya lihat)* |
+---------------------------------------------------------------+
                                |
            (Klik Lanjut ke Formulir Pengajuan)
                                v
### Langkah 4: Formulir Pengajuan (`bookings.create`)
+---------------------------------------------------------------+
| Formulir Pengajuan Ruangan                                    |
+---------------------------------------------------------------+
| [Area Pesan Galat Validasi Server]                            |
|                                                               |
| Ruangan        : Aula Serbaguna (otomatis)                    |
| Tanggal & Jam  : 2026-12-05 | 09:00 - 11:00 (otomatis)        |
| Organisasi     : [ Pilih Organisasi Aktif v ]                 |
|                  *(Wajib Siswa Pengurus, Opsional Guru)*      |
| Nama Kegiatan  : [ ________________________________________ ] |
| Tujuan         : [ ________________________________________ ] |
| Jumlah Peserta : [ ___ ] orang                                |
| Fasilitas      : [x] Proyektor (Qty: [1])                     |
|                  [x] Sound System (Qty: [1])                  |
| Surat Permohonan (`letter_file`, PDF/JPG): [ Choose File... ] |
|                                                               |
|         [ Batal ]                 [ Kirim Pengajuan ]         |
+---------------------------------------------------------------+

### Halaman Pendukung Siswa/Guru: Riwayat Pengajuan (`bookings.index`)
Badge Status (`BookingStatus->label()`):
Pending | Disetujui | Ditolak | Dibatalkan | Selesai

+---------------------------------------------------------------+
| Riwayat Pengajuan Saya                                        |
+---------------------------------------------------------------+
| | Ruangan | Tanggal & Jam | Kegiatan | Status    | Aksi/Ket | |
| |---------|---------------|----------|-----------|----------| |
| | Aula    | 5 Des 09-11   | Rapat    | [Pending] | [Batal]  | |
| | Lab RPL | 2 Des 13-15   | Latihan  | [Disetujui]| -       | |
| | R.Rapat | 1 Des 10-12   | Diskusi  | [Ditolak] | Alasan:  | |
| |         |               |          |           | Steril   | |
| | Kelas X | 28 Nov 14-16  | Ekskul   | [Selesai] | -        | |
+---------------------------------------------------------------+

---

## 3. Alur User Admin Sarpras (Tampilan Berbeda dari Siswa/Guru)

### Langkah 1: Dashboard Admin — Daftar Ruangan yang Diajukan
+---------------------------------------------------------------+
| SIPERAN | [Pengajuan] [Ruangan] [Jadwal] [Organisasi]         |
|           [Tgl Blokir] [Pengguna] [Laporan]                   |
|                                Budi (Admin) | [Logout]        |
+---------------------------------------------------------------+
| [Banner session('success') / session('error')]                |
|                                                               |
| Ringkasan: [ 4 Menunggu ] [ 6 Disetujui ] [ 2 Ditolak ]       |
|                                                               |
| Ruangan yang Sedang Diajukan Peminjaman:                      |
| +-----------------------------------------------------------+ |
| | > Aula Serbaguna        | 2 request menunggu | [Buka ->]  | |
| | > Lab Komputer RPL 1    | 1 request menunggu | [Buka ->]  | |
| | > Ruang Rapat Utama     | 1 request menunggu | [Buka ->]  | |
| +-----------------------------------------------------------+ |
| Info: Status ketersediaan ruangan otomatis berubah saat       |
| pengajuan disetujui/ditolak (admin tidak perlu ubah manual).  |
+---------------------------------------------------------------+
                                |
                   (Klik nama ruangan)
                                v
### Langkah 2: List Pemohon per Ruangan + Detail + Setujui/Tolak
+---------------------------------------------------------------+
| <- Kembali | Request Peminjaman: Aula Serbaguna               |
+---------------------------------------------------------------+
| | Pemohon (Org) | Tanggal    | Jam         | Aksi           | |
| |---------------|------------|-------------|----------------| |
| | Andi (OSIS)   | 2026-12-05 | 09.00-11.00 | [Detail]       | |
| |               |            |             | [Setujui][Tolak]|
| | Sari (PMR)    | 2026-12-06 | 13.00-15.00 | [Detail]       | |
| |               |            |             | [Setujui][Tolak]|
+---------------------------------------------------------------+
|                                                               |
| [ Modal DETAIL (Muncul saat tombol Detail diklik) ]           |
| - Info Pengaju  : Andi Pratama (NIS: 12345) | Telp: 0812xxxx  |
| - Organisasi    : OSIS (Jabatan: Ketua)                       |
| - Info Pengajuan: Rapat Classmeeting | 50 peserta | Tujuan... |
| - Fasilitas     : Proyektor (1), Sound System (1)             |
| - Berkas        : [ Pratinjau / Unduh Surat (`letter_file`) ] |
|                                                               |
| [ Modal TOLAK (Muncul saat tombol Tolak diklik) ]             |
| - Alasan Penolakan (Wajib diisi):                             |
|   [ _______________________________________________________ ] |
|   [ Batal ]  [ Konfirmasi Tolak ]                             |
+---------------------------------------------------------------+

### Menu CRUD Admin (Kontrak View Devi di `routes/admin.php`)
- `admin.rooms.*` (`index`, `create`, `edit`, `show`): filter `?search=` & `?type=`, status `is_active`, show tampilkan `classSchedules` & `blockedDates`.
- `admin.class-schedules.*` (`index`, `create`, `edit`): filter `?room_id=` & `?day=` (1–5), tanpa halaman `show`.
- `admin.organizations.*` (`index`, `create`, `edit`, `show`): filter `?type=` (`OrganizationType`) & `?search=`. Halaman `show` memuat form tambah anggota (`admin.organizations.members.store`) & tombol hapus anggota (`admin.organizations.members.destroy`).
- `admin.blocked-dates.*` (`index`, `create`, `edit`): pilih 1 ruangan atau semua ruangan, rentang tanggal, alasan. Tanpa halaman `show`.
- `admin.users.*` (`index`, `create`, `edit`, `show`): kelola akun & role (`UserRole`) + status `is_active`.

---

## 4. Halaman Laporan (`reports.index` — Admin & Kepala Sekolah)
+---------------------------------------------------------------+
| SIPERAN | [Laporan]          Ibu Kepala Sekolah | [Logout]    |
+---------------------------------------------------------------+
| Filter: Periode [Bulan/Tanggal] | Ruangan [Semua v] [Tampil]  |
| Ringkasan: Total | Disetujui | Ditolak | Selesai | Teramai    |
|                                                               |
| | Tanggal | Ruangan | Pemohon | Kegiatan | Status | Admin   | |
| | 5 Des   | Aula    | Andi    | Rapat    | Setuju | Budi    | |
+---------------------------------------------------------------+
```[cite: 4, 5, 9, 10, 11]

---
