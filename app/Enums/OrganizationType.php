<?php

namespace App\Enums;

enum OrganizationType: string
{
    case Osis = 'osis';
    case Ekskul = 'ekskul';
    case Mpk = 'mpk';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Osis => 'OSIS',
            self::Ekskul => 'Ekstrakurikuler',
            self::Mpk => 'MPK',
            self::Lainnya => 'Lainnya',
        };
    }
}
