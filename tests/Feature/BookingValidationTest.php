<?php

namespace Tests\Feature;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingValidationTest extends TestCase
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

    private function futureDate(int $days): string
    {
        return Carbon::now(config('siperan.timezone'))->addDays($days)->toDateString();
    }

    private function valid(array $override = []): array
    {
        return array_merge([
            'room_id' => $this->room()->id,
            'booking_date' => $this->futureDate(5),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'event_name' => 'Rapat Uji',
            'purpose' => 'Rapat persiapan kegiatan sekolah',
        ], $override);
    }

    private function validate(array $data, ?User $user = null, bool $withLetter = true): array
    {
        $user ??= User::factory()->create(['role' => 'siswa']);
        $files = $withLetter ? ['letter_file' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf')] : [];

        $request = StoreBookingRequest::create('/bookings', 'POST', $data, [], $files);
        $request->setContainer(app())->setRedirector(app('redirect'));
        $request->setUserResolver(fn () => $user);

        try {
            $request->validateResolved();

            return [];
        } catch (ValidationException $e) {
            return $e->errors();
        }
    }

    public function test_pengajuan_valid_lolos(): void
    {
        $this->assertSame([], $this->validate($this->valid()));
    }

    public function test_kasus_6_pengajuan_h_min_1_ditolak(): void
    {
        $errors = $this->validate($this->valid(['booking_date' => $this->futureDate(1)]));

        $this->assertArrayHasKey('booking_date', $errors);
    }

    public function test_pengajuan_h_min_2_diterima(): void
    {
        $errors = $this->validate($this->valid(['booking_date' => $this->futureDate(2)]));

        $this->assertArrayNotHasKey('booking_date', $errors);
    }

    public function test_jam_di_luar_operasional_ditolak(): void
    {
        $errors = $this->validate($this->valid(['start_time' => '06:00', 'end_time' => '08:00']));

        $this->assertArrayHasKey('start_time', $errors);
    }

    public function test_durasi_lebih_dari_4_jam_ditolak(): void
    {
        $errors = $this->validate($this->valid(['start_time' => '08:00', 'end_time' => '13:00']));

        $this->assertArrayHasKey('end_time', $errors);
    }

    public function test_surat_wajib(): void
    {
        $errors = $this->validate($this->valid(), null, false);

        $this->assertArrayHasKey('letter_file', $errors);
    }

    public function test_tujuan_kegiatan_terlalu_singkat_ditolak(): void
    {
        $errors = $this->validate($this->valid(['purpose' => 'rapat']));

        $this->assertArrayHasKey('purpose', $errors);
    }

    public function test_organisasi_yang_bukan_hak_user_ditolak(): void
    {
        $errors = $this->validate($this->valid(['organization_id' => 9999]));

        $this->assertArrayHasKey('organization_id', $errors);
    }

    public function test_admin_tidak_boleh_mengajukan(): void
    {
        $this->expectException(AuthorizationException::class);

        $this->validate($this->valid(), User::factory()->create(['role' => 'admin']));
    }
}