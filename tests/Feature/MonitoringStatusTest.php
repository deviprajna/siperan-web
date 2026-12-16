<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\Room;
use App\Models\User;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringStatusTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-12-04'; // Jumat

    private function room(array $attrs = []): Room
    {
        return Room::create(array_merge([
            'code' => 'T-'.uniqid(),
            'name' => 'Ruang Uji',
            'type' => 'aula',
            'location' => 'Gedung A',
            'capacity' => 50,
            'is_active' => true,
        ], $attrs));
    }

    private function booking(Room $room, BookingStatus $status, string $start = '10:00', string $end = '12:00'): Booking
    {
        return Booking::create([
            'user_id' => User::factory()->create()->id,
            'room_id' => $room->id,
            'booking_date' => self::DATE,
            'start_time' => $start,
            'end_time' => $end,
            'event_name' => 'Rapat Uji',
            'purpose' => 'Pengujian',
            'status' => $status,
        ]);
    }

    public function test_ruangan_kosong_berwarna_hijau(): void
    {
        $status = (new AvailabilityService)->roomStatus($this->room(), self::DATE, '10:00', '12:00');

        $this->assertSame('green', $status['color']);
    }

    public function test_ruangan_nonaktif_berwarna_abu_abu(): void
    {
        $room = $this->room(['is_active' => false]);

        $status = (new AvailabilityService)->roomStatus($room, self::DATE, '10:00', '12:00');

        $this->assertSame('gray', $status['color']);
    }

    public function test_tanggal_diblokir_untuk_ruangan_itu_berwarna_abu_abu(): void
    {
        $room = $this->room();
        BlockedDate::create([
            'room_id' => $room->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-10',
            'reason' => 'Ujian',
        ]);

        $status = (new AvailabilityService)->roomStatus($room, self::DATE, '10:00', '12:00');

        $this->assertSame('gray', $status['color']);
    }

    public function test_blokir_untuk_semua_ruangan_berlaku_ke_ruangan_ini(): void
    {
        $room = $this->room();
        BlockedDate::create([
            'room_id' => null,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-10',
            'reason' => 'Libur',
        ]);

        $status = (new AvailabilityService)->roomStatus($room, self::DATE, '10:00', '12:00');

        $this->assertSame('gray', $status['color']);
    }

    public function test_jadwal_kbm_berwarna_merah(): void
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

        $status = (new AvailabilityService)->roomStatus($room, self::DATE, '10:00', '12:00');

        $this->assertSame('red', $status['color']);
    }

    public function test_booking_pending_berwarna_kuning_menunggu(): void
    {
        $room = $this->room();
        $this->booking($room, BookingStatus::Pending);

        $status = (new AvailabilityService)->roomStatus($room, self::DATE, '10:00', '12:00');

        $this->assertSame('yellow', $status['color']);
        $this->assertSame('Menunggu', $status['label']);
    }

    public function test_booking_approved_berwarna_kuning_dipinjam(): void
    {
        $room = $this->room();
        $this->booking($room, BookingStatus::Approved);

        $status = (new AvailabilityService)->roomStatus($room, self::DATE, '10:00', '12:00');

        $this->assertSame('yellow', $status['color']);
        $this->assertSame('Dipinjam', $status['label']);
    }

    public function test_booking_ditolak_tidak_membuat_ruangan_kuning(): void
    {
        $room = $this->room();
        $this->booking($room, BookingStatus::Rejected);

        $status = (new AvailabilityService)->roomStatus($room, self::DATE, '10:00', '12:00');

        $this->assertSame('green', $status['color']);
    }

    public function test_booking_di_jam_lain_tidak_memengaruhi(): void
    {
        $room = $this->room();
        $this->booking($room, BookingStatus::Approved, '13:00', '15:00');

        $status = (new AvailabilityService)->roomStatus($room, self::DATE, '10:00', '12:00');

        $this->assertSame('green', $status['color']);
    }

    public function test_halaman_monitoring_mengirim_data_sesuai_kontrak(): void
    {
        if (! view()->exists('monitoring.index')) {
            $this->markTestSkipped('View monitoring.index (milik Elisabeth) belum ada.');
        }

        $this->room(['code' => 'AULA-1', 'name' => 'Aula Utama']);
        $user = User::factory()->create(['role' => 'siswa']);

        $response = $this->actingAs($user)->get('/monitoring?date='.self::DATE.'&start_time=10:00&end_time=12:00');

        $response->assertOk();
        $response->assertViewHasAll(['rooms', 'filters', 'roomTypes']);
        $this->assertSame('green', $response->viewData('rooms')->first()['status_color']);
    }

    public function test_monitoring_butuh_login(): void
    {
        $this->get('/monitoring')->assertRedirect('/login');
    }
}