<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpirePendingBookings extends Command
{
    protected $signature = 'bookings:expire-pending';

    protected $description = 'Tolak otomatis pengajuan pending yang melewati batas waktu';

    public function handle(BookingService $service): int
    {
        $count = $service->expireStalePending();

        $this->info("{$count} pengajuan kedaluwarsa ditolak otomatis.");

        return self::SUCCESS;
    }
}