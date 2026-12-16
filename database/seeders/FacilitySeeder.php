<?php

namespace Database\Seeders;

use App\Models\Facility;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $facilities = [
            ['name' => 'Proyektor LCD', 'stock' => 5],
            ['name' => 'Layar Proyektor', 'stock' => 5],
            ['name' => 'Sound System Portable', 'stock' => 3],
            ['name' => 'Microphone Wireless', 'stock' => 6],
            ['name' => 'Kursi Lipat', 'stock' => 100],
            ['name' => 'Meja Lipat', 'stock' => 30],
            ['name' => 'Whiteboard Portable', 'stock' => 4],
            ['name' => 'Extension Cable 10m', 'stock' => 8],
        ];

        foreach ($facilities as $facility) {
            Facility::create($facility);
        }
    }
}
