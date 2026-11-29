# 📋 Rincian Tugas & Jobdesk: Marsha (Core Logic & Business Rules Engineer)

**Proyek:** SIPERAN (Sistem Peminjaman Ruangan Sekolah)  
**Anggota Tim:** Marsha  
**Peran:** Core Logic dan Business Rules Engineer  
**Fokus Teknis:** Algoritma cek bentrok (irisan waktu), perhitungan status warna ruangan, validasi aturan peminjaman, alur persetujuan, dan otorisasi data pengajuan.

---

## 1. Wilayah Kerja & Kepemilikan Berkas (File Ownership)

Marsha memiliki hak penuh atas berkas-berkas berikut (anggota lain dilarang mengedit secara langsung tanpa *Pull Request* atau izin Marsha):

```text
config/siperan.php
app/Services/AvailabilityService.php
app/Services/BookingService.php
app/Http/Controllers/DashboardController.php
app/Http/Controllers/MonitoringController.php
app/Http/Controllers/BookingController.php
app/Http/Controllers/ReportController.php
app/Http/Controllers/Admin/VerificationController.php
app/Http/Requests/StoreBookingRequest.php
app/Http/Requests/VerifyBookingRequest.php
app/Policies/BookingPolicy.php
routes/web.php
tests/Unit/AvailabilityServiceTest.php
tests/Feature/BookingConflictTest.php
tests/Feature/BookingVerificationTest.php
tests/Feature/MonitoringStatusTest.php
docs/route-contract.md
```

---

## 2. Tanggung Jawab Teknis per Fase Kerja

### Fase 1: Konfigurasi & Kontrak Rute
- Menulis file `config/siperan.php` yang memuat aturan bisnis sekolah fiktif:
  - **Jam Operasional Peminjaman:** 07.00 – 17.00 WIB.
  - **Batas Minimal Pengajuan:** H-2 sebelum tanggal pemakaian.
  - **Durasi Maksimal:** 4 jam per pengajuan.
  - **Kedaluwarsa Otomatis:** 3 hari jika tidak diproses Admin.
- Menulis dan memelihara `docs/route-contract.md` sebagai acuan bersama Elisabeth (Frontend) mengenai nama route, HTTP method, role yang diizinkan, data variabel ke Blade view, serta format JSON endpoint kalender.

### Fase 2: Pengerjaan Service Layer & Kontroler Inti
- **`AvailabilityService.php`**:
  - Menghitung status warna ruangan secara dinamis (Abu-abu: nonaktif/blokir, Merah: KBM/jadwal pelajaran, Kuning: approved/pending, Hijau: kosong tersedia).
  - Menjalankan kueri irisan waktu (*time overlap query*):dua rentang waktu dianggap beririsan jika `jam_mulai_baru < jam_selesai_lama` DAN `jam_selesai_baru > jam_mulai_lama`.
- **`BookingService.php`**:
  - Menyimpan transaksi pengajuan peminjaman ke database secara aman (*Database Transaction*).
  - Melakukan verifikasi ulang bentrok tepat sebelum menyimpan data untuk mencegah *race condition*.
  - Mengubah status peminjaman (`approved`, `rejected`, `cancelled`) serta mencatat `processed_by` dan `processed_at`.
- **Form Requests & Policies**:
  - `StoreBookingRequest.php`: Validasi jam operasional, aturan H-2, durasi maksimal 4 jam, jabatan aktif siswa, dan kelengkapan unggah surat permohonan.
  - `VerifyBookingRequest.php`: Memvalidasi bahwa alasan penolakan wajib diisi (*required*) saat Admin menolak pengajuan (`rejected`).
  - `BookingPolicy.php`: Memastikan peminjam hanya dapat melihat, memantau, atau membatalkan pengajuan milik organisasinya sendiri.
- **Routes & Controllers**:
  - Menulis rute utama di `routes/web.php` dikelompokkan per role (`siswa`, `guru`, `admin`, `kepsek`).
  - Menangani upload surat permohonan ke folder `storage/app/public/letters/` dengan validasi tipe dan ukuran berkas.

### Fase 3 & 4: Integrasi & Pengujian Kasus Uji
- Menulis unit test di `AvailabilityServiceTest.php` dan feature test (`BookingConflictTest.php`, `BookingVerificationTest.php`, `MonitoringStatusTest.php`).
- **Tanggung Jawab Skenario Uji Bersama:**
  - **Kasus 1 (Pengajuan Normal):** Pengajuan aula hari Jumat 10.00–12.00 tanpa bentrok $\rightarrow$ status *pending*, lalu *approved* setelah diverifikasi Admin.
  - **Kasus 3 (Bentrok Jadwal Pelajaran):** Pengajuan pada jam KBM $\rightarrow$ ditolak otomatis oleh sistem, ruangan tampil merah.
  - **Kasus 6 (Terlalu Mepet):** Pengajuan H-1 $\rightarrow$ ditolak validasi sistem dengan pesan galat yang jelas.
  - **Kasus 7 (Bentrok Pengajuan Lain):** Dua organisasi meminta ruangan dan jam yang sama $\rightarrow$ pengajuan kedua ditolak sistem karena yang pertama telah disetujui.

---

## 3. Deliverable Utama Marsha
1. `AvailabilityService` dan `BookingService` yang lolos seluruh unit test dan feature test.
2. Seluruh Controller dan Form Request siap mengirim data nyata ke Blade View milik Elisabeth sesuai `docs/route-contract.md`.
3. Kasus uji 1, 3, 6, dan 7 berjalan benar tanpa galat irisan waktu.
