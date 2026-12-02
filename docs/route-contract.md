# Kontrak Route SIPERAN

Pemilik: Marsha. Perubahan apa pun wajib diberi tahu ke Devi dan Elisabeth pada hari yang sama.
Semua route di bawah butuh login (`auth`), kecuali dinyatakan lain.
Route admin CRUD milik Devi (`admin.rooms.*`, `admin.users.*`, `admin.organizations.*`,
`admin.class-schedules.*`, `admin.blocked-dates.*`) ada di `routes/admin.php` dan tidak diulang di sini.

## 1. Route Utama

| Nama route | Method | URL | Role | View / Respons | Variabel ke view |
| :--- | :--- | :--- | :--- | :--- | :--- |
| (root) | GET | `/` | publik | redirect ke `login` atau `dashboard` | - |
| `dashboard` | GET | `/dashboard` | semua | `dashboard` | `$stats`, `$recentBookings` |
| `monitoring.index` | GET | `/monitoring` | semua | `monitoring.index` | `$rooms`, `$filters`, `$roomTypes` |
| `calendar.index` | GET | `/calendar` | semua | `calendar.index` | `$rooms` |
| `calendar.events` | GET | `/calendar/events` | semua | JSON (lihat bagian 3) | - |
| `bookings.index` | GET | `/bookings` | siswa, guru | `bookings.index` | `$bookings` (paginate) |
| `bookings.create` | GET | `/bookings/create` | siswa, guru | `bookings.create` | `$organizations`, `$rooms`, `$facilities`, `$rules` |
| `bookings.store` | POST | `/bookings` | siswa, guru | redirect ke `bookings.index` + flash `success` | - |
| `bookings.show` | GET | `/bookings/{booking}` | pemilik | `bookings.show` | `$booking` |
| `bookings.cancel` | PATCH | `/bookings/{booking}/cancel` | pemilik | redirect back + flash | - |
| `bookings.letter` | GET | `/bookings/{booking}/letter` | pemilik, admin | file surat (pratinjau/unduh) | - |
| `admin.verifications.index` | GET | `/admin/verifications` | admin | `admin.verifications.index` | `$bookings` (pending, paginate) |
| `admin.verifications.show` | GET | `/admin/verifications/{booking}` | admin | `admin.verifications.show` | `$booking` |
| `admin.verifications.approve` | PATCH | `/admin/verifications/{booking}/approve` | admin | redirect + flash | - |
| `admin.verifications.reject` | PATCH | `/admin/verifications/{booking}/reject` | admin | redirect + flash | input `reject_reason` (wajib) |
| `reports.index` | GET | `/reports` | admin, kepsek | `reports.index` | `$summary`, `$bookings`, `$filters` |

Catatan role:
- `kepsek` hanya melihat (monitoring, kalender, laporan), tidak bisa mengajukan atau memverifikasi.
- `admin` memverifikasi, melihat monitoring, kalender, dan laporan.
- Tombol "Ajukan" boleh disembunyikan untuk yang tidak berhak, tetapi pengamanan sebenarnya ada di server.

## 2. Variabel View

### `monitoring.index`
- `$rooms`: collection, tiap item:
  - `id`, `code`, `name`, `type`, `type_label`, `location`, `capacity`
  - `status_color`: `gray` | `red` | `yellow` | `green`
  - `status_label`: teks wajib ditampilkan (Nonaktif/Diblokir, Jadwal KBM, Dipinjam/Menunggu, Tersedia)
  - `status_note`: keterangan singkat (mis. alasan blokir, nama kelas, nama kegiatan), boleh `null`
- `$filters`: `type`, `min_capacity`, `date` (Y-m-d), `start_time` (H:i), `end_time` (H:i)
- `$roomTypes`: array `value => label`

### `bookings.create`
- `$organizations`: hasil `User::organizationsForBooking()`. Boleh kosong (siswa tanpa jabatan, anggota biasa, guru); itu normal.
- `$rooms`: ruangan aktif
- `$facilities`: `id`, `name`, `stock`
- `$rules`: `open`, `close`, `min_days_before`, `max_duration_hours`
- Field form: `organization_id`, `room_id`, `booking_date`, `start_time`, `end_time`, `event_name`, `purpose`, `participants`, `facilities[<id>]` (jumlah), `letter_file` (file)
- `organization_id` bersifat **opsional**. Kosong berarti peminjaman atas nama pribadi. Dropdown organisasi harus punya pilihan "Atas nama pribadi".
- Galat validasi lewat `$errors` Laravel standar. Form harus `enctype="multipart/form-data"`.

### `bookings.index` / `bookings.show` / `admin.verifications.*`
Objek `Booking` dengan relasi `room`, `organization`, `user`, `facilities`, `processor`.
- Badge status wajib memuat teks:

| `status` | Teks badge |
| :--- | :--- |
| `pending` | Pending |
| `approved` | Disetujui |
| `rejected` | Ditolak (tampilkan `reject_reason`) |
| `cancelled` | Dibatalkan |
| `finished` | Selesai |

### `dashboard`
- `$stats`: array angka ringkas sesuai role (mis. `pending`, `approved`, `rooms_available`)
- `$recentBookings`: 5 pengajuan terbaru yang relevan untuk user

### `reports.index`
- `$summary`: `total`, `approved`, `rejected`, `cancelled`, `pending`
- `$bookings`: daftar (paginate)
- `$filters`: `from`, `to`, `status`, `room_id`

## 3. Endpoint Kalender (JSON)

`GET /calendar/events?start=2026-12-01&end=2026-12-31&room_id=3`

Parameter `start` dan `end` dikirim otomatis oleh FullCalendar. `room_id` opsional.

Respons: array event.

```json
[
  {
    "id": "booking-12",
    "title": "Rapat OSIS",
    "start": "2026-12-04T10:00:00",
    "end": "2026-12-04T12:00:00",
    "extendedProps": {
      "type": "booking",
      "status": "approved",
      "status_label": "Disetujui",
      "room_code": "AULA-1",
      "room_name": "Aula Utama",
      "organization": "OSIS"
    }
  },
  {
    "id": "class-5-2026-12-07",
    "title": "XI RPL 1 - Matematika",
    "start": "2026-12-07T08:00:00",
    "end": "2026-12-07T09:30:00",
    "extendedProps": {
      "type": "class",
      "status": "kbm",
      "status_label": "Jadwal KBM",
      "room_code": "LAB-RPL1",
      "room_name": "Lab RPL 1"
    }
  },
  {
    "id": "blocked-2",
    "title": "Libur Semester",
    "start": "2026-12-20",
    "end": "2027-01-04",
    "allDay": true,
    "extendedProps": {
      "type": "blocked",
      "status": "blocked",
      "status_label": "Diblokir",
      "room_code": null
    }
  }
]
```

Aturan:
- Waktu memakai zona Asia/Jakarta, format ISO 8601 tanpa offset.
- `type` bernilai `booking` | `class` | `blocked`.
- Event `booking` hanya yang berstatus `pending` dan `approved`.
- Untuk `blocked` yang `end_date`-nya inklusif, backend mengirim `end` = `end_date + 1 hari` (aturan `allDay` FullCalendar).
- Frontend hanya menampilkan. Jangan menghitung bentrok di JavaScript.

## 4. Data Tiruan (untuk Elisabeth)

Selama backend belum siap, pakai data tiruan dengan struktur persis seperti di atas, dan beri
penanda `// MOCK-DATA: hapus saat integrasi` agar mudah dicari.

## 5. Riwayat Perubahan

| Tanggal | Perubahan |
| :--- | :--- |
| 2026-11-29 | Draf awal |