<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\ClassSchedule;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingConflictTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-12-04'; // Jumat

    private function room(): Room
    {
        return Room::create([
            'code' => 'T-'.uniqid(),
            'name' => 'Aula Uji',
            'type' => 'aula',
            'location' => 'Gedung A',
            'capacity' => 100,
            'is_active' => true,
        ]);
    }

    private function data(Room $room, string $start = '10:00', string $end = '12:00'): array
    {
        return [
            'room_id' => $room->id,
            'booking_date' => self::DATE,
            'start_time' => $start,
            'end_time' => $end,
            'event_name' => 'Rapat Uji',
            'purpose' => 'Pengujian sistem',
        ];
    }

    private function service(): BookingService
    {
        return app(BookingService::class);
    }

    public function test_pengajuan_normal_pending_lalu_approved(): void
    {
        $room = $this->room();
        $user = User::factory()->create();
        $admin = User::factory()->create();

        $booking = $this->service()->create($user, $this->data($room));
        $this->assertSame(BookingStatus::Pending, $booking->status);

        $booking = $this->service()->approve($booking, $admin);
        $this->assertSame(BookingStatus::Approved, $booking->status);
        $this->assertSame($admin->id, $booking->processed_by);
        $this->assertNotNull($booking->processed_at);
    }

    public function test_bentrok_dengan_jadwal_kbm_ditolak(): void
    {
        $room = $this->room();
        ClassSchedule::create([
            'room_id' => $room->id,
            'day_of_week' => 5,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'class_name' => 'XI RPL 1',
            'subject' => 'Matematika',
            'teacher' => 'Pak Budi',
            'academic_year' => '2026/2027',
        ]);

        $this->expectException(ValidationException::class);

        $this->service()->create(User::factory()->create(), $this->data($room));
    }

    public function test_pengajuan_kedua_ditolak_jika_yang_pertama_sudah_approved(): void
    {
        $room = $this->room();
        $admin = User::factory()->create();

        $first = $this->service()->create(User::factory()->create(), $this->data($room));
        $this->service()->approve($first, $admin);

        $this->expectException(ValidationException::class);

        $this->service()->create(User::factory()->create(), $this->data($room, '11:00', '13:00'));
    }

    public function test_dua_pengajuan_pending_boleh_masuk_tapi_hanya_satu_yang_bisa_approved(): void
    {
        $room = $this->room();
        $admin = User::factory()->create();

        $a = $this->service()->create(User::factory()->create(), $this->data($room));
        $b = $this->service()->create(User::factory()->create(), $this->data($room));

        $this->service()->approve($a, $admin);

        $this->expectException(ValidationException::class);

        $this->service()->approve($b, $admin);
    }

    public function test_reject_menyimpan_alasan_dan_pemroses(): void
    {
        $room = $this->room();
        $admin = User::factory()->create();

        $booking = $this->service()->create(User::factory()->create(), $this->data($room));
        $booking = $this->service()->reject($booking, $admin, 'Surat tidak lengkap');

        $this->assertSame(BookingStatus::Rejected, $booking->status);
        $this->assertSame('Surat tidak lengkap', $booking->reject_reason);
        $this->assertSame($admin->id, $booking->processed_by);
    }

    public function test_pengajuan_bisa_dibatalkan(): void
    {
        $room = $this->room();

        $booking = $this->service()->create(User::factory()->create(), $this->data($room));
        $booking = $this->service()->cancel($booking);

        $this->assertSame(BookingStatus::Cancelled, $booking->status);
    }
}