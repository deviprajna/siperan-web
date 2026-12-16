<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            RoomSeeder::class,
            OrganizationSeeder::class,
            ClassScheduleSeeder::class,
            FacilitySeeder::class,
            BlockedDateSeeder::class,
            BookingSeeder::class,
        ]);
    }
}
