<?php

namespace Tests\Unit;

use App\Services\AvailabilityService;
use PHPUnit\Framework\TestCase;

class AvailabilityServiceTest extends TestCase
{
    public function test_rentang_yang_tumpang_tindih_dianggap_bentrok(): void
    {
        $service = new AvailabilityService();

        $this->assertTrue($service->overlaps('10:00', '12:00', '11:00', '13:00'));
    }

    public function test_rentang_di_dalam_rentang_lain_dianggap_bentrok(): void
    {
        $service = new AvailabilityService();

        $this->assertTrue($service->overlaps('10:30', '11:30', '10:00', '12:00'));
    }

    public function test_rentang_yang_hanya_bersentuhan_tidak_bentrok(): void
    {
        $service = new AvailabilityService();

        $this->assertFalse($service->overlaps('10:00', '12:00', '12:00', '14:00'));
        $this->assertFalse($service->overlaps('12:00', '14:00', '10:00', '12:00'));
    }

    public function test_rentang_yang_terpisah_tidak_bentrok(): void
    {
        $service = new AvailabilityService();

        $this->assertFalse($service->overlaps('08:00', '09:00', '13:00', '14:00'));
    }

    public function test_format_jam_dengan_detik_tetap_bekerja(): void
    {
        $service = new AvailabilityService();

        $this->assertTrue($service->overlaps('10:00', '12:00', '11:00:00', '13:00:00'));
    }
}