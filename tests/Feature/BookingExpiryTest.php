<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingExpiryTest extends TestCase
{
    use RefreshDatabase;

    private function booking(BookingStatus $status, int $ageDays): Booking
    {
        $room = Room::create([
            'code' => 'T-'.uniqid(),
            'name' => 'Aula Uji',
            'type' => 'aula',
            'location' => 'Gedung A',
            'capacity' => 100,
            'is_active' => true,
        ]);

        $booking = Booking::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'room_id' => $room->id,
            'booking_date' => '2026-12-04',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'event_name' => 'Rapat Uji',
            'purpose' => 'Pengujian sistem',
            'status' => $status,
        ]);

        $booking->forceFill(['created_at' => now()->subDays($ageDays)->subMinute()])->save();

        return $booking;
    }

    public function test_pending_yang_lewat_batas_menjadi_rejected(): void
    {
        $days = config('siperan.pending_expiry_days');
        $old = $this->booking(BookingStatus::Pending, $days);

        $count = app(BookingService::class)->expireStalePending();

        $old->refresh();
        $this->assertSame(1, $count);
        $this->assertSame(BookingStatus::Rejected, $old->status);
        $this->assertNull($old->processed_by);
        $this->assertNotNull($old->reject_reason);
        $this->assertNotNull($old->processed_at);
    }

    public function test_pending_yang_belum_lewat_batas_tidak_disentuh(): void
    {
        $days = config('siperan.pending_expiry_days');
        $fresh = $this->booking(BookingStatus::Pending, $days - 2);

        $count = app(BookingService::class)->expireStalePending();

        $this->assertSame(0, $count);
        $this->assertSame(BookingStatus::Pending, $fresh->fresh()->status);
    }

    public function test_status_lain_tidak_disentuh(): void
    {
        $days = config('siperan.pending_expiry_days');
        $approved = $this->booking(BookingStatus::Approved, $days + 5);
        $cancelled = $this->booking(BookingStatus::Cancelled, $days + 5);

        $count = app(BookingService::class)->expireStalePending();

        $this->assertSame(0, $count);
        $this->assertSame(BookingStatus::Approved, $approved->fresh()->status);
        $this->assertSame(BookingStatus::Cancelled, $cancelled->fresh()->status);
    }
}