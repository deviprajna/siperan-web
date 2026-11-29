<?php

namespace Database\Seeders;

use App\Models\BlockedDate;
use App\Models\Room;
use Illuminate\Database\Seeder;

class BlockedDateSeeder extends Seeder
{
    public function run(): void
    {
        $aula = Room::where('code', 'AULA')->first();
        $labRpl1 = Room::where('code', 'LAB-RPL1')->first();

        $blockedDates = [
            [
                'room_id' => null,
                'start_date' => now()->addDays(30)->toDateString(),
                'end_date' => now()->addDays(30)->toDateString(),
                'reason' => 'Hari Pendidikan Nasional',
            ],
            [
                'room_id' => null,
                'start_date' => now()->addDays(60)->toDateString(),
                'end_date' => now()->addDays(72)->toDateString(),
                'reason' => 'Ujian Akhir Semester Genap',
            ],
            [
                'room_id' => $aula->id,
                'start_date' => now()->addDays(14)->toDateString(),
                'end_date' => now()->addDays(14)->toDateString(),
                'reason' => 'Persiapan acara wisuda',
            ],
            [
                'room_id' => $labRpl1->id,
                'start_date' => now()->addDays(7)->toDateString(),
                'end_date' => now()->addDays(9)->toDateString(),
                'reason' => 'Perawatan jaringan dan instalasi ulang PC',
            ],
        ];

        foreach ($blockedDates as $bd) {
            BlockedDate::create($bd);
        }
    }
}
