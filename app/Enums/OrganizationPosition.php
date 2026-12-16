<?php

namespace App\Enums;

enum OrganizationPosition: string
{
    case Ketua = 'ketua';
    case Wakil = 'wakil';
    case Sekretaris = 'sekretaris';
    case Bendahara = 'bendahara';
    case Anggota = 'anggota';

    /**
     * Menentukan apakah jabatan boleh mengajukan peminjaman atas nama organisasi.
     */
    public function canSubmitBooking(): bool
    {
        return $this !== self::Anggota;
    }

    public function label(): string
    {
        return match ($this) {
            self::Ketua => 'Ketua',
            self::Wakil => 'Wakil Ketua',
            self::Sekretaris => 'Sekretaris',
            self::Bendahara => 'Bendahara',
            self::Anggota => 'Anggota',
        };
    }
}
