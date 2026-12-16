<?php

namespace Database\Seeders;

use App\Models\ClassSchedule;
use App\Models\Room;
use Illuminate\Database\Seeder;

class ClassScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $labRpl1 = Room::where('code', 'LAB-RPL1')->first();
        $labRpl2 = Room::where('code', 'LAB-RPL2')->first();
        $labMm = Room::where('code', 'LAB-MM')->first();
        $kelasX1 = Room::where('code', 'KLS-X1')->first();
        $kelasXI1 = Room::where('code', 'KLS-XI1')->first();

        $academicYear = '2026/2027';

        $schedules = [
            // Lab RPL 1 — Senin & Rabu pagi
            ['room_id' => $labRpl1->id, 'day_of_week' => 1, 'start_time' => '07:30', 'end_time' => '09:30', 'class_name' => 'XI RPL 1', 'subject' => 'Pemrograman Web', 'teacher' => 'Budi Santoso, S.Kom.'],
            ['room_id' => $labRpl1->id, 'day_of_week' => 1, 'start_time' => '10:00', 'end_time' => '12:00', 'class_name' => 'XII RPL 1', 'subject' => 'Pemrograman Mobile', 'teacher' => 'Ahmad Fauzi, S.T.'],
            ['room_id' => $labRpl1->id, 'day_of_week' => 3, 'start_time' => '07:30', 'end_time' => '09:30', 'class_name' => 'X RPL 1', 'subject' => 'Dasar Pemrograman', 'teacher' => 'Budi Santoso, S.Kom.'],
            ['room_id' => $labRpl1->id, 'day_of_week' => 3, 'start_time' => '10:00', 'end_time' => '12:00', 'class_name' => 'XI RPL 1', 'subject' => 'Basis Data', 'teacher' => 'Ahmad Fauzi, S.T.'],

            // Lab RPL 2 — Selasa & Kamis
            ['room_id' => $labRpl2->id, 'day_of_week' => 2, 'start_time' => '07:30', 'end_time' => '09:30', 'class_name' => 'X RPL 2', 'subject' => 'Dasar Pemrograman', 'teacher' => 'Budi Santoso, S.Kom.'],
            ['room_id' => $labRpl2->id, 'day_of_week' => 4, 'start_time' => '07:30', 'end_time' => '09:30', 'class_name' => 'XII RPL 1', 'subject' => 'Proyek Akhir', 'teacher' => 'Ahmad Fauzi, S.T.'],

            // Lab MM — Senin & Jumat
            ['room_id' => $labMm->id, 'day_of_week' => 1, 'start_time' => '07:30', 'end_time' => '09:30', 'class_name' => 'X RPL 1', 'subject' => 'Desain Grafis', 'teacher' => 'Rina Kartika, S.Pd.'],
            ['room_id' => $labMm->id, 'day_of_week' => 5, 'start_time' => '07:30', 'end_time' => '09:30', 'class_name' => 'XI RPL 1', 'subject' => 'Animasi 2D', 'teacher' => 'Rina Kartika, S.Pd.'],

            // Kelas X1 — Selasa & Kamis siang
            ['room_id' => $kelasX1->id, 'day_of_week' => 2, 'start_time' => '13:00', 'end_time' => '15:00', 'class_name' => 'X RPL 1', 'subject' => 'Bahasa Indonesia', 'teacher' => 'Siti Rahmawati, S.Pd.'],
            ['room_id' => $kelasX1->id, 'day_of_week' => 4, 'start_time' => '13:00', 'end_time' => '15:00', 'class_name' => 'X RPL 1', 'subject' => 'Matematika', 'teacher' => 'Siti Rahmawati, S.Pd.'],

            // Kelas XI1 — Senin & Rabu siang
            ['room_id' => $kelasXI1->id, 'day_of_week' => 1, 'start_time' => '13:00', 'end_time' => '15:00', 'class_name' => 'XI RPL 1', 'subject' => 'Bahasa Inggris', 'teacher' => 'Siti Rahmawati, S.Pd.'],
            ['room_id' => $kelasXI1->id, 'day_of_week' => 3, 'start_time' => '13:00', 'end_time' => '15:00', 'class_name' => 'XI RPL 1', 'subject' => 'PKn', 'teacher' => 'Siti Rahmawati, S.Pd.'],
        ];

        foreach ($schedules as $schedule) {
            ClassSchedule::create([...$schedule, 'academic_year' => $academicYear]);
        }
    }
}
