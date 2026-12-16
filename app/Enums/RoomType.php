<?php

namespace App\Enums;

enum RoomType: string
{
    case Kelas = 'kelas';
    case Lab = 'lab';
    case Aula = 'aula';
    case Lapangan = 'lapangan';
    case RuangRapat = 'ruang_rapat';

    public function label(): string
    {
        return match ($this) {
            self::Kelas => 'Ruang Kelas',
            self::Lab => 'Laboratorium',
            self::Aula => 'Aula',
            self::Lapangan => 'Lapangan',
            self::RuangRapat => 'Ruang Rapat',
        };
    }
}
