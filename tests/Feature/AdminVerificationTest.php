<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function booking(array $override = []): Booking
    {
        $room = $override['room'] ?? Room::create([
            'code' => 'T-'.uniqid(),
            'name' => 'Aula Uji',
            'type' => 'aula',
            'location' => 'Gedung A',
            'capacity' => 100,
            'is_active' => true,
        ]);
        unset($override['room']);

        return Booking::create(array_merge([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'room_id' => $room->id,
            'booking_date' => '2026-12-04',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'event_name' => 'Rapat Uji',
            'purpose' => 'Pengujian sistem',
            'status' => BookingStatus::Pending,
        ], $override));
    }

    public function test_admin_bisa_menyetujui_pengajuan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = $this->booking();

        $this->actingAs($admin)
            ->patch("/admin/verifications/{$booking->id}/approve")
            ->assertRedirect(route('admin.verifications.index'));

        $booking->refresh();
        $this->assertSame(BookingStatus::Approved, $booking->status);
        $this->assertSame($admin->id, $booking->processed_by);
        $this->assertNotNull($booking->processed_at);
    }

    public function test_admin_bisa_menolak_dengan_alasan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = $this->booking();

        $this->actingAs($admin)
            ->patch("/admin/verifications/{$booking->id}/reject", ['reject_reason' => 'Surat tidak lengkap'])
            ->assertRedirect(route('admin.verifications.index'));

        $booking->refresh();
        $this->assertSame(BookingStatus::Rejected, $booking->status);
        $this->assertSame('Surat tidak lengkap', $booking->reject_reason);
    }

    public function test_tolak_tanpa_alasan_gagal(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = $this->booking();

        $this->actingAs($admin)
            ->patch("/admin/verifications/{$booking->id}/reject", [])
            ->assertSessionHasErrors('reject_reason');

        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }

    public function test_setuju_gagal_jika_bentrok_dengan_yang_sudah_approved(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $first = $this->booking(['status' => BookingStatus::Approved]);
        $second = $this->booking(['room' => $first->room]);

        $this->actingAs($admin)
            ->patch("/admin/verifications/{$second->id}/approve")
            ->assertSessionHasErrors('room_id');

        $this->assertSame(BookingStatus::Pending, $second->fresh()->status);
    }

    public function test_siswa_dan_kepsek_tidak_boleh_memverifikasi(): void
    {
        $booking = $this->booking();

        foreach (['siswa', 'guru', 'kepsek'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->patch("/admin/verifications/{$booking->id}/approve")->assertForbidden();
            $this->actingAs($user)
                ->patch("/admin/verifications/{$booking->id}/reject", ['reject_reason' => 'Tidak boleh'])
                ->assertForbidden();
        }

        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }

    public function test_daftar_pending_hanya_untuk_admin(): void
    {
        if (! view()->exists('admin.verifications.index')) {
            $this->markTestSkipped('View admin.verifications.index (milik Elisabeth) belum ada.');
        }

        $this->booking();
        $this->booking(['status' => BookingStatus::Approved]);

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/verifications');

        $response->assertOk();
        $this->assertCount(1, $response->viewData('bookings'));
    }
}