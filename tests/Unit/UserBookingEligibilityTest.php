<?php

namespace Tests\Unit;

use App\Enums\OrganizationPosition;
use App\Enums\OrganizationType;
use App\Enums\RoomType;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserBookingEligibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_siswa_without_organization_can_submit_booking_for_all_room_types(): void
    {
        $siswa = User::factory()->create();

        $this->assertTrue($siswa->canSubmitBooking());
        $this->assertCount(0, $siswa->organizationsForBooking());

        foreach (RoomType::cases() as $roomType) {
            $room = new Room(['type' => $roomType]);
            $this->assertTrue($siswa->canSubmitBooking(), "Siswa tanpa jabatan harus boleh meminjam {$room->type->value}");
        }
    }

    public function test_siswa_regular_member_can_submit_booking_but_cannot_represent_organization(): void
    {
        $siswa = User::factory()->create();
        $organization = Organization::create([
            'name' => 'Ekskul Pramuka',
            'type' => OrganizationType::Ekskul,
            'is_active' => true,
        ]);

        OrganizationMember::create([
            'user_id' => $siswa->id,
            'organization_id' => $organization->id,
            'position' => OrganizationPosition::Anggota,
            'period_start' => now()->startOfYear()->toDateString(),
            'period_end' => null,
            'is_active' => true,
        ]);

        $this->assertTrue($siswa->canSubmitBooking());
        $this->assertCount(0, $siswa->organizationsForBooking());
    }

    public function test_organizations_for_booking_includes_only_active_eligible_memberships(): void
    {
        $siswa = User::factory()->create();

        $activeOsis = Organization::create([
            'name' => 'OSIS Aktif',
            'type' => OrganizationType::Osis,
            'is_active' => true,
        ]);
        $activeMpk = Organization::create([
            'name' => 'MPK Aktif',
            'type' => OrganizationType::Mpk,
            'is_active' => true,
        ]);
        $endedOrg = Organization::create([
            'name' => 'Ekskul Periode Lama',
            'type' => OrganizationType::Ekskul,
            'is_active' => true,
        ]);
        $inactiveMemberOrg = Organization::create([
            'name' => 'Ekskul Nonaktif Member',
            'type' => OrganizationType::Ekskul,
            'is_active' => true,
        ]);
        $inactiveOrg = Organization::create([
            'name' => 'Ekskul Nonaktif',
            'type' => OrganizationType::Ekskul,
            'is_active' => false,
        ]);

        OrganizationMember::create([
            'user_id' => $siswa->id,
            'organization_id' => $activeOsis->id,
            'position' => OrganizationPosition::Ketua,
            'period_start' => now()->startOfYear()->toDateString(),
            'period_end' => null,
            'is_active' => true,
        ]);

        OrganizationMember::create([
            'user_id' => $siswa->id,
            'organization_id' => $activeMpk->id,
            'position' => OrganizationPosition::Sekretaris,
            'period_start' => now()->startOfYear()->toDateString(),
            'period_end' => now()->addMonths(3)->toDateString(),
            'is_active' => true,
        ]);

        OrganizationMember::create([
            'user_id' => $siswa->id,
            'organization_id' => $endedOrg->id,
            'position' => OrganizationPosition::Wakil,
            'period_start' => now()->subYear()->toDateString(),
            'period_end' => now()->subDay()->toDateString(),
            'is_active' => true,
        ]);

        OrganizationMember::create([
            'user_id' => $siswa->id,
            'organization_id' => $inactiveMemberOrg->id,
            'position' => OrganizationPosition::Bendahara,
            'period_start' => now()->startOfYear()->toDateString(),
            'period_end' => null,
            'is_active' => false,
        ]);

        OrganizationMember::create([
            'user_id' => $siswa->id,
            'organization_id' => $inactiveOrg->id,
            'position' => OrganizationPosition::Ketua,
            'period_start' => now()->startOfYear()->toDateString(),
            'period_end' => null,
            'is_active' => true,
        ]);

        $eligibleIds = $siswa->organizationsForBooking()->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$activeOsis->id, $activeMpk->id], $eligibleIds);
    }

    public function test_guru_can_submit_booking_while_admin_and_kepsek_cannot(): void
    {
        $guru = User::factory()->guru()->create();
        $admin = User::factory()->admin()->create();
        $kepsek = User::factory()->kepsek()->create();

        $this->assertTrue($guru->canSubmitBooking());
        $this->assertFalse($admin->canSubmitBooking());
        $this->assertFalse($kepsek->canSubmitBooking());
    }
}
