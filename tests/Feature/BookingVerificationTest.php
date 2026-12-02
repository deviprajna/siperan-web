<?php

namespace Tests\Feature;

use App\Http\Requests\VerifyBookingRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function validate(array $data, string $role = 'admin'): array
    {
        $user = User::factory()->create(['role' => $role]);

        $request = VerifyBookingRequest::create('/admin/verifications/1/reject', 'PATCH', $data);
        $request->setContainer(app())->setRedirector(app('redirect'));
        $request->setUserResolver(fn () => $user);

        try {
            $request->validateResolved();

            return [];
        } catch (ValidationException $e) {
            return $e->errors();
        }
    }

    public function test_alasan_penolakan_wajib_diisi(): void
    {
        $errors = $this->validate([]);

        $this->assertArrayHasKey('reject_reason', $errors);
    }

    public function test_alasan_terlalu_singkat_ditolak(): void
    {
        $errors = $this->validate(['reject_reason' => 'no']);

        $this->assertArrayHasKey('reject_reason', $errors);
    }

    public function test_alasan_valid_lolos(): void
    {
        $this->assertSame([], $this->validate(['reject_reason' => 'Surat tidak lengkap']));
    }

    public function test_kepsek_tidak_boleh_memverifikasi(): void
    {
        $this->expectException(AuthorizationException::class);

        $this->validate(['reject_reason' => 'Surat tidak lengkap'], 'kepsek');
    }

    public function test_siswa_tidak_boleh_memverifikasi(): void
    {
        $this->expectException(AuthorizationException::class);

        $this->validate(['reject_reason' => 'Surat tidak lengkap'], 'siswa');
    }
}