<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingAccessTest extends TestCase
{
    use RefreshDatabase;

    private function booking(User $owner, array $override = []): Booking
    {
        $room = Room::create([
            'code' => 'T-'.uniqid(),
            'name' => 'Aula Uji',
            'type' => 'aula',
            'location' => 'Gedung A',
            'capacity' => 100,
            'is_active' => true,
        ]);

        return Booking::create(array_merge([
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'booking_date' => '2026-12-04',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'event_name' => 'Rapat Uji',
            'purpose' => 'Pengujian sistem',
            'status' => BookingStatus::Pending,
        ], $override));
    }

    public function test_pemilik_bisa_membatalkan_pengajuannya(): void
    {
        $owner = User::factory()->create(['role' => 'siswa']);
        $booking = $this->booking($owner);

        $this->actingAs($owner)->patch("/bookings/{$booking->id}/cancel")->assertRedirect();

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
    }

    public function test_user_lain_tidak_bisa_membatalkan(): void
    {
        $booking = $this->booking(User::factory()->create(['role' => 'siswa']));
        $other = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($other)->patch("/bookings/{$booking->id}/cancel")->assertForbidden();

        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }

    public function test_user_lain_tidak_bisa_melihat_detail(): void
    {
        $booking = $this->booking(User::factory()->create(['role' => 'siswa']));
        $other = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($other)->get("/bookings/{$booking->id}")->assertForbidden();
    }

    public function test_surat_hanya_bisa_dibuka_pemilik_atau_admin(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('letters/surat.pdf', 'isi surat');

        $owner = User::factory()->create(['role' => 'siswa']);
        $booking = $this->booking($owner, ['letter_file' => 'letters/surat.pdf']);

        $this->actingAs($owner)->get("/bookings/{$booking->id}/letter")->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get("/bookings/{$booking->id}/letter")->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'siswa']))->get("/bookings/{$booking->id}/letter")->assertForbidden();
    }

    public function test_riwayat_hanya_menampilkan_pengajuan_milik_sendiri(): void
    {
        if (! view()->exists('bookings.index')) {
            $this->markTestSkipped('View bookings.index (milik Elisabeth) belum ada.');
        }

        $me = User::factory()->create(['role' => 'siswa']);
        $this->booking($me);
        $this->booking(User::factory()->create(['role' => 'siswa']));

        $response = $this->actingAs($me)->get('/bookings');

        $response->assertOk();
        $this->assertCount(1, $response->viewData('bookings'));
    }

    public function test_pemilik_bisa_melihat_detail(): void
    {
        if (! view()->exists('bookings.show')) {
            $this->markTestSkipped('View bookings.show (milik Elisabeth) belum ada.');
        }

        $owner = User::factory()->create(['role' => 'siswa']);
        $booking = $this->booking($owner);

        $this->actingAs($owner)->get("/bookings/{$booking->id}")->assertOk();
    }
}