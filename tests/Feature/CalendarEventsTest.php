<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarEventsTest extends TestCase
{
    use RefreshDatabase;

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

    private function booking(Room $room, BookingStatus $status): Booking
    {
        return Booking::create([
            'user_id' => User::factory()->create()->id,
            'room_id' => $room->id,
            'booking_date' => '2026-12-04',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'event_name' => 'Rapat OSIS',
            'purpose' => 'Pengujian sistem',
            'status' => $status,
        ]);
    }

        private function fetchEvents(string $query = 'start=2026-12-01&end=2026-12-31')
    {
        return $this->actingAs(User::factory()->create(['role' => 'siswa']))
            ->getJson('/calendar/events?'.$query);
    }

    public function test_event_booking_sesuai_format_kontrak(): void
    {
        $room = $this->room();
        $this->booking($room, BookingStatus::Approved);

        $event = $this->fetchEvents()->assertOk()->json()[0];

        $this->assertSame('Rapat OSIS', $event['title']);
        $this->assertSame('2026-12-04T10:00:00', $event['start']);
        $this->assertSame('2026-12-04T12:00:00', $event['end']);
        $this->assertSame('booking', $event['extendedProps']['type']);
        $this->assertSame('approved', $event['extendedProps']['status']);
        $this->assertSame($room->code, $event['extendedProps']['room_code']);
    }

    public function test_booking_ditolak_dan_dibatalkan_tidak_muncul(): void
    {
        $room = $this->room();
        $this->booking($room, BookingStatus::Rejected);
        $this->booking($room, BookingStatus::Cancelled);

        $this->assertCount(0, $this->fetchEvents()->assertOk()->json());
    }

    public function test_jadwal_kbm_muncul_di_hari_yang_sesuai(): void
    {
        $room = $this->room();
        ClassSchedule::create([
            'room_id' => $room->id,
            'day_of_week' => 5, // Jumat
            'start_time' => '08:00',
            'end_time' => '09:30',
            'class_name' => 'XI RPL 1',
            'subject' => 'Matematika',
            'teacher' => 'Pak Budi',
            'academic_year' => '2026/2027',
        ]);

        $events = $this->fetchEvents('start=2026-12-01&end=2026-12-10')->assertOk()->json();

        // Jumat di rentang itu: 4 Des dan... 11 Des di luar rentang, jadi hanya 1
        $this->assertCount(1, $events);
        $this->assertSame('class', $events[0]['extendedProps']['type']);
        $this->assertSame('2026-12-04T08:00:00', $events[0]['start']);
    }

    public function test_blokir_mengirim_end_plus_satu_hari_dan_all_day(): void
    {
        BlockedDate::create([
            'room_id' => null,
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-31',
            'reason' => 'Libur Semester',
        ]);

        $event = $this->fetchEvents()->assertOk()->json()[0];

        $this->assertTrue($event['allDay']);
        $this->assertSame('2026-12-20', $event['start']);
        $this->assertSame('2027-01-01', $event['end']);
        $this->assertNull($event['extendedProps']['room_code']);
    }

    public function test_filter_room_id_hanya_menampilkan_ruangan_itu(): void
    {
        $a = $this->room();
        $b = $this->room();
        $this->booking($a, BookingStatus::Approved);
        $this->booking($b, BookingStatus::Approved);

        $events = $this->fetchEvents('start=2026-12-01&end=2026-12-31&room_id='.$a->id)->assertOk()->json();

        $this->assertCount(1, $events);
        $this->assertSame($a->code, $events[0]['extendedProps']['room_code']);
    }

    public function test_parameter_start_dan_end_wajib(): void
    {
        $this->fetchEvents('')->assertStatus(422);
    }

    public function test_kalender_butuh_login(): void
    {
        $this->getJson('/calendar/events?start=2026-12-01&end=2026-12-31')->assertUnauthorized();
    }
}