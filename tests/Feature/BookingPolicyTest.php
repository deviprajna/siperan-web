<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function booking(User $owner, BookingStatus $status = BookingStatus::Pending): Booking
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

    public function test_pemilik_bisa_melihat_pengajuannya(): void
    {
        $owner = User::factory()->create(['role' => 'siswa']);

        $this->assertTrue($owner->can('view', $this->booking($owner)));
    }

    public function test_user_lain_tidak_bisa_melihat_pengajuan_orang(): void
    {
        $owner = User::factory()->create(['role' => 'siswa']);
        $other = User::factory()->create(['role' => 'siswa']);

        $this->assertFalse($other->can('view', $this->booking($owner)));
    }

    public function test_admin_dan_kepsek_bisa_melihat_semua(): void
    {
        $booking = $this->booking(User::factory()->create(['role' => 'siswa']));

        $this->assertTrue(User::factory()->create(['role' => 'admin'])->can('view', $booking));
        $this->assertTrue(User::factory()->create(['role' => 'kepsek'])->can('view', $booking));
    }

    public function test_pemilik_bisa_membatalkan_pengajuan_pending(): void
    {
        $owner = User::factory()->create(['role' => 'siswa']);

        $this->assertTrue($owner->can('cancel', $this->booking($owner)));
    }

    public function test_pengajuan_yang_sudah_ditolak_tidak_bisa_dibatalkan(): void
    {
        $owner = User::factory()->create(['role' => 'siswa']);

        $this->assertFalse($owner->can('cancel', $this->booking($owner, BookingStatus::Rejected)));
    }

    public function test_user_lain_tidak_bisa_membatalkan(): void
    {
        $owner = User::factory()->create(['role' => 'siswa']);
        $other = User::factory()->create(['role' => 'siswa']);

        $this->assertFalse($other->can('cancel', $this->booking($owner)));
    }

    public function test_hanya_admin_yang_bisa_verifikasi(): void
    {
        $booking = $this->booking(User::factory()->create(['role' => 'siswa']));

        $this->assertTrue(User::factory()->create(['role' => 'admin'])->can('verify', $booking));
        $this->assertFalse(User::factory()->create(['role' => 'kepsek'])->can('verify', $booking));
        $this->assertFalse(User::factory()->create(['role' => 'siswa'])->can('verify', $booking));
    }

    public function test_kepsek_tidak_bisa_mengajukan(): void
    {
        $this->assertFalse(User::factory()->create(['role' => 'kepsek'])->can('create', Booking::class));
        $this->assertTrue(User::factory()->create(['role' => 'guru'])->can('create', Booking::class));
    }
}