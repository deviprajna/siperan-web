<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\BookingFacility;
use App\Models\Facility;
use App\Models\Organization;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', UserRole::Admin)->first();
        $siswas = User::where('role', UserRole::Siswa)->get();
        $siswaTanpaOrg = User::where('email', 'bima.pratama@smknm.sch.id')->first();
        $gurus = User::where('role', UserRole::Guru)->get();

        $osis = Organization::where('name', 'like', 'OSIS%')->first();
        $mpk = Organization::where('name', 'like', 'MPK%')->first();
        $futsal = Organization::where('name', 'Ekskul Futsal')->first();

        $aula = Room::where('code', 'AULA')->first();
        $lapangan = Room::where('code', 'LAP-01')->first();
        $ruangRapat = Room::where('code', 'RR-01')->first();
        $labRpl2 = Room::where('code', 'LAB-RPL2')->first();
        $kelasX2 = Room::where('code', 'KLS-X2')->first();

        $proyektor = Facility::where('name', 'Proyektor LCD')->first();
        $soundSystem = Facility::where('name', 'Sound System Portable')->first();
        $mic = Facility::where('name', 'Microphone Wireless')->first();
        $kursiLipat = Facility::where('name', 'Kursi Lipat')->first();

        $bookings = [
            // 1. Approved — OSIS rapat di Aula, Sabtu depan siang (tidak bentrok KBM)
            [
                'user_id' => $siswas[0]->id,
                'organization_id' => $osis->id,
                'room_id' => $aula->id,
                'booking_date' => $this->nextWeekday(6, 5),
                'start_time' => '08:00',
                'end_time' => '12:00',
                'event_name' => 'Rapat Kerja OSIS Semester Genap',
                'purpose' => 'Penyusunan program kerja OSIS semester genap tahun ajaran 2026/2027.',
                'participants' => 50,
                'status' => BookingStatus::Approved,
                'processed_by' => $admin->id,
                'processed_at' => now()->subDays(2),
                'facilities' => [
                    ['facility_id' => $proyektor->id, 'quantity' => 1],
                    ['facility_id' => $soundSystem->id, 'quantity' => 1],
                    ['facility_id' => $mic->id, 'quantity' => 2],
                ],
            ],

            // 2. Approved — Guru pinjam Ruang Rapat, Jumat depan sore (di luar jadwal KBM)
            [
                'user_id' => $gurus[0]->id,
                'organization_id' => null,
                'room_id' => $ruangRapat->id,
                'booking_date' => $this->nextWeekday(5, 5),
                'start_time' => '15:00',
                'end_time' => '17:00',
                'event_name' => 'Rapat Koordinasi Wali Kelas',
                'purpose' => 'Koordinasi penanganan siswa bermasalah dan evaluasi rapor semester.',
                'participants' => 15,
                'status' => BookingStatus::Approved,
                'processed_by' => $admin->id,
                'processed_at' => now()->subDay(),
                'facilities' => [
                    ['facility_id' => $proyektor->id, 'quantity' => 1],
                ],
            ],

            // 3. Pending — Futsal pinjam Lapangan, Sabtu +12 hari
            [
                'user_id' => $siswas[1]->id,
                'organization_id' => $futsal->id,
                'room_id' => $lapangan->id,
                'booking_date' => $this->nextWeekday(6, 12),
                'start_time' => '07:00',
                'end_time' => '11:00',
                'event_name' => 'Latihan Tanding Futsal',
                'purpose' => 'Persiapan turnamen futsal antar-SMK tingkat kota.',
                'participants' => 30,
                'status' => BookingStatus::Pending,
                'processed_by' => null,
                'processed_at' => null,
                'facilities' => [],
            ],

            // 4. Rejected — MPK pinjam Lab RPL 2, ditolak
            [
                'user_id' => $siswas[4]->id,
                'organization_id' => $mpk->id,
                'room_id' => $labRpl2->id,
                'booking_date' => now()->addDays(3)->toDateString(),
                'start_time' => '13:00',
                'end_time' => '15:00',
                'event_name' => 'Workshop Desain Poster',
                'purpose' => 'Pelatihan pembuatan poster digital untuk anggota MPK.',
                'participants' => 20,
                'status' => BookingStatus::Rejected,
                'reject_reason' => 'Ruangan sedang disterilkan',
                'processed_by' => $admin->id,
                'processed_at' => now()->subHours(6),
                'facilities' => [
                    ['facility_id' => $proyektor->id, 'quantity' => 1],
                ],
            ],

            // 5. Cancelled — Guru membatalkan sendiri
            [
                'user_id' => $gurus[1]->id,
                'organization_id' => null,
                'room_id' => $kelasX2->id,
                'booking_date' => now()->addDays(4)->toDateString(),
                'start_time' => '15:30',
                'end_time' => '17:00',
                'event_name' => 'Bimbingan Olimpiade Informatika',
                'purpose' => 'Pembinaan siswa peserta OSN Informatika tingkat provinsi.',
                'participants' => 10,
                'status' => BookingStatus::Cancelled,
                'processed_by' => null,
                'processed_at' => null,
                'facilities' => [],
            ],

            // 6. Finished — acara sudah lewat
            [
                'user_id' => $siswas[0]->id,
                'organization_id' => $osis->id,
                'room_id' => $aula->id,
                'booking_date' => now()->subDays(3)->toDateString(),
                'start_time' => '08:00',
                'end_time' => '12:00',
                'event_name' => 'Upacara Peringatan Hari Pahlawan',
                'purpose' => 'Upacara dan pentas seni memperingati Hari Pahlawan.',
                'participants' => 150,
                'status' => BookingStatus::Finished,
                'processed_by' => $admin->id,
                'processed_at' => now()->subDays(5),
                'facilities' => [
                    ['facility_id' => $soundSystem->id, 'quantity' => 2],
                    ['facility_id' => $mic->id, 'quantity' => 4],
                    ['facility_id' => $kursiLipat->id, 'quantity' => 50],
                ],
            ],

            // 7. Pending — Siswa tanpa jabatan organisasi meminjam Aula atas nama pribadi
            [
                'user_id' => $siswaTanpaOrg->id,
                'organization_id' => null,
                'room_id' => $aula->id,
                'booking_date' => $this->nextWeekday(6, 19),
                'start_time' => '13:00',
                'end_time' => '16:00',
                'event_name' => 'Latihan Presentasi Lomba Karya Ilmiah Remaja',
                'purpose' => 'Persiapan dan simulasi presentasi tim karya ilmiah siswa kelas XI menjelang lomba tingkat kota.',
                'participants' => 12,
                'status' => BookingStatus::Pending,
                'processed_by' => null,
                'processed_at' => null,
                'facilities' => [
                    ['facility_id' => $proyektor->id, 'quantity' => 1],
                ],
            ],
        ];

        foreach ($bookings as $data) {
            $facilities = $data['facilities'];
            unset($data['facilities']);

            $booking = Booking::create($data);

            foreach ($facilities as $f) {
                BookingFacility::create([
                    'booking_id' => $booking->id,
                    'facility_id' => $f['facility_id'],
                    'quantity' => $f['quantity'],
                ]);
            }
        }
    }

    private function nextWeekday(int $dayOfWeek, int $minDaysAhead): string
    {
        $date = now()->addDays($minDaysAhead);

        while ((int) $date->dayOfWeekIso !== $dayOfWeek) {
            $date->addDay();
        }

        return $date->toDateString();
    }
}
