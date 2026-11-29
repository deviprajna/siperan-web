<?php

namespace Database\Seeders;

use App\Enums\OrganizationPosition;
use App\Enums\OrganizationType;
use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $gurus = User::where('role', UserRole::Guru)->get();
        $siswas = User::where('role', UserRole::Siswa)->get();

        $periodStart = now()->startOfYear()->toDateString();

        $organizations = [
            ['name' => 'OSIS SMK Nusantara Mandiri', 'type' => OrganizationType::Osis, 'advisor_index' => 0],
            ['name' => 'MPK SMK Nusantara Mandiri', 'type' => OrganizationType::Mpk, 'advisor_index' => 1],
            ['name' => 'Ekskul Pramuka', 'type' => OrganizationType::Ekskul, 'advisor_index' => 2],
            ['name' => 'Ekskul Futsal', 'type' => OrganizationType::Ekskul, 'advisor_index' => 3],
            ['name' => 'Ekskul English Club', 'type' => OrganizationType::Ekskul, 'advisor_index' => 0],
        ];

        foreach ($organizations as $orgData) {
            Organization::create([
                'name' => $orgData['name'],
                'type' => $orgData['type'],
                'advisor_id' => $gurus[$orgData['advisor_index']]->id,
            ]);
        }

        $osis = Organization::where('type', OrganizationType::Osis)->first();
        $mpk = Organization::where('type', OrganizationType::Mpk)->first();
        $pramuka = Organization::where('name', 'Ekskul Pramuka')->first();
        $futsal = Organization::where('name', 'Ekskul Futsal')->first();
        $english = Organization::where('name', 'Ekskul English Club')->first();

        $memberships = [
            // OSIS: Anisa (ketua), Rizky (wakil), Dewi (sekretaris), Fajar (bendahara)
            ['user' => $siswas[0], 'org' => $osis, 'position' => OrganizationPosition::Ketua],
            ['user' => $siswas[1], 'org' => $osis, 'position' => OrganizationPosition::Wakil],
            ['user' => $siswas[2], 'org' => $osis, 'position' => OrganizationPosition::Sekretaris],
            ['user' => $siswas[3], 'org' => $osis, 'position' => OrganizationPosition::Bendahara],

            // MPK: Sari (ketua), Dimas (sekretaris)
            ['user' => $siswas[4], 'org' => $mpk, 'position' => OrganizationPosition::Ketua],
            ['user' => $siswas[5], 'org' => $mpk, 'position' => OrganizationPosition::Sekretaris],

            // Pramuka: Fajar (ketua), Putri (anggota), Rendi (anggota)
            ['user' => $siswas[3], 'org' => $pramuka, 'position' => OrganizationPosition::Ketua],
            ['user' => $siswas[6], 'org' => $pramuka, 'position' => OrganizationPosition::Anggota],
            ['user' => $siswas[7], 'org' => $pramuka, 'position' => OrganizationPosition::Anggota],

            // Futsal: Rizky (ketua), Dimas (anggota)
            ['user' => $siswas[1], 'org' => $futsal, 'position' => OrganizationPosition::Ketua],
            ['user' => $siswas[5], 'org' => $futsal, 'position' => OrganizationPosition::Anggota],

            // English Club: Dewi (ketua), Anisa (anggota)
            ['user' => $siswas[2], 'org' => $english, 'position' => OrganizationPosition::Ketua],
            ['user' => $siswas[0], 'org' => $english, 'position' => OrganizationPosition::Anggota],
        ];

        foreach ($memberships as $m) {
            OrganizationMember::create([
                'user_id' => $m['user']->id,
                'organization_id' => $m['org']->id,
                'position' => $m['position'],
                'period_start' => $periodStart,
                'period_end' => null,
                'is_active' => true,
            ]);
        }
    }
}
