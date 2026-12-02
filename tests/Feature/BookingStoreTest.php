<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingStoreTest extends TestCase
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

    private function payload(Room $room, array $override = []): array
    {
        return array_merge([
            'room_id' => $room->id,
            'booking_date' => Carbon::now(config('siperan.timezone'))->addDays(5)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'event_name' => 'Rapat Uji',
            'purpose' => 'Rapat persiapan kegiatan sekolah',
            'letter_file' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ], $override);
    }

    public function test_siswa_bisa_mengajukan_dan_surat_tersimpan(): void
    {
        Storage::fake('public');
        $room = $this->room();
        $user = User::factory()->create(['role' => 'siswa']);

        $response = $this->actingAs($user)->post('/bookings', $this->payload($room));

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $booking = Booking::first();
        $this->assertNotNull($booking);
        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertNull($booking->organization_id);
        Storage::disk('public')->assertExists($booking->letter_file);
    }

    public function test_pengajuan_h_min_1_ditolak_dan_tidak_menyimpan(): void
    {
        Storage::fake('public');
        $room = $this->room();
        $user = User::factory()->create(['role' => 'siswa']);

        $tomorrow = Carbon::now(config('siperan.timezone'))->addDay()->toDateString();

        $response = $this->actingAs($user)->post('/bookings', $this->payload($room, ['booking_date' => $tomorrow]));

        $response->assertSessionHasErrors('booking_date');
        $this->assertSame(0, Booking::count());
    }

    public function test_bentrok_menghapus_surat_yang_sudah_terunggah(): void
    {
        Storage::fake('public');
        $room = $this->room();
        $admin = User::factory()->create(['role' => 'admin']);
        $first = User::factory()->create(['role' => 'siswa']);
        $second = User::factory()->create(['role' => 'guru']);

        $this->actingAs($first)->post('/bookings', $this->payload($room));
        app(\App\Services\BookingService::class)->approve(Booking::first(), $admin);

        $response = $this->actingAs($second)->post('/bookings', $this->payload($room, [
            'letter_file' => UploadedFile::fake()->create('surat2.pdf', 100, 'application/pdf'),
        ]));

        $response->assertSessionHasErrors('room_id');
        $this->assertSame(1, Booking::count());
        $this->assertCount(1, Storage::disk('public')->allFiles('letters'));
    }

    public function test_admin_tidak_boleh_mengajukan(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/bookings', $this->payload($this->room()))->assertForbidden();
    }

    public function test_pengajuan_butuh_login(): void
    {
        $this->post('/bookings', [])->assertRedirect('/login');
    }
}