# 📋 Rincian Tugas & Jobdesk: Elisabeth (Frontend & UI Engineer)

**Proyek:** SIPERAN (Sistem Peminjaman Ruangan Sekolah)  
**Anggota Tim:** Elisabeth  
**Peran:** Frontend dan UI Engineer  
**Fokus Teknis:** Template Blade, desain antarmuka, kalender interaktif (FullCalendar), kemudahan pemakaian form, dan tampilan responsif.

---

## 1. Wilayah Kerja & Kepemilikan Berkas (File Ownership)

Elisabeth memiliki hak penuh atas berkas-berkas berikut (anggota lain dilarang mengedit secara langsung tanpa *Pull Request* atau izin Elisabeth):

```text
resources/views/layouts/
resources/views/components/
resources/views/auth/
resources/views/dashboard.blade.php
resources/views/monitoring/
resources/views/calendar/
resources/views/bookings/
resources/views/admin/
resources/views/reports/
resources/css/app.css
resources/js/app.js
resources/js/calendar.js
tailwind.config.js
vite.config.js
public/images/
docs/wireframe/
```

---

## 2. Tanggung Jawab Teknis per Fase Kerja

### Fase 1: Wireframe & Layout Dasar
- Merancang *wireframe* antarmuka halaman utama sebelum menulis kode (`docs/wireframe/`).
- Membangun layout Blade utama (`resources/views/layouts/app.blade.php` & `guest.blade.php`):
  - **Header Dinamis:** Menampilkan nama pengguna dan perannya (misal: `Ahmad Rizky (Ketua OSIS)` atau `Pak Budi (Admin Sarpras)`).
  - **Navigasi Sesuai Role:** Menyesuaikan menu aktif berdasarkan otorisasi pengguna.
  - **Alert Notification:** Komponen tampilan untuk pesan sukses, peringatan, dan pesan galat validasi server.

### Fase 2: Komponen Antarmuka & Kalender Interaktif
- **Halaman Monitoring Ruangan (`resources/views/monitoring/`)**:
  - Tampilan kartu/grid ruangan dilengkapi penanda warna sekaligus label teks status: 🟢 **Hijau (Kosong)**, 🔴 **Merah (Jadwal KBM)**, 🟡 **Kuning (Dipesan)**, ⚪ **Abu-abu (Diblokir)**.
  - Fitur filter interaktif berdasarkan jenis ruangan, kapasitas, tanggal, dan jam pemakaian.
  - Sembunyikan tombol *"Ajukan Peminjaman"* untuk pengguna yang tidak berhak (misal: siswa tanpa jabatan).
- **Halaman Kalender Ketersediaan (`resources/views/calendar/` & `resources/js/calendar.js`)**:
  - Mengintegrasikan pustaka **FullCalendar** untuk memvisualisasikan jadwal KBM, pengajuan disetujui, dan tanggal blokir dalam tampilan kalender.
  - Mengambil data jadwal via JSON dari endpoint backend sesuai kesepakatan `docs/route-contract.md`.
- **Formulir Pengajuan Peminjaman (`resources/views/bookings/create.blade.php`)**:
  - Pilihan organisasi yang diampu (terisi otomatis sesuai jabatan aktif siswa).
  - Input detail kegiatan, estimasi peserta, fasilitas pendukung, dan komponen unggah berkas surat permohonan.
- **Halaman Status & Riwayat (`resources/views/bookings/index.blade.php` & `show.blade.php`)**:
  - Tampilan tabel riwayat pengajuan dengan *badge* status (`Pending`, `Disetujui`, `Ditolak`, `Dibatalkan`).
  - Menampilkan kolom catatan/alasan penolakan tertulis secara jelas apabila pengajuan ditolak Admin.
- **Halaman Panel Admin Sarpras (`resources/views/admin/`)**:
  - Halaman Verifikasi: Daftar pengajuan masuk, detail peminjam, pratinjau dokumen surat permohonan, tombol **Setujui**, serta tombol **Tolak** dengan kolom input alasan penolakan wajib.
  - Tampilan CRUD Data Master: Antarmuka pengelolaan data ruangan, jadwal pelajaran, organisasi & jabatan, tanggal blokir, serta pengguna.
- **Halaman Laporan (`resources/views/reports/`)**:
  - Antarmuka visual ringkasan laporan penggunaan ruangan untuk Admin Sarpras dan Kepala Sekolah.

### Fase 3 & 4: Integrasi & Pengujian Kasus Uji
- Mengganti data dummy/mockup frontend dengan data nyata dari Controller buatan Marsha.
- Memastikan seluruh antarmuka tampil responsif di berbagai ukuran layar (Desktop & Tablet).
- **Tanggung Jawab Skenario Uji Bersama:**
  - **Kasus 2 (Kosong Tetapi Steril):** Memastikan alasan penolakan yang diinput Admin Sarpras tampil transparan di halaman status/riwayat milik peminjam.
  - **Kasus 8 (Pembatalan Pengajuan):** Memastikan tombol batalkan berfungsi pada pengajuan *pending* dan status indikator warna ruangan di monitoring kembali berubah menjadi hijau.

---

## 3. Deliverable Utama Elisabeth
1. Seluruh halaman Blade (`views`) siap pakai, rapi, dan responsif dengan Tailwind CSS.
2. Integrasi FullCalendar (`calendar.js`) berfungsi lancar mengambil data JSON dari backend.
3. Seluruh alur antarmuka dari login, monitoring warna, form pengajuan, riwayat, hingga panel verifikasi admin tersambung sempurna dengan data asli.
