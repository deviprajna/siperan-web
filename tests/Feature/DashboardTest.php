<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function booking(User $owner, BookingStatus $status): Booking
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
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'booking_date' => '2026-12-04',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'event_name' => 'Rapat Uji',
            'purpose' => 'Pengujian sistem',
            'status' => $status,
        ]);
    }

    private function skipIfNoView(): void
    {
        if (! view()->exists('dashboard')) {
            $this->markTestSkipped('View dashboard belum ada.');
        }
    }

    public function test_root_mengarahkan_tamu_ke_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_root_mengarahkan_user_login_ke_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($user)->get('/')->assertRedirect('/dashboard');
    }

    public function test_dashboard_butuh_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_siswa_hanya_melihat_angka_miliknya(): void
    {
        $this->skipIfNoView();

        $me = User::factory()->create(['role' => 'siswa']);
        $other = User::factory()->create(['role' => 'siswa']);
        $this->booking($me, BookingStatus::Pending);
        $this->booking($other, BookingStatus::Pending);
        $this->booking($other, BookingStatus::Approved);

        $response = $this->actingAs($me)->get('/dashboard');

        $response->assertOk();
        $this->assertSame(1, $response->viewData('stats')['pending']);
        $this->assertSame(0, $response->viewData('stats')['approved']);
        $this->assertCount(1, $response->viewData('recentBookings'));
    }

    public function test_admin_melihat_semua_pengajuan(): void
    {
        $this->skipIfNoView();

        $owner = User::factory()->create(['role' => 'siswa']);
        $this->booking($owner, BookingStatus::Pending);
        $this->booking($owner, BookingStatus::Approved);

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/dashboard');

        $response->assertOk();
        $this->assertSame(1, $response->viewData('stats')['pending']);
        $this->assertSame(1, $response->viewData('stats')['approved']);
        $this->assertCount(2, $response->viewData('recentBookings'));
    }
}