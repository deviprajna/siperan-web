<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function booking(BookingStatus $status, string $date = '2026-12-04'): Booking
    {
        $room = Room::create([
            'code' => 'T-'.uniqid(),
            'name' => 'Aula Uji',
            'type' => 'aula',
            'location' => 'Gedung A',
            'capacity' => 100,
            'is_active' => true,
        ]);

        return Booking::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'room_id' => $room->id,
            'booking_date' => $date,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'event_name' => 'Rapat Uji',
            'purpose' => 'Pengujian sistem',
            'status' => $status,
        ]);
    }

    public function test_siswa_dan_guru_tidak_boleh_membuka_laporan(): void
    {
        foreach (['siswa', 'guru'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/reports')
                ->assertForbidden();
        }
    }

    public function test_laporan_butuh_login(): void
    {
        $this->get('/reports')->assertRedirect('/login');
    }

    public function test_admin_dan_kepsek_bisa_membuka_laporan_dengan_ringkasan(): void
    {
        if (! view()->exists('reports.index')) {
            $this->markTestSkipped('View reports.index (milik Elisabeth) belum ada.');
        }

        $this->booking(BookingStatus::Pending);
        $this->booking(BookingStatus::Approved);
        $this->booking(BookingStatus::Approved);
        $this->booking(BookingStatus::Rejected);

        foreach (['admin', 'kepsek'] as $role) {
            $response = $this->actingAs(User::factory()->create(['role' => $role]))->get('/reports');

            $response->assertOk();
            $summary = $response->viewData('summary');
            $this->assertSame(4, $summary['total']);
            $this->assertSame(2, $summary['approved']);
            $this->assertSame(1, $summary['pending']);
            $this->assertSame(1, $summary['rejected']);
            $this->assertSame(0, $summary['cancelled']);
        }
    }

    public function test_filter_status_mempersempit_daftar_tapi_ringkasan_tetap_lengkap(): void
    {
        if (! view()->exists('reports.index')) {
            $this->markTestSkipped('View reports.index (milik Elisabeth) belum ada.');
        }

        $this->booking(BookingStatus::Pending);
        $this->booking(BookingStatus::Approved);

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/reports?status=approved');

        $response->assertOk();
        $this->assertSame(2, $response->viewData('summary')['total']);
        $this->assertCount(1, $response->viewData('bookings'));
    }

    public function test_filter_tanggal_hanya_menghitung_dalam_rentang(): void
    {
        if (! view()->exists('reports.index')) {
            $this->markTestSkipped('View reports.index (milik Elisabeth) belum ada.');
        }

        $this->booking(BookingStatus::Approved, '2026-12-04');
        $this->booking(BookingStatus::Approved, '2027-01-15');

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/reports?from=2026-12-01&to=2026-12-31');

        $response->assertOk();
        $this->assertSame(1, $response->viewData('summary')['total']);
    }
}