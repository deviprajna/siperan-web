<?php

namespace Database\Seeders;

use App\Enums\RoomType;
use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = [
            ['code' => 'KLS-X1', 'name' => 'Ruang Kelas X RPL 1', 'type' => RoomType::Kelas, 'location' => 'Gedung A, Lantai 1', 'capacity' => 36],
            ['code' => 'KLS-X2', 'name' => 'Ruang Kelas X RPL 2', 'type' => RoomType::Kelas, 'location' => 'Gedung A, Lantai 1', 'capacity' => 36],
            ['code' => 'KLS-XI1', 'name' => 'Ruang Kelas XI RPL 1', 'type' => RoomType::Kelas, 'location' => 'Gedung A, Lantai 2', 'capacity' => 36],
            ['code' => 'KLS-XII1', 'name' => 'Ruang Kelas XII RPL 1', 'type' => RoomType::Kelas, 'location' => 'Gedung A, Lantai 3', 'capacity' => 36],
            ['code' => 'LAB-RPL1', 'name' => 'Lab Komputer RPL 1', 'type' => RoomType::Lab, 'location' => 'Gedung B, Lantai 1', 'capacity' => 40],
            ['code' => 'LAB-RPL2', 'name' => 'Lab Komputer RPL 2', 'type' => RoomType::Lab, 'location' => 'Gedung B, Lantai 2', 'capacity' => 40],
            ['code' => 'LAB-MM', 'name' => 'Lab Multimedia', 'type' => RoomType::Lab, 'location' => 'Gedung B, Lantai 2', 'capacity' => 30],
            ['code' => 'AULA', 'name' => 'Aula Utama', 'type' => RoomType::Aula, 'location' => 'Gedung C', 'capacity' => 200],
            ['code' => 'LAP-01', 'name' => 'Lapangan Basket', 'type' => RoomType::Lapangan, 'location' => 'Area Outdoor', 'capacity' => 100],
            ['code' => 'RR-01', 'name' => 'Ruang Rapat Utama', 'type' => RoomType::RuangRapat, 'location' => 'Gedung A, Lantai 1', 'capacity' => 20],
        ];

        foreach ($rooms as $room) {
            Room::create($room);
        }
    }
}
